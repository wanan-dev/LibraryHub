<?php

declare(strict_types=1);

namespace App\Models;

use DateTime;

abstract class AbstractEntity
{
    public function __construct(
        protected int $id,
        protected DateTime $created_at,
        protected DateTime $updated_at,
        protected bool $active = true,
        protected int $version = 1,
    ) {}

    abstract public function getDetails(): string;
}
