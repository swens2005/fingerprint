<?php

namespace App\Import;

/**
 * What a bank's description line says, pulled apart: the kind of payment,
 * who it went to or came from, and the note that came with it.
 */
final readonly class ParsedDescription
{
    public function __construct(
        public string $kind,
        public string $counterparty,
        public string $memo,
    ) {}
}
