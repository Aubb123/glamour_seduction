<?php

namespace App\Enums\Enterprises;

use function __;

enum EnterpriseStatus: string
{
    case Pending = 'pending'; // En attente de validation
    case Active = 'active'; // Active
    case Inactive = 'inactive'; // Désactivée
    case Suspended = 'suspended'; // Suspendue
    case Rejected = 'rejected'; // Rejetée

    /**
     * Liste des valeurs acceptées (source unique de vérité pour la validation).
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Libellé traduit du statut de l'entreprise.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => __('En attente'),
            self::Active => __('Active'),
            self::Inactive => __('Inactive'),
            self::Suspended => __('Suspendue'),
            self::Rejected => __('Rejetée'),
        };
    }

    /**
     * Classe CSS du badge associé au statut.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'badge badge-soft-warning',
            self::Active => 'badge badge-soft-success',
            self::Inactive => 'badge badge-soft-secondary',
            self::Suspended => 'badge badge-soft-danger',
            self::Rejected => 'badge badge-soft-dark',
        };
    }
}