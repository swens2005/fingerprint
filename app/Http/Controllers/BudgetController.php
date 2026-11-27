<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\Category;
use App\Reports\BudgetComparison;
use App\Reports\Meter;
use App\Reports\Period;
use App\Support\Money\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    public function index(Request $request, BudgetComparison $comparison): Response
    {
        $period = Period::from($request->query('from'), $request->query('to'));
        $data = $comparison->build($period);

        return Inertia::render('budgets/index', [
            'from' => $period->fromKey(),
            'to' => $period->toKey(),
            'periodLabel' => $period->label(),
            'budgets' => array_map(fn (array $budget): array => [
                'id' => $budget['id'],
                'name' => $budget['name'],
                'total' => Money::format($budget['total']),
                'verdict' => $budget['total'] === 0 ? null : self::verdict($budget['difference']),
                'over' => $budget['total'] !== 0 && $budget['difference'] > 0,
                'leftOfIncome' => $budget['total'] === 0 ? null : Money::format($data['income'] - $budget['total']),
            ], $data['budgets']),
            'lines' => array_map(fn (array $line): array => [
                'categoryId' => $line['categoryId'],
                'name' => $line['name'],
                'group' => $line['group'],
                'groupKey' => $line['groupKey'],
                'oneOff' => $line['oneOff'],
                'spent' => Money::format($line['spent']),
                'levels' => array_map(fn (array $level): array => [
                    'budgetId' => $level['budgetId'],
                    'input' => $level['amount'] === null ? '' : Money::toInput($level['amount']),
                    'verdict' => $level['difference'] === null ? null : self::verdict($level['difference']),
                    'over' => $level['difference'] !== null && $level['difference'] > 0,
                ], $line['levels']),
                'tube' => Meter::for($line['spent'], array_map(fn (array $level, array $budget): array => [
                    'name' => $budget['name'],
                    'amount' => $level['amount'],
                ], $line['levels'], $data['budgets'])),
            ], $data['lines']),
            'spent' => Money::format($data['spent']),
            'income' => Money::format($data['income']),
        ]);
    }

    /**
     * Saves every amount on the page at once. An empty field means the
     * level sets no amount for that category.
     */
    public function update(Request $request): RedirectResponse
    {
        $budgets = Budget::levels()->keyBy('id');
        $categories = Category::query()->pluck('id')->flip();
        $input = $request->input('amounts', []);

        $errors = [];
        $save = [];

        foreach (is_array($input) ? $input : [] as $budgetId => $perCategory) {
            foreach (is_array($perCategory) ? $perCategory : [] as $categoryId => $text) {
                if (! $budgets->has((int) $budgetId) || ! $categories->has((int) $categoryId)) {
                    continue;
                }

                $text = is_string($text) ? trim($text) : '';
                $cents = $text === '' ? null : Money::parse($text);

                if ($text !== '' && ($cents === null || $cents > Money::MAX_CENTS)) {
                    $errors["amounts.{$budgetId}.{$categoryId}"] = 'Enter an amount like 400 or 1.250,50.';

                    continue;
                }

                $save[] = [(int) $budgetId, (int) $categoryId, $cents];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($save): void {
            foreach ($save as [$budgetId, $categoryId, $cents]) {
                $line = ['budget_id' => $budgetId, 'category_id' => $categoryId];

                $cents === null
                    ? BudgetLine::query()->where($line)->delete()
                    : BudgetLine::query()->updateOrCreate($line, ['amount_cents' => $cents]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Budgets saved.']);

        return back();
    }

    /**
     * Always in words, never by color alone.
     */
    private static function verdict(int $difference): string
    {
        return match (true) {
            $difference > 0 => 'Over by '.Money::format($difference),
            $difference < 0 => 'Under by '.Money::format(-$difference),
            default => 'On budget',
        };
    }
}
