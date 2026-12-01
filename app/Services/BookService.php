<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendBookCreatedNotificationJob;
use App\Models\Book;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class BookService
{
    public function getPaginatedList(?string $search = null, ?int $categoryId = null): LengthAwarePaginator
    {
        return Book::with(['publisher', 'category', 'authors'])
            ->where('active', true)
            ->when($search !== null && $search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('isbn', 'like', '%'.$search.'%')
                        ->orWhereHas('authors', fn ($authors) => $authors->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($categoryId !== null, fn ($query) => $query->where('category_id', $categoryId))
            ->orderByDesc('id')->paginate(15)->withQueryString();
    }

    public function createBook(array $data, User $owner): Book
    {
        $book = DB::transaction(function () use ($data, $owner): Book {
            $authors = $data['author_ids'];
            unset($data['author_ids']);
            $data['user_id'] = $owner->id;
            $data['available_copies'] = $data['total_copies'];
            $book = Book::create($data);
            $book->authors()->sync($authors);

            return $book->refresh()->load(['publisher', 'category', 'authors']);
        });

        SendBookCreatedNotificationJob::dispatch($book->id);

        return $book;
    }

    public function updateBook(Book $book, array $data): Book
    {
        return DB::transaction(function () use ($book, $data): Book {
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);
            $issued = $book->total_copies - $book->available_copies;
            try {
                $data['available_copies'] = $this->calculateAvailableCopies((int) $data['total_copies'], $issued);
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages(['total_copies' => $exception->getMessage()]);
            }
            $authors = $data['author_ids'];
            unset($data['author_ids']);
            $book->update($data);
            $book->authors()->sync($authors);

            return $book->refresh()->load(['publisher', 'category', 'authors']);
        });
    }

    public function deleteBook(Book $book): bool
    {
        return DB::transaction(function () use ($book): bool {
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);
            if ($book->loans()->exists()) {
                return false;
            }
            $book->authors()->detach();
            $book->delete();

            return true;
        });
    }

    public function calculateAvailableCopies(int $total, int $issued): int
    {
        if ($total < 1 || $issued < 0 || $issued > $total) {
            throw new InvalidArgumentException('Недостатня загальна кількість примірників.');
        }

        return $total - $issued;
    }
}
