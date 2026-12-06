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
        Schema::create('enterprise_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            //
            $table->foreignId('enterprise_id')->constrained('enterprises')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('lang_id')->constrained('langs')->cascadeOnUpdate()->cascadeOnDelete();
            //
            $table->string('name', 150); // nom de l'entreprise (non unique)
            $table->string('slug'); // slug SEO-friendly
            $table->text('description'); // description (toujours obligatoire)
            //
            $table->timestamps();
            $table->softDeletes();
            //
            $table->unique(['enterprise_id', 'lang_id']);
            $table->unique(['slug', 'lang_id']);
            // Index pour les filtres courants
            $table->index(['deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enterprise_translations');
    }
};