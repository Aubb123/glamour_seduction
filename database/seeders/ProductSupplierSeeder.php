<?php

namespace Database\Seeders;

use App\Models\Currency;
use App\Models\GeoDivision;
use App\Models\GeoDivisionType;
use App\Models\ProductSupplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSupplierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Commune utilisée pour localiser les fournisseurs (Cotonou, Bénin)
        $communeType = GeoDivisionType::where('code', 'commune')->first();
        $cotonou = GeoDivision::where('division_type_id', $communeType?->id)
            ->whereHas('translations', fn ($query) => $query->where('name', 'Cotonou'))
            ->first();

        // Devise de facturation habituelle (Franc CFA), sinon première devise disponible
        $currency = Currency::where('code', 'XOF')->first() ?? Currency::query()->first();

        // Utilisateur ayant créé les fournisseurs (créateur automatique)
        $user = User::query()->first();

        $suppliers = [
            [
                'code' => 'SUP-001',
                'type' => 'company',
                'company_name' => 'SODIEX SARL',
                'contact_name' => 'Jean Adjovi',
                'city' => 'Cotonou',
                'address' => 'Zone industrielle de Fidjrossè, Cotonou',
                'latitude' => 6.3653600,
                'longitude' => 2.4183300,
                'phone' => '+22997000001',
                'phone_secondary' => '+22997000011',
                'email' => 'contact@sodiex.test',
                'website' => 'https://sodiex.test',
                'default_lead_time_days' => 7,
                'notes' => 'Fournisseur principal de matières premières.',
                'additional_info' => ['banque' => 'BOA', 'rib' => '00123456789'],
                'status' => 'active',
            ],
            [
                'code' => 'SUP-002',
                'type' => 'company',
                'company_name' => 'ETS GBAGUIDI',
                'contact_name' => 'Marcel GBAGUIDI',
                'city' => 'Porto-Novo',
                'address' => 'Avenue Jean Bayol, Porto-Novo',
                'latitude' => 6.4969000,
                'longitude' => 2.6289000,
                'phone' => '+22997000002',
                'phone_secondary' => null,
                'email' => 'ventes@gbaguidi.test',
                'website' => null,
                'default_lead_time_days' => 3,
                'notes' => 'Fournisseur secondaire pour la zone est du pays.',
                'additional_info' => null,
                'status' => 'active',
            ],
            [
                'code' => 'SUP-003',
                'type' => 'individual',
                'company_name' => null,
                'contact_name' => 'Awa Diallo',
                'city' => 'Cotonou',
                'address' => 'Akpakpa, Cotonou',
                'latitude' => 6.3700000,
                'longitude' => 2.4400000,
                'phone' => '+22997000003',
                'phone_secondary' => null,
                'email' => 'awa.diallo.test@example.com',
                'website' => null,
                'default_lead_time_days' => null,
                'notes' => 'Fournisseur particulier (artisan).',
                'additional_info' => null,
                'status' => 'inactive',
            ],
        ];

        foreach ($suppliers as $data) {
            ProductSupplier::updateOrCreate(
                ['code' => $data['code']],
                [
                    'division_id' => $cotonou?->id,
                    'currency_id' => $currency?->id,
                    'user_id' => $user?->id,
                    'type' => $data['type'],
                    'company_name' => $data['company_name'],
                    'contact_name' => $data['contact_name'],
                    'city' => $data['city'],
                    'address' => $data['address'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'phone' => $data['phone'],
                    'phone_secondary' => $data['phone_secondary'],
                    'email' => $data['email'],
                    'website' => $data['website'],
                    'default_lead_time_days' => $data['default_lead_time_days'],
                    'notes' => $data['notes'],
                    'additional_info' => $data['additional_info'],
                    'status' => $data['status'],
                ],
            );
        }
    }
}
