<?php

namespace App\Services\V1\Controllers;

use App\Models\PaymentMethod;
use App\Models\PaymentMethodTranslation;
use Illuminate\Support\Facades\DB;

use function __;

class PaymentMethodTranslationService
{
    // Chemin de base pour les messages
    protected string $backendLangPath = 'v1/backend/views/pages/payments/methods/messages/payment-methods-messages-service.translations';

    // Chemin des messages génériques du backend helper (factorisés pour toutes les entités traduisibles)
    protected string $backendHelperLangPath = 'v1/backend/others/helpers/backend-helper-messages';

    // ─────────────────────────────────────────────
    // DESTROY
    // ─────────────────────────────────────────────
    public function backend_payment_method_translations_destroy(PaymentMethodTranslation $translation): void
    {
        DB::transaction(function () use ($translation) {

            // 1. Verrou sur la méthode (même soft-deleted)
            $method = PaymentMethod::withTrashed()
                ->lockForUpdate()
                ->find($translation->payment_method_id);

            if (! $method) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.method_not_found"));
            }

            // 2. Relecture verrouillée de la traduction
            $translation = PaymentMethodTranslation::withTrashed()
                ->lockForUpdate()
                ->find($translation->id);

            if (! $translation) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.translation_not_found"));
            }

            // 3. Déjà en corbeille
            if ($translation->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.already_deleted"));
            }

            // 4. Dernière traduction active
            if ($method->translations()->count() <= 1) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.last_translation_forbidden"));
            }

            // 5. Suppression
            destroy_function($translation);
        });
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_payment_method_translations_restore(PaymentMethodTranslation $translation): void
    {
        DB::transaction(function () use ($translation) {

            if ($translation->trashed()) {

                // Refuse de restaurer une traduction dont le nom/slug entre en conflit
                // avec une autre traduction (active ou en corbeille) dans la même langue.
                assertTranslationRestore(
                    $translation,
                    __('v1/backend/others/helpers/backend-helper-messages.entityLabels.paymentMethod'),
                    $this->backendHelperLangPath,
                    'name',
                    'slug'
                );

                restore_function($translation);

            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.restore.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_payment_method_translations_force_destroy(PaymentMethodTranslation $translation): void
    {
        DB::transaction(function () use ($translation) {

            // 1. Verrou sur la méthode (même soft-deleted), toujours en premier
            $method = PaymentMethod::withTrashed()
                ->lockForUpdate()
                ->find($translation->payment_method_id);

            if (! $method) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.method_not_found"));
            }

            // 2. Relecture verrouillée de la traduction
            $translation = PaymentMethodTranslation::withTrashed()
                ->lockForUpdate()
                ->find($translation->id);

            if (! $translation) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.translation_not_found"));
            }

            // 3. Seule une traduction en corbeille peut être supprimée définitivement
            if (! $translation->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.not_trashed_forbidden"));
            }

            // 4. Interdit de supprimer la dernière traduction (corbeille incluse)
            if ($method->translations()->withTrashed()->count() <= 1) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.last_translation_forbidden"));
            }

            // 5. Suppression définitive
            force_destroy_function($translation);
        });
    }
}