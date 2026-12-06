<?php

namespace App\Enums\Payments\Methods;

use function __;

enum PaymentMethodMode: string
{
    case Test = 'test'; // Mode de test (sandbox)
    case Live = 'live'; // Mode de production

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
     * Libellé traduit du mode de la méthode de paiement.
     */
    public function label(): string
    {
        return match ($this) {
            self::Test => __('Test'),
            self::Live => __('Production'),
        };
    }

    /**
     * Classe CSS du badge associé au mode.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Test => 'badge badge-soft-warning',
            self::Live => 'badge badge-soft-success',
        };
    }
}