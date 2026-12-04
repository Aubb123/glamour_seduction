<?php

namespace App\Models;

use App\Enums\Products\ShopLocations\ProductShopLocationStatus;
use App\Enums\Products\ShopLocations\ProductShopLocationType;
use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductShopLocation extends Model
{
    // Traits pour les comportements communs (UUID, timestamps, traductions, soft deletes, etc.)
    use HasModelBehaviors;

    // Table associée aux emplacements de boutique
    protected $table = 'product_shop_locations';

    // Clé étrangère utilisée pour les traductions de l'emplacement
    protected string $translationForeignKey = 'location_id';

    // Modèle de traduction lié à l'emplacement
    protected string $translationModel = ProductShopLocationTranslation::class;

    // Relations enfants dont la présence bloquera la suppression de cet emplacement
    // (delete / force_delete) lors d'une suppression temporaire (BackendHelper::destroy_function)
    // ou définitive (BackendHelper::force_destroy_function).
    // NB : les futurs modules « stocks » et « mouvements » ajouteront leurs relations ici.
    protected array $dependentRelations = ['children'];

    // Attributs autorisés pour l'assignation de masse
    protected $fillable = [
        'shop_id',
        'parent_id',
        'type',
        'code',
        'sort_order',
        'notes',
        'status',
    ];

    // Casts pour les attributs du modèle
    protected $casts = [
        'type' => ProductShopLocationType::class,
        'status' => ProductShopLocationStatus::class,
        'sort_order' => 'integer',
    ];

    /**
     * Clé de liaison utilisée par le model binding implicite (routes {productShopLocation}).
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
     * Relation vers l'emplacement parent (null = emplacement racine).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ProductShopLocation::class, 'parent_id');
    }

    /**
     * Relation vers les emplacements enfants de cet emplacement.
     */
    public function children(): HasMany
    {
        return $this->hasMany(ProductShopLocation::class, 'parent_id');
    }

    /**
     * Relation vers les soldes de stock détaillés rattachés à cet emplacement.
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(ProductShopLocationStock::class, 'shop_location_id');
    }

    /**
     * Scope pour récupérer uniquement les emplacements actifs.
     */
    public function scopeActive($query): Builder
    {
        return $query->where('status', ProductShopLocationStatus::Active);
    }

    /**
     * Indique si cet emplacement est un emplacement racine (sans parent).
     */
    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }
}