<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

class BookPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Book $book): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->active;
    }

    public function update(User $user, Book $book): bool
    {
        return $user->active && $user->id === $book->user_id;
    }

    public function delete(User $user, Book $book): bool
    {
        return $this->update($user, $book);
    }
}
