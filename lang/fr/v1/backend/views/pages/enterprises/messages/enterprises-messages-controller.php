<?php

return [

    'enterprises' => [

        'not_found' => 'L\'entreprise n\'a pas été trouvée.',
        'index' => [
            'success' => 'Liste des entreprises récupérée avec succès.',
            'error' => 'Impossible de récupérer la liste des entreprises.',
        ],
        'create' => [
            'success' => 'Page de création d\'une entreprise récupérée avec succès.',
            'error' => 'Impossible de récupérer la page de création d\'une entreprise.',
        ],
        'store' => [
            'success' => 'Entreprise « :name » créée avec succès.',
            'flash_success' => 'Entreprise « :name » créée avec succès.',
            'error' => 'Impossible de créer l\'entreprise.',
            'flash_error' => 'Une erreur est survenue lors de la création de l\'entreprise.',
        ],
        'show' => [
            'no_name' => 'sans nom',
            'success' => 'Détail de l\'entreprise « :name » récupéré avec succès.',
            'error' => 'Impossible de récupérer le détail de l\'entreprise :uuid.',
            'slug_mismatch' => 'Le slug fourni ne correspond pas à l\'entreprise.',
        ],
        'audits' => [
            'success' => 'Audits de l\'entreprise « :name » récupérés avec succès.',
            'error' => 'Impossible de récupérer les audits de l\'entreprise :uuid.',
            'slug_mismatch' => 'Le slug fourni ne correspond pas à l\'entreprise.',
        ],
        'activity-logs' => [
            'success' => 'Logs d\'activité de l\'entreprise « :name » récupérés avec succès.',
            'error' => 'Impossible de récupérer les logs d\'activité de l\'entreprise :uuid.',
            'slug_mismatch' => 'Le slug fourni ne correspond pas à l\'entreprise.',
        ],
        'edit' => [
            'success' => 'Page d\'édition de l\'entreprise « :name » récupérée avec succès.',
            'error' => 'Impossible de récupérer la page d\'édition de l\'entreprise :uuid.',
        ],
        'update' => [
            'success' => 'Entreprise « :name » mise à jour avec succès.',
            'flash_success' => 'Entreprise « :name » mise à jour avec succès.',
            'warning_meta' => 'Tentative de mise à jour invalide de l\'entreprise :uuid.',
            'error' => 'Impossible de mettre à jour l\'entreprise :uuid.',
            'flash_error' => 'Une erreur est survenue lors de la mise à jour de l\'entreprise.',
        ],
        'destroy' => [
            'unknown' => 'inconnu',
            'success' => 'Entreprise « :name » déplacée dans la corbeille avec succès.',
            'flash_success' => 'Entreprise « :name » déplacée dans la corbeille avec succès.',
            'warning_meta' => 'Tentative de suppression invalide de l\'entreprise :uuid.',
            'error' => 'Impossible de supprimer l\'entreprise :uuid.',
            'flash_error' => 'Une erreur est survenue lors de la suppression de l\'entreprise.',
        ],
        'trashed' => [
            'success' => 'Liste des entreprises en corbeille récupérée avec succès.',
            'error' => 'Impossible de récupérer la liste des entreprises en corbeille.',
        ],
        'restore' => [
            'success' => 'Entreprise « :name » restaurée avec succès.',
            'flash_success' => 'Entreprise « :name » restaurée avec succès.',
            'warning' => 'L\'entreprise :uuid n\'a pas été trouvée.',
            'warning_meta' => 'Tentative de restauration invalide de l\'entreprise :uuid.',
            'error' => 'Impossible de restaurer l\'entreprise :uuid.',
            'flash_error' => 'Une erreur est survenue lors de la restauration de l\'entreprise.',
        ],
        'force_destroy' => [
            'unknown' => 'inconnu',
            'success' => 'Entreprise « :name » supprimée définitivement avec succès.',
            'flash_success' => 'Entreprise « :name » supprimée définitivement avec succès.',
            'warning' => 'L\'entreprise :uuid n\'a pas été trouvée.',
            'warning_meta' => 'Tentative de suppression définitive invalide de l\'entreprise :uuid.',
            'error' => 'Impossible de supprimer définitivement l\'entreprise :uuid.',
            'flash_error' => 'Une erreur est survenue lors de la suppression définitive de l\'entreprise.',
        ],

        'translations' => [

            'not_found' => 'Traduction introuvable.',
            'destroy' => [
                'success' => 'Traduction supprimée avec succès.',
                'flash_success' => 'Traduction déplacée dans la corbeille avec succès.',
                'warning_meta' => 'Tentative de suppression invalide de la traduction :uuid.',
                'error' => 'Impossible de supprimer la traduction :uuid.',
                'flash_error' => 'Une erreur est survenue lors de la suppression de la traduction.',
            ],
            'trashed' => [
                'accessed' => 'Corbeille des traductions de « :name » consultée.',
                'error' => 'Impossible de récupérer les traductions en corbeille de l\'entreprise :uuid.',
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