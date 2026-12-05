<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Enums\Products\Suppliers\ProductSupplierStatus;
use App\Enums\Products\Suppliers\ProductSupplierType;
use App\Models\Currency;
use App\Models\GeoDivision;
use App\Models\Lang;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\ProductSupplier;
use App\Models\ProductTag;
use App\Models\ProductTranslation;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ── Devise par défaut de la plateforme ──
        $defaultCurrency = Currency::where('is_default', true)->where('status', 'active')->first();

        if (! $defaultCurrency) {
            $this->command->error('Aucune devise par défaut trouvée. Veuillez en créer une avec is_default = 1.');

            return;
        }

        // ── Mise à jour des produits existants : associer la devise par défaut ──
        Product::whereNull('currency_id')->update(['currency_id' => $defaultCurrency->id]);

        $this->command->info('ProductSeeder : devise par défaut associée à tous les produits existants.');

        // ── Dépendances des fournisseurs : division de rattachement + utilisateur créateur ──
        $division = GeoDivision::first();
        $user = User::first();

        $suppliersByCode = [];

        if ($division && $user) {
            $suppliersByCode = $this->seedSuppliers($defaultCurrency, $division, $user);
        } else {
            $this->command->warn('ProductSeeder : division ou utilisateur manquant, les fournisseurs ne seront pas seedés.');
        }

        // ── Idempotence : skip si le produit de référence existe déjà ──
        $existingFrTranslation = ProductTranslation::where('name', 'Vibromasseur Magic')->first();

        if ($existingFrTranslation) {
            $this->command->info('ProductSeeder : le produit « Vibromasseur Magic » existe déjà, seeder ignoré.');

            return;
        }

        // ── Dépendances : catégorie, marque et tags de référence ──
        $category = ProductCategory::first();
        if (! $category) {
            $cli = $this->command;
            $cli->warn("Aucune catégorie de produits trouvée. Création d'une catégorie « Vibromasseurs » de secours.");

            $category = ProductCategory::create(['sort_order' => 999, 'status' => 'active']);

            $langFr = Lang::where('code', 'fr')->where('is_active', 1)->first();
            $langEn = Lang::where('code', 'en')->where('is_active', 1)->first();

            if ($langFr) {
                $category->translations()->create([
                    'lang_id' => $langFr->id,
                    'name' => 'Vibromasseurs',
                    'description' => 'Catégorie des vibromasseurs.',
                ]);
            }

            if ($langEn) {
                $category->translations()->create([
                    'lang_id' => $langEn->id,
                    'name' => 'Vibrators',
                    'description' => 'Vibrators category.',
                ]);
            }
        }

        $brand = ProductBrand::first();
        if (! $brand) {
            $this->command->warn('Aucune marque de produits trouvée. Les produits seront créés sans marque.');
        }

        $tags = ProductTag::limit(2)->pluck('id')->all();

        // ── Données des produits (prix en unités majeures, devise par défaut de la boutique) ──
        $products = [
            [
                'status' => 'published',
                'is_featured' => true,
                'weight' => 0.35,
                'base_price' => 249.90,
                'compare_at_price' => 299.90,
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Vibromasseur Magic',  'short_description' => 'Vibromasseur discret et élégant.', 'description' => 'Le vibromasseur Magic allie puissance et discrétion pour des moments inoubliables.'],
                    ['lang_code' => 'en', 'name' => 'Magic Vibrator',       'short_description' => 'Discreet and elegant vibrator.',  'description' => 'The Magic vibrator combines power and discretion for unforgettable moments.'],
                ],
            ],
            [
                'status' => 'published',
                'is_featured' => false,
                'weight' => 0.22,
                'base_price' => 159.90,
                'compare_at_price' => null,
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Bague de massage',    'short_description' => 'Bague de massage flexible.',        'description' => 'Une bague de massage flexible pour enrichir les moments à deux.'],
                    ['lang_code' => 'en', 'name' => 'Massage Ring',         'short_description' => 'Flexible massage ring.',            'description' => "A flexible massage ring to spice up couples' moments."],
                ],
            ],
            [
                'status' => 'draft',
                'is_featured' => false,
                'weight' => 0.50,
                'base_price' => 349.90,
                'compare_at_price' => 399.90,
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Coffret Luxe Découverte', 'short_description' => 'Coffret découverte complet.', 'description' => "Un coffret complet pour découvrir l'univers glamour avec style."],
                    ['lang_code' => 'en', 'name' => 'Luxury Discovery Set',     'short_description' => 'Complete discovery set.',    'description' => 'A complete set to explore the glamour universe in style.'],
                ],
            ],
        ];

        // ── Fournisseurs à lier aux produits (prix mini d'achat par fournisseur, dans la devise du produit) ──
        $links = [
            'Vibromasseur Magic'      => ['SUP-001' => 120.00, 'SUP-002' => 135.00],
            'Bague de massage'        => ['SUP-001' => 70.00],
            'Coffret Luxe Découverte' => ['SUP-002' => 180.00, 'SUP-003' => 165.00],
        ];

        $createdProducts = [];

        foreach ($products as $data) {

            $translations = $data['translations'];
            unset($data['translations']);

            $product = Product::create(array_merge([
                'category_id' => $category->id,
                'brand_id' => $brand?->id ?? null,
                'currency_id' => $defaultCurrency->id,
            ], $data));

            // Traductions fr/en
            foreach ($translations as $translation) {

                $lang = Lang::where('code', $translation['lang_code'])->where('is_active', 1)->first();

                if (! $lang) {
                    $this->command->error('Langue non trouvée pour le code : '.$translation['lang_code']."\n");

                    continue;
                }

                ProductTranslation::create([
                    'product_id' => $product->id,
                    'lang_id' => $lang->id,
                    'name' => $translation['name'],
                    'short_description' => $translation['short_description'],
                    'description' => $translation['description'],
                ]);
            }

            // Attache les tags récupérés
            if (! empty($tags)) {
                $product->tags()->attach($tags);
            }

            // Mémorise le produit par son nom FR (pour le liaisonnement des fournisseurs)
            foreach ($translations as $translation) {
                if ($translation['lang_code'] === 'fr') {
                    $createdProducts[$translation['name']] = $product;
                }
            }
        }

        // ── Liaison fournisseurs ↔ produits (relation many-to-many, pivot avec min_price) ──
        if (empty($suppliersByCode)) {
            return;
        }

        foreach ($links as $frName => $supplierPrices) {

            $product = $createdProducts[$frName] ?? null;
            if (! $product) {
                continue;
            }

            $sync = [];

            foreach ($supplierPrices as $code => $price) {

                $supplier = $suppliersByCode[$code] ?? null;
                if (! $supplier) {
                    continue;
                }

                $sync[$supplier->id] = ['min_price' => $price];
            }

            if (! empty($sync)) {
                $product->suppliers()->sync($sync);
            }
        }

        $this->command->info('ProductSeeder : fournisseurs liés aux produits.');
    }

    /**
     * Crée (ou récupère) les fournisseurs de référence et retourne la liste [code => ProductSupplier].
     *
     * @return array<string, ProductSupplier>
     */
    private function seedSuppliers(Currency $currency, GeoDivision $division, User $user): array
    {
        $definitions = [
            [
                'code' => 'SUP-001',
                'type' => ProductSupplierType::Company,
                'company_name' => 'Glamour Import SARL',
                'contact_name' => 'Awa Diallo',
                'city' => 'Cotonou',
                'phone' => '+229 97 00 00 01',
                'email' => 'contact@glamour-import.com',
                'status' => ProductSupplierStatus::Active,
            ],
            [
                'code' => 'SUP-002',
                'type' => ProductSupplierType::Individual,
                'company_name' => null,
                'contact_name' => 'Koffi Mensah',
                'city' => 'Lomé',
                'phone' => '+228 90 00 00 02',
                'email' => 'koffi.mensah@example.com',
                'status' => ProductSupplierStatus::Active,
            ],
            [
                'code' => 'SUP-003',
                'type' => ProductSupplierType::Company,
                'company_name' => 'Ébène Distribution',
                'contact_name' => 'Fatou Sow',
                'city' => 'Abidjan',
                'phone' => '+225 07 00 00 03',
                'email' => 'contact@ebene-distribution.com',
                'status' => ProductSupplierStatus::Inactive,
            ],
        ];

        $result = [];

        foreach ($definitions as $definition) {

            $code = $definition['code'];

            $supplier = ProductSupplier::withTrashed()->where('code', $code)->first();

            if (! $supplier) {
                $supplier = new ProductSupplier([
                    'division_id' => $division->id,
                    'currency_id' => $currency->id,
                    'code' => $code,
                    'type' => $definition['type'],
                    'company_name' => $definition['company_name'],
                    'contact_name' => $definition['contact_name'],
                    'city' => $definition['city'],
                    'phone' => $definition['phone'],
                    'email' => $definition['email'],
                    'status' => $definition['status'],
                ]);

                // user_id assigné explicitement (hors fillable), jamais issu du formulaire
                $supplier->user_id = $user->id;
                $supplier->save();

                $this->command->info("ProductSeeder : fournisseur {$code} créé.");
            }

            $result[$code] = $supplier;
        }

        return $result;
    }
}