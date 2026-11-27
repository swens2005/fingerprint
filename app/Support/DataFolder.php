<?php

namespace App\Support;

/**
 * Where the real app keeps uploads, logs and cache: a folder outside the
 * repo, given by scripts\run-local.ps1
 * (docs/decisions/0001-real-data-stays-local.md).
 */
class DataFolder
{
    /**
     * The storage folder from LARAVEL_STORAGE_PATH, or null to use the
     * app's own. Laravel looks for this variable in $_ENV and $_SERVER,
     * but PHP's built-in web server puts environment variables in neither,
     * so it is read with getenv().
     */
    public static function storagePath(): ?string
    {
        $path = getenv('LARAVEL_STORAGE_PATH');

        return is_string($path) && trim($path) !== '' ? trim($path) : null;
    }
}
