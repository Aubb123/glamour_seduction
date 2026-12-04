<?php

namespace Database\Seeders;

use App\Models\GeoDivision;
use App\Models\GeoDivisionType;
use App\Models\Lang;
use App\Models\ProductShop;
use App\Models\ProductShopLocation;
use App\Services\V1\Controllers\ProductShopLocationService;
use Illuminate\Database\Seeder;

class ProductShopLocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Récupère les données des emplacements (avec leurs traductions) et les crée via
     * le service ProductShopLocationService::backend_product_shop_locations_store(), afin de
     * centraliser la logique de création (emplacement + traductions) au même endroit
     * que le code métier réel.
     */
    public function run(): void
    {
        $service = app(ProductShopLocationService::class);

        // Commune utilisée pour localiser les boutiques (Cotonou, Bénin)
        $communeType = GeoDivisionType::where('code', 'commune')->first();
        $cotonou = GeoDivision::where('division_type_id', $communeType?->id)
            ->whereHas('translations', fn ($query) => $query->where('name', 'Cotonou'))
            ->first();

        // Récupérer les boutiques existantes
        $shops = ProductShop::all();

        if ($shops->isEmpty()) {
            $this->command->error('Aucune boutique trouvée. Veuillez d\'abord créer des boutiques.');
            return;
        }

        $locations = [
            [
                'shop_code' => $shops->first()->code,
                'code' => 'COT-01-Z1',
                'parent_code' => null,
                'type' => 'zone',
                'sort_order' => 1,
                'notes' => 'Zone principale de la boutique.',
                'status' => 'active',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Zone principale', 'description' => 'Zone principale de la boutique Cotonou.'],
                    ['lang_code' => 'en', 'name' => 'Main zone', 'description' => 'Main zone of the Cotonou shop.'],
                ],
            ],
            [
                'shop_code' => $shops->first()->code,
                'code' => 'COT-01-A1',
                'parent_code' => 'COT-01-Z1',
                'type' => 'aisle',
                'sort_order' => 2,
                'notes' => 'Allée principale.',
                'status' => 'active',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Allée principale', 'description' => 'Allée principale de la zone principale.'],
                    ['lang_code' => 'en', 'name' => 'Main aisle', 'description' => 'Main aisle of the main zone.'],
                ],
            ],
            [
                'shop_code' => $shops->first()->code,
                'code' => 'COT-01-S1',
                'parent_code' => 'COT-01-A1',
                'type' => 'shelf',
                'sort_order' => 3,
                'notes' => 'Étagère de présentation.',
                'status' => 'active',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Étagère de présentation', 'description' => 'Étagère de présentation des produits.'],
                    ['lang_code' => 'en', 'name' => 'Display shelf', 'description' => 'Display shelf for products.'],
                ],
            ],
            [
                'shop_code' => $shops->first()->code,
                'code' => 'COT-01-B1',
                'parent_code' => 'COT-01-S1',
                'type' => 'bin',
                'sort_order' => 4,
                'notes' => 'Bac de stockage.',
                'status' => 'inactive',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Bac de stockage', 'description' => 'Bac de stockage des produits.'],
                    ['lang_code' => 'en', 'name' => 'Storage bin', 'description' => 'Storage bin for products.'],
                ],
            ],
        ];

        foreach ($locations as $data) {

            $shop = ProductShop::where('code', $data['shop_code'])->first();

            if (! $shop) {
                $this->command->error('Boutique non trouvée pour le code : '.$data['shop_code']);
                continue;
            }

            $parent = null;
            if ($data['parent_code']) {
                $parent = ProductShopLocation::where('shop_id', $shop->id)
                    ->where('code', $data['parent_code'])
                    ->first();
            }

            $service->backend_product_shop_locations_store($this->prepareData($data, $shop->id, $parent?->id));
        }
    }

    /**
     * Résout les lang_code en lang_id et prépare les données pour le service.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareData(array $data, int $shopId, ?int $parentId): array
    {
        $translations = [];

        foreach ($data['translations'] as $translation) {
            $lang = Lang::where('code', $translation['lang_code'])
                ->where('is_active', true)
                ->first();

            if (! $lang) {
                $this->command->error('Langue non trouvée pour le code : '.$translation['lang_code']."\n");

                continue;
            }

            $translations[] = [
                'lang_id' => $lang->id,
                'name' => $translation['name'],
                'description' => $translation['description'],
            ];
        }

        return [
            'shop_id' => $shopId,
            'parent_id' => $parentId,
            'type' => $data['type'],
            'code' => $data['code'],
            'sort_order' => $data['sort_order'],
            'notes' => $data['notes'],
            'status' => $data['status'],
            'translations' => $translations,
        ];
    }
}