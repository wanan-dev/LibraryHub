<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $authors = Author::factory()->count(10)->create();
            $categories = Category::factory()->count(5)->create();
            $publishers = Publisher::factory()->count(5)->create();
            $readers = User::factory()->count(5)->create(['role' => 'reader', 'active' => true]);
            $admin = User::factory()->create(['role' => 'admin', 'active' => true]);

            foreach ($publishers as $publisher) {
                for ($i = 0; $i < 8; $i++) {
                    $book = Book::factory()->create([
                        'user_id' => $admin->id,
                        'publisher_id' => $publisher->id,
                        'category_id' => $categories[$i % $categories->count()]->id,
                    ]);
                    $book->authors()->attach($authors->random(2)->modelKeys());
                }
            }

            foreach (Book::query()->orderBy('id')->limit(10)->get() as $book) {
                Loan::factory()->create([
                    'book_id' => $book->id,
                    'user_id' => $readers->random()->id,
                    'issued_at' => now()->subDay(),
                    'due_at' => now()->addDays(13),
                    'returned_at' => null,
                    'status' => 'issued',
                ]);
                $book->decrement('available_copies');
            }
        });
    }
}
