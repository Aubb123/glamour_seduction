<?php

namespace App\Models;

use App\Enums\Products\Suppliers\ProductSupplierDocumentType;
use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSupplierDocument extends Model
{
    // Traits pour les comportements communs (UUID, CloudFiles, timestamps, etc.)
    use HasModelBehaviors;

    // Table associée aux documents des fournisseurs
    protected $table = 'product_supplier_documents';

    // Les documents n'ont pas de table de traduction : on désactive le comportement
    // de traduction du trait HasTranslations.
    protected bool $hasTranslations = false;

    // Relations enfants dont la présence bloquera la suppression de ce document.
    // NB : les fichiers sont des cloud_files (polymorphe) et ne bloquent pas la
    // suppression du document (ils suivent le cycle de vie du document).
    protected array $dependentRelations = [];

    // Attributs autorisés pour l'assignation de masse.
    // NB : user_id, verified_by et verified_at sont volontairement exclus :
    // ils sont renseignés explicitement par le service (créateur automatique,
    // vérification via action dédiée) et ne viennent jamais du formulaire.
    protected $fillable = [
        'supplier_id',
        'type',
        'number',
        'issued_at',
        'expires_at',
        'is_verified',
        'notes',
    ];

    // Casts pour les attributs du modèle
    protected $casts = [
        'type' => ProductSupplierDocumentType::class,
        'issued_at' => 'date',
        'expires_at' => 'date',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
    ];

    /**
     * Clé de liaison utilisée par le model binding implicite (routes {productSupplierDocument}).
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Relation vers le fournisseur propriétaire du document.
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ProductSupplier::class, 'supplier_id');
    }

    /**
     * Relation vers l'utilisateur ayant ajouté le document (créateur).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relation vers l'utilisateur ayant vérifié le document.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Scope : documents expirés (date d'expiration dépassée).
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')->whereDate('expires_at', '<', today());
    }

    /**
     * Scope : documents qui expirent bientôt (dans les 30 prochains jours).
     */
    public function scopeExpiringSoon(Builder $query, int $days = 30): Builder
    {
        return $query->whereNotNull('expires_at')
            ->whereDate('expires_at', '>=', today())
            ->whereDate('expires_at', '<=', today()->addDays($days));
    }

    /**
     * Indique si le document est expiré.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Indique si le document expire bientôt (dans les 30 prochains jours).
     */
    public function isExpiringSoon(int $days = 30): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->isFuture()
            && $this->expires_at->lessThanOrEqualTo(today()->addDays($days));
    }
}
