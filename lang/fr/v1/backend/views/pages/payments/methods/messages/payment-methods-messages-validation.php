<?php

return [

    'payment-methods' => [

        // ── Champs de payment_methods ──
        'code' => [
            'required' => 'Le code est obligatoire.',
            'string' => 'Le code doit être une chaîne de caractères.',
            'max' => 'Le code ne peut pas dépasser 30 caractères.',
            'regex' => 'Le code ne peut contenir que des minuscules, des chiffres et des tirets (ex: cash, fedapay).',
            'unique' => 'Ce code est déjà utilisé.',
        ],
        'type' => [
            'required' => 'Le type est obligatoire.',
            'in' => 'Le type sélectionné n\'est pas valide.',
        ],
        'driver' => [
            'required_if' => 'Le driver est obligatoire pour un paiement en ligne.',
            'in' => 'Le driver sélectionné n\'est pas valide.',
        ],
        'mode' => [
            'required' => 'Le mode est obligatoire.',
            'in' => 'Le mode sélectionné n\'est pas valide.',
        ],
        'key_public' => [
            'required_if' => 'La clé publique est obligatoire pour un paiement en ligne.',
            'string' => 'La clé publique doit être une chaîne de caractères.',
            'max' => 'La clé publique ne peut pas dépasser 255 caractères.',
        ],
        'others' => [
            'invalid_json' => 'La configuration doit être un JSON valide.',
            'secret_forbidden' => 'La configuration contient des clés interdites (:keys). Ne stockez jamais de secret ici ; utilisez le fichier .env / config.',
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
                'distinct' => 'Une même langue ne peut pas être soumise plusieurs fois.',
                'duplicate' => 'Une même langue ne peut pas être soumise plusieurs fois.',
                'exists' => 'La langue sélectionnée n\'existe pas.',
            ],
            'name' => [
                'required' => 'Le nom est requis pour chaque traduction.',
                'string' => 'Le nom doit être une chaîne de caractères.',
                'max' => 'Le nom ne peut pas dépasser 150 caractères.',
                'unique' => 'Le nom doit être unique pour chaque langue.',
            ],
            'description' => [
                'required' => 'La description est requise pour chaque traduction.',
                'string' => 'La description doit être une chaîne de caractères.',
                'max' => 'La description ne peut pas dépasser 1000 caractères.',
            ],
        ],

        'not_found' => 'Le moyen de paiement n\'a pas été trouvé.',
    ],
];