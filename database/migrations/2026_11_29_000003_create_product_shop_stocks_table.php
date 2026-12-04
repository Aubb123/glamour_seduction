<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_shop_stocks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('shop_id')->constrained('product_shops')->cascadeOnUpdate()->cascadeOnDelete();

            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnUpdate()->cascadeOnDelete();

            $table->integer('quantity')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['shop_id', 'product_variant_id'],
                'pss_shop_variant_unique'
            );

            $table->index('product_variant_id', 'pss_variant_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_shop_stocks');
    }
};