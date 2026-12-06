<?php

return [

    'enterprises' => [

        'not_found' => 'The enterprise was not found.',
        'index' => [
            'success' => 'Enterprises list retrieved successfully.',
            'error' => 'Unable to retrieve the enterprises list.',
        ],
        'create' => [
            'success' => 'Create enterprise page retrieved successfully.',
            'error' => 'Unable to retrieve the create enterprise page.',
        ],
        'store' => [
            'success' => 'Enterprise ":name" created successfully.',
            'flash_success' => 'Enterprise ":name" created successfully.',
            'error' => 'Unable to create the enterprise.',
            'flash_error' => 'An error occurred while creating the enterprise.',
        ],
        'show' => [
            'no_name' => 'unnamed',
            'success' => 'Enterprise ":name" details retrieved successfully.',
            'error' => 'Unable to retrieve the enterprise details: :uuid.',
            'slug_mismatch' => 'The provided slug does not match the enterprise.',
        ],
        'audits' => [
            'success' => 'Enterprise ":name" audits retrieved successfully.',
            'error' => 'Unable to retrieve the enterprise audits: :uuid.',
            'slug_mismatch' => 'The provided slug does not match the enterprise.',
        ],
        'activity-logs' => [
            'success' => 'Enterprise ":name" activity logs retrieved successfully.',
            'error' => 'Unable to retrieve the enterprise activity logs: :uuid.',
            'slug_mismatch' => 'The provided slug does not match the enterprise.',
        ],
        'edit' => [
            'success' => 'Edit enterprise page for ":name" retrieved successfully.',
            'error' => 'Unable to retrieve the edit page for the enterprise :uuid.',
        ],
        'update' => [
            'success' => 'Enterprise ":name" updated successfully.',
            'flash_success' => 'Enterprise ":name" updated successfully.',
            'warning_meta' => 'Invalid update attempt for the enterprise :uuid.',
            'error' => 'Unable to update the enterprise :uuid.',
            'flash_error' => 'An error occurred while updating the enterprise.',
        ],
        'destroy' => [
            'unknown' => 'unknown',
            'success' => 'Enterprise ":name" moved to the trash successfully.',
            'flash_success' => 'Enterprise ":name" moved to the trash successfully.',
            'warning_meta' => 'Invalid deletion attempt for the enterprise :uuid.',
            'error' => 'Unable to delete the enterprise :uuid.',
            'flash_error' => 'An error occurred while deleting the enterprise.',
        ],
        'trashed' => [
            'success' => 'Enterprises trash list retrieved successfully.',
            'error' => 'Unable to retrieve the enterprises trash list.',
        ],
        'restore' => [
            'success' => 'Enterprise ":name" restored successfully.',
            'flash_success' => 'Enterprise ":name" restored successfully.',
            'warning' => 'The enterprise :uuid was not found.',
            'warning_meta' => 'Invalid restore attempt for the enterprise :uuid.',
            'error' => 'Unable to restore the enterprise :uuid.',
            'flash_error' => 'An error occurred while restoring the enterprise.',
        ],
        'force_destroy' => [
            'unknown' => 'unknown',
            'success' => 'Enterprise ":name" permanently deleted successfully.',
            'flash_success' => 'Enterprise ":name" permanently deleted successfully.',
            'warning' => 'The enterprise :uuid was not found.',
            'warning_meta' => 'Invalid permanent deletion attempt for the enterprise :uuid.',
            'error' => 'Unable to permanently delete the enterprise :uuid.',
            'flash_error' => 'An error occurred while permanently deleting the enterprise.',
        ],

        'translations' => [

            'not_found' => 'Translation not found.',
            'destroy' => [
                'success' => 'Translation deleted successfully.',
                'flash_success' => 'Translation moved to the trash successfully.',
                'warning_meta' => 'Invalid deletion attempt for the translation :uuid.',
                'error' => 'Unable to delete the translation :uuid.',
                'flash_error' => 'An error occurred while deleting the translation.',
            ],
            'trashed' => [
                'accessed' => 'Translations trash for ":name" accessed.',
                'error' => 'Unable to retrieve the trashed translations of the enterprise :uuid.',
            ],
            'restore' => [
                'success' => 'Translation restored successfully.',
                'flash_success' => 'Translation restored successfully.',
                'warning' => 'The translation :uuid was not found.',
                'flash_warning' => 'Translation not found.',
                'warning_meta' => 'Invalid restore attempt for the translation :uuid.',
                'error' => 'Unable to restore the translation :uuid.',
                'flash_error' => 'An error occurred while restoring the translation.',
            ],
            'force_destroy' => [
                'success' => 'Translation permanently deleted successfully.',
                'flash_success' => 'Translation permanently deleted successfully.',
                'warning' => 'The translation :uuid was not found.',
                'flash_warning' => 'Translation not found.',
                'warning_meta' => 'Invalid permanent deletion attempt for the translation :uuid.',
                'error' => 'Unable to permanently delete the translation :uuid.',
                'flash_error' => 'An error occurred while permanently deleting the translation.',
            ],
        ],
    ],
];