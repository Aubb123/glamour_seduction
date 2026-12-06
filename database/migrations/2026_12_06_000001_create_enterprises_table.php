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
        // Table: enterprises, enregistre les entreprises de la plateforme multi-entreprise.
        Schema::create('enterprises', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            //
            $table->foreignId('division_id')->constrained('geo_divisions')->cascadeOnUpdate()->cascadeOnDelete(); // division administrative de rattachement
            $table->string('code', 30)->unique(); // identifiant technique (sous-domaine), ex : 'acme', modifiable
            $table->string('email'); // email de contact (obligatoire)
            $table->string('phone', 30); // téléphone (obligatoire)
            $table->string('website')->nullable(); // site web (facultatif)
            //
            $table->enum('status', ['pending', 'active', 'inactive', 'suspended', 'rejected'])->default('pending');
            //
            $table->timestamps();
            $table->softDeletes();
            //
            $table->index(['division_id']);
            $table->index(['status', 'deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enterprises');
    }
};