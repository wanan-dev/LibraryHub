<?php

declare(strict_types=1);

namespace App\Tasks\Hierarchy;

abstract class Worker
{
    public function __construct(protected readonly float $baseSalary) {}

    protected function getBaseSalary(): float
    {
        return $this->baseSalary;
    }

    abstract public function calculateSalary(): float;
}
