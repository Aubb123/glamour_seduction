<?php

return [
    'supplier-documents' => [
        'update' => [
            'cloud_platform_uuid_required' => 'A cloud platform is required to add new files.',
        ],
        'verify' => [
            'already_verified' => 'This document is already marked as verified.',
        ],
        'destroy' => [
            'already_deleted' => 'This document is already deleted and cannot be deleted again.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Only trashed documents can be restored.',
        ],
        'force_destroy' => [
            'not_trashed_forbidden' => 'Only trashed documents can be permanently deleted.',
        ],
        'destroy_file' => [
            'not_found' => 'This file does not belong to this document.',
        ],
    ],
];
