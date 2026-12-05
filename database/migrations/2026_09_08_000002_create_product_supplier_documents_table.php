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
        // Table: product_supplier_documents, enregistre les documents d'un fournisseur
        // (IFU, RCCM, licence, carte douanière, etc.)
        // NB : les fichiers ne sont PAS stockés ici — ils sont liés via cloud_files
        // (relation polymorphe fileable), comme les images d'un produit.
        // Exemple de document : "IFU" du fournisseur "SUP-001"
        Schema::create('product_supplier_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            //
            $table->foreignId('supplier_id')->constrained('product_suppliers')->cascadeOnUpdate()->cascadeOnDelete(); // Fournisseur propriétaire du document
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete(); // Utilisateur ayant ajouté le document (automatique, jamais modifié)
            //
            $table->string('type', 50); // Type de document : ifu, rccm, business_license, customs_card, other
            $table->string('number', 100)->nullable(); // Numéro du document (n° IFU, n° RCCM, ...) — unique par fournisseur
            $table->date('issued_at')->nullable(); // Date de délivrance
            $table->date('expires_at')->nullable(); // Date d'expiration
            //
            $table->boolean('is_verified')->default(false); // Document vérifié par l'équipe interne
            $table->foreignId('verified_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete(); // Utilisateur ayant vérifié le document
            $table->timestamp('verified_at')->nullable(); // Date de vérification
            //
            $table->text('notes')->nullable(); // Notes internes
            //
            $table->timestamps();
            $table->softDeletes();
            // Un même numéro de document ne peut exister qu'une fois par fournisseur
            // (les NULL sont multiples autorisés en MySQL : les documents sans numéro ne bloquent pas).
            $table->unique(['supplier_id', 'number']);
            // Index pour les filtres courants
            $table->index(['supplier_id', 'type']); // Retrouver les documents d'un fournisseur par type
            $table->index(['expires_at']); // Alerte « documents expirés »
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_supplier_documents');
    }
};
