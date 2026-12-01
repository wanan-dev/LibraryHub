<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => User::withCount('loans')->paginate(15)]);
    }

    public function show(string $id): JsonResponse
    {
        $user = User::with(['loans.book'])->findOrFail((int) $id);

        return response()->json(['status' => 'success', 'data' => $user]);
    }

    public function loans(string $id): JsonResponse
    {
        $user = User::findOrFail((int) $id);

        return response()->json(['status' => 'success', 'data' => $user->loans()->with('book')->paginate(15)]);
    }
}
