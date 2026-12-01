<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookApiController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(ForceJsonResponse::class)->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/books', [BookApiController::class, 'index']);
    Route::get('/books/{book}', [BookApiController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/books', [BookApiController::class, 'store']);
        Route::put('/books/{book}', [BookApiController::class, 'update']);
        Route::delete('/books/{book}', [BookApiController::class, 'destroy']);
    });

    Route::get('/authors', [AuthorController::class, 'index']);
    Route::get('/authors/{id}', [AuthorController::class, 'show'])->whereNumber('id');
    Route::post('/authors', [AuthorController::class, 'store'])->middleware(['auth:sanctum', 'can:manage-library']);
    Route::put('/authors/{id}', [AuthorController::class, 'update'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
    Route::delete('/authors/{id}', [AuthorController::class, 'destroy'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show'])->whereNumber('id');
    Route::post('/categories', [CategoryController::class, 'store'])->middleware(['auth:sanctum', 'can:manage-library']);
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
    Route::get('/publishers', [PublisherController::class, 'index']);
    Route::get('/publishers/{id}', [PublisherController::class, 'show'])->whereNumber('id');
    Route::post('/publishers', [PublisherController::class, 'store'])->middleware(['auth:sanctum', 'can:manage-library']);
    Route::put('/publishers/{id}', [PublisherController::class, 'update'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
    Route::delete('/publishers/{id}', [PublisherController::class, 'destroy'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
    Route::get('/users', [UserController::class, 'index'])->middleware(['auth:sanctum', 'can:manage-library']);
    Route::get('/users/{id}', [UserController::class, 'show'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
    Route::post('/users', [UserController::class, 'store'])->middleware(['auth:sanctum', 'can:manage-library']);
    Route::put('/users/{id}', [UserController::class, 'update'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
    Route::get('/users/{id}/loans', [UserController::class, 'loans'])->whereNumber('id')->middleware('auth:sanctum');
    Route::get('/loans', [LoanController::class, 'index'])->middleware('auth:sanctum');
    Route::get('/loans/{id}', [LoanController::class, 'show'])->whereNumber('id')->middleware('auth:sanctum');
    Route::post('/loans', [LoanController::class, 'store'])->middleware(['auth:sanctum', 'can:manage-library']);
    Route::put('/loans/{id}', [LoanController::class, 'update'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
    Route::post('/loans/{id}/return', [LoanController::class, 'returnBook'])->whereNumber('id')->middleware(['auth:sanctum', 'can:manage-library']);
});
