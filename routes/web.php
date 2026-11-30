<?php

declare(strict_types=1);

use App\Http\Controllers\BookController;
use App\Http\Controllers\LibraryController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
Route::get('/health', [LibraryController::class, 'health'])->name('health');

Route::prefix('books')->name('books.')->group(function () {
    Route::get('/', [BookController::class, 'index'])->name('index');
    Route::post('/', [BookController::class, 'store'])->middleware('book.access')->name('store');
    Route::get('/{id}', [BookController::class, 'show'])->whereNumber('id')->name('show');
});
