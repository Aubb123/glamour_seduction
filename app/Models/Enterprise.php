<?php

namespace App\Models;

use App\Enums\Enterprises\EnterpriseStatus;
use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enterprise extends Model
{
    // Traits pour les comportements communs (UUID, Slug, Translations, SoftDeletes, Audit, etc.)
    use HasModelBehaviors;

    // Nom de la table
    protected $table = 'enterprises';

    // Clé étrangère utilisée par le modèle de traduction (colonne `enterprise_id`)
    protected string $translationForeignKey = 'enterprise_id';

    // Relations enfants bloquant la suppression (point d'extension : commandes, paiements...).
    protected array $dependentRelations = [];

    // Attributs autorisés pour l'assignation de masse
    protected $fillable = [
        'division_id',
        'code',
        'email',
        'phone',
        'website',
        'status',
    ];

    // Conversion automatique des types d'attributs
    protected $casts = [
        'status' => EnterpriseStatus::class,
    ];

    // Clé de route utilisée pour le binding implicite ({enterprise} en UUID)
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ─────────────────────────────────────────────
    // RELATIONS
    // ─────────────────────────────────────────────

    /**
     * Division administrative de rattachement.
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(GeoDivision::class, 'division_id');
    }

    /**
     * Traductions rattachées à cette entreprise.
     */
    public function enterpriseTranslations(): HasMany
    {
        return $this->hasMany(EnterpriseTranslation::class, 'enterprise_id');
    }

    // ─────────────────────────────────────────────
    // SCOPES
    // ─────────────────────────────────────────────

    /**
     * Scope pour récupérer uniquement les entreprises actives.
     */
    public function scopeActive($query): Builder
    {
        return $query->where('status', EnterpriseStatus::Active);
    }

    /**
     * Scope pour filtrer par statut.
     */
    public function scopeStatus($query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}