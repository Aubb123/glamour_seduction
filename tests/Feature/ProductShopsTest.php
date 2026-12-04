<?php

declare(strict_types=1);

use App\Models\GeoCountry;
use App\Models\GeoDivision;
use App\Models\Lang;
use App\Models\ProductShop;
use App\Models\ProductShopTranslation;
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
 * Module Boutique — Boutiques (`product-shops`) et leurs traductions.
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

function shopsAdmin(): User
{
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();

    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();

    $admin = User::create([
        'country_id' => $country->id,
        'division_id' => $division->id,
        'first_name' => 'Alice', 'last_name' => 'Martin',
        'email' => 'admin@site.com', 'gender' => 'female',
        'phone' => '+22900000000', 'password' => 'password',
        'status' => 'active',
    ]);

    $admin->forceFill([
        'email_verified_at' => now(),
        'phone_verified_at' => now(),
    ])->save();

    $admin->assignRole('administrator');

    return $admin;
}

function shopsModerator(): User
{
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();

    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();

    $moderator = User::create([
        'country_id' => $country->id,
        'division_id' => $division->id,
        'first_name' => 'Marc', 'last_name' => 'Dupont',
        'email' => 'moderator@site.com', 'gender' => 'male',
        'phone' => '+22900000001', 'password' => 'password',
        'status' => 'active',
    ]);

    $moderator->forceFill([
        'email_verified_at' => now(),
        'phone_verified_at' => now(),
    ])->save();

    $moderator->assignRole('moderator');

    return $moderator;
}

function shopPayload(array $overrides = []): array
{
    $langFr = Lang::where('code', 'fr')->firstOrFail();
    $langEn = Lang::where('code', 'en')->firstOrFail();
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();
    $division = GeoDivision::where('country_id', $country->id)->firstOrFail();
    $uid = strtoupper(uniqid());

    return array_merge([
        'code' => 'SH-'.substr($uid, -8),
        'sort_order' => random_int(1, 1000000000),
        'status' => 'inactive',
        'is_default' => false,
        'country_id' => $country->id,
        'division_id' => $division->id,
        'city' => 'Cotonou',
        'address' => 'Centre-ville, Cotonou',
        'latitude' => '6.3653600',
        'longitude' => '2.4183300',
        'phone' => '+22997000009',
        'email' => 'boutique'.$uid.'@example.test',
        'notes' => 'Boutique de test.',
        'translations' => [
            ['lang_id' => $langFr->id, 'name' => 'Boutique '.$uid, 'description' => 'Description FR.'],
            ['lang_id' => $langEn->id, 'name' => 'Shop '.$uid, 'description' => 'Description EN.'],
        ],
    ], $overrides);
}

function createShop($test, User $admin, array $overrides = []): ProductShop
{
    $test->actingAs($admin)->post(route('backend.product-shops.store'), shopPayload($overrides));

    return ProductShop::latest('id')->firstOrFail();
}

