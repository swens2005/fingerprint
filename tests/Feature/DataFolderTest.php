<?php

use App\Support\DataFolder;
use Inertia\DevTools\DevTools;

test('Inertia devtools never record page data, not even locally', function () {
    app()->detectEnvironment(fn () => 'local');

    expect(DevTools::enabled())->toBeFalse();
});

test('the storage folder comes from the environment alone', function () {
    // What PHP's built-in web server gives the app: getenv() only.
    putenv('LARAVEL_STORAGE_PATH=C:\\somewhere\\else');
    unset($_ENV['LARAVEL_STORAGE_PATH'], $_SERVER['LARAVEL_STORAGE_PATH']);

    try {
        expect(DataFolder::storagePath())->toBe('C:\\somewhere\\else');
    } finally {
        putenv('LARAVEL_STORAGE_PATH');
    }
});

test('without the variable, storage stays in the app folder', function () {
    expect(DataFolder::storagePath())->toBeNull()
        ->and(storage_path())->toBe(base_path('storage'));
});
