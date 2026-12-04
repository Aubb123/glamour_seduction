<?php

namespace Database\Seeders;

use App\Models\GeoDivision;
use App\Models\GeoDivisionType;
use App\Models\Lang;
use App\Models\ProductShop;
use App\Models\ProductShopTranslation;
use Illuminate\Database\Seeder;

class ProductShopSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Commune utilisée pour localiser les boutiques (Cotonou, Bénin)
        $communeType = GeoDivisionType::where('code', 'commune')->first();
        $cotonou = GeoDivision::where('division_type_id', $communeType?->id)
            ->whereHas('translations', fn ($query) => $query->where('name', 'Cotonou'))
            ->first();

        $shops = [
            [
                'code' => 'COT-01',
                'sort_order' => 1,
                'stock_tracking_mode' => 'location',
                'city' => 'Cotonou',
                'address' => 'Centre-ville, Cotonou',
                'latitude' => 6.3653600,
                'longitude' => 2.4183300,
                'phone' => '+22997000001',
                'email' => 'cotonou@glamour-seduction.test',
                'notes' => 'Boutique principale de la marque : vente et présentation des collections.',
                'status' => 'active',
                'is_default' => true,
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Boutique principale Cotonou', 'description' => 'Boutique principale de la marque, située à Cotonou. Elle présente les collections et accueille les clients.'],
                    ['lang_code' => 'en', 'name' => 'Cotonou Main Shop', 'description' => 'Main brand shop located in Cotonou. It showcases the collections and welcomes customers.'],
                ],
            ],
            [
                'code' => 'PN-01',
                'sort_order' => 2,
                'stock_tracking_mode' => 'shop',
                'city' => 'Porto-Novo',
                'address' => 'Avenue Jean Bayol, Porto-Novo',
                'latitude' => 6.4969000,
                'longitude' => 2.6289000,
                'phone' => '+22997000002',
                'email' => 'portonovo@glamour-seduction.test',
                'notes' => 'Boutique secondaire pour la zone est du pays.',
                'status' => 'active',
                'is_default' => false,
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Boutique Porto-Novo', 'description' => 'Boutique secondaire desservant la zone est du Bénin.'],
                    ['lang_code' => 'en', 'name' => 'Porto-Novo Shop', 'description' => 'Secondary shop serving the eastern part of Benin.'],
                ],
            ],
            [
                'code' => 'RET-01',
                'sort_order' => 3,
                'stock_tracking_mode' => 'shop',
                'city' => 'Cotonou',
                'address' => 'Rue 12.045, Akpakpa, Cotonou',
                'latitude' => 6.3700000,
                'longitude' => 2.4400000,
                'phone' => '+22997000003',
                'email' => 'akpakpa@glamour-seduction.test',
                'notes' => 'Boutique de proximité pour le quartier d\'Akpakpa.',
                'status' => 'inactive',
                'is_default' => false,
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Boutique Akpakpa', 'description' => 'Boutique de proximité dédiée au quartier d\'Akpakpa à Cotonou.'],
                    ['lang_code' => 'en', 'name' => 'Akpakpa Shop', 'description' => 'Neighborhood shop dedicated to the Akpakpa district in Cotonou.'],
                ],
            ],
        ];

        foreach ($shops as $data) {

            $translations = $data['translations'];
            unset($data['translations']);

            // Créer la boutique
            $shop = ProductShop::create([
                'code' => $data['code'],
                'sort_order' => $data['sort_order'],
                'stock_tracking_mode' => $data['stock_tracking_mode'],
                'division_id' => $cotonou?->id,
                'city' => $data['city'],
                'address' => $data['address'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'notes' => $data['notes'],
                'status' => $data['status'],
                'is_default' => $data['is_default'],
            ]);

            // Créer les traductions
            foreach ($translations as $translation) {

                $lang = Lang::where('code', $translation['lang_code'])->where('is_active', 1)->first();

                if (! $lang) {
                    $this->command->error('Langue non trouvée pour le code : '.$translation['lang_code']."\n");

                    continue;
                }

                ProductShopTranslation::create([
                    'shop_id' => $shop->id,
                    'lang_id' => $lang->id,
                    'name' => $translation['name'],
                    'description' => $translation['description'],
                ]);
            }
        }
    }
}
