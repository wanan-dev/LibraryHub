<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Author\AuthorRequest;
use App\Models\Author;
use App\Services\AuthorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class AuthorApiController extends Controller
{
    public function __construct(private readonly AuthorService $service) {}

    #[OA\Get(
        path: '/authors',
        summary: 'Перелік',
        tags: ['Автори'],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {

        return response()->json(['status' => 'success', 'data' => Author::with('books')->paginate(15)]);
    }

    #[OA\Get(
        path: '/authors/{author}',
        summary: 'Перегляд',
        tags: ['Автори'],
        parameters: [new OA\Parameter(name: 'author', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Request $request, Author $author): JsonResponse
    {
        $item = $author->load('books');

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    #[OA\Post(
        path: '/authors',
        summary: 'Створення',
        tags: ['Автори'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['name', 'country'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Тестовий автор'),
            new OA\Property(property: 'country', type: 'string', example: 'Україна'),
            new OA\Property(property: 'biography', type: 'string', example: 'Біографія'),
            new OA\Property(property: 'birth_year', type: 'integer', example: 1980),
            new OA\Property(property: 'pseudonym', type: 'string', example: 'Псевдонім'),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(AuthorRequest $request): JsonResponse
    {
        $item = $this->service->create($request->validated());

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    #[OA\Put(
        path: '/authors/{author}',
        summary: 'Оновлення',
        tags: ['Автори'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'author', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['name', 'country'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Тестовий автор'),
            new OA\Property(property: 'country', type: 'string', example: 'Україна'),
            new OA\Property(property: 'biography', type: 'string', example: 'Біографія'),
            new OA\Property(property: 'birth_year', type: 'integer', example: 1980),
            new OA\Property(property: 'pseudonym', type: 'string', example: 'Псевдонім'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(AuthorRequest $request, Author $author): JsonResponse
    {
        $item = $author;
        $this->service->update($item, $request->validated());

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    #[OA\Delete(
        path: '/authors/{author}',
        summary: 'Видалення',
        tags: ['Автори'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'author', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function destroy(Request $request, Author $author): JsonResponse
    {
        $item = $author;
        $this->service->delete($item);

        return response()->json(['status' => 'deleted']);
    }
}
