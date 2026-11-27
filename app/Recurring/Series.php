<?php

namespace App\Recurring;

use Carbon\CarbonImmutable;

/**
 * A payment that comes back: who, how much, how often, and when next.
 */
final readonly class Series
{
    public function __construct(
        public string $name,
        public string $key,
        public int $cents,
        public Interval $interval,
        public int $occurrences,
        public CarbonImmutable $first,
        public CarbonImmutable $last,
        public CarbonImmutable $expectedNext,
        public int $lastId,
    ) {}
}
