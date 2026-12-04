<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('BRG-###')),
            'name' => ucfirst(fake()->words(3, true)),
            'category_id' => Category::query()->inRandomOrder()->value('id') ?? Category::factory(),
            'unit_id' => Unit::query()->inRandomOrder()->value('id') ?? Unit::factory(),
            'description' => fake()->sentence(),
            'min_stock' => fake()->numberBetween(5, 50),
            'is_active' => true,
        ];
    }

    // State (Modul 2): variasi data
    public function nonaktif(): static
    {
        return $this->state(fn (array $atribut) => ['is_active' => false]);
    }
}
