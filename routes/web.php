<?php

use Illuminate\Support\Facades\Route;

// Everything is behind the login; only the login screens themselves (Fortify)
// and /up are public.
Route::middleware('auth')->group(function () {
    Route::inertia('/', 'overview')->name('overview');
});

require __DIR__.'/settings.php';
