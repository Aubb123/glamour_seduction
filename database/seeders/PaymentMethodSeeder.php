<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Lang;
use App\Models\PaymentMethod;
use App\Models\PaymentMethodTranslation;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Méthodes de base pour le Bénin. Aucune clé réelle n'est stockée :
     * les méthodes en ligne restent inactives et sans clé publique.
     */
    public function run(): void
    {
        $methods = [
            [
                'code' => 'cash',
                'type' => 'cash',
                'driver' => null,
                'mode' => 'test',
                'key_public' => null,
                'others' => null,
                'status' => 'inactive',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'Cash à la livraison', 'description' => 'Payez en espèces à la réception de votre commande.'],
                    ['lang_code' => 'en', 'name' => 'Cash on delivery',  'description' => 'Pay in cash when you receive your order.'],
                ],
            ],
            [
                'code' => 'fedapay',
                'type' => 'online',
                'driver' => 'fedapay',
                'mode' => 'test',
                'key_public' => null,
                'others' => null,
                'status' => 'inactive',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'FedaPay', 'description' => 'Paiement en ligne sécurisé via FedaPay (Mobile Money, carte bancaire).'],
                    ['lang_code' => 'en', 'name' => 'FedaPay', 'description' => 'Secure online payment via FedaPay (Mobile Money, bank card).'],
                ],
            ],
            [
                'code' => 'kkiapay',
                'type' => 'online',
                'driver' => 'kkiapay',
                'mode' => 'test',
                'key_public' => null,
                'others' => null,
                'status' => 'inactive',
                'translations' => [
                    ['lang_code' => 'fr', 'name' => 'KKiaPay', 'description' => 'Paiement en ligne sécurisé via KKiaPay (Mobile Money, carte bancaire).'],
                    ['lang_code' => 'en', 'name' => 'KKiaPay', 'description' => 'Secure online payment via KKiaPay (Mobile Money, bank card).'],
                ],
            ],
        ];

        foreach ($methods as $data) {

            $translations = $data['translations'];
            unset($data['translations']);

            // Créer la méthode de paiement
            $method = PaymentMethod::create([
                'code' => $data['code'],
                'type' => $data['type'],
                'driver' => $data['driver'],
                'mode' => $data['mode'],
                'key_public' => $data['key_public'],
                'others' => $data['others'],
                'status' => $data['status'],
            ]);

            // Créer les traductions
            foreach ($translations as $translation) {

                $lang = Lang::where('code', $translation['lang_code'])->where('is_active', 1)->first();

                if (! $lang) {
                    $this->command->error('Langue non trouvée pour le code : '.$translation['lang_code']."\n");

                    continue;
                }

                PaymentMethodTranslation::create([
                    'payment_method_id' => $method->id,
                    'lang_id' => $lang->id,
                    'name' => $translation['name'],
                    'description' => $translation['description'],
                ]);
            }
        }
    }
}