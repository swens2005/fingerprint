<?php

use App\Http\Controllers\Settings\SecurityController;
use App\Http\Middleware\OffInDemo;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

// Only two-factor settings: name, email and password come from the
// environment (docs/decisions/0004-owner-account-from-settings.md).
// The demo's account is shared by every visitor, so its settings are off.
Route::middleware(['auth', OffInDemo::class])->group(function () {
    Route::redirect('settings', '/settings/security');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');
});
