<?php

namespace App\Enums\Payments\Methods;

use function __;

enum PaymentMethodType: string
{
    case Cash = 'cash'; // Paiement en espèces (à la livraison)
    case Online = 'online'; // Paiement en ligne via une passerelle
    case Manual = 'manual'; // Paiement manuel (virement, etc.)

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
     * Indique si ce type de méthode nécessite une passerelle en ligne (driver).
     */
    public function requiresGateway(): bool
    {
        return $this === self::Online;
    }

    /**
     * Libellé traduit du type de méthode de paiement.
     */
    public function label(): string
    {
        return match ($this) {
            self::Cash => __('Espèces'),
            self::Online => __('En ligne'),
            self::Manual => __('Manuel'),
        };
    }

    /**
     * Classe CSS du badge associé au type.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Cash => 'badge badge-soft-warning',
            self::Online => 'badge badge-soft-info',
            self::Manual => 'badge badge-soft-secondary',
        };
    }
}