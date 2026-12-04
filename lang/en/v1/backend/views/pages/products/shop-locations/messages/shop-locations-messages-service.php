<?php

return [
    'shopLocations' => [
        'activate' => [
            'already_active' => 'This location is already active.',
        ],
        'deactivate' => [
            'already_inactive' => 'This location is already inactive.',
        ],
        'destroy' => [
            'active_forbidden' => 'Cannot delete an active location. Please deactivate it first.',
            'already_deleted' => 'This location is already deleted and cannot be deleted again.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Only trashed locations can be restored.',
            'parent_trashed' => 'Cannot restore this location: its parent location is in the trash.',
        ],
        'force_destroy' => [
            'active_forbidden' => 'Cannot permanently delete an active location.',
            'not_trashed_forbidden' => 'Only trashed locations can be permanently deleted.',
        ],
        'trashedTranslationConflict' => 'Cannot update this location translation (language :lang_id): it is in the trash. Please restore it from the trash before updating it.',
        'translations' => [
            'name' => [
                'unique_in_shop' => 'This name is already used by another location of the same shop for this language (including the trash).',
            ],
            'destroy' => [
                'location_not_found' => 'Cannot delete this translation: the shop it is linked to cannot be found.',
                'translation_not_found' => 'The translation to delete cannot be found.',
                'last_translation_forbidden' => 'Cannot delete the last translation of the location.',
                'already_deleted' => 'This translation is already deleted and cannot be deleted again.',
            ],
            'restore' => [
                'not_trashed_forbidden' => 'Only trashed translations can be restored.',
            ],
            'force_destroy' => [
                'location_not_found' => 'Cannot permanently delete this translation: the shop it is linked to cannot be found.',
                'translation_not_found' => 'The translation to permanently delete cannot be found.',
                'last_translation_forbidden' => 'Cannot permanently delete the last translation of the location.',
                'not_trashed_forbidden' => 'Only trashed translations can be permanently deleted.',
            ],
        ],
    ],
];