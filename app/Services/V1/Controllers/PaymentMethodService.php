<?php

namespace App\Services\V1\Controllers;

use App\Enums\Payments\Methods\PaymentMethodStatus;
use App\Enums\Payments\Methods\PaymentMethodType;
use App\Models\PaymentMethod;
use App\Models\PaymentMethodTranslation;
use Illuminate\Support\Facades\DB;

use function __;

class PaymentMethodService
{
    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/payments/methods/messages/payment-methods-messages-service.payment-methods';

    // Chemin des messages génériques du backend helper (factorisés pour toutes les entités traduisibles)
    protected string $backendHelperLangPath = 'v1/backend/others/helpers/backend-helper-messages';

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_store(array $data): PaymentMethod
    {
        return DB::transaction(function () use ($data) {

            // Normalisation type / driver / clé publique selon le type
            // La fonction `resolveGatewayFields` retourne un tableau contenant le type, 
            // le driver et la clé publique à utiliser pour la création de la méthode de paiement.
            [$type, $driver, $keyPublic] = $this->resolveGatewayFields($data);

            // Création de la méthode (hors traductions)
            $method = PaymentMethod::create([
                'code' => $data['code'],
                'type' => $type,
                'driver' => $driver,
                'mode' => $data['mode'],
                'key_public' => $keyPublic,
                'others' => $this->decodeOthers($data['others'] ?? null),
                'status' => ($data['status'] ?? null) === PaymentMethodStatus::Active->value ? PaymentMethodStatus::Active : PaymentMethodStatus::Inactive, // Par défaut, inactive si non précisé
            ]);

            // Synchronisation des traductions (création)
            $this->syncTranslations($method, $data['translations']);

            return $method;
        });
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_update(PaymentMethod $method, array $data): PaymentMethod
    {
        return DB::transaction(function () use ($method, $data) {

            $updateData = [];

            if (isset($data['code'])) {
                $updateData['code'] = $data['code'];
            }

            // Normalisation type / driver / clé publique selon le type
            [$type, $driver, $keyPublic] = $this->resolveGatewayFields($data, $method);

            $updateData['type'] = $type;
            $updateData['driver'] = $driver;
            $updateData['key_public'] = $keyPublic;

            if (isset($data['mode'])) {
                $updateData['mode'] = $data['mode'];
            }

            if (array_key_exists('others', $data)) {
                $updateData['others'] = $this->decodeOthers($data['others']);
            }

            if (isset($data['status'])) {
                $updateData['status'] = ($data['status'] === PaymentMethodStatus::Active->value) ? PaymentMethodStatus::Active : PaymentMethodStatus::Inactive;
            }

            if (! empty($updateData)) {
                $method->update($updateData);
            }

            // Mise à jour des traductions
            if (isset($data['translations'])) {
                $this->syncTranslations($method, $data['translations']);
            }

            return $method;
        });
    }

    // ─────────────────────────────────────────────
    // ACTIVATE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_activate(PaymentMethod $method): void
    {
        DB::transaction(function () use ($method) {

            if ($method->status === PaymentMethodStatus::Active) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.activate.already_active"));
            }

            // Une méthode en ligne ne peut être activée sans driver ni clé publique
            $this->assertOnlineReady($method);

            $method->update(['status' => PaymentMethodStatus::Active]);
        });
    }

