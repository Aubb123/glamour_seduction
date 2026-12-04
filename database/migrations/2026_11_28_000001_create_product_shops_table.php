<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Table: product_shops, enregistre les boutiques de produits
        // Une boutique possède un code unique et peut être la boutique par défaut
        // Exemple de boutique : "COT-01" (Cotonou, active, par défaut)
        Schema::create('product_shops', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            //
            $table->integer('sort_order')->unique(); // Ordre d'affichage de la boutique dans les listes : 0 en premier
            $table->string('code', 30)->unique(); // Référence interne unique de la boutique (ex : COT-01)
            $table->enum('stock_tracking_mode', ['shop', 'location'])->default('shop'); // Mode de suivi du stock : global par boutique ou détaillé par emplacement
            //
            $table->foreignId('division_id')->constrained('geo_divisions')->cascadeOnUpdate()->cascadeOnDelete(); // Division de rattachement de la boutique (obligatoire)
            $table->string('city')->nullable(); // Ville de la boutique
            $table->string('address')->nullable(); // Adresse complète de la boutique
            $table->decimal('latitude', 10, 7)->nullable(); // Latitude GPS (entre -90 et 90)
            $table->decimal('longitude', 10, 7)->nullable(); // Longitude GPS (entre -180 et 180)
            //
            $table->string('phone')->nullable(); // Téléphone du contact
            $table->string('email')->nullable(); // Email du contact
            $table->text('notes')->nullable(); // Notes internes libres
            $table->json('additional_info')->nullable(); // Informations supplémentaires (JSON, réservé pour un usage futur)
            //
            $table->enum('status', ['active', 'inactive'])->default('inactive'); // Indique si la boutique est active
            $table->boolean('is_default')->default(false); // Boutique par défaut (une seule autorisée)
            //
            $table->timestamps();
            $table->softDeletes();
            // Index pour les filtres courants
            $table->index(['status', 'deleted_at']); // Index pour les filtres courants
            $table->index(['division_id', 'city']); // Retrouve rapidement les boutiques d'une division ou d'une ville
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_shops');
    }
};
