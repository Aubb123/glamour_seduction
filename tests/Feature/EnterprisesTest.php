<?php

declare(strict_types=1);

use App\Models\Enterprise;
use App\Models\EnterpriseTranslation;
use App\Models\GeoCountry;
use App\Models\GeoDivision;
use App\Models\Lang;
use App\Models\User;
use Database\Seeders\CloudFolderSeeder;
use Database\Seeders\CloudPlatformSeeder;
use Database\Seeders\GeoContinentSeeder;
use Database\Seeders\GeoCountrySeeder;
use Database\Seeders\GeoDivisionSeeder;
use Database\Seeders\GeoDivisionTypeSeeder;
use Database\Seeders\GeoDivisionTypeTranslationSeeder;
use Database\Seeders\GeoDivisionTranslationSeeder;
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
    $this->seed(GeoDivisionTypeTranslationSeeder::class);
    $this->seed(GeoDivisionSeeder::class);
    $this->seed(GeoDivisionTranslationSeeder::class);
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(CloudPlatformSeeder::class);
    $this->seed(CloudFolderSeeder::class);
    bootV1WebRoutes();
});

function enterprisesAdmin(): User
{
    $country = GeoCountry::where('code', 'BEN')->firstOrFail();
    $divisionId = GeoDivision::value('id');

    $admin = User::create([
        'country_id' => $country->id,
        'division_id' => $divisionId,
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

function enterprisePayload(array $overrides = []): array
{
    $langFr = Lang::where('code', 'fr')->firstOrFail();
    $langEn = Lang::where('code', 'en')->firstOrFail();
    $divisionId = GeoDivision::value('id');
    $uid = uniqid();

    return array_merge([
        'division_id' => $divisionId,
        'code' => 'ent-'.strtolower($uid),
        'email' => 'contact'.$uid.'@example.com',
        'phone' => '+22997'.$uid,
        'website' => 'https://'.$uid.'.example',
        'status' => 'pending',
        'translations' => [
            ['lang_id' => $langFr->id, 'name' => 'Entreprise '.$uid, 'description' => 'Description FR.'],
            ['lang_id' => $langEn->id, 'name' => 'Enterprise '.$uid, 'description' => 'English description.'],
        ],
    ], $overrides);
}

it('liste les entreprises avec DataTables', function () {
    $admin = enterprisesAdmin();

    $html = $this->actingAs($admin)
        ->get(route('backend.enterprises.index'))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('enterprises-table');
});

it('affiche la page de création', function () {
    $admin = enterprisesAdmin();

    $this->actingAs($admin)
        ->get(route('backend.enterprises.create'))
        ->assertOk();
});

it('crée une entreprise avec traductions EN et FR', function () {
    $admin = enterprisesAdmin();

    $this->actingAs($admin)
        ->post(route('backend.enterprises.store'), enterprisePayload())
        ->assertRedirect()
        ->assertSessionHas('success');

    $enterprise = Enterprise::firstOrFail();
    expect($enterprise->translations()->count())->toBe(2);
});

it('refuse un code déjà utilisé', function () {
    $admin = enterprisesAdmin();

    $payload = enterprisePayload();
    $this->actingAs($admin)->post(route('backend.enterprises.store'), $payload)->assertSessionHas('success');

    $langFr = Lang::where('code', 'fr')->firstOrFail();
    $langEn = Lang::where('code', 'en')->firstOrFail();
    $uid = uniqid();

    $this->actingAs($admin)
        ->from(route('backend.enterprises.create'))
        ->post(route('backend.enterprises.store'), array_merge($payload, [
            'translations' => [
                ['lang_id' => $langFr->id, 'name' => 'Autre '.$uid, 'description' => 'FR.'],
                ['lang_id' => $langEn->id, 'name' => 'Other '.$uid, 'description' => 'EN.'],
            ],
        ]))
        ->assertSessionHasErrors(['code']);

    expect(Enterprise::count())->toBe(1);
});

it('refuse un code réservé', function () {
    $admin = enterprisesAdmin();

    $this->actingAs($admin)
        ->from(route('backend.enterprises.create'))
        ->post(route('backend.enterprises.store'), enterprisePayload(['code' => 'admin']))
        ->assertSessionHasErrors(['code']);
});

it('refuse une description vide dans chaque langue', function () {
    $admin = enterprisesAdmin();

    $langFr = Lang::where('code', 'fr')->firstOrFail();
    $langEn = Lang::where('code', 'en')->firstOrFail();
    $uid = uniqid();

    $this->actingAs($admin)
        ->from(route('backend.enterprises.create'))
        ->post(route('backend.enterprises.store'), enterprisePayload([
            'translations' => [
                ['lang_id' => $langFr->id, 'name' => 'Entreprise '.$uid, 'description' => ''],
                ['lang_id' => $langEn->id, 'name' => 'Enterprise '.$uid, 'description' => 'EN.'],
            ],
        ]))
        ->assertSessionHasErrors(['translations.0.description']);
});

it('accepte deux entreprises avec le même nom (slugs différents)', function () {
    $admin = enterprisesAdmin();

    $langFr = Lang::where('code', 'fr')->firstOrFail();
    $langEn = Lang::where('code', 'en')->firstOrFail();

    $this->actingAs($admin)->post(route('backend.enterprises.store'), enterprisePayload([
        'translations' => [
            ['lang_id' => $langFr->id, 'name' => 'Même Nom', 'description' => 'FR.'],
            ['lang_id' => $langEn->id, 'name' => 'Same Name', 'description' => 'EN.'],
        ],
    ]))->assertSessionHas('success');

    $this->actingAs($admin)->post(route('backend.enterprises.store'), enterprisePayload([
        'translations' => [
            ['lang_id' => $langFr->id, 'name' => 'Même Nom', 'description' => 'FR.'],
            ['lang_id' => $langEn->id, 'name' => 'Same Name', 'description' => 'EN.'],
        ],
    ]))->assertSessionHas('success');

    $slugs = EnterpriseTranslation::where('name', 'Même Nom')->pluck('slug')->all();
    expect(count($slugs))->toBe(2);
    expect($slugs[0])->not->toBe($slugs[1]);
});

it('modifie le code et les traductions', function () {
    $admin = enterprisesAdmin();

    $this->actingAs($admin)->post(route('backend.enterprises.store'), enterprisePayload());
    $enterprise = Enterprise::firstOrFail();

    $langFr = Lang::where('code', 'fr')->firstOrFail();
    $langEn = Lang::where('code', 'en')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('backend.enterprises.update', ['enterprise' => $enterprise->uuid]), enterprisePayload([
            'code' => 'ent-updated-'.uniqid(),
            'translations' => [
                ['lang_id' => $langFr->id, 'name' => 'Nouveau Nom', 'description' => 'Nouvelle description FR.'],
                ['lang_id' => $langEn->id, 'name' => 'New Name', 'description' => 'New English description.'],
            ],
        ]))
        ->assertSessionHas('success');

    expect($enterprise->fresh()->active_translation?->name)->toBe('Nouveau Nom');
});

it('supprime, restaure puis supprime définitivement', function () {
    $admin = enterprisesAdmin();

    $enterprise = Enterprise::factory()->create();

    $this->actingAs($admin)
        ->delete(route('backend.enterprises.destroy', ['enterprise' => $enterprise->uuid]))
        ->assertSessionHas('success');

    expect(Enterprise::onlyTrashed()->count())->toBe(1);

    $this->actingAs($admin)
        ->patch(route('backend.enterprises.restore', ['uuid' => $enterprise->uuid]))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->delete(route('backend.enterprises.destroy', ['enterprise' => $enterprise->uuid]))
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->delete(route('backend.enterprises.force_destroy', ['uuid' => $enterprise->uuid]))
        ->assertSessionHas('success');

    expect(Enterprise::withTrashed()->count())->toBe(0);
});

it('retourne une 404 quand le slug ne correspond pas', function () {
    $admin = enterprisesAdmin();

    $this->actingAs($admin)->post(route('backend.enterprises.store'), enterprisePayload());
    $enterprise = Enterprise::firstOrFail();

    $this->actingAs($admin)
        ->get(route('backend.enterprises.show', ['enterprise' => $enterprise->uuid, 'slug' => 'slug-incorrect']))
        ->assertNotFound();
});

it('filtre les entreprises par statut', function () {
    $admin = enterprisesAdmin();

    Enterprise::factory()->active()->create();
    Enterprise::factory()->pending()->create();

    $this->actingAs($admin)
        ->get(route('backend.enterprises.index', ['status' => 'active']))
        ->assertOk();
});

it('traduit le nom dans la langue courante', function () {
    $admin = enterprisesAdmin();

    $this->actingAs($admin)->post(route('backend.enterprises.store'), enterprisePayload());

    $enterprise = Enterprise::withActiveTranslation()->firstOrFail();

    expect($enterprise->active_translation?->name)->toContain('Enterprise');
});