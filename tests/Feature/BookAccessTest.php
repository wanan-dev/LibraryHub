<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class BookAccessTest extends TestCase
{
    public function test_request_without_librarian_header_is_blocked_by_middleware(): void
    {
        $response = $this->postJson('/books', [
            'isbn' => '978-0-13-117705-5',
            'title' => 'Working Effectively with Legacy Code',
            'author' => 'Michael Feathers',
            'publication_year' => 2004,
        ]);

        $response->assertStatus(403)->assertJson(['status' => 'access_denied']);
    }

    public function test_request_with_valid_header_passes_middleware(): void
    {
        $response = $this->withHeaders(['X-Librarian-Id' => '1'])->postJson('/books', [
            'isbn' => '978-0-13-117705-5',
            'title' => 'Working Effectively with Legacy Code',
            'author' => 'Michael Feathers',
            'publication_year' => 2004,
        ]);

        $response->assertStatus(201)
            ->assertJson(['status' => 'created'])
            ->assertHeader('X-Security-Policy', 'Enforced');
    }
}
