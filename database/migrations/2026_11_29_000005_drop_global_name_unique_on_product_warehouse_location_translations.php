<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Option A : le nom d'un emplacement peut se répéter d'un entrepôt à l'autre.
 *
 * On retire l'unicité GLOBALE du nom par langue (pwl_translations_name_lang_unique)
 * afin de permettre deux « Zone A » dans deux entrepôts différents. L'unicité du nom
 * est désormais vérifiée au niveau applicatif, scopée par entrepôt
 * (ProductWarehouseLocationService::syncTranslations via BackendHelper::assertTranslationUniqueness).
 *
 * NB : l'index unique sur (slug, lang_id) est CONSERVÉ — le trait HasSlug garantit
 * déjà des slugs globalement uniques (suffixe -1, -2, ...), donc aucune duplication
 * de slug n'est possible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_warehouse_location_translations', function (Blueprint $table) {
            $table->dropUnique('pwl_translations_name_lang_unique');
        });
    }

    public function down(): void
    {
        Schema::table('product_warehouse_location_translations', function (Blueprint $table) {
            $table->unique(['name', 'lang_id'], 'pwl_translations_name_lang_unique');
        });
    }
};