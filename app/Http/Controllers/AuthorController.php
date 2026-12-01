<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthorController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $items = Author::withCount('books')->orderByDesc('id')->paginate(15);
        if (! $request->expectsJson()) {
            return view('records.index', $this->viewData() + compact('items'));
        }

        return response()->json(['status' => 'success', 'data' => Author::with('books')->paginate(15)]);
    }

    public function show(Request $request, string $id): JsonResponse|View
    {
        $item = Author::with('books')->findOrFail((int) $id);
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = Author::create($this->validated($request));

        if (! $request->expectsJson()) {
            return redirect()->route('authors.index')->with('success', 'Запис успішно створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    public function update(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $item = Author::findOrFail((int) $id);
        $item->update($this->validated($request));

        if (! $request->expectsJson()) {
            return redirect()->route('authors.index')->with('success', 'Запис успішно оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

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
