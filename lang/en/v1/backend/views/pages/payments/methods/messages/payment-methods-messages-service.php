<?php

return [

    'payment-methods' => [

        // Status / gateway consistency
        'online_requires_gateway' => 'An online payment cannot be activated without a driver and a public key.',
        'others.invalid_json' => 'The configuration must be valid JSON.',

        'activate' => [
            'already_active' => 'This payment method is already active.',
        ],
        'deactivate' => [
            'already_inactive' => 'This payment method is already inactive.',
            'last_active_forbidden' => 'The last active payment method cannot be deactivated.',
        ],
        'change_mode' => [
            'online_only' => 'The test / live mode only applies to online payments.',
        ],
        'destroy' => [
            'active_forbidden' => 'An active payment method cannot be deleted. Deactivate it first.',
            'already_deleted' => 'This payment method is already in the trash.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'This payment method is not in the trash.',
        ],
        'force_destroy' => [
            'active_forbidden' => 'An active payment method cannot be permanently deleted. Deactivate it first.',
            'not_trashed_forbidden' => 'This payment method is not in the trash.',
        ],

        'trashedTranslationConflict' => 'Conflict with a trashed translation for language :lang_id. Restore it or delete it permanently before trying again.',
    ],

    'translations' => [

        'destroy' => [
            'method_not_found' => 'Payment method not found.',
            'translation_not_found' => 'Translation not found.',
            'already_deleted' => 'This translation is already in the trash.',
            'last_translation_forbidden' => 'The last translation cannot be deleted.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'This translation is not in the trash.',
        ],
        'force_destroy' => [
            'method_not_found' => 'Payment method not found.',
            'translation_not_found' => 'Translation not found.',
            'not_trashed_forbidden' => 'This translation is not in the trash.',
            'last_translation_forbidden' => 'The last translation cannot be deleted.',
        ],
    ],
];