<?php

declare(strict_types=1);

use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
Route::get('/health', [LibraryController::class, 'health'])->name('health');

Route::prefix('books')->name('books.')->group(function () {
    Route::get('/', [BookController::class, 'index'])->name('index');
    Route::get('/{id}', [BookController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/', [BookController::class, 'store'])->middleware('book.access')->name('store');
    Route::put('/{id}', [BookController::class, 'update'])->whereNumber('id')->middleware('book.access')->name('update');
    Route::delete('/{id}', [BookController::class, 'destroy'])->whereNumber('id')->middleware('book.access')->name('destroy');
});

Route::prefix('authors')->name('authors.')->group(function () {
    Route::get('/', [AuthorController::class, 'index'])->name('index');
    Route::get('/{id}', [AuthorController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/', [AuthorController::class, 'store'])->middleware('book.access')->name('store');
    Route::put('/{id}', [AuthorController::class, 'update'])->whereNumber('id')->middleware('book.access')->name('update');
    Route::delete('/{id}', [AuthorController::class, 'destroy'])->whereNumber('id')->middleware('book.access')->name('destroy');
});

Route::prefix('categories')->name('categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])->name('index');
    Route::get('/{id}', [CategoryController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/', [CategoryController::class, 'store'])->middleware('book.access')->name('store');
    Route::put('/{id}', [CategoryController::class, 'update'])->whereNumber('id')->middleware('book.access')->name('update');
    Route::delete('/{id}', [CategoryController::class, 'destroy'])->whereNumber('id')->middleware('book.access')->name('destroy');
});

Route::prefix('publishers')->name('publishers.')->group(function () {
    Route::get('/', [PublisherController::class, 'index'])->name('index');
    Route::get('/{id}', [PublisherController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/', [PublisherController::class, 'store'])->middleware('book.access')->name('store');
    Route::put('/{id}', [PublisherController::class, 'update'])->whereNumber('id')->middleware('book.access')->name('update');
    Route::delete('/{id}', [PublisherController::class, 'destroy'])->whereNumber('id')->middleware('book.access')->name('destroy');
});

Route::prefix('loans')->name('loans.')->middleware('book.access')->group(function () {
    Route::get('/', [LoanController::class, 'index'])->name('index');
    Route::get('/{id}', [LoanController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/', [LoanController::class, 'store'])->name('store');
    Route::post('/{id}/return', [LoanController::class, 'returnBook'])->whereNumber('id')->name('return');
});

Route::prefix('users')->name('users.')->middleware('book.access')->group(function () {
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::get('/{id}', [UserController::class, 'show'])->whereNumber('id')->name('show');
    Route::get('/{id}/loans', [UserController::class, 'loans'])->whereNumber('id')->name('loans');
});
