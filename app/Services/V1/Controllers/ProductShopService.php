<?php

namespace App\Services\V1\Controllers;

use App\Enums\Products\Shops\ProductShopStatus;
use App\Enums\Products\Shops\ProductShopStockTrackingMode;
use App\Models\ProductShop;
use App\Models\ProductShopLocationStock;
use App\Models\ProductShopStock;
use App\Models\ProductShopTranslation;
use Illuminate\Support\Facades\DB;

use function __;

class ProductShopService
{
    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/shops/messages/shops-messages-service.shops';

    // Chemin des messages génériques du backend helper (factorisés pour toutes les entités traduisibles)
    protected string $backendHelperLangPath = 'v1/backend/others/helpers/backend-helper-messages';

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_shops_store(array $data): ProductShop
    {
        return DB::transaction(function () use ($data) {

            $status = ProductShopStatus::tryFrom($data['status'] ?? '') ?? ProductShopStatus::Inactive;
            $stockTrackingMode = ProductShopStockTrackingMode::tryFrom($data['stock_tracking_mode'] ?? '') ?? ProductShopStockTrackingMode::Shop;
            $isDefault = (bool) ($data['is_default'] ?? false);

            if ($isDefault) {
                $this->assertCanBeDefault($status);

                // Bascule de l'ancienne boutique par défaut
                ProductShop::where('is_default', true)->update(['is_default' => false]);
            }

            $shop = ProductShop::create([
                'sort_order' => $data['sort_order'],
                'code' => $data['code'],
                'stock_tracking_mode' => $stockTrackingMode,
                'division_id' => $data['division_id'] ?? null,
                'city' => $data['city'] ?? null,
                'address' => $data['address'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => $status,
                'is_default' => $isDefault,
            ]);

            $this->syncTranslations($shop, $data['translations']);

            return $shop;
        });
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_product_shops_update(ProductShop $shop, array $data): ProductShop
    {
        return DB::transaction(function () use ($shop, $data) {

            $updateData = [];

            // Le code n'est jamais mis à jour (immuable après création)
            foreach (['sort_order', 'stock_tracking_mode', 'division_id', 'city', 'address', 'latitude', 'longitude', 'phone', 'email', 'notes'] as $field) {
                if (array_key_exists($field, $data)) {
                    $updateData[$field] = $data[$field];
                }
            }

            $newStatus = ProductShopStatus::tryFrom($data['status'] ?? '') ?? $shop->status;

            $updateData['status'] = $newStatus;

            // Empêche un changement de mode de suivi du stock incompatible avec les soldes existants.
            if (array_key_exists('stock_tracking_mode', $data)) {

                $newMode = ProductShopStockTrackingMode::tryFrom($data['stock_tracking_mode']) ?? $shop->stock_tracking_mode;

                if ($newMode !== $shop->stock_tracking_mode) {
                    $this->assertStockModeSwitchIsSafe($shop, $newMode);
                }
            }

            // Si la boutique est par défaut, elle ne peut pas être désactivée ni perdre son statut de boutique par défaut.
            if ($shop->is_default) {

                // Si la boutique est par défaut, elle ne peut pas être désactivée.
                if (array_key_exists('is_default', $data) && ! $data['is_default']) {
                    throw new \InvalidArgumentException(__("{$this->backendLangPath}.update.default_release_forbidden"));
                }

                if ($newStatus !== ProductShopStatus::Active) {
                    throw new \InvalidArgumentException(__("{$this->backendLangPath}.update.default_deactivate_forbidden"));
                }
            }

            // Si la boutique n'est pas par défaut, elle peut devenir par défaut si le statut est correct.
            if (array_key_exists('is_default', $data)) {

                // Si la boutique n'est pas par défaut, elle peut devenir par défaut si le statut est correct.
                $isDefault = (bool) $data['is_default'];

                if ($isDefault && ! $shop->is_default) {
                    // Une boutique ne peut devenir par défaut que si elle est active.
                    $this->assertCanBeDefault($newStatus);

                    // Bascule de l'ancienne boutique par défaut
                    ProductShop::where('is_default', true)->whereKeyNot($shop->id)->update(['is_default' => false]);
                }

                $updateData['is_default'] = $isDefault;
            }

            $shop->update($updateData);

            if (isset($data['translations'])) {
                $this->syncTranslations($shop, $data['translations']);
            }

            return $shop;
        });
    }

    // ─────────────────────────────────────────────
    // CHANGE STATUS
    // ─────────────────────────────────────────────
    public function backend_product_shops_change_status(ProductShop $shop, ProductShopStatus $newStatus): void
    {
        DB::transaction(function () use ($shop, $newStatus) {

            // Une boutique par défaut ne peut pas être désactivée
            if ($shop->is_default && $newStatus !== ProductShopStatus::Active) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.change_status.default_deactivate_forbidden"));
            }

            $shop->update(['status' => $newStatus]);
        });
    }

    // ─────────────────────────────────────────────
    // SET DEFAULT
    // ─────────────────────────────────────────────
    public function backend_product_shops_set_default(ProductShop $shop): void
    {
        DB::transaction(function () use ($shop) {

            $this->assertCanBeDefault($shop->status);

            // Bascule de l'ancienne boutique par défaut
            ProductShop::where('is_default', true)->whereKeyNot($shop->id)->update(['is_default' => false]);

            $shop->update(['is_default' => true]);
        });
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_product_shops_destroy(ProductShop $shop): void
    {
        DB::transaction(function () use ($shop) {

            // Une boutique active ne peut pas être supprimée
            if ($shop->status === ProductShopStatus::Active) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.active_forbidden"));
            }

            if ($shop->trashed()) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.destroy.already_deleted"));
            }

            // destroy_function bloque aussi si des relations dépendantes existent
            // (aucune pour l'instant — voir $dependentRelations du modèle).
            destroy_function($shop);
        });
    }

