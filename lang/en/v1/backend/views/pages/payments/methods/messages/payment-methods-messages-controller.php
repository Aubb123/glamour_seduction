<?php

return [

    'payment-methods' => [

        'index' => [
            'success' => 'Payment methods list retrieved successfully.',
            'error' => 'Unable to retrieve the payment methods list.',
        ],
        'create' => [
            'success' => 'Create payment method page retrieved successfully.',
            'error' => 'Unable to retrieve the create payment method page.',
        ],
        'store' => [
            'success' => 'Payment method ":name" created successfully.',
            'flash_success' => 'Payment method ":name" created successfully.',
            'error' => 'Unable to create the payment method.',
            'flash_error' => 'An error occurred while creating the payment method.',
        ],
        'show' => [
            'no_name' => 'unnamed',
            'success' => 'Payment method ":name" details retrieved successfully.',
            'error' => 'Unable to retrieve the payment method details: :uuid.',
            'slug_mismatch' => 'The provided slug does not match the payment method.',
        ],
        'audits' => [
            'success' => 'Payment method ":name" audits retrieved successfully.',
            'error' => 'Unable to retrieve the payment method audits: :uuid.',
            'slug_mismatch' => 'The provided slug does not match the payment method.',
        ],
        'activity-logs' => [
            'success' => 'Payment method ":name" activity logs retrieved successfully.',
            'error' => 'Unable to retrieve the payment method activity logs: :uuid.',
            'slug_mismatch' => 'The provided slug does not match the payment method.',
        ],
        'edit' => [
            'success' => 'Edit payment method page for ":name" retrieved successfully.',
            'error' => 'Unable to retrieve the edit page for the payment method :uuid.',
        ],
        'update' => [
            'success' => 'Payment method ":name" updated successfully.',
            'flash_success' => 'Payment method ":name" updated successfully.',
            'warning_meta' => 'Invalid update attempt for the payment method :uuid.',
            'error' => 'Unable to update the payment method :uuid.',
            'flash_error' => 'An error occurred while updating the payment method.',
        ],
        'activate' => [
            'success' => 'Payment method ":name" activated successfully.',
            'flash_success' => 'Payment method ":name" activated successfully.',
            'warning_meta' => 'Invalid activation attempt for the payment method :uuid.',
            'error' => 'Unable to activate the payment method.',
            'flash_error' => 'Unable to activate this payment method.',
        ],
        'deactivate' => [
            'success' => 'Payment method ":name" deactivated successfully.',
            'flash_success' => 'Payment method ":name" deactivated successfully.',
            'warning_meta' => 'Invalid deactivation attempt for the payment method :uuid.',
            'error' => 'Unable to deactivate the payment method.',
            'flash_error' => 'Unable to deactivate this payment method.',
        ],
        'change_mode' => [
            'invalid_mode' => 'The requested mode is invalid.',
            'success' => 'Payment method ":name" mode changed to ":to" successfully.',
            'flash_success' => 'Payment method ":name" mode changed to ":to" successfully.',
            'warning_meta' => 'Invalid mode change attempt for the payment method :uuid.',
            'error' => 'Unable to change the mode of the payment method :uuid.',
            'flash_error' => 'Unable to change the mode of this payment method.',
        ],
        'destroy' => [
            'unknown' => 'unknown',
            'success' => 'Payment method ":name" moved to the trash successfully.',
            'flash_success' => 'Payment method ":name" moved to the trash successfully.',
            'warning_meta' => 'Invalid deletion attempt for the payment method :uuid.',
            'error' => 'Unable to delete the payment method :uuid.',
            'flash_error' => 'An error occurred while deleting the payment method.',
        ],
        'trashed' => [
            'success' => 'Payment methods trash list retrieved successfully.',
            'error' => 'Unable to retrieve the payment methods trash list.',
        ],
        'restore' => [
            'success' => 'Payment method ":name" restored successfully.',
            'flash_success' => 'Payment method ":name" restored successfully.',
            'warning' => 'The payment method :uuid was not found.',
            'warning_meta' => 'Invalid restore attempt for the payment method :uuid.',
            'error' => 'Unable to restore the payment method :uuid.',
            'flash_error' => 'An error occurred while restoring the payment method.',
        ],
        'force_destroy' => [
            'unknown' => 'unknown',
            'success' => 'Payment method ":name" permanently deleted successfully.',
            'flash_success' => 'Payment method ":name" permanently deleted successfully.',
            'warning' => 'The payment method :uuid was not found.',
            'warning_meta' => 'Invalid permanent deletion attempt for the payment method :uuid.',
            'error' => 'Unable to permanently delete the payment method :uuid.',
            'flash_error' => 'An error occurred while permanently deleting the payment method.',
        ],

        'translations' => [

            'destroy' => [
                'success' => 'Translation deleted successfully.',
                'flash_success' => 'Translation moved to the trash successfully.',
                'warning_meta' => 'Invalid deletion attempt for the translation :uuid.',
                'error' => 'Unable to delete the translation :uuid.',
                'flash_error' => 'An error occurred while deleting the translation.',
            ],
            'trashed' => [
                'accessed' => 'Translations trash for ":name" accessed.',
                'error' => 'Unable to retrieve the trashed translations of the payment method :uuid.',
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