    // ─────────────────────────────────────────────
    // DEACTIVATE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_deactivate(PaymentMethod $method): void
    {
        DB::transaction(function () use ($method) {

            if ($method->status === PaymentMethodStatus::Inactive) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.deactivate.already_inactive"));
            }

            // Interdit de désactiver la dernière méthode active
            if ($this->activeCount() <= 1) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.deactivate.last_active_forbidden"));
            }

            $method->update(['status' => PaymentMethodStatus::Inactive]);
        });
    }

    // ─────────────────────────────────────────────
    // CHANGE MODE (test / live)
    // ─────────────────────────────────────────────
    public function backend_payment_methods_change_mode(PaymentMethod $method, string $mode): void
    {
        DB::transaction(function () use ($method, $mode) {

            // Le mode n'est pertinent que pour un paiement en ligne, si la méthode est hors ligne, on refuse le changement de mode
            // On vérifie si la méthode est de type en ligne (Online) en utilisant la méthode `isOnline()`. Si ce n'est pas le cas, on lance une exception avec un message d'erreur approprié.
            if (! $method->isOnline()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.change_mode.online_only"));
            }

            $method->update(['mode' => $mode]);
        });
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_payment_methods_destroy(PaymentMethod $method): void
    {
        DB::transaction(function () use ($method) {

            // Interdit de supprimer une méthode active (désactiver d'abord)
            if ($method->status === PaymentMethodStatus::Active) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.active_forbidden"));
            }

            if ($method->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.already_deleted"));
            }

            destroy_function($method);
        });
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_payment_methods_restore(PaymentMethod $method): void
    {
        DB::transaction(function () use ($method) {

            if ($method->trashed()) {
                restore_function($method);
            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.restore.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_payment_methods_force_destroy(PaymentMethod $method): void
    {
        DB::transaction(function () use ($method) {

            if ($method->trashed()) {
                if ($method->status === PaymentMethodStatus::Active) {
                    throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.active_forbidden"));
                }

                force_destroy_function($method);
            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // RESOLVE GATEWAY FIELDS (privé)
    // ─────────────────────────────────────────────
    /**
     * Détermine le type, le driver et la clé publique à enregistrer.
     *
     * - type = online  → driver et key_public conservés (validés par la requête)
     * - type = cash / manual → driver et key_public forcés à null
     *
     * @return array{0: PaymentMethodType, 1: ?string, 2: ?string}
     */
    private function resolveGatewayFields(array $data, ?PaymentMethod $method = null): array
    {
        // $type prend la valeur soumise dans $data['type'], sinon la valeur existante de la méthode, sinon 'online' par défaut
        $type = PaymentMethodType::tryFrom($data['type'] ?? $method?->type?->value ?? '') ?? PaymentMethodType::Online;

        // Si le type est en ligne, on conserve le driver et la clé publique soumis ou existants, sinon on les force à null
        if ($type->requiresGateway()) {
            // Retourne le type, le driver et la clé publique à utiliser (soumis ou existants)
            return [$type, $data['driver'] ?? $method?->driver, $data['key_public'] ?? $method?->key_public];
        }

        return [$type, null, null];
    }

    /**
     * Vérifie qu'une méthode en ligne possède bien un driver et une clé publique.
     */
    private function assertOnlineReady(PaymentMethod $method): void
    {
        // Si la méthode est de type en ligne mais qu'il manque le driver ou la clé publique, on lance une exception
        if ($method->type === PaymentMethodType::Online && (empty($method->driver) || empty($method->key_public))) {
            throw new \InvalidArgumentException(__("{$this->backendLangPath}.online_requires_gateway"));
        }
    }

    /**
     * Nombre de méthodes actives (corbeille exclue).
     */
    private function activeCount(): int
    {
        return PaymentMethod::where('status', PaymentMethodStatus::Active)->count();
    }

    // ─────────────────────────────────────────────
    // DECODE OTHERS (privé)
    // ─────────────────────────────────────────────
    /**
     * Décode le champ `others` (JSON) en tableau, ou null si vide.
     */
    private function decodeOthers(mixed $others): ?array
    {
        // Si le champ `others` est null ou vide, on retourne null
        if ($others === null || $others === '') {
            return null;
        }

        // Si le champ `others` est déjà un tableau, on le retourne tel quel
        if (is_array($others)) {
            return $others;
        }

        // $decoded contient le tableau décodé à partir du JSON, ou null si la décodification échoue
        $decoded = json_decode((string) $others, true);

        // Si la décodification échoue, on lance une exception avec un message d'erreur approprié
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException(__("{$this->backendLangPath}.others.invalid_json"));
        }

        return $decoded;
    }

    // ─────────────────────────────────────────────
    // SYNC TRANSLATIONS (privé)
    // ─────────────────────────────────────────────
    private function syncTranslations(PaymentMethod $method, array $translations): void
    {
        // Récupère les IDs des langues soumises
        $submittedLangIds = collect($translations)->pluck('lang_id')->toArray();

        // Supprime temporairement les traductions non présentes dans les données soumises
        PaymentMethodTranslation::where('payment_method_id', $method->id)
            ->whereNotIn('lang_id', $submittedLangIds)
            ->delete();

        // Suppression définitive des traductions déjà en corbeille et absentes du payload
        PaymentMethodTranslation::onlyTrashed()->where('payment_method_id', $method->id)
            ->whereNotIn('lang_id', $submittedLangIds)
            ->forceDelete();

        // Validation générique factorisée (BackendHelper) : conflit nom/slug
        // avec une autre méthode (active ou en corbeille) dans la même langue.
        assertTranslationUniqueness(
            $method,
            $translations,
            __('v1/backend/others/helpers/backend-helper-messages.entityLabels.paymentMethod'),
            $this->backendHelperLangPath,
            'name',
            'slug'
        );

        foreach ($translations as $translation) {

            $existingTranslation = PaymentMethodTranslation::withTrashed()
                ->where('payment_method_id', $method->id)
                ->where('lang_id', $translation['lang_id'])
                ->first();

            if ($existingTranslation) {

                // Une traduction en corbeille ne doit pas être modifiée silencieusement
                if ($existingTranslation->trashed()) {
                        throw new \InvalidArgumentException(__("{$this->backendLangPath}.trashedTranslationConflict", ['lang_id' => $translation['lang_id'],])
                    );
                }

                $existingTranslation->update([
                    'name' => $translation['name'],
                    'description' => $translation['description'] ?? null,
                ]);

            } else {

                PaymentMethodTranslation::create([
                    'payment_method_id' => $method->id,
                    'lang_id' => $translation['lang_id'],
                    'name' => $translation['name'],
                    'description' => $translation['description'] ?? null,
                ]);
            }
        }
    }
}