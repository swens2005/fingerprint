<?php

namespace App\Console\Commands;

use App\Import\Importer;
use App\Import\UnreadableExport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The same import as the upload page, for a file that is already on this
 * computer. Prints counts only, never a transaction.
 */
#[Signature('fingerprint:import {path : The bank export (.xls) to import}')]
#[Description('Import a bank export from a file on this computer')]
class ImportExport extends Command
{
    public function handle(Importer $importer): int
    {
        $path = (string) $this->argument('path');

        if (! is_file($path) || ! is_readable($path)) {
            $this->error('That file does not exist or cannot be read.');

            return self::FAILURE;
        }

        try {
            $result = $importer->import($path, basename($path));
        } catch (UnreadableExport $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($result->summary());

        return self::SUCCESS;
    }
}
