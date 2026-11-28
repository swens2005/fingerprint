<?php

use App\Http\Controllers\DeployController;
use Illuminate\Support\Facades\Route;

// Loaded outside the "web" group: no session, cookies or CSRF. The bearer
// token is the only credential, and the address only exists in the demo.
// See docs/decisions/0007-publishing-the-demo.md.
Route::post('_deploy/reset', DeployController::class)
    ->middleware('throttle:deploy')
    ->name('deploy.reset');
