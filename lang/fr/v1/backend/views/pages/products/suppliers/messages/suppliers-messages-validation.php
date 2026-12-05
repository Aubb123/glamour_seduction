<?php

return [
    'suppliers' => [
        'division_id' => [
            'required' => 'Le champ division est obligatoire.',
            'integer' => 'La division doit être un identifiant valide.',
            'exists' => 'La division sélectionnée n\'existe pas.',
        ],
        'currency_id' => [
            'integer' => 'La devise doit être un identifiant valide.',
            'exists' => 'La devise sélectionnée n\'existe pas.',
        ],
        'type' => [
            'required' => 'Le type de fournisseur est obligatoire.',
            'in' => 'Le type sélectionné n\'est pas valide.',
        ],
        'company_name' => [
            'required_if' => 'Le nom de l\'entreprise est obligatoire lorsque le type est « entreprise ».',
            'string' => 'Le nom de l\'entreprise doit être une chaîne de caractères.',
            'max' => 'Le nom de l\'entreprise ne peut pas dépasser 255 caractères.',
        ],
        'contact_name' => [
            'string' => 'La personne à contacter doit être une chaîne de caractères.',
            'max' => 'La personne à contacter ne peut pas dépasser 255 caractères.',
        ],
        'city' => [
            'string' => 'La ville doit être une chaîne de caractères.',
            'max' => 'La ville ne peut pas dépasser 150 caractères.',
        ],
        'address' => [
            'string' => 'L\'adresse doit être une chaîne de caractères.',
            'max' => 'L\'adresse ne peut pas dépasser 255 caractères.',
        ],
        'latitude' => [
            'numeric' => 'La latitude doit être un nombre.',
            'between' => 'La latitude doit être comprise entre -90 et 90.',
            'required_with' => 'La latitude est obligatoire lorsque la longitude est renseignée.',
        ],
        'longitude' => [
            'numeric' => 'La longitude doit être un nombre.',
            'between' => 'La longitude doit être comprise entre -180 et 180.',
            'required_with' => 'La longitude est obligatoire lorsque la latitude est renseignée.',
        ],
        'phone' => [
            'string' => 'Le téléphone doit être une chaîne de caractères.',
            'max' => 'Le téléphone ne peut pas dépasser 30 caractères.',
            'regex' => 'Le numéro de téléphone n\'est pas au format attendu (ex : +22997000001).',
        ],
        'phone_secondary' => [
            'string' => 'Le téléphone secondaire doit être une chaîne de caractères.',
            'max' => 'Le téléphone secondaire ne peut pas dépasser 30 caractères.',
            'regex' => 'Le numéro de téléphone secondaire n\'est pas au format attendu (ex : +22997000001).',
        ],
        'email' => [
            'email' => 'L\'adresse email doit être valide.',
            'max' => 'L\'adresse email ne peut pas dépasser 150 caractères.',
        ],
        'website' => [
            'url' => 'Le site web doit être une URL valide.',
            'max' => 'Le site web ne peut pas dépasser 255 caractères.',
        ],
        'default_lead_time_days' => [
            'integer' => 'Le délai de livraison doit être un nombre entier.',
            'min' => 'Le délai de livraison ne peut pas être inférieur à 0.',
        ],
        'notes' => [
            'string' => 'Les notes doivent être une chaîne de caractères.',
            'max' => 'Les notes ne peuvent pas dépasser :max caractères.',
        ],
        'additional_info' => [
            'json' => 'Les informations additionnelles doivent être un JSON valide.',
        ],
        'status' => [
            'required' => 'Le statut du fournisseur est obligatoire.',
            'in' => 'Le statut sélectionné n\'est pas valide.',
        ],
        'not_found' => 'Le fournisseur n\'a pas été trouvé.',
    ],
];
