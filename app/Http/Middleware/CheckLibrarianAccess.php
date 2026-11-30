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
        // Демонстраційний ідентифікатор бібліотекаря для ЛР №5.
        if ($request->isMethod('post') && $request->header('X-Librarian-Id') !== '1') {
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
