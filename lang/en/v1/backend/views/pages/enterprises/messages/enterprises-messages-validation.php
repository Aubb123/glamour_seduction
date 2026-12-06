<?php

return [

    'enterprises' => [

        // ── payment/enterprises fields ──
        'division_id' => [
            'required' => 'The division is required.',
            'integer' => 'The division must be a valid identifier.',
            'exists' => 'The selected division does not exist.',
        ],
        'code' => [
            'required' => 'The code is required.',
            'string' => 'The code must be a string.',
            'max' => 'The code may not be greater than 30 characters.',
            'regex' => 'The code may only contain lowercase letters, digits and hyphens, and must start with a letter or a digit.',
            'reserved' => 'This code is reserved and cannot be used.',
            'unique' => 'This code is already taken.',
        ],
        'email' => [
            'required' => 'The email is required.',
            'email' => 'The email must be a valid address.',
            'max' => 'The email may not be greater than 150 characters.',
        ],
        'phone' => [
            'required' => 'The phone is required.',
            'string' => 'The phone must be a string.',
            'max' => 'The phone may not be greater than 30 characters.',
            'regex' => 'The phone number is not valid.',
        ],
        'website' => [
            'url' => 'The website must be a valid URL.',
            'max' => 'The website may not be greater than 255 characters.',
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
                'exists' => 'The selected language does not exist.',
                'duplicate' => 'The same language may not be submitted more than once.',
            ],
            'name' => [
                'required' => 'The name is required for each translation.',
                'string' => 'The name must be a string.',
                'max' => 'The name may not be greater than 150 characters.',
            ],
            'description' => [
                'required' => 'The description is required for each translation.',
                'string' => 'The description must be a string.',
                'max' => 'The description may not be greater than 1000 characters.',
            ],
        ],

        'not_found' => 'The enterprise was not found.',
    ],
];