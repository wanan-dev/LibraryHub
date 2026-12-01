<?php

declare(strict_types=1);

namespace App\Legacy\Models;

use App\Models\AbstractEntity;
use DateTime;

class Author extends AbstractEntity
{
    public function __construct(
        int $id,
        DateTime $created_at,
        DateTime $updated_at,
        private string $name,
        private string $biography,
        private ?int $birth_year,
        private string $country,
        private ?string $pseudonym = null,
    ) {
        parent::__construct($id, $created_at, $updated_at);
    }

    public function getDetails(): string
    {
        return "Автор: {$this->name}, країна: {$this->country}";
    }
}
