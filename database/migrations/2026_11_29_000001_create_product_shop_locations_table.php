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
        // Table: product_shop_locations, enregistre les emplacements physiques d'une boutique
        // Un emplacement appartient à une boutique, peut avoir un emplacement parent (hiérarchie libre)
        // et porte un code unique par boutique (ex : COT-01-Z1)
        Schema::create('product_shop_locations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            //
            $table->foreignId('shop_id')->constrained('product_shops')->restrictOnDelete()->cascadeOnUpdate(); // Boutique de rattachement (obligatoire)
            $table->foreignId('parent_id')->nullable()->constrained('product_shop_locations')->restrictOnDelete()->cascadeOnUpdate(); // Emplacement parent (hiérarchie libre, null = racine)
            //
            $table->enum('type', ['zone', 'aisle', 'shelf', 'bin'])->default('shelf'); // Type d'emplacement : zone, allée, étagère ou bac
            $table->string('code', 30); // Référence interne unique PAR BOUTIQUE (ex : COT-01-Z1)
            $table->unsignedInteger('sort_order')->default(0); // Ordre d'affichage DANS la boutique : 0 en premier
            $table->text('notes')->nullable(); // Notes internes libres
            $table->enum('status', ['active', 'inactive'])->default('inactive'); // Indique si l'emplacement est utilisable
            //
            $table->timestamps();
            $table->softDeletes();
            //
            $table->unique(['shop_id', 'code']); // Code unique par boutique (corbeille incluse)
            $table->unique(['shop_id', 'sort_order']); // Ordre d'affichage unique par boutique (corbeille incluse)
            // Index pour les filtres courants (noms explicites : limite MySQL de 64 caractères)
            $table->index(['shop_id', 'parent_id', 'status', 'deleted_at'], 'psl_shop_parent_status_deleted_index'); // Filtres boutique / parent / statut
            $table->index(['type'], 'psl_type_index'); // Filtre par type d'emplacement
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_shop_locations');
    }
};