<?php

return [
    'suppliers' => [
        'destroy' => [
            'active_forbidden' => 'Impossible de supprimer un fournisseur actif. Veuillez le désactiver d\'abord.',
            'already_deleted' => 'Ce fournisseur est déjà supprimé et ne peut plus être supprimé à nouveau.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Seuls les fournisseurs déjà supprimés ou en corbeille peuvent être restaurés.',
        ],
        'force_destroy' => [
            'active_forbidden' => 'Impossible de supprimer définitivement un fournisseur actif.',
            'not_trashed_forbidden' => 'Seuls les fournisseurs déjà supprimés ou en corbeille peuvent être supprimés définitivement.',
        ],
    ],
];
