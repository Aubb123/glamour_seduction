<?php

declare(strict_types=1);

use App\Models\GeoCountry;
use App\Models\GeoDivision;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\ProductStockMovement;
use App\Models\ProductVariant;
use App\Models\ProductWarehouse;
use App\Models\ProductWarehouseLocation;
use App\Models\ProductWarehouseLocationStock;
use App\Models\ProductWarehouseStock;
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

function movementAdmin(): User
{
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();
    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();

    $admin = User::create([
        'country_id' => $country->id,
        'division_id' => $division->id,
        'first_name' => 'Alice', 'last_name' => 'Martin',
        'email' => 'admin-movements@site.com', 'gender' => 'female',
        'phone' => '+22908888888', 'password' => 'password',
        'status' => 'active',
    ]);

    $admin->forceFill(['email_verified_at' => now(), 'phone_verified_at' => now()])->save();
    $admin->assignRole('administrator');

    return $admin;
}

function movementSetup(string $trackingMode = 'warehouse', bool $withLocation = false): array
{
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();
    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();

    $warehouse = ProductWarehouse::create([
        'sort_order' => random_int(1, 1000000000),
        'code' => 'MOV-'.strtoupper(substr(uniqid(), -6)),
        'type' => 'storage',
        'stock_tracking_mode' => $trackingMode,
        'division_id' => $division->id,
        'status' => 'active',
        'is_default' => false,
    ]);

    $location = null;
    if ($withLocation) {
        $location = ProductWarehouseLocation::create([
            'warehouse_id' => $warehouse->id,
            'type' => 'shelf',
            'code' => 'LOC-'.strtoupper(substr(uniqid(), -6)),
            'sort_order' => 1,
            'status' => 'active',
        ]);
    }

    $category = ProductCategory::create(['sort_order' => random_int(1, 999), 'status' => 'active']);
    $brand = ProductBrand::create(['sort_order' => random_int(1, 999), 'status' => 'active']);

    $product = Product::create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'status' => 'draft',
        'base_price' => 19990,
    ]);

    $variant = ProductVariant::create([
        'product_id' => $product->id,
        'sku' => 'MV-'.strtoupper(substr(uniqid(), -6)),
        'status' => 'active',
        'is_default' => false,
    ]);

    return ['warehouse' => $warehouse, 'location' => $location, 'variant' => $variant];
}

it('crée une entrée de stock en mode warehouse', function () {
    $admin = movementAdmin();
    $setup = movementSetup('warehouse');

    $this->actingAs($admin)
        ->post(route('backend.product-stock-movements.store'), [
            'type' => 'receipt',
            'warehouse_id' => $setup['warehouse']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => 10,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(ProductWarehouseStock::where('warehouse_id', $setup['warehouse']->id)->where('product_variant_id', $setup['variant']->id)->value('quantity'))->toBe(10);
    expect(ProductStockMovement::count())->toBe(1);
});

it('crée une sortie de stock en mode warehouse', function () {
    $admin = movementAdmin();
    $setup = movementSetup('warehouse');

    ProductWarehouseStock::create(['warehouse_id' => $setup['warehouse']->id, 'product_variant_id' => $setup['variant']->id, 'quantity' => 20]);

    $this->actingAs($admin)
        ->post(route('backend.product-stock-movements.store'), [
            'type' => 'issue',
            'warehouse_id' => $setup['warehouse']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => 5,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(ProductWarehouseStock::where('warehouse_id', $setup['warehouse']->id)->where('product_variant_id', $setup['variant']->id)->value('quantity'))->toBe(15);
});

it('refuse une sortie qui rendrait le solde négatif', function () {
    $admin = movementAdmin();
    $setup = movementSetup('warehouse');

    ProductWarehouseStock::create(['warehouse_id' => $setup['warehouse']->id, 'product_variant_id' => $setup['variant']->id, 'quantity' => 3]);

    $this->actingAs($admin)
        ->from(route('backend.product-stock-movements.create'))
        ->post(route('backend.product-stock-movements.store'), [
            'type' => 'issue',
            'warehouse_id' => $setup['warehouse']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => 10,
        ])
        ->assertSessionHas('error');

    expect(ProductWarehouseStock::where('warehouse_id', $setup['warehouse']->id)->where('product_variant_id', $setup['variant']->id)->value('quantity'))->toBe(3);
});

it('crée une entrée de stock en mode location', function () {
    $admin = movementAdmin();
    $setup = movementSetup('location', true);

    $this->actingAs($admin)
        ->post(route('backend.product-stock-movements.store'), [
            'type' => 'receipt',
            'warehouse_id' => $setup['warehouse']->id,
            'location_id' => $setup['location']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => 8,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(ProductWarehouseLocationStock::where('location_id', $setup['location']->id)->where('product_variant_id', $setup['variant']->id)->value('quantity'))->toBe(8);
});

it('crée un transfert avec deux lignes liées', function () {
    $admin = movementAdmin();
    $source = movementSetup('warehouse');
    $destination = movementSetup('warehouse');

    ProductWarehouseStock::create(['warehouse_id' => $source['warehouse']->id, 'product_variant_id' => $source['variant']->id, 'quantity' => 20]);

    $this->actingAs($admin)
        ->post(route('backend.product-stock-movements.store'), [
            'type' => 'transfer',
            'source_warehouse_id' => $source['warehouse']->id,
            'destination_warehouse_id' => $destination['warehouse']->id,
            'product_variant_id' => $source['variant']->id,
            'quantity' => 7,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $movements = ProductStockMovement::where('type', 'transfer')->get();
    expect($movements)->toHaveCount(2);
    expect($movements->pluck('operation_uuid')->unique())->toHaveCount(1);
    expect($movements->sum('quantity_delta'))->toBe(0);
});

it('rejette un emplacement qui n\'appartient pas à l\'entrepôt', function () {
    $admin = movementAdmin();
    $setup = movementSetup('location', true);
    $other = movementSetup('location', true);

    $this->actingAs($admin)
        ->from(route('backend.product-stock-movements.create'))
        ->post(route('backend.product-stock-movements.store'), [
            'type' => 'receipt',
            'warehouse_id' => $setup['warehouse']->id,
            'location_id' => $other['location']->id,
            'product_variant_id' => $setup['variant']->id,
            'quantity' => 5,
        ])
        ->assertSessionHas('error');
});
