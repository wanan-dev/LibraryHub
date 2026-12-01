<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse|View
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
            ->orderByDesc('id')->paginate(15)->withQueryString();

        if (! $request->expectsJson()) {
            return view('books.index', ['books' => $books, 'categories' => Category::orderBy('name')->get()]);
        }

        return response()->json(['status' => 'success', 'data' => $books]);
    }

    public function show(Request $request, string $id): JsonResponse|View
    {
        $book = Book::with(['publisher', 'category', 'authors'])->findOrFail((int) $id);

        if (! $request->expectsJson()) {
            return view('books.show', compact('book'));
        }

        return response()->json(['status' => 'success', 'data' => $book]);
    }

    public function create(): View
    {
        $this->authorize('create', Book::class);

        return view('books.create', $this->formData(new Book));
    }

    public function edit(string $id): View
    {
        $book = Book::with('authors')->findOrFail((int) $id);
        $this->authorize('update', $book);

        return view('books.edit', $this->formData($book));
    }

    private function formData(Book $book): array
    {
        return ['book' => $book, 'publishers' => Publisher::orderBy('name')->get(), 'categories' => Category::orderBy('name')->get(), 'authors' => Author::orderBy('name')->get()];
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', Book::class);
        $validated = $this->validated($request);
        $validated['user_id'] = $request->user()->id;
        $book = DB::transaction(function () use ($validated): Book {
            $authors = $validated['author_ids'];
            unset($validated['author_ids']);
            $validated['available_copies'] = $validated['total_copies'];
            $book = Book::create($validated);
            $book->authors()->sync($authors);

            return $book->load(['publisher', 'category', 'authors']);
        });

        if (! $request->expectsJson()) {
            return redirect()->route('books.index')->with('success', 'Книгу успішно створено!');
        }

        return response()->json(['status' => 'created', 'data' => $book], 201);
    }

    public function update(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $book = Book::findOrFail((int) $id);
        $this->authorize('update', $book);
        $validated = $this->validated($request, $book->id);
        $book = DB::transaction(function () use ($book, $validated): Book {
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);
            $issued = $book->total_copies - $book->available_copies;
            if ($validated['total_copies'] < $issued) {
                throw ValidationException::withMessages(['total_copies' => 'Недостатня загальна кількість примірників.']);
            }
            $authors = $validated['author_ids'];
            unset($validated['author_ids']);
            $validated['available_copies'] = $validated['total_copies'] - $issued;
            $book->update($validated);
            $book->authors()->sync($authors);

            return $book->load(['publisher', 'category', 'authors']);
        });

        if (! $request->expectsJson()) {
            return redirect()->route('books.index')->with('success', 'Книгу успішно оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $book]);
    }

    public function destroy(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $book = Book::findOrFail((int) $id);
        $this->authorize('delete', $book);
        if ($book->loans()->exists()) {
            if (! $request->expectsJson()) {
                return redirect()->route('books.index')->with('error', 'Книга має історію видач.');
            }

            return response()->json(['status' => 'error', 'message' => 'Книга має історію видач.'], 409);
        }
        $book->delete();

        if (! $request->expectsJson()) {
            return redirect()->route('books.index')->with('success', 'Книгу успішно видалено!');
        }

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
