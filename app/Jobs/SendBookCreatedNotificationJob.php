<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendBookCreatedNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $bookId) {}

    public function handle(): void
    {
        Log::info('Створено нову книгу', ['book_id' => $this->bookId]);
    }
}
