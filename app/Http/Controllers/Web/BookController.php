<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use App\Services\BookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookController extends Controller
{
    public function __construct(private readonly BookService $bookService) {}

    public function index(Request $request): JsonResponse|View
    {
        $books = $this->bookService->getPaginatedList(
            $request->filled('search') ? (string) $request->query('search') : null,
            $request->filled('category_id') ? $request->integer('category_id') : null,
        );

        if (! $request->expectsJson()) {
            return view('books.index', ['books' => $books, 'categories' => Category::orderBy('name')->get()]);
        }

        return response()->json(['status' => 'success', 'data' => $books]);
    }

    public function show(Request $request, Book $book): JsonResponse|View
    {
        $book = $book->load(['publisher', 'category', 'authors']);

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

    public function edit(Book $book): View
    {
        $book = $book->load('authors');
        $this->authorize('update', $book);

        return view('books.edit', $this->formData($book));
    }

    private function formData(Book $book): array
    {
        return ['book' => $book, 'publishers' => Publisher::orderBy('name')->get(), 'categories' => Category::orderBy('name')->get(), 'authors' => Author::orderBy('name')->get()];
    }

    public function store(StoreBookRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', Book::class);
        $book = $this->bookService->createBook($request->validated(), $request->user());

        if (! $request->expectsJson()) {
            return redirect()->route('books.index')->with('success', 'Книгу успішно створено!');
        }

        return response()->json(['status' => 'created', 'data' => $book], 201);
    }

    public function update(UpdateBookRequest $request, Book $book): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $book);
        $book = $this->bookService->updateBook($book, $request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('books.index')->with('success', 'Книгу успішно оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $book]);
    }

    public function destroy(Request $request, Book $book): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $book);
        if (! $this->bookService->deleteBook($book)) {
            if (! $request->expectsJson()) {
                return redirect()->route('books.index')->with('error', 'Книга має історію видач.');
            }

            return response()->json(['status' => 'error', 'message' => 'Книга має історію видач.'], 409);
        }

        if (! $request->expectsJson()) {
            return redirect()->route('books.index')->with('success', 'Книгу успішно видалено!');
        }

        return response()->json(['status' => 'deleted']);
    }
}
