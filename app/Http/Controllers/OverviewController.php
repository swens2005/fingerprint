<?php

namespace App\Http\Controllers;

use App\Categorize\Group;
use App\Models\Category;
use App\Models\Import;
use App\Models\RecurringPayment;
use App\Models\Rule;
use App\Models\Transaction;
use App\Reports\BudgetComparison;
use App\Reports\Meter;
use App\Reports\Period;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    /** How many tubes and payments the overview shows at most. */
    private const TUBES = 3;

    private const DUE = 4;

    public function __invoke(BudgetComparison $comparison): Response
    {
        $oldest = Transaction::query()->min('booked_on');
        $newest = Transaction::query()->max('booked_on');
        // "Today" is the last imported day: the app knows nothing later.
        $asOf = is_string($newest) ? CarbonImmutable::parse(substr($newest, 0, 10), 'UTC') : null;
        $lastImport = Import::query()->latest('id')->first();

        return Inertia::render('overview', [
            'transactions' => Transaction::query()->count(),
            'unsorted' => Transaction::query()->whereNull('category_id')->count(),
            'categories' => Category::query()->count(),
            'rules' => Rule::query()->count(),
            'covers' => is_string($oldest) && $asOf !== null
                ? CarbonImmutable::parse($oldest, 'UTC')->format('j M Y').' to '.$asOf->format('j M Y')
                : null,
            'lastImport' => $lastImport === null ? null : [
                'date' => $lastImport->created_at?->format('j M Y'),
                'new' => $lastImport->new_count,
            ],
            'month' => $asOf === null ? null : Period::monthLabel($asOf->format('Y-m')),
            'tubes' => $asOf === null ? [] : $this->tubes($comparison, $asOf),
            'due' => $asOf === null ? [] : $this->due($asOf),
        ]);
    }

    /**
     * The newest month against the budgets: the budgeted categories where
     * the most was spent.
     *
     * @return list<array{categoryId: int, name: string, spent: string, tube: array<string, mixed>}>
     */
    private function tubes(BudgetComparison $comparison, CarbonImmutable $asOf): array
    {
        $month = $asOf->format('Y-m');
        $data = $comparison->build(Period::from($month, $month));
        $tubes = [];

        foreach ($data['lines'] as $line) {
            $tube = Meter::for($line['spent'], array_map(fn (array $level, array $budget): array => [
                'name' => $budget['name'],
                'amount' => $level['amount'],
            ], $line['levels'], $data['budgets']));

            if ($tube !== null) {
                $tubes[] = ['cents' => $line['spent'], 'categoryId' => $line['categoryId'], 'name' => $line['name'], 'tube' => $tube];
            }
        }

        usort($tubes, fn (array $a, array $b): int => $b['cents'] <=> $a['cents']);

        return array_map(fn (array $row): array => [
            'categoryId' => $row['categoryId'],
            'name' => $row['name'],
            'spent' => Money::format($row['cents']),
            'tube' => $row['tube'],
        ], array_slice($tubes, 0, self::TUBES));
    }

    /**
     * The repeating payments that are expected next. Hidden and stopped
     * ones are left out, and so are transfers between own accounts.
     *
     * @return list<array{id: int, name: string, interval: string, amount: string, next: string, nextIso: string}>
     */
    private function due(CarbonImmutable $asOf): array
    {
        $due = [];

        $payments = RecurringPayment::query()
            ->with('lastTransaction.category')
            ->where('is_hidden', false)
            ->whereDate('expected_next', '>=', $asOf->toDateString())
            ->orderBy('expected_next')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        foreach ($payments as $payment) {
            if ($payment->stoppedOrLate($asOf) || $payment->lastTransaction?->category?->group === Group::Transfers) {
                continue;
            }

            $due[] = [
                'id' => $payment->id,
                'name' => $payment->name,
                'interval' => $payment->interval_kind->label(),
                'amount' => Money::format($payment->amount_cents),
                'next' => $payment->expected_next->format('j M'),
                'nextIso' => $payment->expected_next->toDateString(),
            ];

            if (count($due) === self::DUE) {
                break;
            }
        }

        return $due;
    }
}
