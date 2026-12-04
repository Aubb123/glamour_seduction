<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            // Permet de regrouper les lignes appartenant à une même opération,
            // par exemple les deux côtés d'un transfert.
            $table->uuid('operation_uuid')->nullable();

            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained('product_warehouses')->cascadeOnUpdate()->cascadeOnDelete();

            // Null en mode warehouse ; renseigné en mode location.
            $table->foreignId('location_id')->nullable()->constrained('product_warehouse_locations')->cascadeOnUpdate()->cascadeOnDelete();
            $table->enum('type', ['receipt', 'issue', 'transfer', 'adjustment']);

            // Positif pour une entrée, négatif pour une sortie.
            $table->integer('quantity_delta');

            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();

            // Journal d'audit : pas de updated_at.
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();

            $table->index(['warehouse_id', 'created_at'], 'psm_warehouse_created_index');
            $table->index(['product_variant_id', 'created_at'], 'psm_variant_created_index');
            $table->index(['location_id', 'created_at'], 'psm_location_created_index');
            $table->index('operation_uuid', 'psm_operation_uuid_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_stock_movements');
    }
};
