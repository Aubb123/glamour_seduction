<?php

declare(strict_types=1);

use App\Models\GeoCountry;
use App\Models\GeoDivision;
use App\Models\Lang;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\ProductShop;
use App\Models\ProductShopStock;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\GeoContinentSeeder;
use Database\Seeders\GeoCountrySeeder;
use Database\Seeders\GeoDivisionSeeder;
use Database\Seeders\GeoDivisionTypeSeeder;
use Database\Seeders\LangSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlatformVersionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Module Boutique — Stocks par boutique (`product_shop_stocks`).
 *
 * Un solde courant est enregistré pour une variante dans une boutique en mode
 * « shop ». Une boutique en mode « location » refuse tout stock global.
 */
beforeEach(function () {
    $this->seed(LangSeeder::class);
    $this->seed(SettingSeeder::class);
    $this->seed(PlatformVersionSeeder::class);
    $this->seed(GeoContinentSeeder::class);
    $this->seed(GeoCountrySeeder::class);
    $this->seed(GeoDivisionTypeSeeder::class);
    $this->seed(GeoDivisionSeeder::class);
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    bootV1WebRoutes();
});

function shopStockAdmin(): User
{
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();
    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();

    $admin = User::create([
        'country_id' => $country->id,
        'division_id' => $division->id,
        'first_name' => 'Alice', 'last_name' => 'Martin',
        'email' => 'admin-shop-stocks@site.com', 'gender' => 'female',
        'phone' => '+22904444444', 'password' => 'password',
        'status' => 'active',
    ]);

    $admin->forceFill([
        'email_verified_at' => now(),
        'phone_verified_at' => now(),
    ])->save();

    $admin->assignRole('administrator');

    return $admin;
}

/**
 * Crée une boutique (mode « shop » par défaut) et une variante de produit.
 *
 * @return array{shop: ProductShop, variant: ProductVariant}
 */
function shopStockSetup(string $trackingMode = 'shop'): array
{
    $fr = Lang::where('code', 'fr')->firstOrFail();
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();
    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();

    $shop = ProductShop::create([
        'sort_order' => random_int(1, 1000000000),
        'code' => 'SHOP-'.strtoupper(substr(uniqid(), -6)),
        'stock_tracking_mode' => $trackingMode,
        'division_id' => $division->id,
        'status' => 'active',
        'is_default' => false,
    ]);
    $shop->translations()->create(['lang_id' => $fr->id, 'name' => 'Boutique '.uniqid(), 'description' => 'Desc.']);

    $category = ProductCategory::create(['sort_order' => random_int(1, 999), 'status' => 'active']);
    $category->translations()->create(['lang_id' => $fr->id, 'name' => 'Cat '.uniqid(), 'description' => 'Desc.']);

    $brand = ProductBrand::create(['sort_order' => random_int(1, 999), 'status' => 'active']);
    $brand->translations()->create(['lang_id' => $fr->id, 'name' => 'Marque '.uniqid(), 'description' => 'Desc.']);

    $product = Product::create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'status' => 'draft',
        'base_price' => 19990,
    ]);
    $product->translations()->create(['lang_id' => $fr->id, 'name' => 'Produit '.uniqid(), 'short_description' => 'Short.', 'description' => 'Desc.']);

    $variant = ProductVariant::create([
        'product_id' => $product->id,
        'sku' => 'SKU-'.strtoupper(substr(uniqid(), -6)),
        'status' => 'active',
        'is_default' => false,
    ]);

    return ['shop' => $shop, 'variant' => $variant];
}

