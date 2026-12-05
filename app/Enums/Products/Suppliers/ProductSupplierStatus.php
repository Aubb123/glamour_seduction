<?php

namespace App\Enums\Products\Suppliers;

use function __;

enum ProductSupplierStatus: string
{
    case Active = 'active'; // Fournisseur actif (utilisable)
    case Inactive = 'inactive'; // Fournisseur inactif (masqué des opérations)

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
     * Libellé traduit du statut du fournisseur.
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => __('v1/backend/views/pages/products/suppliers/messages/suppliers-messages-labels.suppliers.status.active'),
            self::Inactive => __('v1/backend/views/pages/products/suppliers/messages/suppliers-messages-labels.suppliers.status.inactive'),
        };
    }

    /**
     * Classe CSS du badge associé au statut du fournisseur.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'badge badge-soft-success',
            self::Inactive => 'badge badge-soft-danger',
        };
    }
}
