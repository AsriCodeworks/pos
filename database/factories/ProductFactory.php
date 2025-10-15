<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = \App\Models\Product::class;

    public function definition(): array
    {
        return [
            'sku' => strtoupper($this->faker->unique()->bothify('PROD-####')),
            'name' => $this->faker->word(),
            'description' => $this->faker->sentence(),
            'price' => $this->faker->randomFloat(2, 1, 500),
            'cost' => $this->faker->randomFloat(2, 1, 400),
            'stock' => $this->faker->numberBetween(0, 100),
            'unit' => 'pcs',
            'is_active' => true,
            'meta' => ['category' => $this->faker->word()],
        ];
    }
}
