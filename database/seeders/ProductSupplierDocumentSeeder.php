<?php

namespace Database\Seeders;

use App\Models\ProductSupplier;
use App\Models\ProductSupplierDocument;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSupplierDocumentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $supplier = ProductSupplier::where('code', 'SUP-001')->first();

        if (! $supplier) {
            $this->command?->warn('Aucun fournisseur SUP-001 trouvé : documents non créés.');

            return;
        }

        $user = User::query()->first();

        $documents = [
            [
                'type' => 'ifu',
                'number' => '3000123456',
                'issued_at' => '2023-01-15',
                'expires_at' => null,
                'is_verified' => true,
                'notes' => 'Identifiant fiscal unique de l\'entreprise.',
            ],
            [
                'type' => 'rccm',
                'number' => 'RB/COT/23/24/123',
                'issued_at' => '2023-06-01',
                'expires_at' => null,
                'is_verified' => false,
                'notes' => 'Registre du commerce.',
            ],
            [
                'type' => 'business_license',
                'number' => 'LIC-2024-0098',
                'issued_at' => '2024-01-10',
                'expires_at' => '2026-01-10',
                'is_verified' => false,
                'notes' => 'Licence commerciale (expire en 2026).',
            ],
        ];

        foreach ($documents as $data) {
            ProductSupplierDocument::create([
                'supplier_id' => $supplier->id,
                'user_id' => $user?->id,
                'type' => $data['type'],
                'number' => $data['number'],
                'issued_at' => $data['issued_at'],
                'expires_at' => $data['expires_at'],
                'is_verified' => $data['is_verified'],
                'verified_by' => $data['is_verified'] ? $user?->id : null,
                'verified_at' => $data['is_verified'] ? getDateTime() : null,
                'notes' => $data['notes'],
            ]);
        }
    }
}
