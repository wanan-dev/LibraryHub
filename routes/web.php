<?php

declare(strict_types=1);

use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/health', [LibraryController::class, 'health'])->name('health');

Route::prefix('books')->name('books.')->group(function () {
    Route::get('/', [BookController::class, 'index'])->name('index');
    Route::get('/create', [BookController::class, 'create'])->middleware('auth')->name('create');
    Route::get('/{id}/edit', [BookController::class, 'edit'])->whereNumber('id')->middleware('auth')->name('edit');
    Route::get('/{id}', [BookController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/', [BookController::class, 'store'])->middleware('auth')->name('store');
    Route::put('/{id}', [BookController::class, 'update'])->whereNumber('id')->middleware('auth')->name('update');
    Route::delete('/{id}', [BookController::class, 'destroy'])->whereNumber('id')->middleware('auth')->name('destroy');
});

Route::prefix('authors')->name('authors.')->group(function () {
    Route::get('/', [AuthorController::class, 'index'])->name('index');
    Route::get('/create', [AuthorController::class, 'create'])->middleware(['auth', 'can:manage-library'])->name('create');
    Route::get('/{id}/edit', [AuthorController::class, 'edit'])->whereNumber('id')->middleware(['auth', 'can:manage-library'])->name('edit');
    Route::get('/{id}', [AuthorController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/', [AuthorController::class, 'store'])->middleware(['auth', 'can:manage-library'])->name('store');
    Route::put('/{id}', [AuthorController::class, 'update'])->whereNumber('id')->middleware(['auth', 'can:manage-library'])->name('update');
    Route::delete('/{id}', [AuthorController::class, 'destroy'])->whereNumber('id')->middleware(['auth', 'can:manage-library'])->name('destroy');
});

Route::prefix('categories')->name('categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])->name('index');
    Route::get('/create', [CategoryController::class, 'create'])->middleware(['auth', 'can:manage-library'])->name('create');
    Route::get('/{id}/edit', [CategoryController::class, 'edit'])->whereNumber('id')->middleware(['auth', 'can:manage-library'])->name('edit');
    Route::get('/{id}', [CategoryController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/', [CategoryController::class, 'store'])->middleware(['auth', 'can:manage-library'])->name('store');
    Route::put('/{id}', [CategoryController::class, 'update'])->whereNumber('id')->middleware(['auth', 'can:manage-library'])->name('update');
    Route::delete('/{id}', [CategoryController::class, 'destroy'])->whereNumber('id')->middleware(['auth', 'can:manage-library'])->name('destroy');
});

Route::prefix('publishers')->name('publishers.')->group(function () {
    Route::get('/', [PublisherController::class, 'index'])->name('index');
    Route::get('/create', [PublisherController::class, 'create'])->middleware(['auth', 'can:manage-library'])->name('create');
    Route::get('/{id}/edit', [PublisherController::class, 'edit'])->whereNumber('id')->middleware(['auth', 'can:manage-library'])->name('edit');
    Route::get('/{id}', [PublisherController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/', [PublisherController::class, 'store'])->middleware(['auth', 'can:manage-library'])->name('store');
    Route::put('/{id}', [PublisherController::class, 'update'])->whereNumber('id')->middleware(['auth', 'can:manage-library'])->name('update');
    Route::delete('/{id}', [PublisherController::class, 'destroy'])->whereNumber('id')->middleware(['auth', 'can:manage-library'])->name('destroy');
});

Route::prefix('loans')->name('loans.')->middleware('auth')->group(function () {
    Route::get('/', [LoanController::class, 'index'])->name('index');
    Route::get('/create', [LoanController::class, 'create'])->middleware('can:manage-library')->name('create');
    Route::get('/{id}/edit', [LoanController::class, 'edit'])->whereNumber('id')->middleware('can:manage-library')->name('edit');
    Route::put('/{id}', [LoanController::class, 'update'])->whereNumber('id')->middleware('can:manage-library')->name('update');
    Route::get('/{id}', [LoanController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/', [LoanController::class, 'store'])->middleware('can:manage-library')->name('store');
    Route::post('/{id}/return', [LoanController::class, 'returnBook'])->whereNumber('id')->middleware('can:manage-library')->name('return');
});

Route::prefix('users')->name('users.')->middleware('auth')->group(function () {
    Route::get('/', [UserController::class, 'index'])->middleware('can:manage-library')->name('index');
    Route::get('/create', [UserController::class, 'create'])->middleware('can:manage-library')->name('create');
    Route::get('/{id}/edit', [UserController::class, 'edit'])->whereNumber('id')->middleware('can:manage-library')->name('edit');
    Route::get('/{id}', [UserController::class, 'show'])->whereNumber('id')->middleware('can:manage-library')->name('show');
    Route::get('/{id}/loans', [UserController::class, 'loans'])->whereNumber('id')->name('loans');
    Route::post('/', [UserController::class, 'store'])->middleware('can:manage-library')->name('store');
    Route::put('/{id}', [UserController::class, 'update'])->whereNumber('id')->middleware('can:manage-library')->name('update');
    Route::delete('/{id}', [UserController::class, 'destroy'])->whereNumber('id')->middleware('can:manage-library')->name('destroy');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});
Route::post('/logout', [WebAuthController::class, 'logout'])->middleware('auth')->name('logout');
