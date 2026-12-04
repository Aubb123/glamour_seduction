<?php

declare(strict_types=1);

use App\Models\GeoCountry;
use App\Models\GeoDivision;
use App\Models\Lang;
use App\Models\ProductShop;
use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationTranslation;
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
 * Module Boutique — Emplacements de boutique (`product-shop-locations`) et leurs traductions.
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

function shopsLocationAdmin(): User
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

function shopsLocationModerator(): User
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

function shopLocationPayload(array $overrides = []): array
{
    $langFr = Lang::where('code', 'fr')->firstOrFail();
    $langEn = Lang::where('code', 'en')->firstOrFail();
    $shop = ProductShop::firstOrFail();
    $uid = strtoupper(uniqid());

    return array_merge([
        'shop_id' => $shop->id,
        'code' => 'SH-'.substr($uid, -8),
        'type' => 'shelf',
        'sort_order' => random_int(1, 1000000000),
        'status' => 'inactive',
        'notes' => 'Notes de test.',
        'translations' => [
            ['lang_id' => $langFr->id, 'name' => 'Emplacement '.$uid, 'description' => 'Description FR.'],
            ['lang_id' => $langEn->id, 'name' => 'Location '.$uid, 'description' => 'Description EN.'],
        ],
    ], $overrides);
}

function createShopLocation($test, User $admin, array $overrides = []): ProductShopLocation
{
    $test->actingAs($admin)->post(route('backend.product-shop-locations.store'), shopLocationPayload($overrides));

    return ProductShopLocation::latest('id')->firstOrFail();
}

