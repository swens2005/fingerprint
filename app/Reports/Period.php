<?php

namespace App\Reports;

use App\Models\Transaction;
use Carbon\CarbonImmutable;

/**
 * A run of whole months, first to last, both included.
 */
final readonly class Period
{
    public const int MAX_MONTHS = 36;

    public const int DEFAULT_MONTHS = 6;

    private function __construct(
        public CarbonImmutable $first,
        public CarbonImmutable $last,
    ) {}

    /**
     * From two "2026-01" texts. Anything missing or wrong falls back to
     * the last six months that have transactions. A range the wrong way
     * round is turned, and a very long one is cut at 36 months. Another
     * fallback can be given.
     */
    public static function from(?string $from, ?string $to, ?self $fallback = null): self
    {
        $default = $fallback ?? self::default();
        $first = self::month($from) ?? $default->first;
        $last = self::month($to) ?? $default->last;

        if ($first->greaterThan($last)) {
            [$first, $last] = [$last, $first];
        }

        if ($first->diffInMonths($last) >= self::MAX_MONTHS) {
            $first = $last->subMonths(self::MAX_MONTHS - 1);
        }

        return new self($first, $last);
    }

    public static function default(): self
    {
        $newest = Transaction::query()->max('booked_on');
        $oldest = Transaction::query()->min('booked_on');

        $last = (is_string($newest) ? CarbonImmutable::parse($newest, 'UTC') : CarbonImmutable::now('UTC'))->startOfMonth();
        $first = $last->subMonths(self::DEFAULT_MONTHS - 1);

        if (is_string($oldest) && CarbonImmutable::parse($oldest, 'UTC')->startOfMonth()->greaterThan($first)) {
            $first = CarbonImmutable::parse($oldest, 'UTC')->startOfMonth();
        }

        return new self($first, $last);
    }

    /**
     * The last $count months of this period, or all of it when it is
     * shorter.
     */
    public function tail(int $count): self
    {
        $first = $this->last->subMonths(max($count, 1) - 1);

        return new self($first->lessThan($this->first) ? $this->first : $first, $this->last);
    }

    /**
     * As many months, right before this period.
     */
    public function before(): self
    {
        return new self($this->first->subMonths($this->count()), $this->first->subMonths(1));
    }

    /**
     * @return list<string> "2026-01", "2026-02", ...
     */
    public function months(): array
    {
        $months = [];

        for ($month = $this->first; $month->lessThanOrEqualTo($this->last); $month = $month->addMonth()) {
            $months[] = $month->format('Y-m');
        }

        return $months;
    }

    public function count(): int
    {
        return count($this->months());
    }

    public function startDate(): string
    {
        return $this->first->toDateString();
    }

    public function endDate(): string
    {
        return $this->last->endOfMonth()->toDateString();
    }

    public function fromKey(): string
    {
        return $this->first->format('Y-m');
    }

    public function toKey(): string
    {
        return $this->last->format('Y-m');
    }

    public function label(): string
    {
        return $this->first->equalTo($this->last)
            ? $this->first->format('F Y')
            : $this->first->format('M Y').' to '.$this->last->format('M Y');
    }

    public static function monthLabel(string $key): string
    {
        return CarbonImmutable::createFromFormat('!Y-m', $key, 'UTC')?->format('M Y') ?? $key;
    }

    private static function month(?string $text): ?CarbonImmutable
    {
        if ($text === null || preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $text, $part) !== 1 || (int) $part[1] < 1990 || (int) $part[1] > 2100) {
            return null;
        }

        return CarbonImmutable::create((int) $part[1], (int) $part[2], 1, 0, 0, 0, 'UTC');
    }
}
