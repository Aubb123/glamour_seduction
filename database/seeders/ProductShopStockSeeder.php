<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Enums\Products\Shops\ProductShopStockTrackingMode;
use App\Models\ProductShop;
use App\Models\ProductShopStock;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class ProductShopStockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ── Variantes de référence ──
        $variants = ProductVariant::orderBy('id')->get();

        if ($variants->isEmpty()) {
            $this->command->error('Aucune variante de produit trouvée. Veuillez exécuter ProductVariantSeeder avant.');

            return;
        }

        // ── Données des stocks (boutiques en mode « shop » uniquement) ──
        // (shop_code, sku, quantity)
        // NB : COT-01 est en mode « location » (stocks par emplacement), donc exclu ici.
        $stocks = [
            // PN-01 (boutique secondaire, active) — stock global
            ['shop_code' => 'PN-01', 'sku' => 'MAGIC-ROUGE', 'quantity' => 50],
            ['shop_code' => 'PN-01', 'sku' => 'MAGIC-NOIR',  'quantity' => 30],
            ['shop_code' => 'PN-01', 'sku' => 'MAGIC-BLANC', 'quantity' => 0],

            // RET-01 (boutique de proximité, inactive) — stock global
            ['shop_code' => 'RET-01', 'sku' => 'MAGIC-ROUGE', 'quantity' => 10],
            ['shop_code' => 'RET-01', 'sku' => 'MAGIC-NOIR',  'quantity' => 5],
            ['shop_code' => 'RET-01', 'sku' => 'MAGIC-BLANC', 'quantity' => 0],
        ];

        foreach ($stocks as $data) {

            // ── Boutique ──
            $shop = ProductShop::where('code', $data['shop_code'])->first();

            if (! $shop) {
                $this->command->error('Boutique non trouvée pour le code : '.$data['shop_code']."\n");

                continue;
            }

            if ($shop->stock_tracking_mode !== ProductShopStockTrackingMode::Shop) {
                $this->command->warn("La boutique {$data['shop_code']} n'est pas en mode « shop », stock ignoré.");

                continue;
            }

            // ── Variante ──
            $variant = ProductVariant::where('sku', $data['sku'])->first();

            if (! $variant) {
                $this->command->error('Variante non trouvée pour le SKU : '.$data['sku']."\n");

                continue;
            }

            ProductShopStock::updateOrCreate(
                [
                    'shop_id' => $shop->id,
                    'product_variant_id' => $variant->id,
                ],
                [
                    'quantity' => $data['quantity'],
                ]
            );
        }

        $this->command->info('ProductShopStockSeeder : stocks globaux créés.');
    }
}