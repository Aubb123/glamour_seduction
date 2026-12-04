<?php

namespace Database\Factories;

use App\Models\ProductShopLocation;
use App\Models\ProductShopLocationStock;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductShopLocationStock>
 */
class ProductShopLocationStockFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * NB : un couple (emplacement, variante) est unique ; la quantité est positive.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shop_location_id' => ProductShopLocation::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => $this->faker->numberBetween(0, 9999),
        ];
    }
}