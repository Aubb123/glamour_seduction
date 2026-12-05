<?php

return [
    'supplier-documents' => [
        'resolve' => [
            'mismatch' => 'Tentative d\'accès à un document qui n\'appartient pas à ce fournisseur : :uuid',
        ],
        'index' => [
            'success' => 'Affichage des documents du fournisseur :name',
            'success_list' => 'Affichage de tous les documents fournisseurs',
            'error' => 'Erreur lors de l\'affichage des documents du fournisseur :uuid',
            'error_list' => 'Erreur lors de l\'affichage de tous les documents fournisseurs',
        ],
        'create' => [
            'success' => 'Accès à la page de création d\'un document du fournisseur :name',
            'error' => 'Erreur lors de l\'accès à la page de création d\'un document du fournisseur :uuid',
        ],
        'store' => [
            'success' => 'Création d\'un nouveau document : :name',
            'error' => 'Erreur lors de la création d\'un document',
            'flash_success' => 'Document (:name) créé avec succès.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'show' => [
            'success' => 'Consultation du document : :name',
            'error' => 'Erreur lors de la consultation du document : :uuid',
        ],
        'edit' => [
            'success' => 'Accès à la page de modification du document du fournisseur :name',
            'error' => 'Erreur lors de l\'accès à la page de modification du document : :uuid',
        ],
        'update' => [
            'success' => 'Mise à jour du document : :name',
            'warning_meta' => 'Erreur métier lors de la mise à jour du document : :uuid',
            'error' => 'Erreur lors de la mise à jour du document : :uuid',
            'flash_success' => 'Document (:name) mis à jour avec succès.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'verify' => [
            'success' => 'Vérification du document : :name',
            'warning_meta' => 'Erreur métier lors de la vérification du document : :uuid',
            'error' => 'Erreur lors de la vérification du document : :uuid',
            'flash_success' => 'Document (:name) marqué comme vérifié avec succès.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'destroy' => [
            'success' => 'Suppression du document : :name',
            'warning_meta' => 'Erreur métier lors de la suppression du document : :uuid',
            'error' => 'Erreur lors de la suppression du document : :uuid',
            'flash_success' => 'Document (:name) supprimé avec succès.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'destroy_file' => [
            'success' => 'Retrait d\'un fichier du document',
            'warning_meta' => 'Erreur métier lors du retrait d\'un fichier du document : :uuid',
            'error' => 'Erreur lors du retrait d\'un fichier du document : :uuid',
            'flash_success' => 'Fichier retiré avec succès.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'trashed' => [
            'success' => 'Affichage des documents supprimés du fournisseur :name',
            'success_list' => 'Affichage de tous les documents fournisseurs supprimés',
            'error' => 'Erreur lors de l\'affichage des documents supprimés du fournisseur :uuid',
            'error_list' => 'Erreur lors de l\'affichage de tous les documents fournisseurs supprimés',
        ],
        'restore' => [
            'success' => 'Restauration du document : :name',
            'warning' => 'Tentative de restauration d\'un document inexistant : :uuid',
            'warning_meta' => 'Erreur métier lors de la restauration du document : :uuid',
            'error' => 'Erreur lors de la restauration du document : :uuid',
            'flash_success' => 'Document (:name) restauré avec succès.',
            'flash_warning' => 'Document introuvable.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'force_destroy' => [
            'success' => 'Suppression définitive du document : :name',
            'warning' => 'Tentative de suppression définitive d\'un document inexistant : :uuid',
            'warning_meta' => 'Erreur métier lors de la suppression définitive du document : :uuid',
            'error' => 'Erreur lors de la suppression définitive du document : :uuid',
            'flash_success' => 'Document (:name) supprimé définitivement avec succès.',
            'flash_warning' => 'Document introuvable.',
            'flash_error' => 'Une erreur est survenue.',
        ],
        'audits' => [
            'success' => 'Consultation des audits du fournisseur :name',
            'error' => 'Erreur lors de la consultation des audits du document : :uuid',
        ],
        'activity-logs' => [
            'success' => 'Consultation des journaux d\'activité du fournisseur :name',
            'error' => 'Erreur lors de la consultation des journaux d\'activité du document : :uuid',
        ],
    ],
];
