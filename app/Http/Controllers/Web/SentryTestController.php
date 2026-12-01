<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use RuntimeException;
use Sentry\State\Scope;

class SentryTestController extends Controller
{
    public function __invoke(Request $request): void
    {
        abort_unless(app()->isLocal(), 404);
        abort_unless($request->user()->email === 'test@example.com', 403);

        \Sentry\configureScope(function (Scope $scope) use ($request): void {
            $scope->setUser([
                'id' => (string) $request->user()->id,
                'email' => $request->user()->email,
            ]);
        });

        throw new RuntimeException('Тестовий виняток для перевірки Sentry (ЛР №9)');
    }
}
