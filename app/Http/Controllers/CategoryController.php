<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => Category::with('books')->paginate(15)]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => Category::with('books')->findOrFail((int) $id)]);
    }

    public function store(Request $request): JsonResponse
    {
        $item = Category::create($this->validated($request));

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $item = Category::findOrFail((int) $id);
        $item->update($this->validated($request, $item->id));

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    public function destroy(string $id): JsonResponse
    {
        $item = Category::findOrFail((int) $id);
        if ($item->books()->whereHas('loans')->exists()) {
            return response()->json(['status' => 'error', 'message' => 'Збереження історії видач обмежує видалення.'], 409);
        }
        $item->delete();

        return response()->json(['status' => 'deleted']);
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
