<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Publisher\PublisherRequest;
use App\Models\Publisher;
use App\Services\PublisherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublisherController extends Controller
{
    public function __construct(private readonly PublisherService $service) {}

    public function index(Request $request): JsonResponse|View
    {
        $items = Publisher::withCount('books')->orderByDesc('id')->paginate(15);
        if (! $request->expectsJson()) {
            return view('records.index', $this->viewData() + compact('items'));
        }

        return response()->json(['status' => 'success', 'data' => Publisher::with('books')->paginate(15)]);
    }

    public function show(Request $request, Publisher $publisher): JsonResponse|View
    {
        $item = $publisher->load('books');
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    public function store(PublisherRequest $request): JsonResponse|RedirectResponse
    {
        $item = $this->service->create($request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('publishers.index')->with('success', 'Запис успішно створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item->load('books')], 201);
    }

    public function update(PublisherRequest $request, Publisher $publisher): JsonResponse|RedirectResponse
    {
        $item = $publisher;
        $this->service->update($item, $request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('publishers.index')->with('success', 'Запис успішно оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item->load('books')]);
    }

    public function destroy(Request $request, Publisher $publisher): JsonResponse|RedirectResponse
    {
        $item = $publisher;
        if (! $this->service->delete($item)) {
            if (! $request->expectsJson()) {
                return redirect()->route('publishers.index')->with('error', 'Збереження історії видач обмежує видалення.');
            }

            return response()->json(['status' => 'error', 'message' => 'Збереження історії видач обмежує видалення.'], 409);
        }

        if (! $request->expectsJson()) {
            return redirect()->route('publishers.index')->with('success', 'Запис успішно видалено!');
        }

        return response()->json(['status' => 'deleted']);
    }

    public function create(): View
    {
        return view('records.form', $this->viewData() + ['item' => new Publisher]);
    }

    public function edit(Publisher $publisher): View
    {
        return view('records.form', $this->viewData() + ['item' => $publisher]);
    }

    private function viewData(): array
    {
        return ['section' => 'publishers', 'heading' => 'Видавництва', 'fields' => ['name' => 'Назва', 'city' => 'Місто', 'country' => 'Країна', 'website' => 'Сайт']];
    }
}
