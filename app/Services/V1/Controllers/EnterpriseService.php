<?php

namespace App\Services\V1\Controllers;

use App\Models\Enterprise;
use App\Models\EnterpriseTranslation;
use Illuminate\Support\Facades\DB;

use function __;

class EnterpriseService
{
    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/enterprises/messages/enterprises-messages-service.enterprises';

    // Chemin des messages génériques du backend helper (factorisés pour toutes les entités traduisibles)
    protected string $backendHelperLangPath = 'v1/backend/others/helpers/backend-helper-messages';

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_enterprises_store(array $data): Enterprise
    {
        return DB::transaction(function () use ($data) {

            $enterprise = Enterprise::create([
                'division_id' => $data['division_id'],
                'code' => $data['code'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'website' => $data['website'] ?? null,
                'status' => $data['status'],
            ]);

            $this->syncTranslations($enterprise, $data['translations']);

            return $enterprise;
        });
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_enterprises_update(Enterprise $enterprise, array $data): Enterprise
    {
        return DB::transaction(function () use ($enterprise, $data) {

            $updateData = [];

            if (isset($data['division_id'])) {
                $updateData['division_id'] = $data['division_id'];
            }

            if (isset($data['code'])) {
                $updateData['code'] = $data['code'];
            }

            if (isset($data['email'])) {
                $updateData['email'] = $data['email'];
            }

            if (isset($data['phone'])) {
                $updateData['phone'] = $data['phone'];
            }

            if (array_key_exists('website', $data)) {
                $updateData['website'] = $data['website'];
            }

            if (isset($data['status'])) {
                $updateData['status'] = $data['status'];
            }

            if (! empty($updateData)) {
                $enterprise->update($updateData);
            }

            if (isset($data['translations'])) {
                $this->syncTranslations($enterprise, $data['translations']);
            }

            return $enterprise;
        });
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_enterprises_destroy(Enterprise $enterprise): void
    {
        DB::transaction(function () use ($enterprise) {

            if ($enterprise->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.already_deleted"));
            }

            destroy_function($enterprise);
        });
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_enterprises_restore(Enterprise $enterprise): void
    {
        DB::transaction(function () use ($enterprise) {

            if ($enterprise->trashed()) {
                restore_function($enterprise);
            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.restore.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_enterprises_force_destroy(Enterprise $enterprise): void
    {
        DB::transaction(function () use ($enterprise) {

            if ($enterprise->trashed()) {
                force_destroy_function($enterprise);
            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // SYNC TRANSLATIONS (privé)
    // ─────────────────────────────────────────────
    private function syncTranslations(Enterprise $enterprise, array $translations): void
    {
        $submittedLangIds = collect($translations)->pluck('lang_id')->toArray();

        // Supprime les traductions non présentes dans les données soumises
        EnterpriseTranslation::where('enterprise_id', $enterprise->id)
            ->whereNotIn('lang_id', $submittedLangIds)
            ->delete();

        // Suppression définitive des traductions déjà en corbeille et absentes du payload
        EnterpriseTranslation::onlyTrashed()->where('enterprise_id', $enterprise->id)
            ->whereNotIn('lang_id', $submittedLangIds)
            ->forceDelete();

        // Validation générique factorisée (BackendHelper) : conflit de SLUG avec une autre
        // entreprise (active ou en corbeille) dans la même langue. Le nom n'est pas unique.
        assertSlugUniqueness(
            $enterprise,
            $translations,
            __('v1/backend/others/helpers/backend-helper-messages.entityLabels.enterprise'),
            $this->backendHelperLangPath,
            'name',
            'slug'
        );

        foreach ($translations as $translation) {

            $existingTranslation = EnterpriseTranslation::withTrashed()
                ->where('enterprise_id', $enterprise->id)
                ->where('lang_id', $translation['lang_id'])
                ->first();

            if ($existingTranslation) {

                if ($existingTranslation->trashed()) {
                    throw new \InvalidArgumentException(
                        __("{$this->backendLangPath}.trashedTranslationConflict", [
                            'lang_id' => $translation['lang_id'],
                        ])
                    );
                }

                $existingTranslation->update([
                    'name' => $translation['name'],
                    'description' => $translation['description'],
                ]);

            } else {

                EnterpriseTranslation::create([
                    'enterprise_id' => $enterprise->id,
                    'lang_id' => $translation['lang_id'],
                    'name' => $translation['name'],
                    'description' => $translation['description'],
                ]);
            }
        }
    }
}