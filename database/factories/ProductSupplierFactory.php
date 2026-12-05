<?php

namespace Database\Factories;

use App\Enums\Products\Suppliers\ProductSupplierStatus;
use App\Enums\Products\Suppliers\ProductSupplierType;
use App\Models\GeoDivision;
use App\Models\ProductSupplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductSupplier>
 */
class ProductSupplierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'division_id' => GeoDivision::query()->value('id'),
            'currency_id' => null,
            'user_id' => User::query()->value('id'),
            'code' => 'SUP-'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 3, '0', STR_PAD_LEFT),
            'type' => ProductSupplierType::Company->value,
            'company_name' => fake()->company(),
            'contact_name' => fake()->name(),
            'city' => fake()->city(),
            'address' => fake()->address(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'phone' => fake()->numerify('+229#########'),
            'phone_secondary' => null,
            'email' => fake()->safeEmail(),
            'website' => fake()->url(),
            'default_lead_time_days' => fake()->numberBetween(0, 30),
            'notes' => fake()->sentence(),
            'additional_info' => null,
            'status' => ProductSupplierStatus::Active->value,
        ];
    }
}
