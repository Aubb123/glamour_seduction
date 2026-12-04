<?php

namespace App\Services\V1\Controllers;

use App\Enums\Products\Shops\ProductShopStockTrackingMode;
use App\Models\ProductShop;
use App\Models\ProductShopStock;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

use function __;

class ProductShopStockService
{
    // Chemin de base pour les traductions (centralisé)
    protected string $backendLangPath = 'v1/backend/views/pages/products/shop-stocks/messages/shop-stocks-messages-service.shopStocks';

    // ─────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_store(array $data): ProductShopStock
    {
        return DB::transaction(function () use ($data) {

            $shop = ProductShop::findOrFail($data['shop_id']);

            // Un stock global n'est possible que pour une boutique en mode « shop ».
            $this->assertShopTracked($shop);

            $variant = ProductVariant::findOrFail($data['product_variant_id']);

            // Un solde unique par couple (boutique, variante) : on refuse un doublon.
            $exists = ProductShopStock::where('shop_id', $shop->id)->where('product_variant_id', $variant->id)->exists();

            if ($exists) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.store.already_exists"));
            }

            // Quantité refusée si négative (règle métier : pas de stock négatif à cette étape).
            $quantity = (int) ($data['quantity'] ?? 0);

            if ($quantity < 0) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.store.negative_quantity"));
            }

            return ProductShopStock::create([
                'shop_id' => $shop->id,
                'product_variant_id' => $variant->id,
                'quantity' => $quantity,
            ]);
        });
    }

    // ─────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_update(ProductShopStock $productShopStock, array $data): ProductShopStock
    {
        return DB::transaction(function () use ($productShopStock, $data) {

            $shop = $productShopStock->shop;

            // Un stock global ne peut être modifié que pour une boutique en mode « shop ».
            $this->assertShopTracked($shop);

            // Quantité refusée si négative.
            $quantity = (int) ($data['quantity'] ?? $productShopStock->quantity);

            if ($quantity < 0) {
                throw new \InvalidArgumentException(__("{$this->backendLangPath}.update.negative_quantity"));
            }

            $productShopStock->update([
                'quantity' => $quantity,
            ]);

            return $productShopStock;
        });
    }

    // ─────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────
    public function backend_product_shop_stocks_destroy(ProductShopStock $productShopStock): void
    {
        DB::transaction(function () use ($productShopStock) {

            // Un stock global ne peut être supprimé que pour une boutique en mode « shop ».
            $this->assertShopTracked($productShopStock->shop);

            // Suppression via le helper du projet (soft delete + gestion des relations dépendantes).
            destroy_function($productShopStock);
        });
    }

    // ─────────────────────────────────────────────
    // ASSERT SHOP TRACKED (privé)
    // ─────────────────────────────────────────────
    private function assertShopTracked(ProductShop $shop): void
    {
        // Vérifie que la boutique est bien configurée pour un suivi global du stock.
        if ($shop->stock_tracking_mode !== ProductShopStockTrackingMode::Shop) {
            throw new \InvalidArgumentException(__("{$this->backendLangPath}.shop_not_tracked"));
        }
    }
}