<?php

namespace App\Enums\Products\Suppliers;

use function __;

enum ProductSupplierDocumentType: string
{
    case Ifu = 'ifu'; // Identifiant Fiscal Unique
    case Rccm = 'rccm'; // Registre du Commerce et du Crédit Mobilier
    case BusinessLicense = 'business_license'; // Licence commerciale
    case CustomsCard = 'customs_card'; // Carte douanière
    case Other = 'other'; // Autre document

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
     * Libellé traduit du type de document.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ifu => __('v1/backend/views/pages/products/suppliers/documents/messages/supplier-documents-messages-enum.supplier-documents.type.ifu'),
            self::Rccm => __('v1/backend/views/pages/products/suppliers/documents/messages/supplier-documents-messages-enum.supplier-documents.type.rccm'),
            self::BusinessLicense => __('v1/backend/views/pages/products/suppliers/documents/messages/supplier-documents-messages-enum.supplier-documents.type.business_license'),
            self::CustomsCard => __('v1/backend/views/pages/products/suppliers/documents/messages/supplier-documents-messages-enum.supplier-documents.type.customs_card'),
            self::Other => __('v1/backend/views/pages/products/suppliers/documents/messages/supplier-documents-messages-enum.supplier-documents.type.other'),
        };
    }

    /**
     * Classe CSS du badge associé au type de document.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Ifu => 'badge badge-soft-primary',
            self::Rccm => 'badge badge-soft-info',
            self::BusinessLicense => 'badge badge-soft-success',
            self::CustomsCard => 'badge badge-soft-warning',
            self::Other => 'badge badge-soft-secondary',
        };
    }
}
