<?php

declare(strict_types=1);

namespace App\Tasks;

class Worker
{
    public function __construct(
        private readonly float $Base,
        private readonly int $PCount,
        private readonly float $PP,
    ) {}

    public function calculateSalary(): float
    {
        return $this->Base + ($this->PCount * 0.05 * $this->PP);
    }
}
