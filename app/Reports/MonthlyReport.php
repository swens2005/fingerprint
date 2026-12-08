<?php

namespace App\Reports;

use App\Categorize\Group;
use App\Models\Category;
use App\Models\Transaction;
use App\Support\Money\Money;
use Illuminate\Support\Facades\DB;

/**
 * Money per category per month, in cents. Amounts keep the bank's sign:
 * spending is negative. A refund is booked in the category of the
 * purchase, so every category is net.
 *
 * Transfers between own accounts are shown but never counted as income or
 * spending. Money without a category is counted by its direction: in as
 * income, out as spending. One-off categories can be left out; the report then says how
 * much that was.
 *
 * @phpstan-type Row array{id: int|null, name: string, oneOff: bool, cells: list<int>, total: int, average: int}
 * @phpstan-type Section array{group: string, label: string, rows: list<Row>, totals: Row}
 * @phpstan-type Report array{months: list<string>, sections: list<Section>, unsorted: Row|null, unsortedIn: Row|null, unsortedOut: Row|null, income: Row, spending: Row, net: Row, leftOut: int}
 */
class MonthlyReport
{
    /**
     * @return Report
     */
    public function build(Period $period, bool $withOneOff = true): array
    {
        $months = $period->months();
        $index = array_flip($months);
        $empty = array_fill(0, count($months), 0);

        // Summed in PHP: month functions differ between SQLite and MariaDB.
        $sums = [];

        // Unsorted money is also summed by direction, under keys no
        // category has: what came in and what went out.
        $in = -1;
        $out = -2;

        $query = DB::table('transactions')->select(['category_id', 'booked_on', 'amount_cents']);
        Transaction::bookedBetween($query, $period->startDate(), $period->endDate());
        $lines = $query->cursor();

        foreach ($lines as $line) {
            $key = $line->category_id === null ? 0 : (int) $line->category_id;
            $month = $index[substr((string) $line->booked_on, 0, 7)] ?? null;

            if ($month !== null) {
                $sums[$key] ??= $empty;
                $sums[$key][$month] += (int) $line->amount_cents;

                if ($key === 0) {
                    $direction = (int) $line->amount_cents > 0 ? $in : $out;
                    $sums[$direction] ??= $empty;
                    $sums[$direction][$month] += (int) $line->amount_cents;
                }
            }
        }

        $sections = [];
        $income = $empty;
        $spending = $empty;
        $leftOut = 0;

        $categories = Category::query()->ordered()->get()->groupBy(fn (Category $category): string => $category->group->value);

        foreach (Group::cases() as $group) {
            $rows = [];
            $groupTotal = $empty;

            foreach ($categories->get($group->value, []) as $category) {
                // A category with nothing in the period is left out: a row
                // of zeros says nothing.
                if (! isset($sums[$category->id])) {
                    continue;
                }

                $cells = $sums[$category->id];

                if ($category->is_one_off && ! $withOneOff) {
                    $leftOut += array_sum($cells);

                    continue;
                }

                $rows[] = $this->row($category->id, $category->name, $category->is_one_off, $cells);
                $groupTotal = self::add($groupTotal, $cells);
            }

            if ($rows === []) {
                continue;
            }

            $sections[] = [
                'group' => $group->value,
                'label' => $group->label(),
                'rows' => $rows,
                'totals' => $this->row(null, 'Total '.mb_strtolower($group->label()), false, $groupTotal),
            ];

            if ($group === Group::Income) {
                $income = self::add($income, $groupTotal);
            } elseif ($group->isSpending()) {
                $spending = self::add($spending, $groupTotal);
            }
        }

        // Unsorted money is real money, counted until it is placed: what
        // went out as spending, what came in as income. The row shows the
        // two together, as every category row does.
        $unsorted = isset($sums[0]) ? $this->row(null, 'Unsorted', false, $sums[0]) : null;
        $income = self::add($income, $sums[$in] ?? $empty);
        $spending = self::add($spending, $sums[$out] ?? $empty);

        return [
            'months' => $months,
            'sections' => $sections,
            'unsorted' => $unsorted,
            'unsortedIn' => isset($sums[$in]) ? $this->row(null, 'Unsorted', false, $sums[$in]) : null,
            'unsortedOut' => isset($sums[$out]) ? $this->row(null, 'Unsorted', false, $sums[$out]) : null,
            'income' => $this->row(null, 'Income', false, $income),
            'spending' => $this->row(null, 'Spending', false, $spending),
            'net' => $this->row(null, 'Left over', false, self::add($income, $spending)),
            'leftOut' => $leftOut,
        ];
    }

    /**
     * The monthly average per category id over the period (0 = unsorted).
     *
     * @return array<int, int>
     */
    public function averages(Period $period): array
    {
        $report = $this->build($period, withOneOff: true);
        $averages = [];

        foreach ($report['sections'] as $section) {
            foreach ($section['rows'] as $row) {
                if ($row['id'] !== null) {
                    $averages[$row['id']] = $row['average'];
                }
            }
        }

        return $averages;
    }

    /**
     * @param  list<int>  $cells
     * @return Row
     */
    private function row(?int $id, string $name, bool $oneOff, array $cells): array
    {
        $total = array_sum($cells);

        return [
            'id' => $id,
            'name' => $name,
            'oneOff' => $oneOff,
            'cells' => $cells,
            'total' => $total,
            'average' => Money::divide($total, max(count($cells), 1)),
        ];
    }

    /**
     * @param  list<int>  $a
     * @param  list<int>  $b
     * @return list<int>
     */
    private static function add(array $a, array $b): array
    {
        return array_map(fn (int $x, int $y): int => $x + $y, $a, $b);
    }
}
