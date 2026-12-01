<?php

declare(strict_types=1);

namespace App\Legacy\Models;

use App\Interfaces\ExportableInterface;
use App\Models\AbstractEntity;
use App\Traits\JsonExportTrait;
use DateTime;

class Book extends AbstractEntity implements ExportableInterface
{
    use JsonExportTrait;

    public function __construct(
        int $id,
        DateTime $created_at,
        DateTime $updated_at,
        private string $isbn,
        private string $title,
        private int $publication_year,
        private int $publisher_id,
        private int $category_id,
        private int $total_copies,
        private int $available_copies,
    ) {
        parent::__construct($id, $created_at, $updated_at);
    }

    public function getDetails(): string
    {
        return "Книга: {$this->title} ({$this->publication_year}), ISBN: {$this->isbn}";
    }

    public function calculatePenalty(int $days, float $rate): float
    {
        return $days * $rate;
    }
}
