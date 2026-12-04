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
        // Table: product_shop_translations, enregistre les traductions des boutiques
        // Une boutique peut avoir plusieurs traductions, une par langue et une traduction appartient à une seule boutique
        // Exemple de traduction : "Boutique principale" (fr) > "Main shop" (en)
        Schema::create('product_shop_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            //
            $table->foreignId('shop_id')->constrained('product_shops')->cascadeOnUpdate()->cascadeOnDelete(); // Clé étrangère vers product_shops
            $table->foreignId('lang_id')->constrained('langs')->cascadeOnUpdate()->cascadeOnDelete(); // Clé étrangère vers la table langs fr, en, ar, es, pt, zh, de
            //
            $table->string('name', 150); // Nom de la boutique dans la langue de traduction
            $table->string('slug'); // Slug SEO-friendly
            $table->text('description'); // Description de la boutique dans la langue de traduction (obligatoire)
            //
            $table->timestamps();
            $table->softDeletes();
            // Contraintes d'unicité
            $table->unique(['shop_id', 'lang_id']); // Une seule traduction par boutique et par langue
            $table->unique(['name', 'lang_id']); // Nom unique par langue
            $table->unique(['slug', 'lang_id']); // Slug unique par langue
            // Index pour les filtres courants
            $table->index(['deleted_at']); // Index pour les filtres courants
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_shop_translations');
    }
};
