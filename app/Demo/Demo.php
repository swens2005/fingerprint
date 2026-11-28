<?php

namespace App\Demo;

/**
 * The public demo: the same code as a separate copy, with made-up data
 * and nothing else. See docs/decisions/0006-public-demo.md.
 */
final class Demo
{
    public const string VISITOR_NAME = 'Demo visitor';

    public const string VISITOR_EMAIL = 'visitor@demo.invalid';

    public const string OFF = 'Off in the demo.';

    public static function on(): bool
    {
        return (bool) config('fingerprint.demo');
    }

    /**
     * Whether destructive database commands (migrate:fresh, db:wipe) are
     * blocked: always in production, except in the demo, whose nightly
     * reset rebuilds its own database.
     */
    public static function blocksDestructiveCommands(bool $production): bool
    {
        return $production && ! self::on();
    }
}
