<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanService
{
    public function create(array $data): Loan
    {
        return DB::transaction(function () use ($data): Loan {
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
    }

    public function returnBook(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan): Loan {
            $changed = Loan::query()->whereKey($loan->id)->whereNull('returned_at')
                ->update(['returned_at' => now(), 'status' => 'returned']);
            abort_if($changed !== 1, 409, 'Книгу вже повернено.');
            Book::query()->whereKey($loan->book_id)->increment('available_copies');

            return $loan->refresh()->load(['book', 'user:id,name,email']);
        });
    }

    public function update(Loan $loan, array $data): void
    {
        abort_if($loan->returned_at !== null, 409, 'Видачу завершено.');
        $loan->update($data);
    }
}
