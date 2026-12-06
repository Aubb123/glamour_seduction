<?php

return [

    'enterprises' => [

        // ── Champs de enterprises ──
        'division_id' => [
            'required' => 'La division est obligatoire.',
            'integer' => 'La division doit être un identifiant valide.',
            'exists' => 'La division sélectionnée n\'existe pas.',
        ],
        'code' => [
            'required' => 'Le code est obligatoire.',
            'string' => 'Le code doit être une chaîne de caractères.',
            'max' => 'Le code ne peut pas dépasser 30 caractères.',
            'regex' => 'Le code ne peut contenir que des minuscules, des chiffres et des tirets, et doit commencer par une lettre ou un chiffre.',
            'reserved' => 'Ce code est réservé et ne peut pas être utilisé.',
            'unique' => 'Ce code est déjà utilisé.',
        ],
        'email' => [
            'required' => 'L\'email est obligatoire.',
            'email' => 'L\'email doit être une adresse valide.',
            'max' => 'L\'email ne peut pas dépasser 150 caractères.',
        ],
        'phone' => [
            'required' => 'Le téléphone est obligatoire.',
            'string' => 'Le téléphone doit être une chaîne de caractères.',
            'max' => 'Le téléphone ne peut pas dépasser 30 caractères.',
            'regex' => 'Le numéro de téléphone n\'est pas valide.',
        ],
        'website' => [
            'url' => 'Le site web doit être une URL valide.',
            'max' => 'Le site web ne peut pas dépasser 255 caractères.',
        ],
        'status' => [
            'required' => 'Le statut est obligatoire.',
            'in' => 'Le statut sélectionné n\'est pas valide.',
        ],

        // ── Traductions ──
        'translations' => [
            'required' => 'Les traductions sont obligatoires.',
            'array' => 'Les traductions doivent être un tableau.',
            'lang_id' => [
                'required' => 'La langue est requise pour chaque traduction.',
                'exists' => 'La langue sélectionnée n\'existe pas.',
                'duplicate' => 'Une même langue ne peut pas être soumise plusieurs fois.',
            ],
            'name' => [
                'required' => 'Le nom est requis pour chaque traduction.',
                'string' => 'Le nom doit être une chaîne de caractères.',
                'max' => 'Le nom ne peut pas dépasser 150 caractères.',
            ],
            'description' => [
                'required' => 'La description est requise pour chaque traduction.',
                'string' => 'La description doit être une chaîne de caractères.',
                'max' => 'La description ne peut pas dépasser 1000 caractères.',
            ],
        ],

        'not_found' => 'L\'entreprise n\'a pas été trouvée.',
    ],
];