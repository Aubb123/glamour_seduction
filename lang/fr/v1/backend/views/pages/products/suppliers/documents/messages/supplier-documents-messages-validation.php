<?php

return [
    'supplier-documents' => [
        'type' => [
            'required' => 'Le type de document est obligatoire.',
            'in' => 'Le type de document sélectionné n\'est pas valide.',
        ],
        'number' => [
            'string' => 'Le numéro du document doit être une chaîne de caractères.',
            'max' => 'Le numéro du document ne peut pas dépasser 100 caractères.',
            'unique' => 'Ce numéro de document existe déjà pour ce fournisseur.',
        ],
        'issued_at' => [
            'date' => 'La date de délivrance doit être une date valide.',
        ],
        'expires_at' => [
            'date' => 'La date d\'expiration doit être une date valide.',
            'after_or_equal' => 'La date d\'expiration doit être postérieure ou égale à la date de délivrance.',
        ],
        'notes' => [
            'string' => 'Les notes doivent être une chaîne de caractères.',
            'max' => 'Les notes ne peuvent pas dépasser :max caractères.',
        ],
        'cloud_platform_uuid' => [
            'required' => 'Le champ plateforme cloud est obligatoire.',
            'exists' => 'La plateforme cloud sélectionnée n\'existe pas.',
        ],
        'files' => [
            'required' => 'Au moins un fichier est obligatoire.',
            'array' => 'Les fichiers doivent être un tableau.',
            'min' => 'Au moins :min fichier est obligatoire.',
            'max' => 'Vous ne pouvez pas envoyer plus de :max fichiers.',
            'file' => 'Chaque fichier doit être un fichier valide.',
            'mimes' => 'Chaque fichier doit être un PDF, JPG, PNG ou WEBP.',
            'max_size' => 'Chaque fichier ne peut pas dépasser :max Mo.',
        ],
    ],
];
