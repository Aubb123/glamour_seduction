<?php

declare(strict_types=1);

use App\Models\GeoCountry;
use App\Models\GeoDivision;
use App\Models\Lang;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\ProductShop;
use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationStock;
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
 * Module Boutique — Stocks par emplacement (`product_shop_location_stocks`).
 *
 * Un solde courant est enregistré pour une variante dans un emplacement dont
 * la boutique parente est en mode « location ». Une boutique en mode « shop »
 * refuse tout stock par emplacement.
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

function shopLocationStockAdmin(): User
{
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();
    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();

    $admin = User::create([
        'country_id' => $country->id,
        'division_id' => $division->id,
        'first_name' => 'Alice', 'last_name' => 'Martin',
        'email' => 'admin-shop-loc-stocks@site.com', 'gender' => 'female',
        'phone' => '+22908888888', 'password' => 'password',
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
 * Crée une boutique (mode « location » par défaut), un emplacement et une variante.
 *
 * @return array{shop: ProductShop, location: ProductShopLocation, variant: ProductVariant}
 */
function shopLocationStockSetup(string $trackingMode = 'location'): array
{
    $fr = Lang::where('code', 'fr')->firstOrFail();
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();
    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();

    $shop = ProductShop::create([
        'sort_order' => random_int(1, 1000000000),
        'code' => 'SLS-'.strtoupper(substr(uniqid(), -6)),
        'stock_tracking_mode' => $trackingMode,
        'division_id' => $division->id,
        'status' => 'active',
        'is_default' => false,
    ]);
    $shop->translations()->create(['lang_id' => $fr->id, 'name' => 'Boutique '.uniqid(), 'description' => 'Desc.']);

    $location = ProductShopLocation::create([
        'shop_id' => $shop->id,
        'type' => 'shelf',
        'code' => 'SLOC-'.strtoupper(substr(uniqid(), -6)),
        'sort_order' => 1,
        'status' => 'active',
    ]);
    $location->translations()->create(['lang_id' => $fr->id, 'name' => 'Emplacement '.uniqid(), 'description' => 'Desc.']);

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
        'sku' => 'SLSKU-'.strtoupper(substr(uniqid(), -6)),
        'status' => 'active',
        'is_default' => false,
    ]);

    return ['shop' => $shop, 'location' => $location, 'variant' => $variant];
}

it('crée un stock dans un emplacement d\'une boutique en mode location', function () {
    $admin = shopLocationStockAdmin();
    $setup = shopLocationStockSetup('location');

    $this->actingAs($admin)
        ->post(route('backend.product-shop-location-stocks.store'), [
            'shop_location_id' => $setup['location']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => '8',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $stock = ProductShopLocationStock::firstOrFail();
    expect((int) $stock->quantity)->toBe(8);
    expect($stock->shop_location_id)->toBe($setup['location']->id);
    expect($stock->product_variant_id)->toBe($setup['variant']->id);
});

it('refuse de créer un stock par emplacement pour une boutique en mode shop', function () {
    $admin = shopLocationStockAdmin();
    $setup = shopLocationStockSetup('shop');

    $this->actingAs($admin)
        ->from(route('backend.product-shop-location-stocks.create'))
        ->post(route('backend.product-shop-location-stocks.store'), [
            'shop_location_id' => $setup['location']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => 10,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ProductShopLocationStock::count())->toBe(0);
});

it('refuse un doublon pour la même combinaison emplacement + variante', function () {
    $admin = shopLocationStockAdmin();
    $setup = shopLocationStockSetup('location');

    ProductShopLocationStock::create([
        'shop_location_id' => $setup['location']->id,
        'product_variant_id' => $setup['variant']->id,
        'quantity' => 5,
    ]);

    $this->actingAs($admin)
        ->from(route('backend.product-shop-location-stocks.create'))
        ->post(route('backend.product-shop-location-stocks.store'), [
            'shop_location_id' => $setup['location']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => 10,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ProductShopLocationStock::count())->toBe(1);
});

it('rejette une quantité négative', function () {
    $admin = shopLocationStockAdmin();
    $setup = shopLocationStockSetup('location');

    $this->actingAs($admin)
        ->from(route('backend.product-shop-location-stocks.create'))
        ->post(route('backend.product-shop-location-stocks.store'), [
            'shop_location_id' => $setup['location']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => '-3',
        ])
        ->assertSessionHasErrors(['quantity']);

    expect(ProductShopLocationStock::count())->toBe(0);
});

it('refuse de modifier un stock quand la boutique passe en mode shop', function () {
    $admin = shopLocationStockAdmin();
    $setup = shopLocationStockSetup('location');

    $stock = ProductShopLocationStock::create([
        'shop_location_id' => $setup['location']->id,
        'product_variant_id' => $setup['variant']->id,
        'quantity' => 5,
    ]);

    // Passe la boutique en mode shop
    $setup['shop']->update(['stock_tracking_mode' => 'shop']);

    $this->actingAs($admin)
        ->from(route('backend.product-shop-location-stocks.edit', ['productShopLocationStock' => $stock->uuid]))
        ->put(route('backend.product-shop-location-stocks.update', ['productShopLocationStock' => $stock->uuid]), [
            'quantity' => 8,
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect((int) $stock->fresh()->quantity)->toBe(5);
});

it('liste les stocks par emplacement avec la variante et l\'emplacement', function () {
    $admin = shopLocationStockAdmin();
    $setup = shopLocationStockSetup('location');

    ProductShopLocationStock::create([
        'shop_location_id' => $setup['location']->id,
        'product_variant_id' => $setup['variant']->id,
        'quantity' => 7,
    ]);

    $html = $this->actingAs($admin)
        ->get(route('backend.product-shop-location-stocks.index'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('product-shop-location-stocks-table');
    expect($html)->toContain($setup['variant']->sku);
    expect($html)->toContain($setup['location']->code);
});

it('respecte les droits par rôle sur les actions sensibles', function () {
    $admin = shopLocationStockAdmin();
    $setup = shopLocationStockSetup('location');

    $stock = ProductShopLocationStock::create([
        'shop_location_id' => $setup['location']->id,
        'product_variant_id' => $setup['variant']->id,
        'quantity' => 5,
    ]);

    $country = GeoCountry::where('code', 'BEN')->firstOrFail();
    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();

    $moderator = User::create([
        'country_id' => $country->id,
        'division_id' => $division->id,
        'first_name' => 'Marc', 'last_name' => 'Dupont',
        'email' => 'mod-shop-loc-stocks@site.com', 'gender' => 'male',
        'phone' => '+22909999999', 'password' => 'password',
        'status' => 'active',
    ]);
    $moderator->forceFill(['email_verified_at' => now(), 'phone_verified_at' => now()])->save();
    $moderator->assignRole('moderator');

    // Lecture autorisée
    $this->actingAs($moderator)->get(route('backend.product-shop-location-stocks.index'))->assertOk();

    // Actions sensibles interdites
    $this->actingAs($moderator)
        ->delete(route('backend.product-shop-location-stocks.destroy', ['productShopLocationStock' => $stock->uuid]))
        ->assertForbidden();

    $this->actingAs($moderator)
        ->get(route('backend.product-shop-location-stocks.create'))
        ->assertForbidden();
});