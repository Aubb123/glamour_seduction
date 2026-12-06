<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment Gateways
    |--------------------------------------------------------------------------
    |
    | Les secrets des passerelles de paiement NE DOIVENT JAMAIS être stockés
    | en base (tables `payment_methods` / `payment_method_translations`) ni dans
    | le champ `others`. Ils sont lus exclusivement depuis l'environnement (.env).
    |
    | La table `payment_methods` ne conserve que la clé publique (`key_public`)
    | et des options non sensibles (`others`).
    |
    */

    'drivers' => [

        'fedapay' => [
            'secret' => env('PAYMENT_FEDAPAY_SECRET'),
            'secret_test' => env('PAYMENT_FEDAPAY_SECRET_TEST'),
        ],

        'kkiapay' => [
            'secret' => env('PAYMENT_KKIAPAY_SECRET'),
            'secret_test' => env('PAYMENT_KKIAPAY_SECRET_TEST'),
        ],

    ],

];