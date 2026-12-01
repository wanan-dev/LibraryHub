<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_book(): void
    {
        $this->postJson('/api/v1/books', [])->assertUnauthorized();
    }

    public function test_user_cannot_change_another_users_book(): void
    {
        $book = Book::factory()->create();
        Sanctum::actingAs(User::factory()->create());
        $this->putJson('/api/v1/books/'.$book->id, [])->assertForbidden();
        $this->deleteJson('/api/v1/books/'.$book->id)->assertForbidden();
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_owner_can_create_update_and_delete_book(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $data = [
            'isbn' => '9780132350884',
            'title' => 'API Test Book',
            'publication_year' => 2008,
            'publisher_id' => Publisher::factory()->create()->id,
            'category_id' => Category::factory()->create()->id,
            'total_copies' => 5,
            'author_ids' => [Author::factory()->create()->id],
        ];
        $response = $this->postJson('/api/v1/books', $data)->assertCreated()
            ->assertJsonPath('data.owner_id', $owner->id)
            ->assertJsonPath('data.authors.0.id', $data['author_ids'][0]);
        $id = $response->json('data.id');
        $this->getJson('/api/v1/books/'.$id)->assertOk()->assertJsonPath('data.title', $data['title']);
        $data['title'] = 'Updated API Book';
        $this->putJson('/api/v1/books/'.$id, $data)->assertOk()->assertJsonPath('data.title', $data['title']);
        $this->deleteJson('/api/v1/books/'.$id)->assertOk();
        $this->assertDatabaseMissing('books', ['id' => $id]);
    }

    public function test_login_issues_token_and_logout_revokes_it(): void
    {
        $user = User::factory()->create(['password' => 'Test12345']);
        $token = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'Test12345'])
            ->assertOk()->json('token');
        $this->withToken($token)->postJson('/api/v1/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
