<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Enums\Products\Shops\ProductShopStockTrackingMode;
use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationStock;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class ProductShopLocationStockSeeder extends Seeder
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

        // ── Données des stocks par emplacement (boutiques en mode « location » uniquement) ──
        // (location_code, sku, quantity)
        $stocks = [
            // COT-01 (Cotonou, actif, par défaut) — bac de stockage
            ['location_code' => 'COT-01-B1', 'sku' => 'MAGIC-ROUGE', 'quantity' => 15],
            ['location_code' => 'COT-01-B1', 'sku' => 'MAGIC-NOIR',  'quantity' => 10],
            ['location_code' => 'COT-01-B1', 'sku' => 'MAGIC-BLANC', 'quantity' => 8],

            // COT-01 — étagère de présentation
            ['location_code' => 'COT-01-S1', 'sku' => 'MAGIC-ROUGE', 'quantity' => 20],
            ['location_code' => 'COT-01-S1', 'sku' => 'MAGIC-NOIR',  'quantity' => 15],
            ['location_code' => 'COT-01-S1', 'sku' => 'MAGIC-BLANC', 'quantity' => 5],
        ];

        foreach ($stocks as $data) {

            // ── Emplacement ──
            $location = ProductShopLocation::where('code', $data['location_code'])->first();

            if (! $location) {
                $this->command->error('Emplacement non trouvé pour le code : '.$data['location_code']."\n");

                continue;
            }

            if (! $location->shop || $location->shop->stock_tracking_mode !== ProductShopStockTrackingMode::Location) {
                $this->command->warn("L'emplacement {$data['location_code']} n'appartient pas à une boutique en mode « location », stock ignoré.");

                continue;
            }

            // ── Variante ──
            $variant = ProductVariant::where('sku', $data['sku'])->first();

            if (! $variant) {
                $this->command->error('Variante non trouvée pour le SKU : '.$data['sku']."\n");

                continue;
            }

            ProductShopLocationStock::updateOrCreate(
                [
                    'shop_location_id' => $location->id,
                    'product_variant_id' => $variant->id,
                ],
                [
                    'quantity' => $data['quantity'],
                ]
            );
        }

        $this->command->info('ProductShopLocationStockSeeder : stocks par emplacement créés.');
    }
}