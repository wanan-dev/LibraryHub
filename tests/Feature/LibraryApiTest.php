<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LibraryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_reference_lists_return_json(): void
    {
        foreach (['authors', 'categories', 'publishers'] as $section) {
            $this->get('/api/v1/'.$section)->assertOk()->assertJsonStructure(['data']);
        }
        $this->getJson('/api/v1/users')->assertUnauthorized();
        $this->getJson('/api/v1/loans')->assertUnauthorized();
    }

    public function test_reader_cannot_manage_library(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'reader', 'active' => true]));
        foreach (['authors', 'categories', 'publishers', 'users', 'loans'] as $section) {
            $this->postJson('/api/v1/'.$section, [])->assertForbidden();
        }
    }

    public function test_admin_can_manage_reference_data(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin', 'active' => true]));
        $data = ['name' => 'API Author', 'country' => 'Ukraine'];
        $id = $this->postJson('/api/v1/authors', $data)->assertCreated()->json('data.id');
        $this->putJson('/api/v1/authors/'.$id, ['name' => 'Updated', 'country' => 'Ukraine'])->assertOk();
        $this->assertDatabaseHas('authors', ['id' => $id, 'name' => 'Updated']);
        $this->deleteJson('/api/v1/authors/'.$id)->assertOk();
        $this->assertDatabaseMissing('authors', ['id' => $id]);
        $this->getJson('/api/v1/users')->assertOk();
    }

    public function test_reader_can_only_view_own_loans(): void
    {
        $reader = User::factory()->create(['role' => 'reader', 'active' => true]);
        $own = Loan::factory()->create(['user_id' => $reader->id]);
        $other = Loan::factory()->create();
        Sanctum::actingAs($reader);
        $this->getJson('/api/v1/loans')->assertOk()->assertJsonCount(1, 'data.data');
        $this->getJson('/api/v1/loans/'.$own->id)->assertOk();
        $this->getJson('/api/v1/loans/'.$other->id)->assertForbidden();
        $this->getJson('/api/v1/users/'.$other->user_id.'/loans')->assertForbidden();
    }
}
