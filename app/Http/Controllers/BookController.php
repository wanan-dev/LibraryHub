<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $books = Book::query()->with(['publisher', 'category', 'authors'])
            ->where('active', true)
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->query('search');
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('isbn', 'like', '%'.$search.'%')
                        ->orWhereHas('authors', fn ($authors) => $authors->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->paginate(15);

        return response()->json(['status' => 'success', 'data' => $books]);
    }

    public function show(string $id): JsonResponse
    {
        $book = Book::with(['publisher', 'category', 'authors'])->findOrFail((int) $id);

        return response()->json(['status' => 'success', 'data' => $book]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validated($request);
        $book = DB::transaction(function () use ($validated): Book {
            $authors = $validated['author_ids'];
            unset($validated['author_ids']);
            $validated['available_copies'] = $validated['total_copies'];
            $book = Book::create($validated);
            $book->authors()->sync($authors);

            return $book->load(['publisher', 'category', 'authors']);
        });

        return response()->json(['status' => 'created', 'data' => $book], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $book = Book::findOrFail((int) $id);
        $validated = $this->validated($request, $book->id);
        $book = DB::transaction(function () use ($book, $validated): Book {
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);
            $issued = $book->total_copies - $book->available_copies;
            abort_if($validated['total_copies'] < $issued, 422, 'Недостатня загальна кількість примірників.');
            $authors = $validated['author_ids'];
            unset($validated['author_ids']);
            $validated['available_copies'] = $validated['total_copies'] - $issued;
            $book->update($validated);
            $book->authors()->sync($authors);

            return $book->load(['publisher', 'category', 'authors']);
        });

        return response()->json(['status' => 'success', 'data' => $book]);
    }

    public function destroy(string $id): JsonResponse
    {
        $book = Book::findOrFail((int) $id);
        if ($book->loans()->exists()) {
            return response()->json(['status' => 'error', 'message' => 'Книга має історію видач.'], 409);
        }
        $book->delete();

        return response()->json(['status' => 'deleted']);
    }

    private function validated(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'isbn' => ['required', 'string', 'max:20', Rule::unique('books')->ignore($id)],
            'title' => ['required', 'string', 'min:2', 'max:255'],
            'publication_year' => ['required', 'integer', 'min:1', 'max:'.now()->year],
            'publisher_id' => ['required', 'integer', 'exists:publishers,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'total_copies' => ['required', 'integer', 'min:1'],
            'active' => ['sometimes', 'boolean'],
            'author_ids' => ['required', 'array', 'min:1'],
            'author_ids.*' => ['required', 'integer', 'distinct', 'exists:authors,id'],
        ]);
    }
}
