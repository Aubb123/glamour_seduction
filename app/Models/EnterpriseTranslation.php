<?php

namespace App\Models;

use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnterpriseTranslation extends Model
{
    // Traits pour les comportements communs (UUID, Slug, SoftDeletes, Audit, etc.)
    use HasModelBehaviors;

    // Table de traduction des entreprises
    protected $table = 'enterprise_translations';

    // Gestion automatique de created_at / updated_at
    public $timestamps = true;

    // Attributs autorisés pour l'assignation de masse (slug généré automatiquement)
    protected $fillable = [
        'enterprise_id',
        'lang_id',
        'name',
        'description',
    ];

    // Clé de route utilisée pour le binding implicite ({enterpriseTranslation})
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Source utilisée pour générer automatiquement le slug.
     */
    protected static function getSlugSourceField(): string
    {
        return 'name';
    }

    /**
     * Champs surveillés pour régénérer le slug lors d'une mise à jour.
     */
    protected static function getSlugWatchedFields(): array
    {
        return ['name'];
    }

    /**
     * Relation vers l'entreprise parente.
     */
    public function enterprise(): BelongsTo
    {
        return $this->belongsTo(Enterprise::class, 'enterprise_id');
    }

    /**
     * Relation vers la langue de cette traduction.
     */
    public function lang(): BelongsTo
    {
        return $this->belongsTo(Lang::class);
    }
}