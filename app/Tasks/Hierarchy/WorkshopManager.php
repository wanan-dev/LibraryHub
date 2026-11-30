<?php

declare(strict_types=1);

namespace App\Tasks\Hierarchy;

class WorkshopManager extends Worker
{
    public function calculateSalary(): float
    {
        return parent::getBaseSalary() + 2000;
    }
}
