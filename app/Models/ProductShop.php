<?php

namespace App\Models;

use App\Enums\Products\Shops\ProductShopStatus;
use App\Enums\Products\Shops\ProductShopStockTrackingMode;
use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductShop extends Model
{
    // Traits pour les comportements communs (UUID, Slug, timestamps, etc.)
    use HasModelBehaviors;

    // Table associée aux boutiques de produits
    protected $table = 'product_shops';

    // Clé étrangère utilisée pour les traductions de la boutique
    protected string $translationForeignKey = 'shop_id';

    // Modèle de traduction lié à la boutique
    protected string $translationModel = ProductShopTranslation::class;

    // Relations enfants dont la présence bloquera la suppression de cette boutique
    // (delete / force_delete) lors d'une suppression temporaire (BackendHelper::destroy_function)
    // ou définitive (BackendHelper::force_destroy_function).
    // NB : le module « stocks » ajoutera 'stocks' ici lorsqu'il existera.
    protected array $dependentRelations = ['locations'];

    // Attributs autorisés pour l'assignation de masse
    protected $fillable = [
        'sort_order',
        'code',
        'stock_tracking_mode',
        'division_id',
        'city',
        'address',
        'latitude',
        'longitude',
        'phone',
        'email',
        'notes',
        'additional_info',
        'status',
        'is_default',
    ];

    // Casts pour les attributs du modèle
    protected $casts = [
        'sort_order' => 'integer',
        'stock_tracking_mode' => ProductShopStockTrackingMode::class,
        'status' => ProductShopStatus::class,
        'is_default' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'additional_info' => 'array',
    ];

    /**
     * Clé de liaison utilisée par le model binding implicite (routes {productShop}).
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Relation vers la division de rattachement de la boutique
     * (dernier niveau administratif : commune, état, région, province…).
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(GeoDivision::class, 'division_id');
    }

    /**
     * Relation vers les emplacements physiques rattachés à cette boutique.
     */
    public function locations(): HasMany
    {
        return $this->hasMany(ProductShopLocation::class, 'shop_id');
    }

    /**
     * Relation vers les soldes de stock globaux rattachés à cette boutique.
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(ProductShopStock::class, 'shop_id');
    }

    /**
     * Scope pour récupérer uniquement les boutiques actives.
     */
    public function scopeActive($query): Builder
    {
        return $query->where('status', ProductShopStatus::Active);
    }

    /**
     * Indique si cette boutique est la boutique par défaut.
     */
    public function isDefault(): bool
    {
        return (bool) $this->is_default;
    }
}
