<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class LoanController extends Controller
{
    #[OA\Get(
        path: '/loans',
        summary: 'Перелік',
        tags: ['Видачі'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
        ]
    )]
    public function index(Request $request): JsonResponse|View
    {
        abort_unless($request->user()->active, 403);
        $loans = Loan::query()->with(['book', 'user:id,name,email'])
            ->when($request->user()->role !== 'admin', fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($request->boolean('overdue'), fn ($query) => $query->whereNull('returned_at')->where('due_at', '<', now()))
            ->paginate(15);

        if (! $request->expectsJson()) {
            return view('loans.index', compact('loans'));
        }

        return response()->json(['status' => 'success', 'data' => $loans]);
    }

    #[OA\Get(
        path: '/loans/{id}',
        summary: 'Перегляд',
        tags: ['Видачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Request $request, string $id): JsonResponse|View
    {
        $loan = Loan::with(['book', 'user:id,name,email'])->findOrFail((int) $id);
        abort_unless($request->user()->active && ($request->user()->role === 'admin' || $loan->user_id === $request->user()->id), 403);
        if (! $request->expectsJson()) {
            return view('loans.show', compact('loan'));
        }

        return response()->json(['status' => 'success', 'data' => $loan]);
    }

    #[OA\Post(
        path: '/loans',
        summary: 'Створення',
        tags: ['Видачі'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['book_id', 'user_id', 'due_at'], properties: [
            new OA\Property(property: 'book_id', type: 'integer', example: 1),
            new OA\Property(property: 'user_id', type: 'integer', example: 1),
            new OA\Property(property: 'due_at', type: 'string', example: '2027-01-15'),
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
        $data = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'due_at' => ['required', 'date', 'after:now'],
        ]);
        $loan = DB::transaction(function () use ($data): Loan {
            $reader = User::findOrFail($data['user_id']);
            if (! $reader->active || $reader->role !== 'reader') {
                throw ValidationException::withMessages(['user_id' => 'Потрібен активний читацький обліковий запис.']);
            }
            $changed = Book::query()->whereKey($data['book_id'])->where('active', true)
                ->where('available_copies', '>', 0)->decrement('available_copies');
            if ($changed !== 1) {
                throw ValidationException::withMessages(['book_id' => 'Немає доступних примірників.']);
            }

            return Loan::create($data + ['issued_at' => now(), 'status' => 'issued'])->load(['book', 'user:id,name,email']);
        });

        if (! $request->expectsJson()) {
            return redirect()->route('loans.index')->with('success', 'Книгу видано!');
        }

        return response()->json(['status' => 'created', 'data' => $loan], 201);
    }

    #[OA\Post(
        path: '/loans/{id}/return',
        summary: 'Повернення книги',
        tags: ['Видачі'],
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
    public function returnBook(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $loan = DB::transaction(function () use ($id): Loan {
            $loan = Loan::findOrFail((int) $id);
            $changed = Loan::query()->whereKey($loan->id)->whereNull('returned_at')
                ->update(['returned_at' => now(), 'status' => 'returned']);
            abort_if($changed !== 1, 409, 'Книгу вже повернено.');
            Book::query()->whereKey($loan->book_id)->increment('available_copies');

            return $loan->refresh()->load(['book', 'user:id,name,email']);
        });

        if (! $request->expectsJson()) {
            return redirect()->route('loans.index')->with('success', 'Книгу повернено!');
        }

        return response()->json(['status' => 'success', 'data' => $loan]);
    }

    public function create(): View
    {
        $books = Book::where('active', true)->where('available_copies', '>', 0)->orderBy('title')->get();
        $readers = User::where('active', true)->where('role', 'reader')->orderBy('name')->get();

        return view('loans.create', compact('books', 'readers'));
    }

    public function edit(string $id): View
    {
        $loan = Loan::with(['book', 'user'])->findOrFail((int) $id);
        abort_if($loan->returned_at !== null, 409, 'Видачу завершено.');

        return view('loans.edit', compact('loan'));
    }

    #[OA\Put(
        path: '/loans/{id}',
        summary: 'Оновлення строку',
        tags: ['Видачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['due_at'], properties: [
            new OA\Property(property: 'due_at', type: 'string', example: '2027-01-15'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
            new OA\Response(response: 409, description: 'Операція обмежена історією видач'),
        ]
    )]
    public function update(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $loan = Loan::findOrFail((int) $id);
        abort_if($loan->returned_at !== null, 409, 'Видачу завершено.');
        $data = $request->validate(['due_at' => ['required', 'date', 'after:now']]);
        $loan->update($data);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'data' => $loan]);
        }

        return redirect()->route('loans.index')->with('success', 'Строк повернення оновлено!');
    }
}
