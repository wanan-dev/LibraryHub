<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class AuthorController extends Controller
{
    #[OA\Get(
        path: '/authors',
        summary: 'Перелік',
        tags: ['Автори'],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
        ]
    )]
    public function index(Request $request): JsonResponse|View
    {
        $items = Author::withCount('books')->orderByDesc('id')->paginate(15);
        if (! $request->expectsJson()) {
            return view('records.index', $this->viewData() + compact('items'));
        }

        return response()->json(['status' => 'success', 'data' => Author::with('books')->paginate(15)]);
    }

    #[OA\Get(
        path: '/authors/{id}',
        summary: 'Перегляд',
        tags: ['Автори'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Request $request, string $id): JsonResponse|View
    {
        $item = Author::with('books')->findOrFail((int) $id);
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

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
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = Author::create($this->validated($request));

        if (! $request->expectsJson()) {
            return redirect()->route('authors.index')->with('success', 'Запис успішно створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    #[OA\Put(
        path: '/authors/{id}',
        summary: 'Оновлення',
        tags: ['Автори'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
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
    public function update(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $item = Author::findOrFail((int) $id);
        $item->update($this->validated($request));

        if (! $request->expectsJson()) {
            return redirect()->route('authors.index')->with('success', 'Запис успішно оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    #[OA\Delete(
        path: '/authors/{id}',
        summary: 'Видалення',
        tags: ['Автори'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function destroy(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $item = Author::findOrFail((int) $id);
        $item->delete();

        if (! $request->expectsJson()) {
            return redirect()->route('authors.index')->with('success', 'Запис успішно видалено!');
        }

        return response()->json(['status' => 'deleted']);
    }

    public function create(): View
    {
        return view('records.form', $this->viewData() + ['item' => new Author]);
    }

    public function edit(string $id): View
    {
        return view('records.form', $this->viewData() + ['item' => Author::findOrFail((int) $id)]);
    }

    private function viewData(): array
    {
        return ['section' => 'authors', 'heading' => 'Автори', 'fields' => ['name' => 'Ім’я', 'biography' => 'Біографія', 'birth_year' => 'Рік народження', 'country' => 'Країна', 'pseudonym' => 'Псевдонім']];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'biography' => ['nullable', 'string'],
            'birth_year' => ['nullable', 'integer', 'min:1', 'max:'.now()->year],
            'country' => ['required', 'string', 'max:255'],
            'pseudonym' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
