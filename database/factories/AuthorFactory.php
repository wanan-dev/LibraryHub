<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AuthorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'biography' => fake()->paragraph(),
            'birth_year' => fake()->numberBetween(1940, 2000),
            'country' => fake()->country(),
            'pseudonym' => null,
            'active' => true,
            'version' => 1,
        ];
    }
}
