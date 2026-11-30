<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class LibraryController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json(['status' => 'OK', 'timestamp' => now()]);
    }
}
