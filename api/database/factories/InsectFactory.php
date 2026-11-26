<?php

namespace Database\Factories;

use App\Models\Insect;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Insect> */
class InsectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dex_number' => fake()->unique()->numberBetween(1, 100000),
            'label' => fake()->unique()->slug(3),
            'common_name' => fake()->words(2, true),
            'scientific_name' => fake()->words(2, true),
            'order' => 'Coleoptera',
            'family' => 'Carabidae',
            'description' => fake()->sentence(),
            'habitat' => fake()->sentence(),
            'diet' => fake()->sentence(),
            'size_measure' => 'body length',
            'size_min_mm' => 5,
            'size_max_mm' => 10,
            'rarity' => 'common',
            'fun_facts' => [fake()->sentence()],
        ];
    }
}
