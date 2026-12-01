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

class CatalogViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_page_displays_entities(): void
    {
        $book = Book::factory()->create(['title' => 'Унікальна тестова книга']);
        $this->get('/books')->assertOk()->assertSee($book->title)->assertDontSee('Додати новий запис');
        $this->actingAs(User::factory()->create())->get('/books')->assertSee('Додати новий запис');
    }

    public function test_create_form_validates_input(): void
    {
        $this->actingAs(User::factory()->create())->from('/books/create')->post('/books', ['title' => '', 'publication_year' => 'invalid'])->assertRedirect('/books/create')->assertSessionHasErrors(['title', 'publication_year']);
    }

    public function test_book_form_can_create_update_and_delete(): void
    {
        $author = Author::factory()->create();
        $payload = ['title' => 'Test Blade Book', 'isbn' => '9780132350884', 'publication_year' => 2008, 'publisher_id' => Publisher::factory()->create()->id, 'category_id' => Category::factory()->create()->id, 'total_copies' => 5, 'author_ids' => [$author->id]];
        $this->actingAs(User::factory()->create())->get('/books/create')->assertOk();
        $this->post('/books', $payload)->assertRedirect(route('books.index'))->assertSessionHas('success');
        $book = Book::where('isbn', $payload['isbn'])->firstOrFail();
        $this->assertDatabaseHas('author_book', ['book_id' => $book->id, 'author_id' => $author->id]);
        $this->get(route('books.edit', $book->id))->assertOk()->assertSee($payload['title']);
        $payload['title'] = 'Updated Blade Book';
        $this->put(route('books.update', $book->id), $payload)->assertRedirect(route('books.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => $payload['title']]);
        $this->delete(route('books.destroy', $book->id))->assertRedirect(route('books.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }
}
