<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    public function create(array $data): Category
    {
        return Category::create($data);
    }

    public function update(Category $item, array $data): void
    {
        $item->update($data);
    }

    public function delete(Category $item): bool
    {
        return DB::transaction(function () use ($item): bool {
            if ($item->books()->whereHas('loans')->exists()) {
                return false;
            }

            return (bool) $item->delete();
        });
    }
}