it('crée un stock pour une variante dans une boutique en mode shop', function () {
    $admin = shopStockAdmin();
    $setup = shopStockSetup('shop');

    $this->actingAs($admin)
        ->post(route('backend.product-shop-stocks.store'), [
            'shop_id' => $setup['shop']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => '12',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $stock = ProductShopStock::firstOrFail();
    expect((int) $stock->quantity)->toBe(12);
    expect($stock->shop_id)->toBe($setup['shop']->id);
    expect($stock->product_variant_id)->toBe($setup['variant']->id);
});

it('refuse un doublon pour la même combinaison boutique + variante', function () {
    $admin = shopStockAdmin();
    $setup = shopStockSetup('shop');

    ProductShopStock::create([
        'shop_id' => $setup['shop']->id,
        'product_variant_id' => $setup['variant']->id,
        'quantity' => 5,
    ]);

    $this->actingAs($admin)
        ->from(route('backend.product-shop-stocks.create'))
        ->post(route('backend.product-shop-stocks.store'), [
            'shop_id' => $setup['shop']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => 10,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ProductShopStock::count())->toBe(1);
});

it('rejette une quantité négative', function () {
    $admin = shopStockAdmin();
    $setup = shopStockSetup('shop');

    $this->actingAs($admin)
        ->from(route('backend.product-shop-stocks.create'))
        ->post(route('backend.product-shop-stocks.store'), [
            'shop_id' => $setup['shop']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => '-5',
        ])
        ->assertSessionHasErrors(['quantity']);

    expect(ProductShopStock::count())->toBe(0);
});

it('refuse de créer un stock global dans une boutique en mode location', function () {
    $admin = shopStockAdmin();
    $setup = shopStockSetup('location');

    $this->actingAs($admin)
        ->from(route('backend.product-shop-stocks.create'))
        ->post(route('backend.product-shop-stocks.store'), [
            'shop_id' => $setup['shop']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => 10,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ProductShopStock::count())->toBe(0);
});

it('refuse de modifier un stock dans une boutique passée en mode location', function () {
    $admin = shopStockAdmin();
    $setup = shopStockSetup('shop');

    $stock = ProductShopStock::create([
        'shop_id' => $setup['shop']->id,
        'product_variant_id' => $setup['variant']->id,
        'quantity' => 5,
    ]);

    // Passe la boutique en mode location
    $setup['shop']->update(['stock_tracking_mode' => 'location']);

    $this->actingAs($admin)
        ->from(route('backend.product-shop-stocks.edit', ['productShopStock' => $stock->uuid]))
        ->put(route('backend.product-shop-stocks.update', ['productShopStock' => $stock->uuid]), [
            'quantity' => 8,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect((int) $stock->fresh()->quantity)->toBe(5);
});

it('met à jour la quantité autorisée', function () {
    $admin = shopStockAdmin();
    $setup = shopStockSetup('shop');

    $stock = ProductShopStock::create([
        'shop_id' => $setup['shop']->id,
        'product_variant_id' => $setup['variant']->id,
        'quantity' => 5,
    ]);

    $this->actingAs($admin)
        ->from(route('backend.product-shop-stocks.edit', ['productShopStock' => $stock->uuid]))
        ->put(route('backend.product-shop-stocks.update', ['productShopStock' => $stock->uuid]), [
            'quantity' => 8,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect((int) $stock->fresh()->quantity)->toBe(8);
});

it('liste les stocks avec la variante et la boutique', function () {
    $admin = shopStockAdmin();
    $setup = shopStockSetup('shop');

    ProductShopStock::create([
        'shop_id' => $setup['shop']->id,
        'product_variant_id' => $setup['variant']->id,
        'quantity' => 7,
    ]);

    $html = $this->actingAs($admin)
        ->get(route('backend.product-shop-stocks.index'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('product-shop-stocks-table');
    expect($html)->toContain($setup['variant']->sku);
});

it('valide le rattachement à une boutique et une variante existantes', function () {
    $admin = shopStockAdmin();

    $this->actingAs($admin)
        ->from(route('backend.product-shop-stocks.create'))
        ->post(route('backend.product-shop-stocks.store'), [
            'shop_id' => 999999,
            'product_variant_id' => 999999,
            'quantity' => 10,
        ])
        ->assertSessionHasErrors(['shop_id', 'product_variant_id']);

    expect(ProductShopStock::count())->toBe(0);
});

it('respecte les droits par rôle sur les actions sensibles', function () {
    $admin = shopStockAdmin();
    $setup = shopStockSetup('shop');

    $stock = ProductShopStock::create([
        'shop_id' => $setup['shop']->id,
        'product_variant_id' => $setup['variant']->id,
        'quantity' => 5,
    ]);

    $country = GeoCountry::where('code', 'BEN')->firstOrFail();
    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();

    $moderator = User::create([
        'country_id' => $country->id,
        'division_id' => $division->id,
        'first_name' => 'Marc', 'last_name' => 'Dupont',
        'email' => 'mod-shop-stocks@site.com', 'gender' => 'male',
        'phone' => '+22905555555', 'password' => 'password',
        'status' => 'active',
    ]);
    $moderator->forceFill(['email_verified_at' => now(), 'phone_verified_at' => now()])->save();
    $moderator->assignRole('moderator');

    // Lecture autorisée
    $this->actingAs($moderator)->get(route('backend.product-shop-stocks.index'))->assertOk();

    // Actions sensibles interdites
    $this->actingAs($moderator)
        ->delete(route('backend.product-shop-stocks.destroy', ['productShopStock' => $stock->uuid]))
        ->assertForbidden();

    $this->actingAs($moderator)
        ->get(route('backend.product-shop-stocks.create'))
        ->assertForbidden();
});