<?php

namespace App\Services\V1\Controllers;

use App\Enums\Products\Suppliers\ProductSupplierStatus;
use App\Enums\Products\Suppliers\ProductSupplierType;
use App\Models\ProductSupplier;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

use function __;

class ProductSupplierService
{
    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/suppliers/messages/suppliers-messages-service.suppliers';

    // Nombre de tentatives de génération du code en cas de collision (concurrence)
    protected int $maxCodeAttempts = 5;

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_store(array $data): ProductSupplier
    {
        return DB::transaction(function () use ($data) {

            $type = ProductSupplierType::tryFrom($data['type'] ?? '') ?? ProductSupplierType::Company;
            $status = ProductSupplierStatus::tryFrom($data['status'] ?? '') ?? ProductSupplierStatus::Inactive;

            $payload = [
                'division_id' => $data['division_id'] ?? null,
                'currency_id' => $data['currency_id'] ?? null,
                'type' => $type,
                'company_name' => $type === ProductSupplierType::Individual ? null : ($data['company_name'] ?? null),
                'contact_name' => $data['contact_name'] ?? null,
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'phone' => $data['phone'] ?? null,
                'phone_secondary' => $data['phone_secondary'] ?? null,
                'email' => $data['email'] ?? null,
                'website' => $data['website'] ?? null,
                'default_lead_time_days' => $data['default_lead_time_days'] ?? null,
                'notes' => $data['notes'] ?? null,
                'additional_info' => $this->normalizeAdditionalInfo($data['additional_info'] ?? null),
                'status' => $status,
            ];

            // Génération du code unique (SUP-001) avec reprise sur collision.
            $attempts = 0;

            while (true) {
                $payload['code'] = $this->generateNextCode();

                try {
                    // user_id assigné explicitement (hors fillable), jamais issu du formulaire
                    $supplier = new ProductSupplier($payload);
                    $supplier->user_id = auth()->id();
                    $supplier->save();
                    break;
                } catch (QueryException $e) {
                    // Si l'erreur n'est pas une violation d'unicité ou si le nombre maximum de tentatives est atteint, on relance l'exception.
                    if (! $this->isUniqueViolation($e) || ++$attempts >= $this->maxCodeAttempts) {
                        throw $e;
                    }
                }
            }

            return $supplier;
        });
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_update(ProductSupplier $supplier, array $data): ProductSupplier
    {
        return DB::transaction(function () use ($supplier, $data) {

            // user_id n'est jamais modifiable après la création
            unset($data['user_id']);

            $updateData = [];

            // Le code n'est jamais mis à jour (généré et immuable après création)
            foreach (['division_id', 'currency_id', 'contact_name', 'city', 'address', 'latitude', 'longitude', 'phone', 'phone_secondary', 'email', 'website', 'default_lead_time_days', 'notes'] as $field) {
                if (array_key_exists($field, $data)) {
                    $updateData[$field] = $data[$field];
                }
            }

            $newType = ProductSupplierType::tryFrom($data['type'] ?? '') ?? $supplier->type;
            $newStatus = ProductSupplierStatus::tryFrom($data['status'] ?? '') ?? $supplier->status;

            $updateData['type'] = $newType;
            $updateData['status'] = $newStatus;

            // Un fournisseur de type « particulier » ne conserve pas de nom d'entreprise.
            if ($newType === ProductSupplierType::Individual) {
                $updateData['company_name'] = null;
            } elseif (array_key_exists('company_name', $data)) {
                $updateData['company_name'] = $data['company_name'];
            }

            if (array_key_exists('additional_info', $data)) {
                $updateData['additional_info'] = $this->normalizeAdditionalInfo($data['additional_info']);
            }

            $supplier->update($updateData);

            return $supplier;
        });
    }

    // ─────────────────────────────────────────────
    // CHANGE STATUS
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_change_status(ProductSupplier $supplier, ProductSupplierStatus $newStatus): void
    {
        DB::transaction(function () use ($supplier, $newStatus) {
            $supplier->update(['status' => $newStatus]);
        });
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_destroy(ProductSupplier $supplier): void
    {
        DB::transaction(function () use ($supplier) {

            // Un fournisseur actif ne peut pas être supprimé
            if ($supplier->status === ProductSupplierStatus::Active) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.active_forbidden"));
            }

            if ($supplier->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.already_deleted"));
            }

            // destroy_function bloque aussi si des relations dépendantes existent
            // (aucune pour l'instant — voir $dependentRelations du modèle).
            destroy_function($supplier);
        });
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_restore(ProductSupplier $supplier): void
    {
        DB::transaction(function () use ($supplier) {
            if ($supplier->trashed()) {
                // restore_function restaure le fournisseur
                restore_function($supplier);
            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.restore.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_suppliers_force_destroy(ProductSupplier $supplier): void
    {
        DB::transaction(function () use ($supplier) {
            if ($supplier->trashed()) {

                if ($supplier->status === ProductSupplierStatus::Active) {
                    throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.active_forbidden"));
                }

                force_destroy_function($supplier);

            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // GENERATE NEXT CODE (privé)
    // ─────────────────────────────────────────────
    /**
     * Génère le prochain code fournisseur au format SUP-000 (padding 3 chiffres,
     * extension naturelle au-delà de 999 : SUP-1000).
     * La contrainte d'unicité en base reste le garde-fou final en cas de concurrence.
     */
    private function generateNextCode(): string
    {
        $max = (int) ProductSupplier::withTrashed()
            ->where('code', 'like', 'SUP-%')
            ->select(DB::raw('MAX(CAST(SUBSTRING(code, 5) AS UNSIGNED)) as max_num'))
            ->value('max_num');

        $next = $max + 1;

        return 'SUP-'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    // ─────────────────────────────────────────────
    // IS UNIQUE VIOLATION (privé) cette fonction vérifie si l'exception est due à une violation de contrainte d'unicité (code déjà existant)
    // ─────────────────────────────────────────────
    private function isUniqueViolation(QueryException $e): bool
    {
        return ($e->errorInfo[0] ?? null) === '23000';
    }

    // ─────────────────────────────────────────────
    // NORMALIZE ADDITIONAL INFO (privé)
    // ─────────────────────────────────────────────
    /**
     * Convertit une valeur JSON soumise (chaîne) en tableau associatif, ou null.
     */
    private function normalizeAdditionalInfo(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }
}
