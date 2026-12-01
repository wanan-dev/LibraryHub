<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookAccessTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'isbn' => '9780131177055',
            'title' => 'Working Effectively with Legacy Code',
            'publication_year' => 2004,
            'publisher_id' => Publisher::factory()->create()->id,
            'category_id' => Category::factory()->create()->id,
            'total_copies' => 5,
            'author_ids' => Author::factory()->count(2)->create()->modelKeys(),
        ];
    }

    public function test_guest_cannot_create_book_even_with_old_header(): void
    {
        $this->withHeaders(['X-Librarian-Id' => '1'])->postJson('/books', $this->payload())->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_book(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/books', $this->payload())
            ->assertStatus(201)->assertJson(['status' => 'created']);
    }
}
