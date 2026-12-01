<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Author;

class AuthorService
{
    public function create(array $data): Author
    {
        return Author::create($data);
    }

    public function update(Author $item, array $data): void
    {
        $item->update($data);
    }

    public function delete(Author $item): bool
    {
        return (bool) $item->delete();
    }
}
