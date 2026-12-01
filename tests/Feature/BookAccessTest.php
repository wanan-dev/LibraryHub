<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Category;
use App\Models\Publisher;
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

    public function test_request_without_librarian_header_is_blocked_by_middleware(): void
    {
        $this->postJson('/books', $this->payload())->assertStatus(403)->assertJson(['status' => 'access_denied']);
    }

    public function test_request_with_valid_header_passes_middleware(): void
    {
        $this->withHeaders(['X-Librarian-Id' => '1'])->postJson('/books', $this->payload())
            ->assertStatus(201)->assertJson(['status' => 'created'])->assertHeader('X-Security-Policy', 'Enforced');
    }
}
