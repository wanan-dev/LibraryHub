<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class BookApiController extends Controller
{
    public function __construct(private readonly BookService $bookService) {}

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
        $books = $this->bookService->getPaginatedList(
            $request->filled('search') ? (string) $request->query('search') : null,
            $request->filled('category_id') ? $request->integer('category_id') : null,
        );

        return BookResource::collection($books);
    }

    #[OA\Get(
        path: '/books/{book}',
        summary: 'Перегляд книги',
        tags: ['Books'],
        parameters: [new OA\Parameter(name: 'book', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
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
    public function store(StoreBookRequest $request): JsonResponse
    {
        $this->authorize('create', Book::class);
        $book = $this->bookService->createBook($request->validated(), $request->user());

        return (new BookResource($book))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/books/{book}',
        summary: 'Оновлення своєї книги',
        tags: ['Books'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'book', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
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
    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $this->authorize('update', $book);
        $book = $this->bookService->updateBook($book, $request->validated());

        return new BookResource($book);
    }

    #[OA\Delete(
        path: '/books/{book}',
        summary: 'Видалення своєї книги',
        tags: ['Books'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'book', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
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
        if (! $this->bookService->deleteBook($book)) {

            return response()->json(['status' => 'error', 'message' => 'Книга має історію видач.'], 409);
        }

        return response()->json(['status' => 'deleted']);
    }
}
