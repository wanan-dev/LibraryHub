<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $service) {}

    public function index(Request $request): JsonResponse|View
    {
        $items = Category::withCount('books')->orderByDesc('id')->paginate(15);
        if (! $request->expectsJson()) {
            return view('records.index', $this->viewData() + compact('items'));
        }

        return response()->json(['status' => 'success', 'data' => Category::with('books')->paginate(15)]);
    }

    public function show(Request $request, Category $category): JsonResponse|View
    {
        $item = $category->load('books');
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    public function store(CategoryRequest $request): JsonResponse|RedirectResponse
    {
        $item = $this->service->create($request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('categories.index')->with('success', 'Запис успішно створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    public function update(CategoryRequest $request, Category $category): JsonResponse|RedirectResponse
    {
        $item = $category;
        $this->service->update($item, $request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('categories.index')->with('success', 'Запис успішно оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    public function destroy(Request $request, Category $category): JsonResponse|RedirectResponse
    {
        $item = $category;
        if (! $this->service->delete($item)) {
            if (! $request->expectsJson()) {
                return redirect()->route('categories.index')->with('error', 'Збереження історії видач обмежує видалення.');
            }

            return response()->json(['status' => 'error', 'message' => 'Збереження історії видач обмежує видалення.'], 409);
        }

        if (! $request->expectsJson()) {
            return redirect()->route('categories.index')->with('success', 'Запис успішно видалено!');
        }

        return response()->json(['status' => 'deleted']);
    }

    public function create(): View
    {
        return view('records.form', $this->viewData() + ['item' => new Category]);
    }

    public function edit(Category $category): View
    {
        return view('records.form', $this->viewData() + ['item' => $category]);
    }

    private function viewData(): array
    {
        return ['section' => 'categories', 'heading' => 'Категорії', 'fields' => ['name' => 'Назва', 'slug' => 'Slug', 'description' => 'Опис', 'active' => 'Активність']];
    }
}
