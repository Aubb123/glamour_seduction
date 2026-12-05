<?php

namespace App\Enums\Products\Suppliers;

use function __;

enum ProductSupplierType: string
{
    case Company = 'company'; // Fournisseur de type entreprise
    case Individual = 'individual'; // Fournisseur de type particulier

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
     * Libellé traduit du type de fournisseur.
     */
    public function label(): string
    {
        return match ($this) {
            self::Company => __('v1/backend/views/pages/products/suppliers/messages/suppliers-messages-labels.suppliers.type.company'),
            self::Individual => __('v1/backend/views/pages/products/suppliers/messages/suppliers-messages-labels.suppliers.type.individual'),
        };
    }

    /**
     * Classe CSS du badge associé au type de fournisseur.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Company => 'badge badge-soft-success',
            self::Individual => 'badge badge-soft-info',
        };
    }
}
