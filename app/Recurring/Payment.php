<?php

namespace App\Recurring;

use Carbon\CarbonImmutable;

/**
 * The few things the detector needs to know about a transaction.
 */
final readonly class Payment
{
    public function __construct(
        public int $id,
        public string $name,
        public CarbonImmutable $date,
        public int $cents,
    ) {}
}
