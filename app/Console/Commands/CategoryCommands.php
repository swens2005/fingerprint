<?php

namespace App\Console\Commands;

use App\Categorize\Categorizer;
use App\Categorize\RulesFile;
use App\Categorize\StarterSet;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Everything about categories and rules that is done from the command
 * line. Prints counts only, never a transaction or a rule's text.
 */
#[Signature('fingerprint:rules
    {action : starter, import, export or apply}
    {path? : The JSON file to read (import) or write (export)}
    {--replace : With import: remove the rules that are here first}')]
#[Description('Install the starter categories, load or save a rules file, or apply the rules again')]
class CategoryCommands extends Command
{
    public function handle(StarterSet $starter, RulesFile $file, Categorizer $categorizer): int
    {
        return match ($this->argument('action')) {
            'starter' => $this->starter($starter, $categorizer),
            'import' => $this->import($file, $categorizer),
            'export' => $this->export($file),
            'apply' => $this->apply($categorizer),
            default => $this->fail('Choose starter, import, export or apply.'),
        };
    }

    private function starter(StarterSet $starter, Categorizer $categorizer): int
    {
        if (! $starter->installIfEmpty()) {
            $this->info('There are categories already; nothing was installed.');

            return self::SUCCESS;
        }

        $this->info('Starter categories and rules installed.');

        return $this->apply($categorizer);
    }

    private function import(RulesFile $file, Categorizer $categorizer): int
    {
        $path = (string) $this->argument('path');

        if ($path === '' || ! is_file($path) || ! is_readable($path)) {
            $this->error('Give the path of a JSON file that exists.');

            return self::FAILURE;
        }

        try {
            $counts = $file->import((string) file_get_contents($path), (bool) $this->option('replace'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Loaded {$counts['categories']} categories and {$counts['rules']} rules.");

        return $this->apply($categorizer);
    }

    private function export(RulesFile $file): int
    {
        $path = (string) $this->argument('path');

        if ($path === '') {
            $this->error('Give the path of the file to write.');

            return self::FAILURE;
        }

        $data = $file->export();

        if (file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL) === false) {
            $this->error('That file could not be written.');

            return self::FAILURE;
        }

        $this->info('Saved '.count($data['categories']).' categories and '.count($data['rules']).' rules.');

        return self::SUCCESS;
    }

    private function apply(Categorizer $categorizer): int
    {
        $changed = $categorizer->apply();

        $this->info("Rules applied: {$changed} ".($changed === 1 ? 'transaction' : 'transactions').' changed.');

        return self::SUCCESS;
    }
}
