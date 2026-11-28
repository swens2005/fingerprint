<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | The public demo is a separate copy with made-up data. Only a copy in
    | demo mode may run as production: the real one runs on its owner's
    | computer (docs/decisions/0001-real-data-stays-local.md).
    |
    */

    'demo' => (bool) env('FINGERPRINT_DEMO', false),

    /*
    |--------------------------------------------------------------------------
    | Deploy token
    |--------------------------------------------------------------------------
    |
    | The shared secret CI sends to rebuild the demo after an upload
    | (docs/decisions/0007-publishing-the-demo.md). Empty turns that
    | address off, which is what the real app has.
    |
    */

    'deploy_token' => env('DEPLOY_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | The one account
    |--------------------------------------------------------------------------
    |
    | `php artisan fingerprint:owner` creates or updates the single account
    | from these (docs/decisions/0004-owner-account-from-settings.md). The
    | password is only ever given as a bcrypt hash.
    |
    */

    'owner' => [
        'name' => env('OWNER_NAME', ''),
        'email' => env('OWNER_EMAIL', ''),
        'password_hash' => env('OWNER_PASSWORD_HASH', ''),
    ],

];