it('liste les emplacements avec DataTables', function () {
    $admin = shopsLocationAdmin();

    $html = $this->actingAs($admin)
        ->get(route('backend.product-shop-locations.index'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('product-shop-locations-table');
    expect($html)->toContain("$('#product-shop-locations-table').DataTable");
});

it('affiche la page de création d\'un emplacement', function () {
    $admin = shopsLocationAdmin();

    $html = $this->actingAs($admin)
        ->get(route('backend.product-shop-locations.create'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('create-location-form');
    expect($html)->toContain('translations[fr][name]');
    expect($html)->toContain('translations[en][name]');
});

it('crée un emplacement avec ses traductions', function () {
    $admin = shopsLocationAdmin();

    $this->actingAs($admin)
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload())
        ->assertRedirect()
        ->assertSessionHas('success');

    $location = ProductShopLocation::firstOrFail();
    expect($location->translations()->count())->toBe(2);
    expect($location->code)->toBeString();
    expect($location->status->value)->toBe('inactive');
});

it('refuse un code en doublon', function () {
    $admin = shopsLocationAdmin();
    $payload = shopLocationPayload(['code' => 'DUP-01']);

    $this->actingAs($admin)->post(route('backend.product-shop-locations.store'), $payload)
        ->assertRedirect()
        ->assertSessionHas('success');

    $duplicate = shopLocationPayload([
        'code' => 'DUP-01',
        'translations' => [
            ['lang_id' => Lang::where('code', 'fr')->value('id'), 'name' => 'Doublon FR '.uniqid(), 'description' => null],
            ['lang_id' => Lang::where('code', 'en')->value('id'), 'name' => 'Duplicate EN '.uniqid(), 'description' => null],
        ],
    ]);

    $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.create'))
        ->post(route('backend.product-shop-locations.store'), $duplicate)
        ->assertSessionHasErrors(['code']);
});

it('gère la corbeille, la restauration et la suppression définitive', function () {
    $admin = shopsLocationAdmin();
    $location = createShopLocation($this, $admin, ['status' => 'inactive', 'code' => 'TRASH-01']);

    // Suppression temporaire
    $this->actingAs($admin)
        ->delete(route('backend.product-shop-locations.destroy', ['productShopLocation' => $location->uuid]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($location->fresh()->trashed())->toBeTrue();
    expect(ProductShopLocationTranslation::onlyTrashed()->where('location_id', $location->id)->count())->toBe(2);

    // Corbeille
    $html = $this->actingAs($admin)
        ->get(route('backend.product-shop-locations.trashed'))
        ->assertOk()
        ->getContent();
    expect($html)->toContain('product-shop-locations-table');

    // Restauration
    $this->actingAs($admin)
        ->patch(route('backend.product-shop-locations.restore', ['uuid' => $location->uuid]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($location->fresh()->trashed())->toBeFalse();

    // Suppression définitive
    $this->actingAs($admin)
        ->delete(route('backend.product-shop-locations.destroy', ['productShopLocation' => $location->uuid]))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->delete(route('backend.product-shop-locations.force_destroy', ['uuid' => $location->uuid]))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(ProductShopLocation::withTrashed()->where('uuid', $location->uuid)->exists())->toBeFalse();
});

it('respecte les droits par rôle sur les actions sensibles', function () {
    $admin = shopsLocationAdmin();
    $location = createShopLocation($this, $admin, ['status' => 'inactive', 'code' => 'RBAC-01']);

    $moderator = shopsLocationModerator();

    // Actions de lecture / écriture autorisées
    $this->actingAs($moderator)->get(route('backend.product-shop-locations.index'))->assertOk();
    $this->actingAs($moderator)->get(route('backend.product-shop-locations.create'))->assertOk();

    // Actions sensibles interdites
    $this->actingAs($moderator)
        ->patch(route('backend.product-shop-locations.activate', ['productShopLocation' => $location->uuid]))
        ->assertForbidden();

    $this->actingAs($moderator)
        ->delete(route('backend.product-shop-locations.destroy', ['productShopLocation' => $location->uuid]))
        ->assertForbidden();

    $this->actingAs($moderator)
        ->get(route('backend.product-shop-locations.trashed'))
        ->assertForbidden();
});

it("pré-remplit le prochain ordre d'affichage global", function () {
    $admin = shopsLocationAdmin();

    createShopLocation($this, $admin, ['sort_order' => 40]);

    $html = $this->actingAs($admin)
        ->get(route('backend.product-shop-locations.create'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('value="41"');
});

it('refuse un sort_order déjà utilisé dans la même boutique mais l\'accepte dans une autre', function () {
    $admin = shopsLocationAdmin();
    $first = ProductShop::firstOrFail();
    $second = ProductShop::skip(1)->firstOrFail();

    createShopLocation($this, $admin, ['shop_id' => $first->id, 'sort_order' => 500]);

    $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.create'))
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload([
            'shop_id' => $first->id,
            'sort_order' => 500,
        ]))
        ->assertSessionHasErrors(['sort_order']);

    $this->actingAs($admin)
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload([
            'shop_id' => $second->id,
            'sort_order' => 500,
        ]))
        ->assertRedirect()
        ->assertSessionHas('success');
});

it('accepte le même nom dans deux boutiques mais le refuse deux fois dans la même', function () {
    $admin = shopsLocationAdmin();
    $first = ProductShop::firstOrFail();
    $second = ProductShop::skip(1)->firstOrFail();
    $langFr = Lang::where('code', 'fr')->value('id');
    $langEn = Lang::where('code', 'en')->value('id');

    $translations = [
        ['lang_id' => $langFr, 'name' => 'Zone Partagée', 'description' => 'Description de test.'],
        ['lang_id' => $langEn, 'name' => 'Shared Zone', 'description' => 'Description de test.'],
    ];

    $this->actingAs($admin)
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload(['shop_id' => $first->id, 'translations' => $translations]))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload(['shop_id' => $second->id, 'translations' => $translations]))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.create'))
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload(['shop_id' => $first->id, 'translations' => $translations]))
        ->assertSessionHasErrors(['translations.0.name']);
});

it('refuse un code en doublon dans la même boutique (corbeille incluse) mais l\'accepte ailleurs', function () {
    $admin = shopsLocationAdmin();
    $first = ProductShop::firstOrFail();
    $second = ProductShop::skip(1)->firstOrFail();

    $location = createShopLocation($this, $admin, ['shop_id' => $first->id, 'code' => 'DUP-01']);

    $this->actingAs($admin)
        ->delete(route('backend.product-shop-locations.destroy', ['productShopLocation' => $location->uuid]))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.create'))
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload(['shop_id' => $first->id, 'code' => 'DUP-01']))
        ->assertSessionHasErrors(['code']);

    $this->actingAs($admin)
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload(['shop_id' => $second->id, 'code' => 'DUP-01']))
        ->assertSessionHas('success');
});

it('ne permet pas de modifier le code ni la boutique après création', function () {
    $admin = shopsLocationAdmin();
    $second = ProductShop::skip(1)->firstOrFail();

    $location = createShopLocation($this, $admin, ['code' => 'FIXE-01']);

    $this->actingAs($admin)
        ->put(route('backend.product-shop-locations.update', ['productShopLocation' => $location->uuid]), shopLocationPayload([
            'shop_id' => $second->id,
            'code' => 'NOUVEAU-02',
            'sort_order' => $location->sort_order,
            'translations' => $location->translations()->get()->map(fn ($translation) => [
                'lang_id' => $translation->lang_id,
                'name' => $translation->name,
                'description' => 'Description de test.',
            ])->all(),
        ]))
        ->assertRedirect()
        ->assertSessionHas('success');

    $fresh = $location->fresh();

    expect($fresh->code)->toBe('FIXE-01');
    expect($fresh->shop_id)->toBe($location->shop_id);
});

it("refuse un parent d'une autre boutique ou en corbeille", function () {
    $admin = shopsLocationAdmin();
    $first = ProductShop::firstOrFail();
    $second = ProductShop::skip(1)->firstOrFail();

    $foreignParent = createShopLocation($this, $admin, ['shop_id' => $second->id]);

    $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.create'))
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload([
            'shop_id' => $first->id,
            'parent_id' => $foreignParent->id,
        ]))
        ->assertSessionHasErrors(['parent_id']);

    $trashedParent = createShopLocation($this, $admin, ['shop_id' => $first->id]);

    $this->actingAs($admin)
        ->delete(route('backend.product-shop-locations.destroy', ['productShopLocation' => $trashedParent->uuid]))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.create'))
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload([
            'shop_id' => $first->id,
            'parent_id' => $trashedParent->id,
        ]))
        ->assertSessionHasErrors(['parent_id']);
});

