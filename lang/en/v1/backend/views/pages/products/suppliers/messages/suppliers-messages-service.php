<?php

return [
    'suppliers' => [
        'destroy' => [
            'active_forbidden' => 'Cannot delete an active supplier. Please deactivate it first.',
            'already_deleted' => 'This supplier is already deleted and cannot be deleted again.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Only trashed suppliers can be restored.',
        ],
        'force_destroy' => [
            'active_forbidden' => 'Cannot permanently delete an active supplier.',
            'not_trashed_forbidden' => 'Only trashed suppliers can be permanently deleted.',
        ],
    ],
];
