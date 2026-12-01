<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LoanFactory extends Factory
{
    public function definition(): array
    {
        $issued = now()->subDays(10);

        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'issued_at' => $issued,
            'due_at' => $issued->copy()->addDays(14),
            'returned_at' => $issued->copy()->addDays(7),
            'status' => 'returned',
        ];
    }
}
