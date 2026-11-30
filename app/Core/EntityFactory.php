<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\AbstractEntity;
use App\Models\Author;
use App\Models\Book;
use DateTime;
use InvalidArgumentException;

class EntityFactory
{
    public function createEntity(string $type, array $data): AbstractEntity
    {
        return match ($type) {
            'book' => new Book(
                $data['id'], new DateTime, new DateTime,
                $data['isbn'], $data['title'], $data['publication_year'],
                $data['publisher_id'], $data['category_id'],
                $data['total_copies'], $data['available_copies'],
            ),
            'author' => new Author(
                $data['id'], new DateTime, new DateTime,
                $data['name'], $data['biography'], $data['birth_year'],
                $data['country'], $data['pseudonym'] ?? null,
            ),
            default => throw new InvalidArgumentException('Невідомий тип сутності'),
        };
    }
}
