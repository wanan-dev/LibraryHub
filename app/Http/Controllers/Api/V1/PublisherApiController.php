<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Publisher\PublisherRequest;
use App\Models\Publisher;
use App\Services\PublisherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PublisherApiController extends Controller
{
    public function __construct(private readonly PublisherService $service) {}

    #[OA\Get(
        path: '/publishers',
        summary: 'Перелік',
        tags: ['Видавництва'],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {

        return response()->json(['status' => 'success', 'data' => Publisher::with('books')->paginate(15)]);
    }

    #[OA\Get(
        path: '/publishers/{publisher}',
        summary: 'Перегляд',
        tags: ['Видавництва'],
        parameters: [new OA\Parameter(name: 'publisher', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Request $request, Publisher $publisher): JsonResponse
    {
        $item = $publisher->load('books');

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    #[OA\Post(
        path: '/publishers',
        summary: 'Створення',
        tags: ['Видавництва'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['name', 'city', 'country'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Тестове видавництво'),
            new OA\Property(property: 'city', type: 'string', example: 'Київ'),
            new OA\Property(property: 'country', type: 'string', example: 'Україна'),
            new OA\Property(property: 'website', type: 'string', example: 'https://example.com'),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(PublisherRequest $request): JsonResponse
    {
        $item = $this->service->create($request->validated());

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    #[OA\Put(
        path: '/publishers/{publisher}',
        summary: 'Оновлення',
        tags: ['Видавництва'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'publisher', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['name', 'city', 'country'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Тестове видавництво'),
            new OA\Property(property: 'city', type: 'string', example: 'Київ'),
            new OA\Property(property: 'country', type: 'string', example: 'Україна'),
            new OA\Property(property: 'website', type: 'string', example: 'https://example.com'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(PublisherRequest $request, Publisher $publisher): JsonResponse
    {
        $item = $publisher;
        $this->service->update($item, $request->validated());

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    #[OA\Delete(
        path: '/publishers/{publisher}',
        summary: 'Видалення',
        tags: ['Видавництва'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'publisher', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 409, description: 'Операція обмежена історією видач'),
        ]
    )]
    public function destroy(Request $request, Publisher $publisher): JsonResponse
    {
        $item = $publisher;
        if (! $this->service->delete($item)) {

            return response()->json(['status' => 'error', 'message' => 'Збереження історії видач обмежує видалення.'], 409);
        }

        return response()->json(['status' => 'deleted']);
    }
}
