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
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            //
            $table->string('code', 30)->unique(); // Identifiant technique : 'cash', 'fedapay', 'kkiapay'
            $table->enum('type', ['cash', 'online', 'manual'])->default('online'); // Type de méthode de paiement
            $table->string('driver', 30)->nullable(); // Driver du PaymentGatewayService (fedapay, kkiapay, ...) — null si hors ligne
            $table->enum('mode', ['test', 'live'])->default('test'); // Mode d'exécution (test / production)
            //
            $table->string('key_public')->nullable(); // Clé publique uniquement (jamais de secret en base)
            $table->json('others')->nullable(); // Configuration spécifique au driver (options non sensibles)
            //
            $table->enum('status', ['active', 'inactive'])->default('inactive');
            //
            $table->timestamps();
            $table->softDeletes();
            // Index pour les filtres courants
            $table->index(['status', 'type', 'deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};