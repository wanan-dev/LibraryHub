<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class UserApiController extends Controller
{
    public function __construct(private readonly UserService $service) {}

    #[OA\Get(
        path: '/users',
        summary: 'Перелік',
        tags: ['Користувачі'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $items = User::withCount('loans')->orderByDesc('id')->paginate(15);

        return response()->json(['status' => 'success', 'data' => $items]);
    }

    #[OA\Get(
        path: '/users/{user}',
        summary: 'Перегляд',
        tags: ['Користувачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Request $request, User $user): JsonResponse
    {
        $item = $user->load('loans.book');

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    #[OA\Get(
        path: '/users/{user}/loans',
        summary: 'Історія видач користувача',
        tags: ['Користувачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function loans(Request $request, User $user): JsonResponse
    {
        abort_unless($request->user()->active && ($request->user()->role === 'admin' || $request->user()->id === $user->id), 403);
        $loans = $user->loans()->with(['book', 'user'])->paginate(15);

        return response()->json(['status' => 'success', 'data' => $loans]);
    }

    #[OA\Post(
        path: '/users',
        summary: 'Створення',
        tags: ['Користувачі'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['name', 'email', 'role', 'active', 'password'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'API Reader'),
            new OA\Property(property: 'email', type: 'string', example: 'api.reader@example.com'),
            new OA\Property(property: 'role', type: 'string', example: 'reader'),
            new OA\Property(property: 'active', type: 'boolean', example: true),
            new OA\Property(property: 'password', type: 'string', example: 'DemoPass123'),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(UserRequest $request): JsonResponse
    {
        $item = $this->service->create($request->validated());

        return response()->json(['status' => 'created', 'data' => $item], 201);
    }

    #[OA\Put(
        path: '/users/{user}',
        summary: 'Оновлення',
        tags: ['Користувачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['name', 'email', 'role', 'active'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'API Reader'),
            new OA\Property(property: 'email', type: 'string', example: 'api.reader@example.com'),
            new OA\Property(property: 'role', type: 'string', example: 'reader'),
            new OA\Property(property: 'active', type: 'boolean', example: true),
            new OA\Property(property: 'password', type: 'string', example: 'DemoPass123'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function update(UserRequest $request, User $user): JsonResponse
    {
        $item = $user;
        $this->service->update($item, $request->validated());

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    #[OA\Delete(
        path: '/users/{user}',
        summary: 'Видалення',
        tags: ['Користувачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 409, description: 'Операція обмежена історією видач'),
        ]
    )]
    public function destroy(Request $request, User $user): JsonResponse
    {
        $item = $user;
        if (! $this->service->delete($item)) {

            return response()->json(['status' => 'error', 'message' => 'Користувач має історію видач.'], 409);
        }

        return response()->json(['status' => 'deleted']);
    }
}
