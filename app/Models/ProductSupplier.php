<?php

namespace App\Models;

use App\Enums\Products\Suppliers\ProductSupplierStatus;
use App\Enums\Products\Suppliers\ProductSupplierType;
use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductSupplier extends Model
{
    // Traits pour les comportements communs (UUID, timestamps, etc.)
    use HasModelBehaviors;

    // Table associée aux fournisseurs de produits
    protected $table = 'product_suppliers';

    // Les fournisseurs n'ont pas de table de traduction : on désactive le comportement
    // de traduction du trait HasTranslations (sinon destroy_function tenterait de
    // supprimer des traductions inexistantes).
    protected bool $hasTranslations = false;

    // Relations enfants dont la présence bloquera la suppression de ce fournisseur
    // (delete / force_delete) : un fournisseur ne peut pas être supprimé tant qu'il
    // possède des documents (même logique que les autres modules du projet).
    protected array $dependentRelations = ['documents'];

    // Attributs autorisés pour l'assignation de masse
    protected $fillable = [
        'division_id',
        'currency_id',
        'code',
        'type',
        'company_name',
        'contact_name',
        'city',
        'address',
        'latitude',
        'longitude',
        'phone',
        'phone_secondary',
        'email',
        'website',
        'default_lead_time_days',
        'notes',
        'additional_info',
        'status',
    ];

    // Casts pour les attributs du modèle
    protected $casts = [
        'type' => ProductSupplierType::class,
        'status' => ProductSupplierStatus::class,
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'default_lead_time_days' => 'integer',
        'additional_info' => 'array',
    ];

    /**
     * Clé de liaison utilisée par le model binding implicite (routes {productSupplier}).
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Relation vers la division de rattachement du fournisseur
     * (dernier niveau administratif : commune, état, région, province…).
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(GeoDivision::class, 'division_id');
    }

    /**
     * Relation vers la devise de facturation habituelle du fournisseur.
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    /**
     * Relation vers l'utilisateur ayant créé le fournisseur.
     * (renseigné automatiquement à la création, jamais modifié)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relation vers les documents du fournisseur.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ProductSupplierDocument::class, 'supplier_id');
    }

    /**
     * Relation vers les produits fournis par ce fournisseur.
     * (relation many-to-many via la table pivot product_product_supplier)
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_product_supplier', 'product_supplier_id', 'product_id')
            ->withPivot('min_price')
            ->withTimestamps();
    }

    /**
     * Scope pour récupérer uniquement les fournisseurs actifs.
     */
    public function scopeActive($query): Builder
    {
        return $query->where('status', ProductSupplierStatus::Active);
    }

    /**
     * Nom d'affichage du fournisseur (nom de l'entreprise, sinon contact, sinon code).
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->company_name ?: ($this->contact_name ?: $this->code);
    }
}
