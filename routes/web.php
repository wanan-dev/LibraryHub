<?php

declare(strict_types=1);

use App\Http\Controllers\LibraryController;
use App\Http\Controllers\Web\AuthorController;
use App\Http\Controllers\Web\BookController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\LoanController;
use App\Http\Controllers\Web\PublisherController;
use App\Http\Controllers\Web\SentryTestController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::pattern('book', '[0-9]+');
Route::pattern('author', '[0-9]+');
Route::pattern('category', '[0-9]+');
Route::pattern('publisher', '[0-9]+');
Route::pattern('user', '[0-9]+');
Route::pattern('loan', '[0-9]+');

Route::view('/', 'home')->name('home');
Route::get('/health', [LibraryController::class, 'health'])->name('health');

Route::resource('books', BookController::class)->parameters(['books' => 'book'])->except(['index', 'show'])->middleware('auth');
Route::resource('books', BookController::class)->parameters(['books' => 'book'])->only(['index', 'show']);

Route::resource('authors', AuthorController::class)->parameters(['authors' => 'author'])->except(['index', 'show'])->middleware(['auth', 'can:manage-library']);
Route::resource('authors', AuthorController::class)->parameters(['authors' => 'author'])->only(['index', 'show']);

Route::resource('categories', CategoryController::class)->parameters(['categories' => 'category'])->except(['index', 'show'])->middleware(['auth', 'can:manage-library']);
Route::resource('categories', CategoryController::class)->parameters(['categories' => 'category'])->only(['index', 'show']);

Route::resource('publishers', PublisherController::class)->parameters(['publishers' => 'publisher'])->except(['index', 'show'])->middleware(['auth', 'can:manage-library']);
Route::resource('publishers', PublisherController::class)->parameters(['publishers' => 'publisher'])->only(['index', 'show']);

Route::resource('users', UserController::class)->middleware(['auth', 'can:manage-library']);
Route::get('/users/{user}/loans', [UserController::class, 'loans'])->middleware('auth')->name('users.loans');

Route::resource('loans', LoanController::class)->only(['create', 'store', 'edit', 'update'])->middleware(['auth', 'can:manage-library']);
Route::resource('loans', LoanController::class)->only(['index', 'show'])->middleware('auth');
Route::post('/loans/{loan}/return', [LoanController::class, 'returnBook'])->middleware(['auth', 'can:manage-library'])->name('loans.return');

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});
Route::post('/logout', [WebAuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/sentry-test', SentryTestController::class)
    ->middleware('auth');
