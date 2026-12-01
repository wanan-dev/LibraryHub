<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthorController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => Author::with('books')->paginate(15)]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => Author::with('books')->findOrFail((int) $id)]);
    }

    public function store(Request $request): JsonResponse
    {
        $item = Author::create($this->validated($request));

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $item = Author::findOrFail((int) $id);
        $item->update($this->validated($request));

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    public function destroy(string $id): JsonResponse
    {
        $item = Author::findOrFail((int) $id);
        $item->delete();

        return response()->json(['status' => 'deleted']);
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
