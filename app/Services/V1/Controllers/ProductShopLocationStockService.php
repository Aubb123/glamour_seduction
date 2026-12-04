<?php

namespace App\Services\V1\Controllers;

use App\Enums\Products\Shops\ProductShopStockTrackingMode;
use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationStock;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

use function __;

class ProductShopLocationStockService
{
    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/shop-location-stocks/messages/shop-location-stocks-messages-service.shopLocationStocks';

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_store(array $data): ProductShopLocationStock
    {
        return DB::transaction(function () use ($data) {

            $location = ProductShopLocation::with('shop')->findOrFail($data['shop_location_id']);

            // Le stock par emplacement n'est permis que pour une boutique en mode « location ».
            $this->assertLocationTracked($location);

            // Si une boutique est fournie, on vérifie qu'elle correspond bien à l'emplacement.
            if (isset($data['shop_id'])) {
                $this->assertShopMatchesLocation($location, (int) $data['shop_id']);
            }

            // Un solde unique par couple (emplacement, variante) : on refuse un doublon.
            $variant = ProductVariant::findOrFail($data['product_variant_id']);

            // Un solde unique par couple (emplacement, variante) : on refuse un doublon.
            $exists = ProductShopLocationStock::where('shop_location_id', $location->id)
                ->where('product_variant_id', $variant->id)
                ->exists();

            if ($exists) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.store.already_exists"));
            }

            // Quantité refusée si négative (règle métier : pas de stock négatif à cette étape).
            $quantity = (int) ($data['quantity'] ?? 0);

            if ($quantity < 0) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.store.negative_quantity"));
            }

            return ProductShopLocationStock::create([
                'shop_location_id' => $location->id,
                'product_variant_id' => $variant->id,
                'quantity' => $quantity,
            ]);
        });
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_update(ProductShopLocationStock $productShopLocationStock, array $data): ProductShopLocationStock
    {
        return DB::transaction(function () use ($productShopLocationStock, $data) {

            $location = $productShopLocationStock->location;

            // Le stock par emplacement ne peut être modifié que pour une boutique en mode « location ».
            $this->assertLocationTracked($location);

            // Quantité refusée si négative.
            $quantity = (int) ($data['quantity'] ?? $productShopLocationStock->quantity);

            if ($quantity < 0) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.update.negative_quantity"));
            }

            $productShopLocationStock->update([
                'quantity' => $quantity,
            ]);

            return $productShopLocationStock;
        });
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_product_shop_location_stocks_destroy(ProductShopLocationStock $productShopLocationStock): void
    {
        DB::transaction(function () use ($productShopLocationStock) {

            // Le stock par emplacement ne peut être supprimé que pour une boutique en mode « location ».
            $this->assertLocationTracked($productShopLocationStock->location);

            // Suppression via le helper du projet (soft delete + gestion des relations dépendantes).
            destroy_function($productShopLocationStock);
        });
    }

    // ─────────────────────────────────────────────
    // ASSERT LOCATION TRACKED (privé)
    // ─────────────────────────────────────────────
    private function assertLocationTracked(ProductShopLocation $location): void
    {
        // Vérifie que la boutique parente est bien configurée pour un suivi par emplacement.
        if ($location->shop?->stock_tracking_mode !== ProductShopStockTrackingMode::Location) {
            throw new \InvalidArgumentException(__("{$this->backendLangPath}.shop_not_tracked"));
        }
    }

    // ─────────────────────────────────────────────
    // ASSERT SHOP MATCHES LOCATION (privé)
    // ─────────────────────────────────────────────
    private function assertShopMatchesLocation(ProductShopLocation $location, int $shopId): void
    {
        // La boutique doit correspondre à celle de l'emplacement (pas de confiance au navigateur).
        if ((int) $location->shop_id !== $shopId) {
            throw new \InvalidArgumentException(__("{$this->backendLangPath}.shop_mismatch"));
        }
    }
}