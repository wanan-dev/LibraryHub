<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckLibrarianAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        // Локальний навчальний вебінтерфейс до реалізації авторизації у ЛР №8.
        if (! $request->expectsJson() && $request->routeIs('books.*', 'authors.*', 'categories.*', 'publishers.*', 'users.*', 'loans.*') && app()->environment(['local', 'testing'])) {
            return $next($request);
        }

        // Демонстраційний маркер ЛР №5–6; не є справжньою автентифікацією.
        if ($request->header('X-Librarian-Id') !== '1') {
            return response()->json([
                'status' => 'access_denied',
                'message' => 'Потрібен коректний заголовок X-Librarian-Id.',
            ], 403);
        }
        $response = $next($request);
        $response->headers->set('X-Security-Policy', 'Enforced');

        return $response;
    }
}
