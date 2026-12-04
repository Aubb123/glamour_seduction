<?php

namespace App\Models;

use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Solde de stock détaillé d'une variante dans un emplacement précis d'une boutique.
 *
 * Cette table représente un solde courant (pas d'historique) : une seule ligne
 * par couple (emplacement, variante), garantie par la contrainte d'unicité en base.
 * La boutique est retrouvée via la relation `location.shop` (pas de shop_id redondant).
 * Le stock par emplacement n'est permis que pour une boutique en mode « location ».
 */
class ProductShopLocationStock extends Model
{
    // Traits pour les comportements communs (UUID, audit, logs, factory, etc.)
    use HasModelBehaviors;

    // Table associée aux stocks par emplacement
    protected $table = 'product_shop_location_stocks';

    // Attributs autorisés pour l'assignation de masse
    protected $fillable = [
        'shop_location_id',
        'product_variant_id',
        'quantity',
    ];

    // Casts pour les attributs du modèle
    protected $casts = [
        'quantity' => 'integer',
    ];

    /**
     * Clé de liaison utilisée par le model binding implicite (routes {productShopLocationStock}).
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Relation vers l'emplacement de rattachement.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(ProductShopLocation::class, 'shop_location_id');
    }

    /**
     * Relation vers la variante de produit concernée.
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * Récupère la boutique parente via l'emplacement (pas de shop_id redondant).
     */
    public function shop(): ?ProductShop
    {
        return $this->location?->shop;
    }

    /**
     * Scope pour récupérer uniquement les stocks des boutiques en mode « location ».
     */
    public function scopeLocationTracked($query): Builder
    {
        return $query->whereHas('location.shop', fn ($query) => $query
            ->where('stock_tracking_mode', 'location'));
    }
}