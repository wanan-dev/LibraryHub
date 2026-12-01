<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_other_sections_render_forms_and_lists(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['authors', 'categories', 'publishers', 'users', 'loans'] as $section) {
            $this->get(route($section.'.index'))->assertOk();
            $this->get(route($section.'.create'))->assertOk();
        }
        $this->post(route('authors.store'), ['name' => 'Тестовий автор', 'country' => 'Україна'])->assertRedirect(route('authors.index'));
        $author = Author::firstOrFail();
        $this->get(route('authors.edit', $author->id))->assertOk()->assertSee('Тестовий автор');
        $this->put(route('authors.update', $author->id), ['name' => 'Новий автор', 'country' => 'Україна'])->assertRedirect(route('authors.index'));
        $this->delete(route('authors.destroy', $author->id))->assertRedirect(route('authors.index'));
        $this->assertDatabaseMissing('authors', ['id' => $author->id]);
    }

    public function test_loan_issue_and_return_through_web_forms(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $book = Book::factory()->create(['active' => true, 'total_copies' => 2, 'available_copies' => 2]);
        $reader = User::factory()->create(['role' => 'reader', 'active' => true]);
        $this->post(route('loans.store'), ['book_id' => $book->id, 'user_id' => $reader->id, 'due_at' => now()->addWeek()->toDateString()])->assertRedirect(route('loans.index'));
        $loan = $reader->loans()->firstOrFail();
        $this->assertSame(1, (int) $book->fresh()->available_copies);
        $this->post(route('loans.return', $loan->id))->assertRedirect(route('loans.index'));
        $this->assertSame(2, (int) $book->fresh()->available_copies);
        $this->assertNotNull($loan->fresh()->returned_at);
    }
}
