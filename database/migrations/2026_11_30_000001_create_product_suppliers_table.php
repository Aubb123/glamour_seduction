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
        // Table: product_suppliers, enregistre les fournisseurs de produits
        // Un fournisseur possède un code unique (généré automatiquement, ex : SUP-001),
        // un type (entreprise, particulier) et peut être rattaché à une division et une devise
        // Exemple de fournisseur : "SUP-001" (entreprise, actif)
        Schema::create('product_suppliers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            //
            $table->foreignId('division_id')->constrained('geo_divisions')->cascadeOnUpdate()->cascadeOnDelete(); // Division de rattachement du fournisseur (obligatoire)
            $table->foreignId('currency_id')->nullable()->constrained('currencies')->cascadeOnUpdate()->nullOnDelete(); // Devise de facturation habituelle (facultative)
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete(); // Utilisateur ayant créé le fournisseur (renseigné automatiquement, jamais modifié)
            //
            $table->string('code', 30)->unique(); // Référence interne unique du fournisseur, générée automatiquement (ex : SUP-001)
            $table->enum('type', ['company', 'individual'])->default('company'); // Type de fournisseur : entreprise ou particulier
            $table->string('company_name')->nullable(); // Nom de l'entreprise (si type = company)
            $table->string('contact_name')->nullable(); // Personne à contacter
            //
            $table->string('city')->nullable(); // Ville du fournisseur
            $table->string('address')->nullable(); // Adresse complète du fournisseur
            $table->decimal('latitude', 10, 7)->nullable(); // Latitude GPS (entre -90 et 90)
            $table->decimal('longitude', 10, 7)->nullable(); // Longitude GPS (entre -180 et 180)
            //
            $table->string('phone')->nullable(); // Téléphone principal (WhatsApp au Bénin)
            $table->string('phone_secondary')->nullable(); // Téléphone secondaire
            $table->string('email')->nullable(); // Email du contact
            $table->string('website')->nullable(); // Site web du fournisseur
            //
            $table->integer('default_lead_time_days')->nullable(); // Délai de livraison habituel (en jours)
            //
            $table->text('notes')->nullable(); // Notes internes libres
            $table->json('additional_info')->nullable(); // Informations supplémentaires (JSON : bancaire, contacts multiples, etc.)
            //
            $table->enum('status', ['active', 'inactive'])->default('inactive'); // Indique si le fournisseur est actif
            //
            $table->timestamps();
            $table->softDeletes();
            // Index pour les filtres courants
            $table->index(['status', 'type', 'deleted_at']); // Index pour les filtres courants
            $table->index(['division_id', 'city']); // Retrouve rapidement les fournisseurs d'une division ou d'une ville
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_suppliers');
    }
};
