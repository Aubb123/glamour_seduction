<?php

return [
    'supplier-documents' => [
        'update' => [
            'cloud_platform_uuid_required' => 'Une plateforme cloud est requise pour ajouter de nouveaux fichiers.',
        ],
        'verify' => [
            'already_verified' => 'Ce document est déjà marqué comme vérifié.',
        ],
        'destroy' => [
            'already_deleted' => 'Ce document est déjà supprimé et ne peut plus être supprimé à nouveau.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Seuls les documents déjà supprimés ou en corbeille peuvent être restaurés.',
        ],
        'force_destroy' => [
            'not_trashed_forbidden' => 'Seuls les documents déjà supprimés ou en corbeille peuvent être supprimés définitivement.',
        ],
        'destroy_file' => [
            'not_found' => 'Ce fichier n\'appartient pas à ce document.',
        ],
    ],
];
