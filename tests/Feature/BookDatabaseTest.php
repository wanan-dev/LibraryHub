<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookDatabaseTest extends TestCase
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

    public function test_can_fetch_books_with_relations(): void
    {
        $publisher = Publisher::factory()->create(['name' => 'Test Publisher']);
        $book = Book::factory()->create(['publisher_id' => $publisher->id, 'title' => 'Test Book']);
        $author = Author::factory()->create();
        $book->authors()->attach($author->id);
        $this->getJson('/books')->assertOk()->assertJsonFragment(['title' => 'Test Book'])
            ->assertJsonFragment(['name' => 'Test Publisher'])->assertJsonFragment(['name' => $author->name]);
    }

    public function test_can_create_book_with_publisher_and_authors_in_database(): void
    {
        $payload = $this->payload();
        $response = $this->actingAs(User::factory()->create())->postJson('/books', $payload)->assertCreated();
        $id = $response->json('data.id');
        $this->assertDatabaseHas('books', ['id' => $id, 'isbn' => $payload['isbn'], 'publisher_id' => $payload['publisher_id'], 'category_id' => $payload['category_id']]);
        foreach ($payload['author_ids'] as $authorId) {
            $this->assertDatabaseHas('author_book', ['book_id' => $id, 'author_id' => $authorId]);
        }
        $this->getJson('/books/'.$id)->assertOk()->assertJsonCount(2, 'data.authors');
        $payload['author_ids'] = [$payload['author_ids'][0]];
        $this->putJson('/books/'.$id, $payload)->assertOk()->assertJsonCount(1, 'data.authors');
        $this->assertDatabaseCount('author_book', 1);
    }
}
