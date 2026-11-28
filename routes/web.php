<?php

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\RecurringController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RuleController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\OffInDemo;
use Illuminate\Support\Facades\Route;

// "Open the lab" in the public demo (404 anywhere else).
Route::post('demo/enter', [DemoController::class, 'enter'])
    ->middleware(['guest', 'throttle:20,1'])
    ->name('demo.enter');

// Everything is behind the login; only the login screens themselves (Fortify)
// and /up are public.
Route::middleware('auth')->group(function () {
    Route::get('/', OverviewController::class)->name('overview');

    Route::get('imports', [ImportController::class, 'index'])->name('imports.index');
    // No visitor's file ever reaches the demo's server.
    Route::post('imports', [ImportController::class, 'store'])->middleware(OffInDemo::class)->name('imports.store');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

    Route::get('compare', [CompareController::class, 'index'])->name('compare.index');

    Route::get('budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::put('budgets', [BudgetController::class, 'update'])->name('budgets.update');

    Route::get('recurring', [RecurringController::class, 'index'])->name('recurring.index');
    Route::patch('recurring/{recurring}', [RecurringController::class, 'update'])->name('recurring.update');

    Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::patch('transactions/{transaction}/category', [TransactionController::class, 'categorize'])->name('transactions.categorize');

    Route::resource('categories', CategoryController::class)->except(['create', 'show']);

    Route::resource('rules', RuleController::class)->except(['create', 'show']);
    Route::patch('rules/{rule}/move', [RuleController::class, 'move'])->name('rules.move');
});

require __DIR__.'/settings.php';
