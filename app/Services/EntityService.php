<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\LoggerInterface;
use App\Legacy\Models\Book;

class EntityService
{
    public function __construct(private LoggerInterface $logger) {}

    public function calculatePenalty(Book $book, int $days, float $rate): float
    {
        $penalty = $book->calculatePenalty($days, $rate);
        $this->logger->log('Розраховано штраф: '.number_format($penalty, 2).' грн');

        return $penalty;
    }
}
