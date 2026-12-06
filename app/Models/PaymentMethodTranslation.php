<?php

namespace App\Models;

use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethodTranslation extends Model
{
    // Traits pour les comportements communs (UUID, Slug, SoftDeletes, Audit, etc.)
    use HasModelBehaviors;

    // Table de traduction des méthodes de paiement
    protected $table = 'payment_method_translations';

    // Gestion automatique de created_at / updated_at
    public $timestamps = true;

    // Attributs autorisés pour l'assignation de masse (slug généré automatiquement)
    protected $fillable = [
        'payment_method_id',
        'lang_id',
        'name',
        'description',
    ];

    // Clé de route utilisée pour le binding implicite ({paymentMethodTranslation})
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
     * Relation vers la méthode de paiement parente.
     */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    /**
     * Relation vers la langue de cette traduction.
     */
    public function lang(): BelongsTo
    {
        return $this->belongsTo(Lang::class);
    }
}