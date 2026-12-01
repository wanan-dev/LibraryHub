<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookWebSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/books/create')->assertRedirect('/login');
    }

    public function test_only_owner_can_edit_and_delete_book(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $book = Book::factory()->create(['user_id' => $owner->id]);
        $this->actingAs($owner)->get('/books')->assertSee(route('books.edit', $book->id));
        $this->get(route('books.edit', $book->id))->assertOk();
        $this->actingAs($other)->get('/books')->assertDontSee(route('books.edit', $book->id));
        $this->get(route('books.edit', $book->id))->assertForbidden();
        $this->delete(route('books.destroy', $book->id))->assertForbidden();
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_reader_cannot_manage_users_or_issue_books(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/users')->assertForbidden();
        $this->get('/loans/create')->assertForbidden();
        $this->post('/authors', [])->assertForbidden();
    }
}
