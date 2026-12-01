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

class LoanController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $loans = Loan::query()->with(['book', 'user:id,name,email'])
            ->when($request->boolean('overdue'), fn ($query) => $query->whereNull('returned_at')->where('due_at', '<', now()))
            ->paginate(15);

        if (! $request->expectsJson()) {
            return view('loans.index', compact('loans'));
        }

        return response()->json(['status' => 'success', 'data' => $loans]);
    }

    public function show(Request $request, string $id): JsonResponse|View
    {
        $loan = Loan::with(['book', 'user:id,name,email'])->findOrFail((int) $id);
        if (! $request->expectsJson()) {
            return view('loans.show', compact('loan'));
        }

        return response()->json(['status' => 'success', 'data' => $loan]);
    }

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

    public function update(Request $request, string $id): RedirectResponse
    {
        $loan = Loan::findOrFail((int) $id);
        abort_if($loan->returned_at !== null, 409, 'Видачу завершено.');
        $data = $request->validate(['due_at' => ['required', 'date', 'after:now']]);
        $loan->update($data);

        return redirect()->route('loans.index')->with('success', 'Строк повернення оновлено!');
    }
}
