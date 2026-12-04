<?php

namespace App\Services\V1\Controllers;

use App\Enums\Products\ShopLocations\ProductShopLocationStatus;
use App\Enums\Products\ShopLocations\ProductShopLocationType;
use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationTranslation;
use Illuminate\Support\Facades\DB;

use function __;

class ProductShopLocationService
{
    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/shop-locations/messages/shop-locations-messages-service.shopLocations';

    // Chemin des messages génériques du backend helper (factorisés pour toutes les entités traduisibles)
    protected string $backendHelperLangPath = 'v1/backend/others/helpers/backend-helper-messages';

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_store(array $data): ProductShopLocation
    {
        return DB::transaction(function () use ($data) {

            // $type prend la valeur de $data['type'] si elle est définie et correspond à une valeur valide de l'énumération ProductShopLocationType, sinon il prend la valeur par défaut ProductShopLocationType::Shelf
            $type = ProductShopLocationType::tryFrom($data['type'] ?? '') ?? ProductShopLocationType::Shelf;

            // $status prend la valeur de $data['status'] si elle est définie et correspond à une valeur valide de l'énumération ProductShopLocationStatus, sinon il prend la valeur par défaut ProductShopLocationStatus::Inactive
            $status = ProductShopLocationStatus::tryFrom($data['status'] ?? '') ?? ProductShopLocationStatus::Inactive;

            $location = ProductShopLocation::create([
                'shop_id' => $data['shop_id'],
                'parent_id' => $data['parent_id'] ?? null,
                'type' => $type,
                'code' => $data['code'],
                'sort_order' => $data['sort_order'],
                'notes' => $data['notes'] ?? null,
                'status' => $status,
            ]);

            $this->syncTranslations($location, $data['translations']);

            return $location;
        });
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_update(ProductShopLocation $location, array $data): ProductShopLocation
    {
        return DB::transaction(function () use ($location, $data) {

            $type = ProductShopLocationType::tryFrom($data['type'] ?? '') ?? $location->type;
            $status = ProductShopLocationStatus::tryFrom($data['status'] ?? '') ?? $location->status;

            // Le code et la boutique ne sont jamais mis à jour (immuables après création)
            $location->update([
                'parent_id' => $data['parent_id'] ?? null,
                'type' => $type,
                'sort_order' => $data['sort_order'] ?? $location->sort_order,
                'notes' => $data['notes'] ?? null,
                'status' => $status,
            ]);

            if (array_key_exists('translations', $data)) {
                $this->syncTranslations($location, $data['translations']);
            }

            return $location;
        });
    }

    // ─────────────────────────────────────────────
    // ACTIVATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_activate(ProductShopLocation $location): void
    {
        DB::transaction(function () use ($location) {

            if ($location->status === ProductShopLocationStatus::Active) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.activate.already_active"));
            }

            $location->update(['status' => ProductShopLocationStatus::Active]);
        });
    }

    // ─────────────────────────────────────────────
    // DEACTIVATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_deactivate(ProductShopLocation $location): void
    {
        DB::transaction(function () use ($location) {

            if ($location->status === ProductShopLocationStatus::Inactive) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.deactivate.already_inactive"));
            }

            $location->update(['status' => ProductShopLocationStatus::Inactive]);
        });
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_destroy(ProductShopLocation $location): void
    {
        DB::transaction(function () use ($location) {

            if ($location->status === ProductShopLocationStatus::Active) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.active_forbidden"));
            }

            if ($location->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.already_deleted"));
            }

            destroy_function($location);
        });
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_restore(ProductShopLocation $location): void
    {
        DB::transaction(function () use ($location) {

            if (! $location->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.restore.not_trashed_forbidden"));
            }

            // Vérifie que le parent n'est pas supprimé avant de restaurer l'emplacement
            if ($location->parent_id !== null) {
                $parent = ProductShopLocation::withTrashed()->find($location->parent_id);

                if ($parent && $parent->trashed()) {
                    throw new \InvalidArgumentException(__("{$this->backendLangPath}.restore.parent_trashed"));
                }
            }

            restore_function($location);
        });
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shop_locations_force_destroy(ProductShopLocation $location): void
    {
        DB::transaction(function () use ($location) {

            if (! $location->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.not_trashed_forbidden"));
            }

            if ($location->status === ProductShopLocationStatus::Active) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.active_forbidden"));
            }

            force_destroy_function($location);
        });
    }

    // ─────────────────────────────────────────────
    // SYNC TRANSLATIONS (privé)
    // ─────────────────────────────────────────────
    private function syncTranslations(ProductShopLocation $location, array $translations): void
    {
        $submittedLangIds = collect($translations)->pluck('lang_id')->toArray();

        ProductShopLocationTranslation::where('location_id', $location->id)
            ->whereNotIn('lang_id', $submittedLangIds)
            ->delete();

        ProductShopLocationTranslation::onlyTrashed()->where('location_id', $location->id)
            ->whereNotIn('lang_id', $submittedLangIds)
            ->forceDelete();

        // Validation générique factorisée (BackendHelper) :
        //  - conflit nom/slug avec une autre entité (active ou en corbeille) dans la même langue ;
        //  - conflit avec la propre traduction de l'entité, placée en corbeille.
        assertTranslationUniqueness(
            $location,
            $translations,
            __('v1/backend/others/helpers/backend-helper-messages.entityLabels.shopLocation'),
            $this->backendHelperLangPath,
            'name',
            'slug'
        );

        foreach ($translations as $translation) {

            $existingTranslation = ProductShopLocationTranslation::withTrashed()
                ->where('location_id', $location->id)
                ->where('lang_id', $translation['lang_id'])
                ->first();

            if ($existingTranslation) {

                if ($existingTranslation->trashed()) {
                    throw new \InvalidArgumentException(__("{$this->backendLangPath}.trashedTranslationConflict", ['lang_id' => $translation['lang_id']]));
                }

                $existingTranslation->update([
                    'name' => $translation['name'],
                    'description' => $translation['description'],
                ]);

            } else {

                ProductShopLocationTranslation::create([
                    'location_id' => $location->id,
                    'lang_id' => $translation['lang_id'],
                    'name' => $translation['name'],
                    'description' => $translation['description'],
                ]);
            }
        }
    }
}