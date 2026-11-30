<?php

declare(strict_types=1);

namespace App\Core;

final class Database
{
    private static ?self $instance = null;

    private function __construct() {}

    private function __clone() {}

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self;
            echo "Підключення до БД створено\n";
        }

        return self::$instance;
    }
}
