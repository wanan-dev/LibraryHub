<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class UserController extends Controller
{
    private function viewData(): array
    {
        return ['section' => 'users', 'heading' => 'Користувачі', 'fields' => ['name' => 'Ім’я', 'email' => 'Email', 'role' => 'Роль', 'active' => 'Активність']];
    }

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
    public function index(Request $request): JsonResponse|View
    {
        $items = User::withCount('loans')->orderByDesc('id')->paginate(15);
        if (! $request->expectsJson()) {
            return view('records.index', $this->viewData() + compact('items'));
        }

        return response()->json(['status' => 'success', 'data' => $items]);
    }

    #[OA\Get(
        path: '/users/{id}',
        summary: 'Перегляд',
        tags: ['Користувачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Request $request, string $id): JsonResponse|View
    {
        $item = User::with('loans.book')->findOrFail((int) $id);
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    #[OA\Get(
        path: '/users/{id}/loans',
        summary: 'Історія видач користувача',
        tags: ['Користувачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function loans(Request $request, string $id): JsonResponse|View
    {
        $user = User::findOrFail((int) $id);
        abort_unless($request->user()->active && ($request->user()->role === 'admin' || $request->user()->id === $user->id), 403);
        $loans = $user->loans()->with(['book', 'user'])->paginate(15);
        if (! $request->expectsJson()) {
            return view('loans.index', compact('loans', 'user'));
        }

        return response()->json(['status' => 'success', 'data' => $loans]);
    }

    public function create(): View
    {
        return view('records.form', $this->viewData() + ['item' => new User]);
    }

    public function edit(string $id): View
    {
        return view('records.form', $this->viewData() + ['item' => User::findOrFail((int) $id)]);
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
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = User::create($this->validated($request));
        if (! $request->expectsJson()) {
            return redirect()->route('users.index')->with('success', 'Користувача створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item], 201);
    }

    #[OA\Put(
        path: '/users/{id}',
        summary: 'Оновлення',
        tags: ['Користувачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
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
    public function update(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $item = User::findOrFail((int) $id);
        $data = $this->validated($request, $item->id);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $item->update($data);
        if (! $request->expectsJson()) {
            return redirect()->route('users.index')->with('success', 'Користувача оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    #[OA\Delete(
        path: '/users/{id}',
        summary: 'Видалення',
        tags: ['Користувачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 409, description: 'Операція обмежена історією видач'),
        ]
    )]
    public function destroy(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $item = User::findOrFail((int) $id);
        if ($item->loans()->exists()) {
            if (! $request->expectsJson()) {
                return redirect()->route('users.index')->with('error', 'Користувач має історію видач.');
            }

            return response()->json(['status' => 'error', 'message' => 'Користувач має історію видач.'], 409);
        }
        $item->delete();
        if (! $request->expectsJson()) {
            return redirect()->route('users.index')->with('success', 'Користувача видалено!');
        }

        return response()->json(['status' => 'deleted']);
    }

    private function validated(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)],
            'role' => ['required', Rule::in(['reader', 'admin'])],
            'active' => ['required', 'boolean'],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
        ]);
    }
}
