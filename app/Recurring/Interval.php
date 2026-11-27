<?php

namespace App\Recurring;

use App\Support\Money\Money;
use Carbon\CarbonImmutable;

/**
 * How often a payment comes back.
 */
enum Interval: string
{
    case FourWeeks = 'four_weeks';
    case Monthly = 'monthly';
    case TwoMonths = 'two_months';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::FourWeeks => 'Every four weeks',
            self::Monthly => 'Every month',
            self::TwoMonths => 'Every two months',
            self::Yearly => 'Every year',
        };
    }

    /**
     * The day the next payment is expected after one on $date.
     */
    public function next(CarbonImmutable $date): CarbonImmutable
    {
        return match ($this) {
            self::FourWeeks => $date->addDays(28),
            self::Monthly => $date->addMonthNoOverflow(),
            self::TwoMonths => $date->addMonthsNoOverflow(2),
            self::Yearly => $date->addYearNoOverflow(),
        };
    }

    /**
     * What an amount paid at this interval comes to a month. Every four
     * weeks is 13 times a year, not 12.
     */
    public function aMonth(int $cents): int
    {
        return match ($this) {
            self::FourWeeks => Money::divide($cents * 13, 12),
            self::Monthly => $cents,
            self::TwoMonths => Money::divide($cents, 2),
            self::Yearly => Money::divide($cents, 12),
        };
    }

    /**
     * How many payments in a row it takes to call it recurring. A year is
     * long: two payments a year apart are enough.
     */
    public function minimum(): int
    {
        return $this === self::Yearly ? 2 : 3;
    }
}
