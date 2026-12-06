<?php

namespace App\Models;

use App\Enums\Payments\Methods\PaymentMethodDriver;
use App\Enums\Payments\Methods\PaymentMethodMode;
use App\Enums\Payments\Methods\PaymentMethodStatus;
use App\Enums\Payments\Methods\PaymentMethodType;
use App\Traits\HasModelBehaviors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    // Traits pour les comportements communs (UUID, Slug, Translations, SoftDeletes, Audit, etc.)
    use HasModelBehaviors;

    // Nom de la table associée
    protected $table = 'payment_methods';

    // Clé étrangère utilisée par le modèle de traduction (colonne `payment_method_id`)
    protected string $translationForeignKey = 'payment_method_id';

    // Relations enfants dont la présence bloquerait la suppression.
    // Aucune pour l'instant (les commandes / paiements n'existent pas encore) :
    // point d'extension — ajouter ici ['orders', 'payments'] le jour venu.
    protected array $dependentRelations = [];

    // Attributs autorisés pour l'assignation de masse
    protected $fillable = [
        'code',
        'type',
        'driver',
        'mode',
        'key_public',
        'others',
        'status',
    ];

    // Conversion automatique des types d'attributs
    protected $casts = [
        'type' => PaymentMethodType::class,
        'driver' => PaymentMethodDriver::class,
        'mode' => PaymentMethodMode::class,
        'status' => PaymentMethodStatus::class,
        'others' => 'array',
    ];

    // Clé de route utilisée pour le binding implicite ({paymentMethod} en UUID)
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ─────────────────────────────────────────────
    // RELATIONS
    // ─────────────────────────────────────────────

    /**
     * Traductions rattachées à cette méthode de paiement.
     */
    public function paymentMethodTranslations(): HasMany
    {
        return $this->hasMany(PaymentMethodTranslation::class, 'payment_method_id');
    }

    // ─────────────────────────────────────────────
    // SCOPES
    // ─────────────────────────────────────────────

    /**
     * Scope pour récupérer uniquement les méthodes actives.
     */
    public function scopeActive($query): Builder
    {
        return $query->where('status', PaymentMethodStatus::Active);
    }

    /**
     * Scope pour filtrer par type.
     */
    public function scopeType($query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Scope pour filtrer par mode.
     */
    public function scopeMode($query, string $mode): Builder
    {
        return $query->where('mode', $mode);
    }

    // ─────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────

    /**
     * Indique si la méthode nécessite une passerelle en ligne (driver).
     */
    public function isOnline(): bool
    {
        return $this->type === PaymentMethodType::Online;
    }
}