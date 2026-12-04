<?php

namespace App\Enums\Products\Stocks;

use function __;

enum ProductStockMovementType: string
{
    case Receipt = 'receipt'; // Entrée de stock
    case Issue = 'issue'; // Sortie de stock
    case Transfer = 'transfer'; // Transfert entre deux stocks
    case Adjustment = 'adjustment'; // Ajustement de stock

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
     * Libellé traduit du type de mouvement.
     */
    public function label(): string
    {
        return match ($this) {
            self::Receipt => __('Entrée'),
            self::Issue => __('Sortie'),
            self::Transfer => __('Transfert'),
            self::Adjustment => __('Ajustement'),
        };
    }

    /**
     * Classe CSS du badge associé au type de mouvement.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Receipt => 'badge badge-soft-success',
            self::Issue => 'badge badge-soft-danger',
            self::Transfer => 'badge badge-soft-info',
            self::Adjustment => 'badge badge-soft-warning',
        };
    }
}
