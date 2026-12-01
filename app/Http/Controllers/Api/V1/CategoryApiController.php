<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class CategoryApiController extends Controller
{
    public function __construct(private readonly CategoryService $service) {}

    #[OA\Get(
        path: '/categories',
        summary: 'Перелік',
        tags: ['Категорії'],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {

        return response()->json(['status' => 'success', 'data' => Category::with('books')->paginate(15)]);
    }

    #[OA\Get(
        path: '/categories/{category}',
        summary: 'Перегляд',
        tags: ['Категорії'],
        parameters: [new OA\Parameter(name: 'category', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Request $request, Category $category): JsonResponse
    {
        $item = $category->load('books');

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    #[OA\Post(
        path: '/categories',
        summary: 'Створення',
        tags: ['Категорії'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['name', 'slug'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Програмування'),
            new OA\Property(property: 'slug', type: 'string', example: 'programming'),
            new OA\Property(property: 'description', type: 'string', example: 'Опис категорії'),
            new OA\Property(property: 'active', type: 'boolean', example: true),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(CategoryRequest $request): JsonResponse
    {
        $item = $this->service->create($request->validated());

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    #[OA\Put(
        path: '/categories/{category}',
        summary: 'Оновлення',
        tags: ['Категорії'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'category', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['name', 'slug'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Програмування'),
            new OA\Property(property: 'slug', type: 'string', example: 'programming'),
            new OA\Property(property: 'description', type: 'string', example: 'Опис категорії'),
            new OA\Property(property: 'active', type: 'boolean', example: true),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(CategoryRequest $request, Category $category): JsonResponse
    {
        $item = $category;
        $this->service->update($item, $request->validated());

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    #[OA\Delete(
        path: '/categories/{category}',
        summary: 'Видалення',
        tags: ['Категорії'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'category', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 409, description: 'Операція обмежена історією видач'),
        ]
    )]
    public function destroy(Request $request, Category $category): JsonResponse
    {
        $item = $category;
        if (! $this->service->delete($item)) {

            return response()->json(['status' => 'error', 'message' => 'Збереження історії видач обмежує видалення.'], 409);
        }

        return response()->json(['status' => 'deleted']);
    }
}
