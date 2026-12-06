<?php

return [

    'enterprises' => [

        'destroy' => [
            'already_deleted' => 'This enterprise is already in the trash.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'This enterprise is not in the trash.',
        ],
        'force_destroy' => [
            'not_trashed_forbidden' => 'This enterprise is not in the trash.',
        ],

        'trashedTranslationConflict' => 'Conflict with a trashed translation for language :lang_id. Restore it or delete it permanently before trying again.',
    ],

    'translations' => [

        'destroy' => [
            'enterprise_not_found' => 'Enterprise not found.',
            'translation_not_found' => 'Translation not found.',
            'already_deleted' => 'This translation is already in the trash.',
            'last_translation_forbidden' => 'The last translation cannot be deleted.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'This translation is not in the trash.',
        ],
        'force_destroy' => [
            'enterprise_not_found' => 'Enterprise not found.',
            'translation_not_found' => 'Translation not found.',
            'not_trashed_forbidden' => 'This translation is not in the trash.',
            'last_translation_forbidden' => 'The last translation cannot be deleted.',
        ],
    ],
];