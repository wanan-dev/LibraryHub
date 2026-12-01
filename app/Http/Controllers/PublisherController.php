<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Publisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class PublisherController extends Controller
{
    #[OA\Get(
        path: '/publishers',
        summary: 'Перелік',
        tags: ['Видавництва'],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
        ]
    )]
    public function index(Request $request): JsonResponse|View
    {
        $items = Publisher::withCount('books')->orderByDesc('id')->paginate(15);
        if (! $request->expectsJson()) {
            return view('records.index', $this->viewData() + compact('items'));
        }

        return response()->json(['status' => 'success', 'data' => Publisher::with('books')->paginate(15)]);
    }

    #[OA\Get(
        path: '/publishers/{id}',
        summary: 'Перегляд',
        tags: ['Видавництва'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Request $request, string $id): JsonResponse|View
    {
        $item = Publisher::with('books')->findOrFail((int) $id);
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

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
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = Publisher::create($this->validated($request));

        if (! $request->expectsJson()) {
            return redirect()->route('publishers.index')->with('success', 'Запис успішно створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    #[OA\Put(
        path: '/publishers/{id}',
        summary: 'Оновлення',
        tags: ['Видавництва'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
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
    public function update(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $item = Publisher::findOrFail((int) $id);
        $item->update($this->validated($request, $item->id));

        if (! $request->expectsJson()) {
            return redirect()->route('publishers.index')->with('success', 'Запис успішно оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    #[OA\Delete(
        path: '/publishers/{id}',
        summary: 'Видалення',
        tags: ['Видавництва'],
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
        $item = Publisher::findOrFail((int) $id);
        if ($item->books()->whereHas('loans')->exists()) {
            if (! $request->expectsJson()) {
                return redirect()->route('publishers.index')->with('error', 'Збереження історії видач обмежує видалення.');
            }

            return response()->json(['status' => 'error', 'message' => 'Збереження історії видач обмежує видалення.'], 409);
        }
        $item->delete();

        if (! $request->expectsJson()) {
            return redirect()->route('publishers.index')->with('success', 'Запис успішно видалено!');
        }

        return response()->json(['status' => 'deleted']);
    }

    public function create(): View
    {
        return view('records.form', $this->viewData() + ['item' => new Publisher]);
    }

    public function edit(string $id): View
    {
        return view('records.form', $this->viewData() + ['item' => Publisher::findOrFail((int) $id)]);
    }

    private function viewData(): array
    {
        return ['section' => 'publishers', 'heading' => 'Видавництва', 'fields' => ['name' => 'Назва', 'city' => 'Місто', 'country' => 'Країна', 'website' => 'Сайт']];
    }

    private function validated(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('publishers')->ignore($id)],
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
        ]);
    }
}
