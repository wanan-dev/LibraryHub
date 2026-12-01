<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class BookApiController extends Controller
{
    #[OA\Get(
        path: '/books',
        summary: 'Каталог книг',
        tags: ['Books'],
        responses: [
            new OA\Response(response: 200, description: 'Список книг'),
        ]
    )]
    public function index(Request $request)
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

        return BookResource::collection($books);
    }

    #[OA\Get(
        path: '/books/{id}',
        summary: 'Перегляд книги',
        tags: ['Books'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Книга'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Book $book): BookResource
    {
        $book->load(['publisher', 'category', 'authors']);

        return new BookResource($book);
    }

    #[OA\Post(
        path: '/books',
        summary: 'Створення книги',
        tags: ['Books'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['isbn', 'title', 'publication_year', 'publisher_id', 'category_id', 'total_copies', 'author_ids'], properties: [
            new OA\Property(property: 'isbn', type: 'string', example: '9780132350884'),
            new OA\Property(property: 'title', type: 'string', example: 'API Test Book'),
            new OA\Property(property: 'publication_year', type: 'integer', example: 2008),
            new OA\Property(property: 'publisher_id', type: 'integer', example: 1),
            new OA\Property(property: 'category_id', type: 'integer', example: 1),
            new OA\Property(property: 'total_copies', type: 'integer', example: 5),
            new OA\Property(property: 'author_ids', type: 'array', example: [1, 2], items: new OA\Items(type: 'integer')),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Книгу створено'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(Request $request): JsonResponse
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

            return $book->refresh()->load(['publisher', 'category', 'authors']);
        });

        return (new BookResource($book))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/books/{id}',
        summary: 'Оновлення своєї книги',
        tags: ['Books'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['isbn', 'title', 'publication_year', 'publisher_id', 'category_id', 'total_copies', 'author_ids'], properties: [
            new OA\Property(property: 'isbn', type: 'string', example: '9780132350884'),
            new OA\Property(property: 'title', type: 'string', example: 'API Test Book'),
            new OA\Property(property: 'publication_year', type: 'integer', example: 2008),
            new OA\Property(property: 'publisher_id', type: 'integer', example: 1),
            new OA\Property(property: 'category_id', type: 'integer', example: 1),
            new OA\Property(property: 'total_copies', type: 'integer', example: 5),
            new OA\Property(property: 'author_ids', type: 'array', example: [1, 2], items: new OA\Items(type: 'integer')),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Книгу оновлено'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Чужа книга'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(Request $request, Book $book): BookResource
    {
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

            return $book->refresh()->load(['publisher', 'category', 'authors']);
        });

        return new BookResource($book);
    }

    #[OA\Delete(
        path: '/books/{id}',
        summary: 'Видалення своєї книги',
        tags: ['Books'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Книгу видалено'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Чужа книга'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 409, description: 'Книга має історію видач'),
        ]
    )]
    public function destroy(Book $book): JsonResponse
    {
        $this->authorize('delete', $book);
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
