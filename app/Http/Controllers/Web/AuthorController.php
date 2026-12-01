<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Author\AuthorRequest;
use App\Models\Author;
use App\Services\AuthorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthorController extends Controller
{
    public function __construct(private readonly AuthorService $service) {}

    public function index(Request $request): JsonResponse|View
    {
        $items = Author::withCount('books')->orderByDesc('id')->paginate(15);
        if (! $request->expectsJson()) {
            return view('records.index', $this->viewData() + compact('items'));
        }

        return response()->json(['status' => 'success', 'data' => Author::with('books')->paginate(15)]);
    }

    public function show(Request $request, Author $author): JsonResponse|View
    {
        $item = $author->load('books');
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    public function store(AuthorRequest $request): JsonResponse|RedirectResponse
    {
        $item = $this->service->create($request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('authors.index')->with('success', 'Запис успішно створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    public function update(AuthorRequest $request, Author $author): JsonResponse|RedirectResponse
    {
        $item = $author;
        $this->service->update($item, $request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('authors.index')->with('success', 'Запис успішно оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    public function destroy(Request $request, Author $author): JsonResponse|RedirectResponse
    {
        $item = $author;
        $this->service->delete($item);

        if (! $request->expectsJson()) {
            return redirect()->route('authors.index')->with('success', 'Запис успішно видалено!');
        }

        return response()->json(['status' => 'deleted']);
    }

    public function create(): View
    {
        return view('records.form', $this->viewData() + ['item' => new Author]);
    }

    public function edit(Author $author): View
    {
        return view('records.form', $this->viewData() + ['item' => $author]);
    }

    private function viewData(): array
    {
        return ['section' => 'authors', 'heading' => 'Автори', 'fields' => ['name' => 'Ім’я', 'biography' => 'Біографія', 'birth_year' => 'Рік народження', 'country' => 'Країна', 'pseudonym' => 'Псевдонім']];
    }
}
