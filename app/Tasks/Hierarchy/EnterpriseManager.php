<?php

declare(strict_types=1);

namespace App\Tasks\Hierarchy;

class EnterpriseManager extends DepartmentHead
{
    public function calculateSalary(): float
    {
        return parent::calculateSalary() + 5000;
    }
}
