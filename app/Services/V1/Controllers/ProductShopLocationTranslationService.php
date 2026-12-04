<?php

namespace App\Services\V1\Controllers;

use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationTranslation;
use Illuminate\Support\Facades\DB;

use function __;

class ProductShopLocationTranslationService
{
    protected string $backendLangPath = 'v1/backend/views/pages/products/shop-locations/messages/shop-locations-messages-service.shopLocations.translations';

    protected string $backendHelperLangPath = 'v1/backend/others/helpers/backend-helper-messages';

    // ─────────────────────────────────────────────
    // DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_translations_destroy(ProductShopLocationTranslation $productShopLocationTranslation): void
    {
        DB::transaction(function () use ($productShopLocationTranslation) {

            $location = ProductShopLocation::withTrashed()
                ->lockForUpdate()
                ->find($productShopLocationTranslation->location_id);

            if (! $location) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.location_not_found"));
            }

            $productShopLocationTranslation = ProductShopLocationTranslation::withTrashed()
                ->lockForUpdate()
                ->find($productShopLocationTranslation->id);

            if (! $productShopLocationTranslation) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.translation_not_found"));
            }

            if ($productShopLocationTranslation->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.already_deleted"));
            }

            if ($location->translations()->count() <= 1) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.last_translation_forbidden"));
            }

            destroy_function($productShopLocationTranslation);
        });
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_translations_restore(ProductShopLocationTranslation $productShopLocationTranslation): void
    {
        DB::transaction(function () use ($productShopLocationTranslation) {

            if ($productShopLocationTranslation->trashed()) {

                assertTranslationRestore(
                    $productShopLocationTranslation,
                    __('v1/backend/others/helpers/backend-helper-messages.entityLabels.shopLocation'),
                    $this->backendHelperLangPath,
                    'name',
                    'slug'
                );

                restore_function($productShopLocationTranslation);

            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.restore.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_translations_force_destroy(ProductShopLocationTranslation $productShopLocationTranslation): void
    {
        DB::transaction(function () use ($productShopLocationTranslation) {

            $location = ProductShopLocation::withTrashed()
                ->lockForUpdate()
                ->find($productShopLocationTranslation->location_id);

            if (! $location) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.location_not_found"));
            }

            $productShopLocationTranslation = ProductShopLocationTranslation::withTrashed()
                ->lockForUpdate()
                ->find($productShopLocationTranslation->id);

            if (! $productShopLocationTranslation) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.translation_not_found"));
            }

            if (! $productShopLocationTranslation->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.not_trashed_forbidden"));
            }

            if ($location->translations()->withTrashed()->count() <= 1) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.last_translation_forbidden"));
            }

            force_destroy_function($productShopLocationTranslation);
        });
    }
}