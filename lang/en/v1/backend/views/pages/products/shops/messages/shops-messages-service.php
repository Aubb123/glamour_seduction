<?php

return [
    'shops' => [
        'default' => [
            'active_required' => 'A default shop must be active.',
        ],
        'update' => [
            'default_release_forbidden' => 'Cannot remove the default shop role until another shop has been set as default.',
            'default_deactivate_forbidden' => 'Cannot deactivate the default shop until another shop takes its place.',
            'stock_mode_switch_has_global_stock' => 'Cannot switch this shop to "location" mode: it already has global stocks. Please remove them first.',
            'stock_mode_switch_has_location_stock' => 'Cannot switch this shop to "shop" mode: it already has location stocks. Please remove them first.',
        ],
        'change_status' => [
            'default_deactivate_forbidden' => 'Cannot deactivate the default shop. Please set another default shop first.',
        ],
        'destroy' => [
            'active_forbidden' => 'Cannot delete an active shop. Please deactivate it first.',
            'already_deleted' => 'This shop is already deleted and cannot be deleted again.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Only trashed shops can be restored.',
        ],
        'force_destroy' => [
            'active_forbidden' => 'Cannot permanently delete an active shop.',
            'not_trashed_forbidden' => 'Only trashed shops can be permanently deleted.',
        ],

        // Refusal to update a translation sitting in the trash (syncTranslations guard)
        'trashedTranslationConflict' => 'Cannot update this shop translation (language :lang_id): it is in the trash. Please restore it from the trash before updating it.',

        // ────────────────────────────────────────────
        // Translations
        // ────────────────────────────────────────────
        'translations' => [
            'destroy' => [
                'shop_not_found' => 'Cannot delete this translation: the shop it is linked to cannot be found.',
                'translation_not_found' => 'The translation to delete cannot be found.',
                'last_translation_forbidden' => 'Cannot delete the last translation of the shop.',
                'already_deleted' => 'This translation is already deleted and cannot be deleted again.',
            ],
            'restore' => [
                'not_trashed_forbidden' => 'Only trashed translations can be restored.',
            ],
            'force_destroy' => [
                'shop_not_found' => 'Cannot permanently delete this translation: the shop it is linked to cannot be found.',
                'translation_not_found' => 'The translation to permanently delete cannot be found.',
                'last_translation_forbidden' => 'Cannot permanently delete the last translation of the shop.',
                'not_trashed_forbidden' => 'Only trashed translations can be permanently deleted.',
            ],
        ],
    ],
];
