<?php

namespace App\Console\Commands;

use App\Demo\Demo;
use App\Demo\DemoData;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Empties the demo's database and fills it again with the made-up
 * household, so visitors' changes never last. Refuses to run unless demo
 * mode is on, so it can never touch the real app
 * (docs/decisions/0006-public-demo.md).
 */
#[Signature('fingerprint:demo-reset')]
#[Description('Reset the public demo to its made-up household (demo mode only)')]
class ResetDemo extends Command
{
    public function handle(DemoData $data): int
    {
        if (! Demo::on()) {
            $this->error('Demo mode is off: this command only runs in the public demo.');

            return self::FAILURE;
        }

        // A second lock: a hosted demo's database says "demo" in its name.
        if (app()->isProduction() && ! str_contains(strtolower((string) DB::connection()->getDatabaseName()), 'demo')) {
            $this->error('The database\'s name does not contain "demo". Nothing was changed.');

            return self::FAILURE;
        }

        $status = Artisan::call('migrate:fresh', ['--force' => true]);
        $this->line(trim(Artisan::output()));

        if ($status !== 0) {
            return self::FAILURE;
        }

        // The household's last day is yesterday, where the demo lives.
        $yesterday = CarbonImmutable::now('Europe/Amsterdam')->subDay()->toDateString();
        $result = $data->fill(CarbonImmutable::parse($yesterday, 'UTC'));

        $this->info("The demo is reset: {$result->import->new_count} made-up transactions up to {$yesterday}.");

        return self::SUCCESS;
    }
}