    // ─────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────
    public function backend_product_shops_restore(ProductShop $shop): void
    {
        DB::transaction(function () use ($shop) {
            if ($shop->trashed()) {
                // restore_function restaure la boutique ET ses traductions
                restore_function($shop);
            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.restore.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // FORCE DESTROY
    // ─────────────────────────────────────────────
    public function backend_product_shops_force_destroy(ProductShop $shop): void
    {
        DB::transaction(function () use ($shop) {
            if ($shop->trashed()) {

                if ($shop->status === ProductShopStatus::Active) {
                    throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.active_forbidden"));
                }

                force_destroy_function($shop);
            } else {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.force_destroy.not_trashed_forbidden"));
            }
        });
    }

    // ─────────────────────────────────────────────
    // ASSERT STOCK MODE SWITCH IS SAFE (privé)
    // ─────────────────────────────────────────────
    private function assertStockModeSwitchIsSafe(ProductShop $shop, ProductShopStockTrackingMode $newMode): void
    {
        // Passage en mode « location » : aucun stock global ne doit exister.
        if ($newMode === ProductShopStockTrackingMode::Location) {

            $hasGlobalStock = ProductShopStock::where('shop_id', $shop->id)->exists();

            if ($hasGlobalStock) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.update.stock_mode_switch_has_global_stock"));
            }
        }

        // Passage en mode « shop » : aucun stock par emplacement ne doit exister.
        if ($newMode === ProductShopStockTrackingMode::Shop) {

            $locationIds = $shop->locations()->pluck('id');

            $hasLocationStock = ProductShopLocationStock::whereIn('location_id', $locationIds)->exists();
            if ($hasLocationStock) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.update.stock_mode_switch_has_location_stock"));
            }
        }
    }

    // ─────────────────────────────────────────────
    // ASSERT CAN BE DEFAULT (privé)
    // ─────────────────────────────────────────────
    private function assertCanBeDefault(ProductShopStatus $status): void
    {
        // Si la boutique n'est pas active, elle ne peut pas être définie comme par défaut.
        if ($status !== ProductShopStatus::Active) {
            throw new \InvalidArgumentException(__("{$this->backendLangPath}.default.active_required"));
        }
    }

    // ─────────────────────────────────────────────
    // SYNC TRANSLATIONS (privé)
    // ─────────────────────────────────────────────
    private function syncTranslations(ProductShop $shop, array $translations): void
    {
        // Récupère les IDs des langues soumises
        $submittedLangIds = collect($translations)->pluck('lang_id')->toArray();

        // Supprime temporairement les traductions qui ne sont pas présentes dans les données soumises
        ProductShopTranslation::where('shop_id', $shop->id)
            ->whereNotIn('lang_id', $submittedLangIds)
            ->delete();
        // Suppression définitive des traductions supprimées (soft delete) qui sont en corbeille, supprimées précédemment
        ProductShopTranslation::onlyTrashed()->where('shop_id', $shop->id)
            ->whereNotIn('lang_id', $submittedLangIds)
            ->forceDelete();

        // Validation générique factorisée (BackendHelper) :
        //  - conflit nom/slug avec une autre boutique (active ou en corbeille) dans la même langue ;
        //  - conflit avec la propre traduction de la boutique, placée en corbeille.
        assertTranslationUniqueness(
            $shop,
            $translations,
            __('v1/backend/others/helpers/backend-helper-messages.entityLabels.shop'),
            $this->backendHelperLangPath,
            'name',
            'slug'
        );

        foreach ($translations as $translation) {

            $existingTranslation = ProductShopTranslation::withTrashed()->where('shop_id', $shop->id)->where('lang_id', $translation['lang_id'])->first();

            // Si une traduction existe déjà pour cette langue, on la met à jour. Sinon, on la crée.
            if ($existingTranslation) {

                // Une traduction en corbeille ne doit pas être modifiée silencieusement
                if ($existingTranslation->trashed()) {
                    throw new \InvalidArgumentException(__("{$this->backendLangPath}.trashedTranslationConflict", ['lang_id' => $translation['lang_id'],]));
                }

                $existingTranslation->update([
                    'name' => $translation['name'],
                    'description' => $translation['description'],
                ]);

            } else {

                ProductShopTranslation::create([
                    'shop_id' => $shop->id,
                    'lang_id' => $translation['lang_id'],
                    'name' => $translation['name'],
                    'description' => $translation['description'],
                ]);
            }
        }
    }
}
