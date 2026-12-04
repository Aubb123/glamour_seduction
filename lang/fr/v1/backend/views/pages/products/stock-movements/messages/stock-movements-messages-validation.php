<?php

return [
    'stockMovements' => [
        'type' => [
            'required' => 'Le type de mouvement est obligatoire.',
            'in' => 'Le type de mouvement sélectionné n\'est pas valide.',
        ],
        'product_variant_id' => [
            'required' => 'La variante est obligatoire.',
            'integer' => 'La variante doit être un identifiant valide.',
            'exists' => 'La variante sélectionnée n\'existe pas.',
        ],
        'warehouse_id' => [
            'required' => 'L\'entrepôt est obligatoire.',
            'integer' => 'L\'entrepôt doit être un identifiant valide.',
            'exists' => 'L\'entrepôt sélectionné n\'existe pas.',
        ],
        'location_id' => [
            'integer' => 'L\'emplacement doit être un identifiant valide.',
            'exists' => 'L\'emplacement sélectionné n\'existe pas.',
        ],
        'source_warehouse_id' => [
            'required' => 'L\'entrepôt source est obligatoire.',
            'integer' => 'L\'entrepôt source doit être un identifiant valide.',
            'exists' => 'L\'entrepôt source sélectionné n\'existe pas.',
        ],
        'destination_warehouse_id' => [
            'required' => 'L\'entrepôt destination est obligatoire.',
            'integer' => 'L\'entrepôt destination doit être un identifiant valide.',
            'exists' => 'L\'entrepôt destination sélectionné n\'existe pas.',
        ],
        'source_location_id' => [
            'integer' => 'L\'emplacement source doit être un identifiant valide.',
            'exists' => 'L\'emplacement source sélectionné n\'existe pas.',
        ],
        'destination_location_id' => [
            'integer' => 'L\'emplacement destination doit être un identifiant valide.',
            'exists' => 'L\'emplacement destination sélectionné n\'existe pas.',
        ],
        'quantity' => [
            'required' => 'La quantité est obligatoire.',
            'integer' => 'La quantité doit être un nombre entier.',
            'min' => 'La quantité doit être au minimum 1.',
        ],
        'quantity_delta' => [
            'required' => 'La variation est obligatoire.',
            'integer' => 'La variation doit être un nombre entier.',
            'not_in' => 'La variation ne peut pas être nulle.',
        ],
        'reference' => [
            'string' => 'La référence doit être une chaîne de caractères.',
            'max' => 'La référence ne peut pas dépasser 100 caractères.',
        ],
        'notes' => [
            'string' => 'Les notes doivent être une chaîne de caractères.',
        ],
    ],
];
