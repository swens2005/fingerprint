<?php

namespace App\Recurring;

use App\Support\Money\Money;
use Carbon\CarbonImmutable;

/**
 * Finds payments that repeat: the same name, about the same amount, at a
 * steady interval.
 *
 * Payments are grouped by name and direction, then by amount, so that two
 * subscriptions at one company are two series. Within such a group only the
 * latest unbroken run counts: a payment that was monthly two years ago and
 * yearly since is yearly.
 */
final class Detector
{
    /** Days between two payments, per kind of interval. Bank days shift. */
    private const array ABOUT_A_MONTH = [25, 35];

    private const array ABOUT_TWO_MONTHS = [55, 66];

    private const array ABOUT_A_YEAR = [350, 380];

    /** A series this many intervals overdue is no longer listed. */
    private const int FORGET_AFTER = 3;

    /**
     * @param  list<Payment>  $payments
     * @return list<Series> soonest expected first
     */
    public function detect(array $payments): array
    {
        if ($payments === []) {
            return [];
        }

        $asOf = $payments[0]->date;
        /** @var array<string, list<Payment>> $groups */
        $groups = [];

        foreach ($payments as $payment) {
            $asOf = $payment->date->gt($asOf) ? $payment->date : $asOf;
            $key = self::key($payment->name);

            if ($key !== '' && $payment->cents !== 0) {
                $groups[($payment->cents < 0 ? 'out' : 'in').'|'.$key][] = $payment;
            }
        }

        $found = [];

        foreach ($groups as $group) {
            $inGroup = [];

            foreach (self::byAmount($group) as $alike) {
                $series = self::series($alike);

                if ($series !== null) {
                    $inGroup[] = $series;
                }
            }

            foreach ($inGroup as $series) {
                if (! self::replaced($series, $inGroup) && ! self::forgotten($series, $asOf)) {
                    $found[] = $series;
                }
            }
        }

        usort($found, fn (Series $a, Series $b): int => [$a->expectedNext->toDateString(), $a->key, $a->cents]
            <=> [$b->expectedNext->toDateString(), $b->key, $b->cents]);

        return $found;
    }

    /**
     * The name as it is compared: lower case, single spaces.
     */
    public static function key(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }

    /**
     * True when two amounts are about the same: within a fifth, plus one
     * euro of slack for small amounts.
     */
    public static function alike(int $cents, int $other): bool
    {
        [$small, $large] = [min(abs($cents), abs($other)), max(abs($cents), abs($other))];

        return $large * 5 <= $small * 6 + 500;
    }

    /**
     * Splits payments to one name into groups of about the same amount.
     *
     * @param  list<Payment>  $payments
     * @return list<list<Payment>>
     */
    private static function byAmount(array $payments): array
    {
        usort($payments, fn (Payment $a, Payment $b): int => abs($a->cents) <=> abs($b->cents));

        $groups = [];
        $current = [];

        foreach ($payments as $payment) {
            if ($current !== [] && ! self::alike($current[0]->cents, $payment->cents)) {
                $groups[] = $current;
                $current = [];
            }

            $current[] = $payment;
        }

        if ($current !== []) {
            $groups[] = $current;
        }

        return $groups;
    }

    /**
     * The latest unbroken run in these payments, if it is long enough.
     *
     * @param  list<Payment>  $payments
     */
    private static function series(array $payments): ?Series
    {
        usort($payments, fn (Payment $a, Payment $b): int => [$a->date->toDateString(), $a->id] <=> [$b->date->toDateString(), $b->id]);

        $count = count($payments);

        if ($count < 2) {
            return null;
        }

        $range = self::range(self::days($payments[$count - 2], $payments[$count - 1]));

        if ($range === null) {
            return null;
        }

        $gaps = 0;
        $days = 0;
        $cents = [$payments[$count - 1]->cents];

        for ($i = $count - 1; $i > 0; $i--) {
            $gap = self::days($payments[$i - 1], $payments[$i]);

            if ($gap < $range[0] || $gap > $range[1]) {
                break;
            }

            $gaps++;
            $days += $gap;
            $cents[] = $payments[$i - 1]->cents;
        }

        $interval = match ($range) {
            // Monthly gaps average over 30 days, four-weekly ones are 28.
            self::ABOUT_A_MONTH => $days < 29 * $gaps ? Interval::FourWeeks : Interval::Monthly,
            self::ABOUT_TWO_MONTHS => Interval::TwoMonths,
            default => Interval::Yearly,
        };

        if ($gaps + 1 < $interval->minimum()) {
            return null;
        }

        $run = array_slice($payments, -($gaps + 1));
        $last = $run[count($run) - 1];

        return new Series(
            name: trim($last->name),
            key: self::key($last->name),
            cents: self::median($cents),
            interval: $interval,
            occurrences: count($run),
            first: $run[0]->date,
            last: $last->date,
            expectedNext: $interval->next($last->date),
            lastId: $last->id,
        );
    }

    /**
     * @return array{int, int}|null
     */
    private static function range(int $days): ?array
    {
        foreach ([self::ABOUT_A_MONTH, self::ABOUT_TWO_MONTHS, self::ABOUT_A_YEAR] as $range) {
            if ($days >= $range[0] && $days <= $range[1]) {
                return $range;
            }
        }

        return null;
    }

    private static function days(Payment $earlier, Payment $later): int
    {
        return (int) round($earlier->date->diffInDays($later->date));
    }

    /**
     * @param  non-empty-list<int>  $cents
     */
    private static function median(array $cents): int
    {
        sort($cents);
        $middle = intdiv(count($cents), 2);

        return count($cents) % 2 === 1
            ? $cents[$middle]
            : Money::divide($cents[$middle - 1] + $cents[$middle], 2);
    }

    /**
     * A price change of more than a fifth starts a new series. The old one
     * is dropped then, not shown as stopped.
     *
     * @param  list<Series>  $sameName
     */
    private static function replaced(Series $series, array $sameName): bool
    {
        foreach ($sameName as $other) {
            if ($other->interval === $series->interval && $other->first->gt($series->last)) {
                return true;
            }
        }

        return false;
    }

    private static function forgotten(Series $series, CarbonImmutable $asOf): bool
    {
        $until = $series->last;

        for ($i = 0; $i < self::FORGET_AFTER; $i++) {
            $until = $series->interval->next($until);
        }

        return $asOf->gt($until);
    }
}
