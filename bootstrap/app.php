<?php

use App\Http\Middleware\CheckLibrarianAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['book.access' => CheckLibrarianAccess::class]);
        // Тимчасовий виняток для консольного тестування в ЛР №5.
        $middleware->validateCsrfTokens(except: ['books', 'books/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
