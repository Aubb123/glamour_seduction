<?php

return [

    'payment-methods' => [

        'index' => [
            'success' => 'Liste des moyens de paiement récupérée avec succès.',
            'error' => 'Impossible de récupérer la liste des moyens de paiement.',
        ],
        'create' => [
            'success' => 'Page de création d\'un moyen de paiement récupérée avec succès.',
            'error' => 'Impossible de récupérer la page de création d\'un moyen de paiement.',
        ],
        'store' => [
            'success' => 'Moyen de paiement « :name » créé avec succès.',
            'flash_success' => 'Moyen de paiement « :name » créé avec succès.',
            'error' => 'Impossible de créer le moyen de paiement.',
            'flash_error' => 'Une erreur est survenue lors de la création du moyen de paiement.',
        ],
        'show' => [
            'no_name' => 'sans nom',
            'success' => 'Détail du moyen de paiement « :name » récupéré avec succès.',
            'error' => 'Impossible de récupérer le détail du moyen de paiement :uuid.',
            'slug_mismatch' => 'Le slug fourni ne correspond pas au moyen de paiement.',
        ],
        'audits' => [
            'success' => 'Audits du moyen de paiement « :name » récupérés avec succès.',
            'error' => 'Impossible de récupérer les audits du moyen de paiement :uuid.',
            'slug_mismatch' => 'Le slug fourni ne correspond pas au moyen de paiement.',
        ],
        'activity-logs' => [
            'success' => 'Logs d\'activité du moyen de paiement « :name » récupérés avec succès.',
            'error' => 'Impossible de récupérer les logs d\'activité du moyen de paiement :uuid.',
            'slug_mismatch' => 'Le slug fourni ne correspond pas au moyen de paiement.',
        ],
        'edit' => [
            'success' => 'Page d\'édition du moyen de paiement « :name » récupérée avec succès.',
            'error' => 'Impossible de récupérer la page d\'édition du moyen de paiement :uuid.',
        ],
        'update' => [
            'success' => 'Moyen de paiement « :name » mis à jour avec succès.',
            'flash_success' => 'Moyen de paiement « :name » mis à jour avec succès.',
            'warning_meta' => 'Tentative de mise à jour invalide du moyen de paiement :uuid.',
            'error' => 'Impossible de mettre à jour le moyen de paiement :uuid.',
            'flash_error' => 'Une erreur est survenue lors de la mise à jour du moyen de paiement.',
        ],
        'activate' => [
            'success' => 'Moyen de paiement « :name » activé avec succès.',
            'flash_success' => 'Moyen de paiement « :name » activé avec succès.',
            'warning_meta' => 'Tentative d\'activation invalide du moyen de paiement :uuid.',
            'error' => 'Impossible d\'activer le moyen de paiement.',
            'flash_error' => 'Impossible d\'activer ce moyen de paiement.',
        ],
        'deactivate' => [
            'success' => 'Moyen de paiement « :name » désactivé avec succès.',
            'flash_success' => 'Moyen de paiement « :name » désactivé avec succès.',
            'warning_meta' => 'Tentative de désactivation invalide du moyen de paiement :uuid.',
            'error' => 'Impossible de désactiver le moyen de paiement.',
            'flash_error' => 'Impossible de désactiver ce moyen de paiement.',
        ],
        'change_mode' => [
            'invalid_mode' => 'Le mode demandé n\'est pas valide.',
            'success' => 'Mode du moyen de paiement « :name » modifié en « :to » avec succès.',
            'flash_success' => 'Mode du moyen de paiement « :name » modifié en « :to » avec succès.',
            'warning_meta' => 'Tentative de changement de mode invalide du moyen de paiement :uuid.',
            'error' => 'Impossible de changer le mode du moyen de paiement :uuid.',
            'flash_error' => 'Impossible de changer le mode de ce moyen de paiement.',
        ],
        'destroy' => [
            'unknown' => 'inconnu',
            'success' => 'Moyen de paiement « :name » déplacé dans la corbeille avec succès.',
            'flash_success' => 'Moyen de paiement « :name » déplacé dans la corbeille avec succès.',
            'warning_meta' => 'Tentative de suppression invalide du moyen de paiement :uuid.',
            'error' => 'Impossible de supprimer le moyen de paiement :uuid.',
            'flash_error' => 'Une erreur est survenue lors de la suppression du moyen de paiement.',
        ],
        'trashed' => [
            'success' => 'Liste des moyens de paiement en corbeille récupérée avec succès.',
            'error' => 'Impossible de récupérer la liste des moyens de paiement en corbeille.',
        ],
        'restore' => [
            'success' => 'Moyen de paiement « :name » restauré avec succès.',
            'flash_success' => 'Moyen de paiement « :name » restauré avec succès.',
            'warning' => 'Le moyen de paiement :uuid n\'a pas été trouvé.',
            'warning_meta' => 'Tentative de restauration invalide du moyen de paiement :uuid.',
            'error' => 'Impossible de restaurer le moyen de paiement :uuid.',
            'flash_error' => 'Une erreur est survenue lors de la restauration du moyen de paiement.',
        ],
        'force_destroy' => [
            'unknown' => 'inconnu',
            'success' => 'Moyen de paiement « :name » supprimé définitivement avec succès.',
            'flash_success' => 'Moyen de paiement « :name » supprimé définitivement avec succès.',
            'warning' => 'Le moyen de paiement :uuid n\'a pas été trouvé.',
            'warning_meta' => 'Tentative de suppression définitive invalide du moyen de paiement :uuid.',
            'error' => 'Impossible de supprimer définitivement le moyen de paiement :uuid.',
            'flash_error' => 'Une erreur est survenue lors de la suppression définitive du moyen de paiement.',
        ],

        'translations' => [

            'destroy' => [
                'success' => 'Traduction supprimée avec succès.',
                'flash_success' => 'Traduction déplacée dans la corbeille avec succès.',
                'warning_meta' => 'Tentative de suppression invalide de la traduction :uuid.',
                'error' => 'Impossible de supprimer la traduction :uuid.',
                'flash_error' => 'Une erreur est survenue lors de la suppression de la traduction.',
            ],
            'trashed' => [
                'accessed' => 'Corbeille des traductions de « :name » consultée.',
                'error' => 'Impossible de récupérer les traductions en corbeille du moyen de paiement :uuid.',
            ],
            'restore' => [
                'success' => 'Traduction restaurée avec succès.',
                'flash_success' => 'Traduction restaurée avec succès.',
                'warning' => 'La traduction :uuid n\'a pas été trouvée.',
                'flash_warning' => 'Traduction introuvable.',
                'warning_meta' => 'Tentative de restauration invalide de la traduction :uuid.',
                'error' => 'Impossible de restaurer la traduction :uuid.',
                'flash_error' => 'Une erreur est survenue lors de la restauration de la traduction.',
            ],
            'force_destroy' => [
                'success' => 'Traduction supprimée définitivement avec succès.',
                'flash_success' => 'Traduction supprimée définitivement avec succès.',
                'warning' => 'La traduction :uuid n\'a pas été trouvée.',
                'flash_warning' => 'Traduction introuvable.',
                'warning_meta' => 'Tentative de suppression définitive invalide de la traduction :uuid.',
                'error' => 'Impossible de supprimer définitivement la traduction :uuid.',
                'flash_error' => 'Une erreur est survenue lors de la suppression définitive de la traduction.',
            ],
        ],
    ],
];