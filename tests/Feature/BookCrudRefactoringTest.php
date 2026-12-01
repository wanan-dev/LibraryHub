<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendBookCreatedNotificationJob;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookCrudRefactoringTest extends TestCase
{
    use RefreshDatabase;

    private function bookData(): array
    {
        return [
            'isbn' => '9780132350884',
            'title' => 'Test Library Book',
            'publication_year' => 2008,
            'publisher_id' => Publisher::factory()->create()->id,
            'category_id' => Category::factory()->create()->id,
            'total_copies' => 5,
            'author_ids' => Author::factory()->count(2)->create()->pluck('id')->all(),
        ];
    }

    public function test_api_creates_book_with_authors_and_dispatches_job(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $data = $this->bookData();

        $id = $this->postJson('/api/v1/books', $data)
            ->assertCreated()
            ->assertJsonPath('data.title', $data['title'])
            ->assertJsonPath('data.owner_id', $user->id)
            ->json('data.id');

        $this->assertDatabaseHas('books', [
            'id' => $id,
            'user_id' => $user->id,
            'available_copies' => 5,
        ]);
        foreach ($data['author_ids'] as $authorId) {
            $this->assertDatabaseHas('author_book', ['book_id' => $id, 'author_id' => $authorId]);
        }
        $this->assertDatabaseCount('author_book', 2);
        Queue::assertPushed(SendBookCreatedNotificationJob::class, fn ($job) => $job->bookId === (int) $id);
    }

    public function test_web_and_api_create_books_with_equal_database_state(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $data = $this->bookData();

        $this->actingAs($user)->post('/books', $data)->assertRedirect(route('books.index'));
        $webBook = Book::where('isbn', $data['isbn'])->firstOrFail();

        $data['isbn'] = '9780201633610';
        Sanctum::actingAs($user);
        $id = $this->postJson('/api/v1/books', $data)->assertCreated()->json('data.id');
        $apiBook = Book::findOrFail($id);

        $fields = ['title', 'publication_year', 'publisher_id', 'category_id', 'user_id', 'total_copies', 'available_copies', 'active'];
        $this->assertSame($webBook->only($fields), $apiBook->only($fields));
        $this->assertSame($data['author_ids'], $webBook->authors()->orderBy('authors.id')->pluck('authors.id')->all());
        $this->assertSame($data['author_ids'], $apiBook->authors()->orderBy('authors.id')->pluck('authors.id')->all());
        $this->assertDatabaseCount('books', 2);
        $this->assertDatabaseCount('author_book', 4);
        Queue::assertPushed(SendBookCreatedNotificationJob::class, 2);
    }
}
