<?php

return [

    'enterprises' => [

        'destroy' => [
            'already_deleted' => 'Cette entreprise est déjà dans la corbeille.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Cette entreprise n\'est pas dans la corbeille.',
        ],
        'force_destroy' => [
            'not_trashed_forbidden' => 'Cette entreprise n\'est pas dans la corbeille.',
        ],

        'trashedTranslationConflict' => 'Conflit avec une traduction en corbeille pour la langue :lang_id. Restaurez-la ou supprimez-la définitivement avant de réessayer.',
    ],

    'translations' => [

        'destroy' => [
            'enterprise_not_found' => 'Entreprise introuvable.',
            'translation_not_found' => 'Traduction introuvable.',
            'already_deleted' => 'Cette traduction est déjà dans la corbeille.',
            'last_translation_forbidden' => 'Impossible de supprimer la dernière traduction.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Cette traduction n\'est pas dans la corbeille.',
        ],
        'force_destroy' => [
            'enterprise_not_found' => 'Entreprise introuvable.',
            'translation_not_found' => 'Traduction introuvable.',
            'not_trashed_forbidden' => 'Cette traduction n\'est pas dans la corbeille.',
            'last_translation_forbidden' => 'Impossible de supprimer la dernière traduction.',
        ],
    ],
];