<?php

use App\Http\Controllers\ImportController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// Everything is behind the login; only the login screens themselves (Fortify)
// and /up are public.
Route::middleware('auth')->group(function () {
    Route::inertia('/', 'overview')->name('overview');

    Route::get('imports', [ImportController::class, 'index'])->name('imports.index');
    Route::post('imports', [ImportController::class, 'store'])->name('imports.store');

    Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
});

require __DIR__.'/settings.php';
