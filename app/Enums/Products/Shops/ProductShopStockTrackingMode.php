<?php

namespace App\Enums\Products\Shops;

use function __;

enum ProductShopStockTrackingMode: string
{
    case Shop = 'shop'; // Mode de suivi du stock : global par boutique
    case Location = 'location'; // Mode de suivi du stock : détaillé par emplacement dans la boutique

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
     * Libellé traduit du mode de suivi du stock.
     */
    public function label(): string
    {
        return match ($this) {
            self::Shop => __('Global par boutique'),
            self::Location => __('Détaillé par emplacement'),
        };
    }

    /**
     * Classe CSS du badge associé au mode de suivi du stock.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Shop => 'badge badge-soft-primary',
            self::Location => 'badge badge-soft-info',
        };
    }
}