<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AuthorApiController;
use App\Http\Controllers\Api\V1\BookApiController;
use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\LoanApiController;
use App\Http\Controllers\Api\V1\PublisherApiController;
use App\Http\Controllers\Api\V1\UserApiController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

Route::pattern('book', '[0-9]+');
Route::pattern('author', '[0-9]+');
Route::pattern('category', '[0-9]+');
Route::pattern('publisher', '[0-9]+');
Route::pattern('user', '[0-9]+');
Route::pattern('loan', '[0-9]+');

Route::prefix('v1')->name('api.v1.')->middleware(ForceJsonResponse::class)->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('logout');

    Route::apiResource('books', BookApiController::class)->parameters(['books' => 'book'])->only(['index', 'show']);
    Route::apiResource('books', BookApiController::class)->parameters(['books' => 'book'])->except(['index', 'show'])->middleware('auth:sanctum');

    Route::apiResource('authors', AuthorApiController::class)->parameters(['authors' => 'author'])->only(['index', 'show']);
    Route::apiResource('authors', AuthorApiController::class)->parameters(['authors' => 'author'])->except(['index', 'show'])->middleware(['auth:sanctum', 'can:manage-library']);

    Route::apiResource('categories', CategoryApiController::class)->parameters(['categories' => 'category'])->only(['index', 'show']);
    Route::apiResource('categories', CategoryApiController::class)->parameters(['categories' => 'category'])->except(['index', 'show'])->middleware(['auth:sanctum', 'can:manage-library']);

    Route::apiResource('publishers', PublisherApiController::class)->parameters(['publishers' => 'publisher'])->only(['index', 'show']);
    Route::apiResource('publishers', PublisherApiController::class)->parameters(['publishers' => 'publisher'])->except(['index', 'show'])->middleware(['auth:sanctum', 'can:manage-library']);

    Route::apiResource('users', UserApiController::class)->middleware(['auth:sanctum', 'can:manage-library']);
    Route::get('/users/{user}/loans', [UserApiController::class, 'loans'])->middleware('auth:sanctum')->name('users.loans');

    Route::apiResource('loans', LoanApiController::class)->only(['index', 'show'])->middleware('auth:sanctum');
    Route::apiResource('loans', LoanApiController::class)->only(['store', 'update'])->middleware(['auth:sanctum', 'can:manage-library']);
    Route::post('/loans/{loan}/return', [LoanApiController::class, 'returnBook'])->middleware(['auth:sanctum', 'can:manage-library'])->name('loans.return');
});