it('liste les boutiques avec DataTables', function () {
    $admin = shopsAdmin();

    $html = $this->actingAs($admin)
        ->get(route('backend.product-shops.index'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('product-shops-table');
    expect($html)->toContain("$('#product-shops-table').DataTable");
});

it('affiche la page de création d’une boutique', function () {
    $admin = shopsAdmin();

    $html = $this->actingAs($admin)
        ->get(route('backend.product-shops.create'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('create-shop-form');
    expect($html)->toContain('translations[fr][name]');
    expect($html)->toContain('translations[en][name]');
});

it('crée une boutique avec ses traductions', function () {
    $admin = shopsAdmin();

    $this->actingAs($admin)
        ->post(route('backend.product-shops.store'), shopPayload())
        ->assertRedirect()
        ->assertSessionHas('success');

    $shop = ProductShop::firstOrFail();
    expect($shop->translations()->count())->toBe(2);
    expect($shop->code)->toBeString();
    expect($shop->status->value)->toBe('inactive');
    expect($shop->is_default)->toBeFalse();
    expect($shop->active_translation?->slug)->not->toBeNull();
});

it('accepte le mode de suivi du stock « shop » et « location »', function () {
    $admin = shopsAdmin();

    $shop = createShop($this, $admin, ['stock_tracking_mode' => 'shop', 'code' => 'STM-SHOP']);
    expect($shop->fresh()->stock_tracking_mode->value)->toBe('shop');

    $location = createShop($this, $admin, ['stock_tracking_mode' => 'location', 'code' => 'STM-LOC']);
    expect($location->fresh()->stock_tracking_mode->value)->toBe('location');
});

it('rejette un mode de suivi du stock invalide', function () {
    $admin = shopsAdmin();

    $this->actingAs($admin)
        ->from(route('backend.product-shops.create'))
        ->post(route('backend.product-shops.store'), shopPayload(['stock_tracking_mode' => 'invalid']))
        ->assertSessionHasErrors(['stock_tracking_mode']);

    expect(ProductShop::count())->toBe(0);
});

it('utilise « shop » par défaut pour le mode de suivi du stock', function () {
    $admin = shopsAdmin();

    $shop = createShop($this, $admin, ['code' => 'STM-DEF']);

    expect($shop->fresh()->stock_tracking_mode->value)->toBe('shop');
});

it('refuse un code en doublon ou invalide', function () {
    $admin = shopsAdmin();
    $payload = shopPayload(['code' => 'COT-TEST']);

    $this->actingAs($admin)->post(route('backend.product-shops.store'), $payload)
        ->assertRedirect()
        ->assertSessionHas('success');

    // Doublon
    $duplicate = shopPayload([
        'code' => 'COT-TEST',
        'translations' => [
            ['lang_id' => Lang::where('code', 'fr')->value('id'), 'name' => 'Doublon FR '.uniqid(), 'description' => null],
            ['lang_id' => Lang::where('code', 'en')->value('id'), 'name' => 'Duplicate EN '.uniqid(), 'description' => null],
        ],
    ]);

    $this->actingAs($admin)
        ->from(route('backend.product-shops.create'))
        ->post(route('backend.product-shops.store'), $duplicate)
        ->assertSessionHasErrors(['code']);

    // Format invalide
    $this->actingAs($admin)
        ->from(route('backend.product-shops.create'))
        ->post(route('backend.product-shops.store'), shopPayload(['code' => 'code invalide!']))
        ->assertSessionHasErrors(['code']);

    expect(ProductShop::count())->toBe(1);
});

it('ne conserve qu’une seule boutique par défaut (bascule)', function () {
    $admin = shopsAdmin();

    $first = createShop($this, $admin, ['status' => 'active', 'is_default' => true, 'code' => 'DEF-A']);
    expect($first->fresh()->is_default)->toBeTrue();

    $second = createShop($this, $admin, ['status' => 'active', 'is_default' => true, 'code' => 'DEF-B']);

    expect($second->fresh()->is_default)->toBeTrue();
    expect($first->fresh()->is_default)->toBeFalse();
    expect(ProductShop::where('is_default', true)->count())->toBe(1);
});

it('refuse une boutique par défaut inactive', function () {
    $admin = shopsAdmin();

    $this->actingAs($admin)
        ->from(route('backend.product-shops.create'))
        ->post(route('backend.product-shops.store'), shopPayload([
            'status' => 'inactive',
            'is_default' => true,
        ]))
        ->assertSessionHasErrors(['is_default']);

    expect(ProductShop::count())->toBe(0);
});
it('ne permet pas de modifier le code après création', function () {
    $admin = shopsAdmin();
    $shop = createShop($this, $admin, ['code' => 'FIXE-01']);

    $payload = shopPayload([
        'code' => 'NOUVEAU-02',
        'translations' => [
            ['lang_id' => Lang::where('code', 'fr')->value('id'), 'name' => 'Nom modifié '.uniqid(), 'description' => null],
            ['lang_id' => Lang::where('code', 'en')->value('id'), 'name' => 'Updated name '.uniqid(), 'description' => null],
        ],
    ]);

    $this->actingAs($admin)
        ->put(route('backend.product-shops.update', ['productShop' => $shop->uuid]), $payload)
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($shop->fresh()->code)->toBe('FIXE-01');
});

it('retourne une 404 quand le slug ne correspond pas à la boutique', function () {
    $admin = shopsAdmin();
    $shop = createShop($this, $admin);

    $this->actingAs($admin)
        ->get(route('backend.product-shops.show', ['productShop' => $shop->uuid, 'slug' => 'slug-incorrect']))
        ->assertNotFound();
});

it('affiche le détail d’une boutique (show avec slug)', function () {
    $admin = shopsAdmin();
    $shop = createShop($this, $admin);
    $slug = $shop->active_translation?->slug ?? 'null';

    $this->actingAs($admin)
        ->get(route('backend.product-shops.show', ['productShop' => $shop->uuid, 'slug' => $slug]))
        ->assertOk();
});

it('affiche la page d’édition d’une boutique avec le code en lecture seule', function () {
    $admin = shopsAdmin();
    $shop = createShop($this, $admin, ['code' => 'EDIT-01']);

    $html = $this->actingAs($admin)
        ->get(route('backend.product-shops.edit', ['productShop' => $shop->uuid]))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('edit-shop-form');
    expect($html)->toContain('value="EDIT-01"');
    expect($html)->toContain('readonly');
});

it('refuse la suppression d’une boutique active', function () {
    $admin = shopsAdmin();
    $shop = createShop($this, $admin, ['status' => 'active', 'code' => 'ACT-01']);

    $this->actingAs($admin)
        ->from(route('backend.product-shops.index'))
        ->delete(route('backend.product-shops.destroy', ['productShop' => $shop->uuid]))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($shop->fresh()->trashed())->toBeFalse();
});
it('gère la corbeille, la restauration et la suppression définitive', function () {
    $admin = shopsAdmin();
    $shop = createShop($this, $admin, ['status' => 'inactive', 'code' => 'TRASH-01']);

    // Suppression temporaire
    $this->actingAs($admin)
        ->delete(route('backend.product-shops.destroy', ['productShop' => $shop->uuid]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($shop->fresh()->trashed())->toBeTrue();
    expect(ProductShopTranslation::onlyTrashed()->where('shop_id', $shop->id)->count())->toBe(2);

    // Corbeille
    $html = $this->actingAs($admin)
        ->get(route('backend.product-shops.trashed'))
        ->assertOk()
        ->getContent();
    expect($html)->toContain('product-shops-table');
    expect($html)->toContain($shop->code);

    // Restauration (restaure aussi les traductions)
    $this->actingAs($admin)
        ->patch(route('backend.product-shops.restore', ['uuid' => $shop->uuid]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($shop->fresh()->trashed())->toBeFalse();
    expect(ProductShopTranslation::where('shop_id', $shop->id)->count())->toBe(2);

    // Nouvelle suppression puis suppression définitive
    $this->actingAs($admin)
        ->delete(route('backend.product-shops.destroy', ['productShop' => $shop->uuid]))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->delete(route('backend.product-shops.force_destroy', ['uuid' => $shop->uuid]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(ProductShop::withTrashed()->where('uuid', $shop->uuid)->exists())->toBeFalse();
});

it('protège la dernière traduction d’une boutique', function () {
    $admin = shopsAdmin();
    $shop = createShop($this, $admin, ['code' => 'TRAD-01']);

    $translations = $shop->translations()->get();
    expect($translations)->toHaveCount(2);

    // Suppression d'une première traduction : autorisée
    $this->actingAs($admin)
        ->delete(route('backend.product-shop-translations.destroy', ['uuid' => $translations[0]->uuid]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($shop->translations()->count())->toBe(1);

    // Suppression de la dernière traduction active : refusée
    $remaining = $shop->translations()->firstOrFail();

    $this->actingAs($admin)
        ->delete(route('backend.product-shop-translations.destroy', ['uuid' => $remaining->uuid]))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($shop->translations()->count())->toBe(1);
});

it('respecte les droits par rôle sur les actions sensibles', function () {
    $admin = shopsAdmin();
    $shop = createShop($this, $admin, ['status' => 'inactive', 'code' => 'RBAC-01']);
    $translation = $shop->translations()->firstOrFail();

    $moderator = shopsModerator();

    // Actions de lecture / écriture autorisées
    $this->actingAs($moderator)->get(route('backend.product-shops.index'))->assertOk();
    $this->actingAs($moderator)->get(route('backend.product-shops.create'))->assertOk();

    // Actions sensibles interdites
    $this->actingAs($moderator)
        ->patch(route('backend.product-shops.change_status', ['productShop' => $shop->uuid]), ['status' => 'active'])
        ->assertForbidden();

    $this->actingAs($moderator)
        ->delete(route('backend.product-shops.destroy', ['productShop' => $shop->uuid]))
        ->assertForbidden();

    $this->actingAs($moderator)
        ->get(route('backend.product-shops.trashed'))
        ->assertForbidden();

    $this->actingAs($moderator)
        ->patch(route('backend.product-shops.restore', ['uuid' => $shop->uuid]))
        ->assertForbidden();

    $this->actingAs($moderator)
        ->delete(route('backend.product-shops.force_destroy', ['uuid' => $shop->uuid]))
        ->assertForbidden();

    $this->actingAs($moderator)
        ->delete(route('backend.product-shop-translations.destroy', ['uuid' => $translation->uuid]))
        ->assertForbidden();
});

it('n’affiche aucune clé de langue brute dans les messages de validation', function () {
    $admin = shopsAdmin();

    $response = $this->actingAs($admin)
        ->from(route('backend.product-shops.create'))
        ->post(route('backend.product-shops.store'), shopPayload(['code' => 'code invalide!']));

    $response->assertSessionHasErrors(['code']);
    $codeMessage = session('errors')->first('code');

    expect($codeMessage)->toBeString()->not->toBeEmpty();
    expect($codeMessage)->not->toContain('shops-messages-validation');
    expect($codeMessage)->not->toContain('code.regex');
});
