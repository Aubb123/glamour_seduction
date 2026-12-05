<?php

namespace App\Services\V1\Controllers;

use App\Enums\Products\Suppliers\ProductSupplierDocumentType;
use App\Models\CloudFile;
use App\Models\ProductSupplier;
use App\Models\ProductSupplierDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

use function __;

class ProductSupplierDocumentService
{
    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/suppliers/documents/messages/supplier-documents-messages-service.supplier-documents';

    public function __construct(protected CloudFileService $cloudFileService) {}

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_store(ProductSupplier $supplier, array $data): ProductSupplierDocument
    {
        return DB::transaction(function () use ($supplier, $data) {

            // user_id assigné explicitement (hors fillable), jamais issu du formulaire
            $document = new ProductSupplierDocument([
                'supplier_id' => $supplier->id,
                'type' => ProductSupplierDocumentType::tryFrom($data['type'] ?? '') ?? ProductSupplierDocumentType::Other,
                'number' => $data['number'] ?? null,
                'issued_at' => $data['issued_at'] ?? null,
                'expires_at' => $data['expires_at'] ?? null,
                'notes' => $data['notes'] ?? null,
                'is_verified' => false,
            ]);
            $document->user_id = auth()->id();
            $document->save();

            // Fichiers du document (PDF, JPG, PNG, WEBP) — pattern images produit
            $this->attachFiles($document, $data['files'] ?? [], $data['cloud_platform_uuid']);

            return $document;
        });
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_update(ProductSupplierDocument $document, array $data): ProductSupplierDocument
    {
        return DB::transaction(function () use ($document, $data) {

            // user_id (créateur) et la vérification ne sont jamais modifiables ici
            unset($data['user_id'], $data['verified_by'], $data['verified_at']);

            $updateData = [];

            if (array_key_exists('type', $data)) {
                $updateData['type'] = ProductSupplierDocumentType::tryFrom($data['type']) ?? $document->type;
            }

            foreach (['number', 'issued_at', 'expires_at', 'notes'] as $field) {
                if (array_key_exists($field, $data)) {
                    $updateData[$field] = $data[$field];
                }
            }

            // NB : user_id, verified_by et verified_at ne sont JAMAIS modifiés ici.

            $document->update($updateData);

            // Fichiers additionnels (additif, comme les images d'un produit)
            if (! empty($data['files'])) {

                if (empty($data['cloud_platform_uuid'])) {
                    throw new \InvalidArgumentException(__("{$this->backendLangPath}.update.cloud_platform_uuid_required"));
                }

                $this->attachFiles($document, $data['files'], $data['cloud_platform_uuid']);
                $this->renumberPages($document);
            }

            return $document;
        });
    }

    // ─────────────────────────────────────────────
    // VERIFY (vérification par l'équipe interne)
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_verify(ProductSupplierDocument $document): void
    {
        DB::transaction(function () use ($document) {

            if ($document->is_verified) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.verify.already_verified"));
            }

            $document->update([
                'is_verified' => true,
                'verified_by' => auth()->id(),
                'verified_at' => getDateTime(),
            ]);
        });
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_destroy(ProductSupplierDocument $document): void
    {
        DB::transaction(function () use ($document) {

            if ($document->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.already_deleted"));
            }

            // destroy_function soft-delete aussi les cloud_files liés (fichiers conservés).
            destroy_function($document);
        });
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_restore(ProductSupplierDocument $document): void
    {
        DB::transaction(function () use ($document) {
            if ($document->trashed()) {
                restore_function($document);
            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.restore.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_force_destroy(ProductSupplierDocument $document): void
    {
        DB::transaction(function () use ($document) {
            if ($document->trashed()) {
                // force_destroy_function supprime physiquement les cloud_files liés
                // puis force-delete le document.
                force_destroy_function($document);
            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // DESTROY FILE (retrait d'un fichier individuel)
    // ─────────────────────────────────────────────
    public function backend_supplier_documents_destroy_file(ProductSupplierDocument $document, CloudFile $cloudFile): void
    {
        DB::transaction(function () use ($document, $cloudFile) {

            // Vérifie que le fichier appartient bien à CE document
            if ($cloudFile->fileable_type !== $document->getMorphClass() || $cloudFile->fileable_id !== $document->id) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy_file.not_found"));
            }

            destroy_function($cloudFile);

            // Rétablit la numérotation 1..N après retrait
            $this->renumberPages($document);
        });
    }

    // ─────────────────────────────────────────────
    // ATTACH FILES (privé)
    // ─────────────────────────────────────────────
    /**
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    private function attachFiles(ProductSupplierDocument $document, array $uploadedFiles, string $cloudPlatformUuid): void
    {
        $this->cloudFileService->uploadEntityFiles(
            $uploadedFiles,
            $cloudPlatformUuid,
            $document,
            $document->getTable(),
            $this->backendLangPath,
        );
    }

    // ─────────────────────────────────────────────
    // RENUMBER PAGES (privé)
    // ─────────────────────────────────────────────
    private function renumberPages(ProductSupplierDocument $document): void
    {
        $files = $document->cloudFiles()
            ->orderBy('metadata->page', 'asc')
            ->get();

        foreach ($files as $index => $file) {
            $file->update([
                'metadata' => array_merge($file->metadata ?? [], ['page' => $index + 1]),
            ]);
        }
    }
}
