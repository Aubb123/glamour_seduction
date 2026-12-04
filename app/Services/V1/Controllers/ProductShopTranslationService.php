<?php

namespace App\Services\V1\Controllers;

use App\Models\ProductShop;
use App\Models\ProductShopTranslation;
use Illuminate\Support\Facades\DB;

use function __;

class ProductShopTranslationService
{
    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/shops/messages/shops-messages-service.shops.translations';

    // Chemin des messages génériques du backend helper (factorisés pour toutes les entités traduisibles)
    protected string $backendHelperLangPath = 'v1/backend/others/helpers/backend-helper-messages';

    // ─────────────────────────────────────────────
    // DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shop_translations_destroy(ProductShopTranslation $productShopTranslation): void
    {
        // Utilisation d'une transaction pour garantir l'intégrité des données
        DB::transaction(function () use ($productShopTranslation) {

            // 1. Verrou sur la boutique (même soft-deleted)
            $shop = ProductShop::withTrashed()
                ->lockForUpdate()
                ->find($productShopTranslation->shop_id);

            if (! $shop) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.shop_not_found"));
            }

            // 2. Relecture verrouillée de la traduction
            $productShopTranslation = ProductShopTranslation::withTrashed()
                ->lockForUpdate()
                ->find($productShopTranslation->id);

            if (! $productShopTranslation) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.translation_not_found"));
            }

            // 3. Déjà en corbeille
            if ($productShopTranslation->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.already_deleted"));
            }

            // 4. Dernière traduction active
            if ($shop->translations()->count() <= 1) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.last_translation_forbidden"));
            }

            // 5. Suppression
            destroy_function($productShopTranslation); // ← suppression de la traduction et de ses dépendances associées
        });
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_translations_restore(ProductShopTranslation $productShopTranslation): void
    {
        // Utilisation d'une transaction pour garantir l'intégrité des données
        DB::transaction(function () use ($productShopTranslation) {

            // Restauration simple (restore)
            if ($productShopTranslation->trashed()) {

                // Validation générique factorisée (BackendHelper) : refuse de restaurer
                // une traduction dont le nom/slug entre en conflit avec une autre traduction
                // (active ou en corbeille) dans la même langue.
                assertTranslationRestore(
                    $productShopTranslation,
                    __('v1/backend/others/helpers/backend-helper-messages.entityLabels.shop'),
                    $this->backendHelperLangPath,
                    'name',
                    'slug'
                );

                restore_function($productShopTranslation); // ← restauration de la traduction de la boutique sélectionnée

            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.restore.not_trashed_forbidden"));
            }

        });
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shop_translations_force_destroy(ProductShopTranslation $productShopTranslation): void
    {
        // Utilisation d'une transaction pour garantir l'intégrité des données
        DB::transaction(function () use ($productShopTranslation) {

            // 1. Verrou sur la boutique (même soft-deleted), toujours en premier
            //    pour garder le même ordre de verrouillage que destroy() et syncTranslations()
            $shop = ProductShop::withTrashed()
                ->lockForUpdate()
                ->find($productShopTranslation->shop_id);

            if (! $shop) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.shop_not_found"));
            }

            // 2. Relecture verrouillée de la traduction (le binding peut être périmé)
            $productShopTranslation = ProductShopTranslation::withTrashed()
                ->lockForUpdate()
                ->find($productShopTranslation->id);

            if (! $productShopTranslation) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.translation_not_found"));
            }

            // 3. Seule une traduction en corbeille peut être supprimée définitivement
            if (! $productShopTranslation->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.not_trashed_forbidden"));
            }

            // 4. Interdit de supprimer la dernière traduction de la boutique (corbeille incluse)
            if ($shop->translations()->withTrashed()->count() <= 1) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.last_translation_forbidden"));
            }

            // 5. Suppression définitive de la traduction et de ses dépendances
            force_destroy_function($productShopTranslation); // ← suppression définitive de la traduction de la boutique sélectionnée
        });
    }
}
