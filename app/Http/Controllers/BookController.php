<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    private array $items = [
        ['id' => 1, 'isbn' => '978-0-13-235088-4', 'title' => 'Clean Code', 'author' => 'Robert C. Martin', 'publication_year' => 2008],
        ['id' => 2, 'isbn' => '978-0-201-63361-0', 'title' => 'Design Patterns', 'author' => 'Erich Gamma et al.', 'publication_year' => 1994],
        ['id' => 3, 'isbn' => '978-0-13-468599-1', 'title' => 'The Pragmatic Programmer', 'author' => 'David Thomas, Andrew Hunt', 'publication_year' => 2019],
    ];

    public function index(): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => $this->items], 200);
    }

    public function show(string $id): JsonResponse
    {
        foreach ($this->items as $item) {
            if ($item['id'] === (int) $id) {
                return response()->json(['status' => 'success', 'data' => $item], 200);
            }
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Книгу із зазначеним ідентифікатором не знайдено.',
        ], 404);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'isbn' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'min:2', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'publication_year' => ['required', 'integer', 'min:1', 'max:'.now()->year],
        ]);

        $newItem = [
            'id' => count($this->items) + 1,
            'isbn' => $validated['isbn'],
            'title' => $validated['title'],
            'author' => $validated['author'],
            'publication_year' => (int) $validated['publication_year'],
        ];
        $this->items[] = $newItem;

        return response()->json(['status' => 'created', 'data' => $newItem], 201);
    }
}
