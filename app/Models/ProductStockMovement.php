<?php

namespace App\Models;

use App\Enums\Products\Stocks\ProductStockMovementType;
use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mouvement de stock (entrée, sortie, transfert, ajustement).
 *
 * Journal d'audit durable : pas de updated_at.
 * Toute correction doit se faire par un nouveau mouvement.
 */
class ProductStockMovement extends Model
{
    // Traits pour les comportements communs (UUID, audit, logs, factory, etc.)
    use HasModelBehaviors;

    // Table associée aux mouvements de stock
    protected $table = 'product_stock_movements';

    // Journal d'audit : pas de updated_at.
    public bool $isAutoWriteUpdatedAt = false;

    // Attributs autorisés pour l'assignation de masse
    protected $fillable = [
        'operation_uuid',
        'product_variant_id',
        'warehouse_id',
        'location_id',
        'type',
        'quantity_delta',
        'reference',
        'notes',
        'user_id',
    ];

    // Casts pour les attributs du modèle
    protected $casts = [
        'type' => ProductStockMovementType::class,
        'quantity_delta' => 'integer',
    ];

    /**
     * Clé de liaison utilisée par le model binding implicite (routes {productStockMovement}).
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Relation vers l'entrepôt concerné.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(ProductWarehouse::class, 'warehouse_id');
    }

    /**
     * Relation vers l'emplacement concerné (null en mode warehouse).
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(ProductWarehouseLocation::class, 'location_id');
    }

    /**
     * Relation vers la variante concernée.
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * Relation vers l'utilisateur auteur.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope pour filtrer par variante.
     */
    public function scopeForVariant($query, int $variantId): Builder
    {
        return $query->where('product_variant_id', $variantId);
    }

    /**
     * Scope pour filtrer par entrepôt.
     */
    public function scopeForWarehouse($query, int $warehouseId): Builder
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    /**
     * Scope pour filtrer par emplacement.
     */
    public function scopeForLocation($query, int $locationId): Builder
    {
        return $query->where('location_id', $locationId);
    }
}
