<?php

return [

    'payment-methods' => [

        // ── payment_methods fields ──
        'code' => [
            'required' => 'The code is required.',
            'string' => 'The code must be a string.',
            'max' => 'The code may not be greater than 30 characters.',
            'regex' => 'The code may only contain lowercase letters, digits and hyphens (e.g. cash, fedapay).',
            'unique' => 'This code is already taken.',
        ],
        'type' => [
            'required' => 'The type is required.',
            'in' => 'The selected type is invalid.',
        ],
        'driver' => [
            'required_if' => 'The driver is required for an online payment.',
            'in' => 'The selected driver is invalid.',
        ],
        'mode' => [
            'required' => 'The mode is required.',
            'in' => 'The selected mode is invalid.',
        ],
        'key_public' => [
            'required_if' => 'The public key is required for an online payment.',
            'string' => 'The public key must be a string.',
            'max' => 'The public key may not be greater than 255 characters.',
        ],
        'others' => [
            'invalid_json' => 'The configuration must be valid JSON.',
            'secret_forbidden' => 'The configuration contains forbidden keys (:keys). Never store a secret here; use the .env / config file.',
        ],
        'status' => [
            'required' => 'The status is required.',
            'in' => 'The selected status is invalid.',
        ],

        // ── Translations ──
        'translations' => [
            'required' => 'Translations are required.',
            'array' => 'Translations must be an array.',
            'lang_id' => [
                'required' => 'The language is required for each translation.',
                'distinct' => 'The same language may not be submitted more than once.',
                'duplicate' => 'The same language may not be submitted more than once.',
                'exists' => 'The selected language does not exist.',
            ],
            'name' => [
                'required' => 'The name is required for each translation.',
                'string' => 'The name must be a string.',
                'max' => 'The name may not be greater than 150 characters.',
                'unique' => 'The name must be unique for each language.',
            ],
            'description' => [
                'required' => 'The description is required for each translation.',
                'string' => 'The description must be a string.',
                'max' => 'The description may not be greater than 1000 characters.',
            ],
        ],

        'not_found' => 'The payment method was not found.',
    ],
];