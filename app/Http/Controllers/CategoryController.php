<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class CategoryController extends Controller
{
    #[OA\Get(
        path: '/categories',
        summary: 'Перелік',
        tags: ['Категорії'],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
        ]
    )]
    public function index(Request $request): JsonResponse|View
    {
        $items = Category::withCount('books')->orderByDesc('id')->paginate(15);
        if (! $request->expectsJson()) {
            return view('records.index', $this->viewData() + compact('items'));
        }

        return response()->json(['status' => 'success', 'data' => Category::with('books')->paginate(15)]);
    }

    #[OA\Get(
        path: '/categories/{id}',
        summary: 'Перегляд',
        tags: ['Категорії'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Request $request, string $id): JsonResponse|View
    {
        $item = Category::with('books')->findOrFail((int) $id);
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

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
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = Category::create($this->validated($request));

        if (! $request->expectsJson()) {
            return redirect()->route('categories.index')->with('success', 'Запис успішно створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    #[OA\Put(
        path: '/categories/{id}',
        summary: 'Оновлення',
        tags: ['Категорії'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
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
    public function update(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $item = Category::findOrFail((int) $id);
        $item->update($this->validated($request, $item->id));

        if (! $request->expectsJson()) {
            return redirect()->route('categories.index')->with('success', 'Запис успішно оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    #[OA\Delete(
        path: '/categories/{id}',
        summary: 'Видалення',
        tags: ['Категорії'],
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
        $item = Category::findOrFail((int) $id);
        if ($item->books()->whereHas('loans')->exists()) {
            if (! $request->expectsJson()) {
                return redirect()->route('categories.index')->with('error', 'Збереження історії видач обмежує видалення.');
            }

            return response()->json(['status' => 'error', 'message' => 'Збереження історії видач обмежує видалення.'], 409);
        }
        $item->delete();

        if (! $request->expectsJson()) {
            return redirect()->route('categories.index')->with('success', 'Запис успішно видалено!');
        }

        return response()->json(['status' => 'deleted']);
    }

    public function create(): View
    {
        return view('records.form', $this->viewData() + ['item' => new Category]);
    }

    public function edit(string $id): View
    {
        return view('records.form', $this->viewData() + ['item' => Category::findOrFail((int) $id)]);
    }

    private function viewData(): array
    {
        return ['section' => 'categories', 'heading' => 'Категорії', 'fields' => ['name' => 'Назва', 'slug' => 'Slug', 'description' => 'Опис', 'active' => 'Активність']];
    }

    private function validated(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($id)],
            'slug' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($id)],
            'description' => ['nullable', 'string'],
            'active' => ['sometimes', 'boolean'],
        ]);
    }
}
