<?php

declare(strict_types=1);

use App\Enums\Payments\Methods\PaymentMethodMode;
use App\Enums\Payments\Methods\PaymentMethodStatus;
use App\Models\Lang;
use App\Models\PaymentMethod;
use App\Models\PaymentMethodTranslation;
use App\Models\User;
use Database\Seeders\CloudFolderSeeder;
use Database\Seeders\CloudPlatformSeeder;
use Database\Seeders\GeoContinentSeeder;
use Database\Seeders\GeoCountrySeeder;
use Database\Seeders\LangSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlatformVersionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Moyens de paiement (paiement) — CRUD, traductions, cohérences type/mode.
 */
beforeEach(function () {
    $this->seed(LangSeeder::class);
    $this->seed(SettingSeeder::class);
    $this->seed(PlatformVersionSeeder::class);
    $this->seed(GeoContinentSeeder::class);
    $this->seed(GeoCountrySeeder::class);
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(CloudPlatformSeeder::class);
    $this->seed(CloudFolderSeeder::class);
    bootV1WebRoutes();
});

function paymentMethodsAdmin(): User
{
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();

    $admin = User::create([
        'country_id' => $country->id,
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

function paymentMethodPayload(array $overrides = []): array
{
    $langFr = Lang::where('code', 'fr')->firstOrFail();
    $langEn = Lang::where('code', 'en')->firstOrFail();
    $uid = uniqid();

    return array_merge([
        'code' => 'pm-'.strtolower($uid),
        'type' => 'cash',
        'driver' => null,
        'mode' => 'test',
        'key_public' => null,
        'others' => null,
        'status' => 'inactive',
        'translations' => [
            ['lang_id' => $langFr->id, 'name' => 'Méthode '.$uid, 'description' => 'Description FR.'],
            ['lang_id' => $langEn->id, 'name' => 'Method '.$uid, 'description' => 'English description.'],
        ],
    ], $overrides);
}

it('liste les moyens de paiement avec DataTables', function () {
    $admin = paymentMethodsAdmin();

    $html = $this->actingAs($admin)
        ->get(route('backend.payment-methods.index'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('payment-methods-table');
});

it('affiche la page de création', function () {
    $admin = paymentMethodsAdmin();

    $this->actingAs($admin)
        ->get(route('backend.payment-methods.create'))
        ->assertOk();
});

it('crée une méthode avec traductions EN et FR', function () {
    $admin = paymentMethodsAdmin();

    $this->actingAs($admin)
        ->post(route('backend.payment-methods.store'), paymentMethodPayload())
        ->assertRedirect()
        ->assertSessionHas('success');

    $method = PaymentMethod::firstOrFail();
    expect($method->translations()->count())->toBe(2);
});

it('refuse un code déjà utilisé', function () {
    $admin = paymentMethodsAdmin();

    $payload = paymentMethodPayload();
    $this->actingAs($admin)->post(route('backend.payment-methods.store'), $payload)->assertSessionHas('success');

    $langFr = Lang::where('code', 'fr')->firstOrFail();
    $langEn = Lang::where('code', 'en')->firstOrFail();
    $uid = uniqid();

    $this->actingAs($admin)
        ->from(route('backend.payment-methods.create'))
        ->post(route('backend.payment-methods.store'), array_merge($payload, [
            'translations' => [
                ['lang_id' => $langFr->id, 'name' => 'Autre '.$uid, 'description' => 'FR.'],
                ['lang_id' => $langEn->id, 'name' => 'Other '.$uid, 'description' => 'EN.'],
            ],
        ]))
        ->assertSessionHasErrors(['code']);

    expect(PaymentMethod::count())->toBe(1);
});

it('exige un driver et une clé publique pour un paiement en ligne', function () {
    $admin = paymentMethodsAdmin();

    $this->actingAs($admin)
        ->from(route('backend.payment-methods.create'))
        ->post(route('backend.payment-methods.store'), paymentMethodPayload([
            'type' => 'online',
            'driver' => null,
            'key_public' => null,
        ]))
        ->assertSessionHasErrors(['driver', 'key_public']);

    expect(PaymentMethod::count())->toBe(0);
});

it('refuse un JSON invalide dans others', function () {
    $admin = paymentMethodsAdmin();

    $this->actingAs($admin)
        ->from(route('backend.payment-methods.create'))
        ->post(route('backend.payment-methods.store'), paymentMethodPayload([
            'others' => '{not-json',
        ]))
        ->assertSessionHasErrors(['others']);
});

it('refuse un secret dans others', function () {
    $admin = paymentMethodsAdmin();

    $this->actingAs($admin)
        ->from(route('backend.payment-methods.create'))
        ->post(route('backend.payment-methods.store'), paymentMethodPayload([
            'others' => '{"api_secret": "xxx"}',
        ]))
        ->assertSessionHasErrors(['others']);
});

it('interdit la suppression d\'une méthode active', function () {
    $admin = paymentMethodsAdmin();

    $method = PaymentMethod::factory()->active()->create();

    $this->actingAs($admin)
        ->from(route('backend.payment-methods.index'))
        ->delete(route('backend.payment-methods.destroy', ['paymentMethod' => $method->uuid]))
        ->assertSessionHas('error');

    expect(PaymentMethod::withTrashed()->count())->toBe(1);
});

it('interdit la désactivation de la dernière méthode active', function () {
    $admin = paymentMethodsAdmin();

    $method = PaymentMethod::factory()->active()->create();

    $this->actingAs($admin)
        ->from(route('backend.payment-methods.index'))
        ->patch(route('backend.payment-methods.deactivate', ['paymentMethod' => $method->uuid]))
        ->assertSessionHas('error');

    expect($method->fresh()->status)->toBe(PaymentMethodStatus::Active);
});

it('supprime, restaure puis supprime définitivement', function () {
    $admin = paymentMethodsAdmin();

    $method = PaymentMethod::factory()->create(); // inactive

    $this->actingAs($admin)
        ->delete(route('backend.payment-methods.destroy', ['paymentMethod' => $method->uuid]))
        ->assertSessionHas('success');

    expect(PaymentMethod::onlyTrashed()->count())->toBe(1);

    $this->actingAs($admin)
        ->patch(route('backend.payment-methods.restore', ['uuid' => $method->uuid]))
        ->assertSessionHas('success');

    expect(PaymentMethod::withTrashed()->count())->toBe(1);

    $this->actingAs($admin)
        ->delete(route('backend.payment-methods.destroy', ['paymentMethod' => $method->uuid]))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->delete(route('backend.payment-methods.force_destroy', ['uuid' => $method->uuid]))
        ->assertSessionHas('success');

    expect(PaymentMethod::withTrashed()->count())->toBe(0);
});

it('retourne une 404 quand le slug ne correspond pas', function () {
    $admin = paymentMethodsAdmin();

    $this->actingAs($admin)->post(route('backend.payment-methods.store'), paymentMethodPayload());
    $method = PaymentMethod::firstOrFail();

    $this->actingAs($admin)
        ->get(route('backend.payment-methods.show', ['paymentMethod' => $method->uuid, 'slug' => 'slug-incorrect']))
        ->assertNotFound();
});

it('change le mode test / live pour un paiement en ligne', function () {
    $admin = paymentMethodsAdmin();

    $method = PaymentMethod::factory()->create([
        'type' => 'online',
        'driver' => 'fedapay',
        'key_public' => 'pk_test_123',
        'mode' => PaymentMethodMode::Test->value,
    ]);

    $this->actingAs($admin)
        ->patch(route('backend.payment-methods.change_mode', ['paymentMethod' => $method->uuid]), [
            'mode' => 'live',
        ])
        ->assertSessionHas('success');

    expect($method->fresh()->mode)->toBe(PaymentMethodMode::Live);
});

it('traduit le nom dans la langue courante avec repli', function () {
    $admin = paymentMethodsAdmin();

    $this->actingAs($admin)->post(route('backend.payment-methods.store'), paymentMethodPayload());

    $method = PaymentMethod::withActiveTranslation()->firstOrFail();

    // La langue courante par défaut du test est 'en' (APP_LOCALE=en)
    expect($method->active_translation?->name)->toContain('Method');
});