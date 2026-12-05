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
        // Table pivot: product_product_supplier
        // Relation many-to-many entre les produits et les fournisseurs :
        //  - un produit peut être fourni par plusieurs fournisseurs ;
        //  - un fournisseur peut fournir plusieurs produits.
        // `min_price` = prix minimum auquel le produit est acheté chez CE fournisseur.
        // Exemple : le produit « T-shirt rouge » est acheté 3 000 chez « SUP-001 » et 3 500 chez « SUP-002 ».
        Schema::create('product_product_supplier', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnUpdate()->cascadeOnDelete(); // Produit concerné
            $table->foreignId('product_supplier_id')->constrained('product_suppliers')->cascadeOnUpdate()->cascadeOnDelete(); // Fournisseur concerné
            $table->decimal('min_price', 10, 2)->nullable(); // Prix minimum d'achat chez ce fournisseur (facultatif)
            //
            $table->timestamps();
            // Un même fournisseur ne peut être lié qu'une seule fois à un produit donné
            $table->unique(['product_id', 'product_supplier_id']);
            // Index pour retrouver rapidement les produits d'un fournisseur
            $table->index(['product_supplier_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_product_supplier');
    }
};