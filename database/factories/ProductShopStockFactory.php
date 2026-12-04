<?php

namespace Database\Factories;

use App\Models\ProductShop;
use App\Models\ProductShopStock;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductShopStock>
 */
class ProductShopStockFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * NB : un couple (boutique, variante) est unique ; la quantité est positive.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shop_id' => ProductShop::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => $this->faker->numberBetween(0, 9999),
        ];
    }
}