<?php

namespace App\Reports;

use App\Categorize\Group;

/**
 * Two periods next to each other: the monthly average per category in
 * each, and the difference.
 *
 * Spending is negative in the books and turned around here, as in the
 * budgets: "spent" is positive, so "more" means more money went out. For
 * income "more" means more came in. Transfers between own accounts are in
 * neither list.
 *
 * @phpstan-type Line array{id: int|null, name: string, group: string, oneOff: bool, first: int, second: int, difference: int, status: 'new'|'gone'|'both'}
 * @phpstan-type Totals array{first: int, second: int, difference: int}
 * @phpstan-type Comparison array{spending: list<Line>, income: list<Line>, spendingTotals: Totals, incomeTotals: Totals}
 */
class PeriodComparison
{
    /** The key of money that went out and has no category yet. */
    private const int UNSORTED = 0;

    /** The key of money that came in and has no category yet. */
    private const int UNSORTED_IN = -1;

    public function __construct(private readonly MonthlyReport $report) {}

    /**
     * @return Comparison
     */
    public function build(Period $first, Period $second, bool $withOneOff = true): array
    {
        $before = $this->report->build($first, $withOneOff);
        $after = $this->report->build($second, $withOneOff);

        $then = self::averages($before);
        $now = self::averages($after);

        $spending = [];
        $income = [];

        foreach ($then + $now as $key => $category) {
            if ($category['group'] === Group::Transfers->value) {
                continue;
            }

            $isIncome = $category['group'] === Group::Income->value;
            $sign = $isIncome ? 1 : -1;
            $was = $sign * ($then[$key]['average'] ?? 0);
            $is = $sign * ($now[$key]['average'] ?? 0);

            $line = [
                'id' => $key > 0 ? $key : null,
                // The name it has now, also for a category that is gone.
                'name' => $category['name'],
                'group' => $category['label'],
                'oneOff' => $category['oneOff'],
                'first' => $was,
                'second' => $is,
                'difference' => $is - $was,
                'status' => match (true) {
                    ! isset($then[$key]) => 'new',
                    ! isset($now[$key]) => 'gone',
                    default => 'both',
                },
            ];

            if ($isIncome) {
                $income[] = $line;
            } else {
                $spending[] = $line;
            }
        }

        return [
            'spending' => self::largestFirst($spending),
            'income' => self::largestFirst($income),
            'spendingTotals' => self::totals(-$before['spending']['average'], -$after['spending']['average']),
            'incomeTotals' => self::totals($before['income']['average'], $after['income']['average']),
        ];
    }

    /**
     * The monthly average of every category that has transactions in the
     * period, by category id.
     *
     * @param  array{sections: list<array{group: string, label: string, rows: list<array{id: int|null, name: string, oneOff: bool, average: int}>}>, unsortedIn: array{average: int}|null, unsortedOut: array{average: int}|null}  $report
     * @return array<int, array{name: string, group: string, label: string, oneOff: bool, average: int}>
     */
    private static function averages(array $report): array
    {
        $averages = [];

        foreach ($report['sections'] as $section) {
            foreach ($section['rows'] as $row) {
                if ($row['id'] !== null) {
                    $averages[$row['id']] = [
                        'name' => $row['name'],
                        'group' => $section['group'],
                        'label' => $section['label'],
                        'oneOff' => $row['oneOff'],
                        'average' => $row['average'],
                    ];
                }
            }
        }

        // Money without a category: what went out is in the spending
        // list, what came in is in the income list.
        if ($report['unsortedOut'] !== null) {
            $averages[self::UNSORTED] = [
                'name' => 'Unsorted',
                'group' => '',
                'label' => 'Not in a category yet',
                'oneOff' => false,
                'average' => $report['unsortedOut']['average'],
            ];
        }

        if ($report['unsortedIn'] !== null) {
            $averages[self::UNSORTED_IN] = [
                'name' => 'Unsorted',
                'group' => Group::Income->value,
                'label' => 'Not in a category yet',
                'oneOff' => false,
                'average' => $report['unsortedIn']['average'],
            ];
        }

        return $averages;
    }

    /**
     * @param  list<Line>  $lines
     * @return list<Line>
     */
    private static function largestFirst(array $lines): array
    {
        usort($lines, fn (array $a, array $b): int => [abs($b['difference']), $a['name']] <=> [abs($a['difference']), $b['name']]);

        return $lines;
    }

    /**
     * @return Totals
     */
    private static function totals(int $first, int $second): array
    {
        return ['first' => $first, 'second' => $second, 'difference' => $second - $first];
    }
}
