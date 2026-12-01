<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $item, array $data): void
    {
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $item->update($data);
    }

    public function delete(User $item): bool
    {
        return DB::transaction(function () use ($item): bool {
            if ($item->loans()->exists()) {
                return false;
            }

            return (bool) $item->delete();
        });
    }
}
