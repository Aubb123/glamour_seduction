<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Enterprise;
use App\Models\EnterpriseTranslation;
use App\Models\GeoDivision;
use App\Models\Lang;
use Illuminate\Database\Seeder;

class EnterpriseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Entreprises de démonstration (données fictives uniquement).
     */
    public function run(): void
    {
        $divisionId = GeoDivision::query()->value('id');

        if (! $divisionId) {
            $this->command->error('Aucune division trouvée, impossible de créer les entreprises.'."\n");

            return;
        }

        $enterprises = [
            [
                'code' => 'acme',
                'email' => 'contact@acme.example',
                'phone' => '+22997000001',
                'website' => 'https://acme.example',
                'status' => 'active',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Acme Bénin', 'description' => 'Entreprise fictive de démonstration (Bénin).'],
                    ['lang_code' => 'en', 'name' => 'Acme Benin', 'description' => 'Fictional demo enterprise (Benin).'],
                ],
            ],
            [
                'code' => 'delta-shop',
                'email' => 'contact@deltashop.example',
                'phone' => '+22997000002',
                'website' => 'https://deltashop.example',
                'status' => 'pending',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Delta Shop', 'description' => 'Entreprise fictive en attente de validation.'],
                    ['lang_code' => 'en', 'name' => 'Delta Shop', 'description' => 'Fictional enterprise awaiting validation.'],
                ],
            ],
            [
                'code' => 'fidjrossi',
                'email' => 'contact@fidjrossi.example',
                'phone' => '+22997000003',
                'website' => 'https://fidjrossi.example',
                'status' => 'inactive',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Fidjrossi SARL', 'description' => 'Entreprise fictive désactivée.'],
                    ['lang_code' => 'en', 'name' => 'Fidjrossi SARL', 'description' => 'Fictional disabled enterprise.'],
                ],
            ],
            [
                'code' => 'global-tech',
                'email' => 'contact@globaltech.example',
                'phone' => '+22997000004',
                'website' => 'https://globaltech.example',
                'status' => 'suspended',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Global Tech', 'description' => 'Entreprise fictive suspendue.'],
                    ['lang_code' => 'en', 'name' => 'Global Tech', 'description' => 'Fictional suspended enterprise.'],
                ],
            ],
        ];

        foreach ($enterprises as $data) {

            $translations = $data['translations'];
            unset($data['translations']);

            $enterprise = Enterprise::create([
                'division_id' => $divisionId,
                'code' => $data['code'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'website' => $data['website'],
                'status' => $data['status'],
            ]);

            foreach ($translations as $translation) {

                $lang = Lang::where('code', $translation['lang_code'])->where('is_active', 1)->first();

                if (! $lang) {
                    $this->command->error('Langue non trouvée pour le code : '.$translation['lang_code']."\n");

                    continue;
                }

                EnterpriseTranslation::create([
                    'enterprise_id' => $enterprise->id,
                    'lang_id' => $lang->id,
                    'name' => $translation['name'],
                    'description' => $translation['description'],
                ]);
            }
        }
    }
}