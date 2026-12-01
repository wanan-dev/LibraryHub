<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $items = Category::withCount('books')->orderByDesc('id')->paginate(15);
        if (! $request->expectsJson()) {
            return view('records.index', $this->viewData() + compact('items'));
        }

        return response()->json(['status' => 'success', 'data' => Category::with('books')->paginate(15)]);
    }

    public function show(Request $request, string $id): JsonResponse|View
    {
        $item = Category::with('books')->findOrFail((int) $id);
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = Category::create($this->validated($request));

        if (! $request->expectsJson()) {
            return redirect()->route('categories.index')->with('success', 'Запис успішно створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    public function update(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $item = Category::findOrFail((int) $id);
        $item->update($this->validated($request, $item->id));

        if (! $request->expectsJson()) {
            return redirect()->route('categories.index')->with('success', 'Запис успішно оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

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
