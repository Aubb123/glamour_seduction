<?php

return [
    'shops' => [
        'default' => [
            'active_required' => 'Une boutique par défaut doit obligatoirement être active.',
        ],
        'update' => [
            'default_release_forbidden' => 'Impossible de retirer le rôle de boutique par défaut tant qu\'une autre boutique n\'a pas été définie par défaut.',
            'default_deactivate_forbidden' => 'Impossible de désactiver la boutique par défaut tant qu\'une autre boutique n\'a pas pris sa place.',
            'stock_mode_switch_has_global_stock' => 'Impossible de passer cette boutique en mode « location » : elle possède déjà des stocks globaux. Veuillez d\'abord les supprimer.',
            'stock_mode_switch_has_location_stock' => 'Impossible de passer cette boutique en mode « shop » : elle possède déjà des stocks par emplacement. Veuillez d\'abord les supprimer.',
        ],
        'change_status' => [
            'default_deactivate_forbidden' => 'Impossible de désactiver la boutique par défaut. Définissez d\'abord une autre boutique par défaut.',
        ],
        'destroy' => [
            'active_forbidden' => 'Impossible de supprimer une boutique active. Veuillez la désactiver d\'abord.',
            'already_deleted' => 'Cette boutique est déjà supprimée et ne peut plus être supprimée à nouveau.',
        ],
        'restore' => [
            'not_trashed_forbidden' => 'Seules les boutiques déjà supprimées ou en corbeille peuvent être restaurées.',
        ],
        'force_destroy' => [
            'active_forbidden' => 'Impossible de supprimer définitivement une boutique active.',
            'not_trashed_forbidden' => 'Seules les boutiques déjà supprimées ou en corbeille peuvent être supprimées définitivement.',
        ],

        // Refus de mise à jour d'une traduction se trouvant en corbeille (garde syncTranslations)
        'trashedTranslationConflict' => 'Impossible de mettre à jour cette traduction de la boutique (langue :lang_id) : elle se trouve dans la corbeille. Veuillez la restaurer depuis la corbeille avant de la mettre à jour.',

        // ─────────────────────────────────────────────
        // Translations
        // ─────────────────────────────────────────────
        'translations' => [
            'destroy' => [
                'shop_not_found' => 'Impossible de supprimer cette traduction : la boutique à laquelle elle est liée est introuvable.',
                'translation_not_found' => 'La traduction à supprimer est introuvable.',
                'last_translation_forbidden' => 'Impossible de supprimer la dernière traduction de la boutique.',
                'already_deleted' => 'Cette traduction est déjà supprimée et ne peut plus être supprimée à nouveau.',
            ],
            'restore' => [
                'not_trashed_forbidden' => 'Seules les traductions déjà supprimées ou en corbeille peuvent être restaurées.',
            ],
            'force_destroy' => [
                'shop_not_found' => 'Impossible de supprimer définitivement cette traduction : la boutique à laquelle elle est liée est introuvable.',
                'translation_not_found' => 'La traduction à supprimer définitivement est introuvable.',
                'last_translation_forbidden' => 'Impossible de supprimer définitivement la dernière traduction de la boutique.',
                'not_trashed_forbidden' => 'Seules les traductions déjà supprimées ou en corbeille peuvent être supprimées définitivement.',
            ],
        ],
    ],
];
