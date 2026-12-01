<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Publisher;
use Illuminate\Support\Facades\DB;

class PublisherService
{
    public function create(array $data): Publisher
    {
        return Publisher::create($data);
    }

    public function update(Publisher $item, array $data): void
    {
        $item->update($data);
    }

    public function delete(Publisher $item): bool
    {
        return DB::transaction(function () use ($item): bool {
            if ($item->books()->whereHas('loans')->exists()) {
                return false;
            }

            return (bool) $item->delete();
        });
    }
}
