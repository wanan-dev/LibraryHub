<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $loans = Loan::query()->with(['book', 'user:id,name,email'])
            ->when($request->boolean('overdue'), fn ($query) => $query->whereNull('returned_at')->where('due_at', '<', now()))
            ->paginate(15);

        return response()->json(['status' => 'success', 'data' => $loans]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => Loan::with(['book', 'user:id,name,email'])->findOrFail((int) $id)]);
    }

    public function store(Request $request): JsonResponse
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

        return response()->json(['status' => 'created', 'data' => $loan], 201);
    }

    public function returnBook(string $id): JsonResponse
    {
        $loan = DB::transaction(function () use ($id): Loan {
            $loan = Loan::findOrFail((int) $id);
            $changed = Loan::query()->whereKey($loan->id)->whereNull('returned_at')
                ->update(['returned_at' => now(), 'status' => 'returned']);
            abort_if($changed !== 1, 409, 'Книгу вже повернено.');
            Book::query()->whereKey($loan->book_id)->increment('available_copies');

            return $loan->refresh()->load(['book', 'user:id,name,email']);
        });

        return response()->json(['status' => 'success', 'data' => $loan]);
    }
}
