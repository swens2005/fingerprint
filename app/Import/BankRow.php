<?php

namespace App\Import;

use Carbon\CarbonImmutable;

/**
 * One booked line as the bank's export gives it, with money already in
 * cents (ADR 0002).
 */
final readonly class BankRow
{
    public function __construct(
        public string $accountNumber,
        public string $currency,
        public CarbonImmutable $bookedOn,
        public CarbonImmutable $valueDate,
        public int $startBalanceCents,
        public int $endBalanceCents,
        public int $amountCents,
        public string $description,
    ) {}
}
