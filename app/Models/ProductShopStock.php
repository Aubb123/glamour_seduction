<?php

namespace App\Models;

use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Solde de stock global d'une variante dans une boutique.
 *
 * Cette table représente un solde courant (pas d'historique) : une seule ligne
 * par couple (boutique, variante), garantie par la contrainte d'unicité en base.
 * Le suivi détaillé par emplacement sera traité dans une étape ultérieure.
 */
class ProductShopStock extends Model
{
    // Traits pour les comportements communs (UUID, audit, logs, factory, etc.)
    use HasModelBehaviors;

    // Table associée aux stocks par boutique
    protected $table = 'product_shop_stocks';

    // Attributs autorisés pour l'assignation de masse
    protected $fillable = [
        'shop_id',
        'product_variant_id',
        'quantity',
    ];

    // Casts pour les attributs du modèle
    protected $casts = [
        'quantity' => 'integer',
    ];

    /**
     * Clé de liaison utilisée par le model binding implicite (routes {productShopStock}).
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Relation vers la boutique de rattachement.
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(ProductShop::class, 'shop_id');
    }

    /**
     * Relation vers la variante de produit concernée.
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * Scope pour récupérer uniquement les stocks des boutiques en mode « shop ».
     */
    public function scopeShopTracked($query): Builder
    {
        return $query->whereHas('shop', fn ($query) => $query->where('stock_tracking_mode', 'shop'));
    }
}