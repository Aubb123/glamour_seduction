<?php

return [
    'suppliers' => [
        'not_found' => 'Tentative d\'accès à un fournisseur introuvable (UUID: :uuid).',
        'index' => [
            'success' => 'Affichage de la liste des fournisseurs',
            'error' => 'Erreur lors de l\'affichage de la liste des fournisseurs',
        ],
        'create' => [
            'success' => 'Accès à la page de création d\'un fournisseur',
            'error' => 'Erreur lors de l\'accès à la page de création d\'un fournisseur',
        ],
        'store' => [
            'success' => 'Création d\'un nouveau fournisseur : :name',
            'error' => 'Erreur lors de la création d\'un fournisseur',
            'flash_success' => 'Fournisseur (:name) créé avec succès.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'show' => [
            'no_name' => 'Aucun nom trouvé',
            'success' => 'Consultation des détails du fournisseur : :name',
            'warning' => 'Tentative de consultation d\'un fournisseur inexistant : :uuid',
            'error' => 'Erreur lors de la consultation du fournisseur : :uuid',
        ],
        'edit' => [
            'success' => 'Accès à la page de modification du fournisseur : :name',
            'warning' => 'Tentative de modification d\'un fournisseur inexistant : :uuid',
            'error' => 'Erreur lors de l\'accès à la page de modification du fournisseur : :uuid',
        ],
        'update' => [
            'success' => 'Mise à jour du fournisseur en base de données : :name',
            'warning' => 'Tentative de mise à jour d\'un fournisseur inexistant : :uuid',
            'warning_meta' => 'Erreur métier lors de la mise à jour du fournisseur : :uuid',
            'error' => 'Erreur lors de la mise à jour du fournisseur : :uuid',
            'flash_success' => 'Fournisseur (:name) mis à jour avec succès.',
            'flash_warning' => 'Fournisseur introuvable.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'change_status' => [
            'invalid_status' => 'Le statut sélectionné n\'est pas valide.',
            'success' => 'Changement de statut du fournisseur : :name',
            'warning' => 'Tentative de changement de statut d\'un fournisseur inexistant : :uuid',
            'warning_meta' => 'Erreur métier lors du changement de statut du fournisseur : :uuid',
            'error' => 'Erreur lors du changement de statut du fournisseur : :uuid',
            'flash_success' => 'Fournisseur (:name) passé au statut « :to » avec succès.',
            'flash_warning' => 'Fournisseur introuvable.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'destroy' => [
            'success' => 'Suppression du fournisseur en base de données : :name',
            'warning' => 'Tentative de suppression d\'un fournisseur inexistant : :uuid',
            'warning_meta' => 'Erreur métier lors de la suppression du fournisseur : :uuid',
            'error' => 'Erreur lors de la suppression du fournisseur : :uuid',
            'flash_success' => 'Fournisseur (:name) supprimé avec succès.',
            'flash_warning' => 'Fournisseur introuvable.',
            'flash_error' => 'Une erreur est survenue.',
            'unknown' => 'Fournisseur inconnu',
        ],
        'trashed' => [
            'success' => 'Affichage de la liste des fournisseurs supprimés',
            'error' => 'Erreur lors de l\'affichage de la liste des fournisseurs supprimés',
        ],
        'restore' => [
            'success' => 'Restauration du fournisseur : :name',
            'warning' => 'Tentative de restauration d\'un fournisseur inexistant : :uuid',
            'warning_meta' => 'Erreur métier lors de la restauration du fournisseur : :uuid',
            'error' => 'Erreur lors de la restauration du fournisseur : :uuid',
            'flash_success' => 'Fournisseur (:name) restauré avec succès.',
            'flash_warning' => 'Fournisseur introuvable.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'force_destroy' => [
            'unknown' => 'Fournisseur inconnu',
            'success' => 'Suppression définitive du fournisseur : :name',
            'warning' => 'Tentative de suppression définitive d\'un fournisseur inexistant : :uuid',
            'warning_meta' => 'Erreur métier lors de la suppression définitive du fournisseur : :uuid',
            'error' => 'Erreur lors de la suppression définitive du fournisseur : :uuid',
            'flash_success' => 'Fournisseur « :name » supprimé définitivement avec succès.',
            'flash_warning' => 'Fournisseur introuvable.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'audits' => [
            'success' => 'Consultation des audits du fournisseur : :name',
            'warning' => 'Tentative de consultation des audits d\'un fournisseur inexistant : :uuid',
            'error' => 'Erreur lors de la consultation des audits du fournisseur : :uuid',
        ],
        'activity-logs' => [
            'success' => 'Consultation des journaux d\'activité du fournisseur : :name',
            'warning' => 'Tentative de consultation des journaux d\'activité d\'un fournisseur inexistant : :uuid',
            'error' => 'Erreur lors de la consultation des journaux d\'activité du fournisseur : :uuid',
        ],
    ],
];
