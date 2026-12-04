<?php

return [
    'shopLocations' => [
        'shop_id' => [
            'required' => 'The shop is required.',
            'integer' => 'The shop must be a valid identifier.',
            'exists' => 'The selected shop does not exist.',
        ],
        'parent_id' => [
            'integer' => 'The parent location must be a valid identifier.',
            'exists' => 'The selected parent location does not exist.',
            'trashed' => 'The parent location is in the trash.',
            'same_shop' => 'The parent location must belong to the same shop.',
            'self' => 'A location cannot be its own parent.',
            'cycle' => 'The assignment would create a loop in the hierarchy.',
        ],
        'type' => [
            'required' => 'The location type is required.',
            'in' => 'The selected location type is invalid.',
        ],
        'status' => [
            'required' => 'The location status is required.',
            'in' => 'The selected status is invalid.',
        ],
        'code' => [
            'required' => 'The location code is required.',
            'string' => 'The code must be a string.',
            'max' => 'The code may not be greater than 30 characters.',
            'regex' => 'The code may only contain uppercase letters, digits, hyphens or underscores.',
            'unique' => 'This code is already used by another location of the same shop (including the trash).',
        ],
        'sort_order' => [
            'required' => 'The sort order is required.',
            'integer' => 'The sort order must be an integer.',
            'min' => 'The sort order must be at least 0.',
            'unique' => 'This sort order is already used by another location of the same shop.',
        ],
        'notes' => [
            'string' => 'The notes must be a string.',
            'max' => 'The notes may not be greater than :max characters.',
        ],
        'translations' => [
            'required' => 'Translations are required.',
            'array' => 'Translations must be an array.',
            'lang_id' => [
                'required' => 'The language is required for each translation.',
                'exists' => 'The selected language does not exist.',
                'duplicate' => 'A language cannot appear more than once in the translations.',
            ],
            'name' => [
                'required' => 'The name is required for each translation.',
                'string' => 'The name must be a string.',
                'max' => 'The name may not be greater than 150 characters.',
                'unique_in_shop' => 'This name is already used by another location of the same shop for this language (including the trash).',
            ],
            'slug' => [
                'required' => 'The slug is required for each translation.',
                'string' => 'The slug must be a string.',
                'max' => 'The slug may not be greater than 255 characters.',
                'unique' => 'The slug must be unique for each language.',
            ],
            'description' => [
                'required' => 'The description is required.',
                'string' => 'The description must be a string.',
            ],
        ],
        'not_found' => 'The location was not found.',
    ],
];