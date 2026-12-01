<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\BookService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BookServiceTest extends TestCase
{
    public function test_calculates_available_copies(): void
    {
        $service = new BookService;
        $this->assertSame(7, $service->calculateAvailableCopies(10, 3));
        $this->assertSame(0, $service->calculateAvailableCopies(5, 5));
        $this->assertSame(5, $service->calculateAvailableCopies(5, 0));
    }

    public function test_rejects_total_below_issued_copies(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new BookService)->calculateAvailableCopies(2, 3);
    }
}
