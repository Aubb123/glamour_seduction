<?php

namespace Database\Factories;

use App\Enums\Products\Stocks\ProductStockMovementType;
use App\Models\ProductStockMovement;
use App\Models\ProductVariant;
use App\Models\ProductWarehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductStockMovement>
 */
class ProductStockMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(),
            'warehouse_id' => ProductWarehouse::factory(),
            'location_id' => null,
            'type' => ProductStockMovementType::Receipt,
            'quantity_delta' => $this->faker->numberBetween(1, 9999),
            'reference' => $this->faker->optional()->bothify('REF-####'),
            'notes' => $this->faker->optional()->sentence(),
        ];
    }
}
