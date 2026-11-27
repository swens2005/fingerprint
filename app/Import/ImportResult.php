<?php

namespace App\Import;

use App\Models\Import;

final readonly class ImportResult
{
    public function __construct(
        public Import $import,
        /** The very same file was imported before; nothing changed. */
        public bool $alreadyImported,
    ) {}

    public function summary(): string
    {
        if ($this->alreadyImported) {
            return 'This file was already imported on '.$this->import->created_at?->format('j M Y').'. Nothing changed.';
        }

        $new = $this->import->new_count;
        $duplicates = $this->import->duplicate_count;

        return match (true) {
            $new === 0 => "Nothing new: all {$duplicates} transactions were already here.",
            $duplicates === 0 => "Imported {$new} ".($new === 1 ? 'transaction' : 'transactions').'.',
            default => "Imported {$new} new ".($new === 1 ? 'transaction' : 'transactions').". Skipped {$duplicates} that were already here.",
        };
    }
}