it('refuse un parent égal à soi-même ou un cycle', function () {
    $admin = shopsLocationAdmin();

    $root = createShopLocation($this, $admin, ['type' => 'zone']);
    $child = createShopLocation($this, $admin, ['type' => 'shelf', 'parent_id' => $root->id]);

    $rootTranslations = $root->translations()->get()->map(fn ($translation) => [
        'lang_id' => $translation->lang_id,
        'name' => $translation->name,
        'description' => 'Description de test.',
    ])->all();

    // Self
    $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.edit', ['productShopLocation' => $root->uuid]))
        ->put(route('backend.product-shop-locations.update', ['productShopLocation' => $root->uuid]), shopLocationPayload([
            'shop_id' => $root->shop_id,
            'sort_order' => $root->sort_order,
            'parent_id' => $root->id,
            'translations' => $rootTranslations,
        ]))
        ->assertSessionHasErrors(['parent_id']);

    // Cycle (root rattaché à son propre enfant)
    $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.edit', ['productShopLocation' => $root->uuid]))
        ->put(route('backend.product-shop-locations.update', ['productShopLocation' => $root->uuid]), shopLocationPayload([
            'shop_id' => $root->shop_id,
            'sort_order' => $root->sort_order,
            'parent_id' => $child->id,
            'translations' => $rootTranslations,
        ]))
        ->assertSessionHasErrors(['parent_id']);

    expect($root->fresh()->parent_id)->toBeNull();
});

it('active et désactive un emplacement', function () {
    $admin = shopsLocationAdmin();
    $location = createShopLocation($this, $admin, ['status' => 'inactive']);

    $this->actingAs($admin)
        ->patch(route('backend.product-shop-locations.activate', ['productShopLocation' => $location->uuid]))
        ->assertSessionHas('success');

    expect($location->fresh()->status->value)->toBe('active');

    $this->actingAs($admin)
        ->patch(route('backend.product-shop-locations.deactivate', ['productShopLocation' => $location->uuid]))
        ->assertSessionHas('success');

    expect($location->fresh()->status->value)->toBe('inactive');
});

it('refuse la suppression d\'un emplacement actif ou ayant des enfants', function () {
    $admin = shopsLocationAdmin();

    $active = createShopLocation($this, $admin, ['status' => 'active', 'code' => 'ACT-01']);

    $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.index'))
        ->delete(route('backend.product-shop-locations.destroy', ['productShopLocation' => $active->uuid]))
        ->assertSessionHas('error');

    expect($active->fresh()->trashed())->toBeFalse();

    $parent = createShopLocation($this, $admin, ['type' => 'zone', 'code' => 'PAR-01']);
    createShopLocation($this, $admin, ['type' => 'shelf', 'parent_id' => $parent->id, 'code' => 'CHI-01']);

    $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.index'))
        ->delete(route('backend.product-shop-locations.destroy', ['productShopLocation' => $parent->uuid]))
        ->assertSessionHas('error');

    expect($parent->fresh()->trashed())->toBeFalse();
});

it('protège la dernière traduction d\'un emplacement', function () {
    $admin = shopsLocationAdmin();
    $location = createShopLocation($this, $admin);

    $translations = $location->translations()->get();
    expect($translations)->toHaveCount(2);

    $this->actingAs($admin)
        ->delete(route('backend.product-shop-location-translations.destroy', ['productShopLocationTranslation' => $translations[0]->uuid]))
        ->assertSessionHas('success');

    expect($location->fresh()->translations()->count())->toBe(1);

    $remaining = $location->fresh()->translations()->firstOrFail();

    $this->actingAs($admin)
        ->delete(route('backend.product-shop-location-translations.destroy', ['productShopLocationTranslation' => $remaining->uuid]))
        ->assertSessionHas('error');

    expect($location->fresh()->translations()->count())->toBe(1);
});

it('n\'affiche aucune clé de langue brute dans les messages de validation', function () {
    $admin = shopsLocationAdmin();

    $response = $this->actingAs($admin)
        ->from(route('backend.product-shop-locations.create'))
        ->post(route('backend.product-shop-locations.store'), shopLocationPayload(['code' => 'code invalide!']));

    $response->assertSessionHasErrors(['code']);

    $codeMessage = session('errors')->first('code');

    expect($codeMessage)->toBeString()->not->toBeEmpty();
    expect($codeMessage)->not->toContain('shop-locations-messages-validation');
    expect($codeMessage)->not->toContain('code.regex');
});