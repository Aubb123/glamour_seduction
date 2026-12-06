<?php

namespace App\Enums\Payments\Methods;

use function __;

/**
 * Liste (extensible) des drivers de passerelle de paiement supportés.
 *
 * Pour ajouter un driver, il suffit d'ajouter un nouveau `case` ici :
 * la validation (Rule::in(self::values())) et les formulaires s'adaptent
 * automatiquement. Aucune intégration réelle n'est fournie à ce stade.
 */
enum PaymentMethodDriver: string
{
    case Fedapay = 'fedapay';
    case Kkiapay = 'kkiapay';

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
     * Libellé traduit du driver.
     */
    public function label(): string
    {
        return match ($this) {
            self::Fedapay => __('FedaPay'),
            self::Kkiapay => __('KKiaPay'),
        };
    }
}