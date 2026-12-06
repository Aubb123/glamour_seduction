<?php

return [

    'payment-methods' => [

        // Cohérence du statut / passerelle
        'online_requires_gateway' => 'Impossible d\'activer un paiement en ligne sans driver ni clé publique.',
        'others.invalid_json' => 'La configuration doit être un JSON valide.',

        'activate' => [
            'already_active' => 'Ce moyen de paiement est déjà actif.',
        ],
        'deactivate' => [
            'already_inactive' => 'Ce moyen de paiement est déjà inactif.',
            'last_active_forbidden' => 'Impossible de désactiver le dernier moyen de paiement actif.',
        ],
        'change_mode' => [
            'online_only' => 'Le mode test / production n\'est applicable qu\'aux paiements en ligne.',
        ],
        'destroy' => [
            'active_forbidden' => 'Impossible de supprimer un moyen de paiement actif. Désactivez-le d\'abord.',
            'already_deleted' => 'Ce moyen de paiement est déjà dans la corbeille.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Ce moyen de paiement n\'est pas dans la corbeille.',
        ],
        'force_destroy' => [
            'active_forbidden' => 'Impossible de supprimer définitivement un moyen de paiement actif. Désactivez-le d\'abord.',
            'not_trashed_forbidden' => 'Ce moyen de paiement n\'est pas dans la corbeille.',
        ],

        'trashedTranslationConflict' => 'Conflit avec une traduction en corbeille pour la langue :lang_id. Restaurez-la ou supprimez-la définitivement avant de réessayer.',
    ],

    'translations' => [

        'destroy' => [
            'method_not_found' => 'Méthode de paiement introuvable.',
            'translation_not_found' => 'Traduction introuvable.',
            'already_deleted' => 'Cette traduction est déjà dans la corbeille.',
            'last_translation_forbidden' => 'Impossible de supprimer la dernière traduction.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Cette traduction n\'est pas dans la corbeille.',
        ],
        'force_destroy' => [
            'method_not_found' => 'Méthode de paiement introuvable.',
            'translation_not_found' => 'Traduction introuvable.',
            'not_trashed_forbidden' => 'Cette traduction n\'est pas dans la corbeille.',
            'last_translation_forbidden' => 'Impossible de supprimer la dernière traduction.',
        ],
    ],
];