<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    public function definition(): array
    {
        $copies = fake()->numberBetween(2, 15);

        return [
            'user_id' => User::factory(),
            'publisher_id' => Publisher::factory(),
            'category_id' => Category::factory(),
            'isbn' => fake()->unique()->isbn13(),
            'title' => ucfirst(fake()->words(4, true)),
            'publication_year' => fake()->numberBetween(1950, (int) now()->year),
            'total_copies' => $copies,
            'available_copies' => $copies,
            'active' => true,
            'version' => 1,
        ];
    }
}
