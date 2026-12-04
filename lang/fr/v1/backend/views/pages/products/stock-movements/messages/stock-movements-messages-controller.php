<?php

return [
    'stockMovements' => [
        'index' => [
            'success' => 'Affichage de la liste des mouvements de stock',
            'error' => 'Erreur lors de l\'affichage de la liste des mouvements de stock',
        ],
        'create' => [
            'success' => 'Accès à la page de création d\'un mouvement de stock',
            'error' => 'Erreur lors de l\'accès à la page de création d\'un mouvement de stock',
        ],
        'store' => [
            'success' => 'Création d\'un mouvement de stock : :label',
            'error' => 'Erreur lors de la création d\'un mouvement de stock',
            'flash_success' => 'Mouvement de stock (:label) créé avec succès.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'show' => [
            'success' => 'Consultation des détails du mouvement de stock : :label',
            'error' => 'Erreur lors de la consultation du mouvement de stock : :uuid',
        ],
    ],
];
