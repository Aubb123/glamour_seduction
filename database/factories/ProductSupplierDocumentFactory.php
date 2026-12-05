<?php

namespace Database\Factories;

use App\Enums\Products\Suppliers\ProductSupplierDocumentType;
use App\Models\ProductSupplier;
use App\Models\ProductSupplierDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductSupplierDocument>
 */
class ProductSupplierDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_id' => ProductSupplier::query()->value('id'),
            'user_id' => User::query()->value('id'),
            'type' => ProductSupplierDocumentType::Ifu->value,
            'number' => fake()->unique()->numerify('IFU-##########'),
            'issued_at' => fake()->dateTimeBetween('-2 years', 'now'),
            'expires_at' => null,
            'is_verified' => false,
            'verified_by' => null,
            'verified_at' => null,
            'notes' => fake()->sentence(),
        ];
    }
}
