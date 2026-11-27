<?php

namespace App\Reports;

use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\Category;

/**
 * Each budget level next to what was really spent: the monthly average
 * per category over a period.
 *
 * Budget amounts are positive ("400 a month for groceries"). Spending is
 * negative in the books, so it is turned around here: "spent" is positive,
 * and a category that got more refunds than purchases has spent less than
 * nothing.
 *
 * @phpstan-type Level array{budgetId: int, amount: int|null, difference: int|null}
 * @phpstan-type Line array{categoryId: int, name: string, group: string, groupKey: string, oneOff: bool, spent: int, levels: list<Level>}
 * @phpstan-type Comparison array{budgets: list<array{id: int, name: string, total: int, spentOnBudgeted: int, difference: int}>, lines: list<Line>, spent: int, income: int}
 */
class BudgetComparison
{
    public function __construct(private readonly MonthlyReport $report) {}

    /**
     * @return Comparison
     */
    public function build(Period $period): array
    {
        $budgets = Budget::levels();
        $averages = $this->report->averages($period);

        /** @var array<int, array<int, int>> $amounts budget id => category id => cents */
        $amounts = [];

        foreach (BudgetLine::query()->whereIn('budget_id', $budgets->modelKeys())->get() as $line) {
            $amounts[$line->budget_id][$line->category_id] = $line->amount_cents;
        }

        $lines = [];
        $spentTotal = 0;
        $income = 0;
        // Per budget id: what it allows, and what was spent in the
        // categories it sets an amount for.
        $allowed = [];
        $spentOnBudgeted = [];

        foreach (Category::query()->ordered()->get() as $category) {
            $average = $averages[$category->id] ?? 0;

            if (! $category->group->isSpending()) {
                $income += $category->group->value === 'income' ? $average : 0;

                continue;
            }

            $spent = -$average;
            $spentTotal += $spent;
            $levels = [];

            foreach ($budgets as $budget) {
                $amount = $amounts[$budget->id][$category->id] ?? null;

                $levels[] = [
                    'budgetId' => $budget->id,
                    'amount' => $amount,
                    // Positive: over the budget by this much.
                    'difference' => $amount === null ? null : $spent - $amount,
                ];

                if ($amount !== null) {
                    $allowed[$budget->id] = ($allowed[$budget->id] ?? 0) + $amount;
                    $spentOnBudgeted[$budget->id] = ($spentOnBudgeted[$budget->id] ?? 0) + $spent;
                }
            }

            $lines[] = [
                'categoryId' => $category->id,
                'name' => $category->name,
                'group' => $category->group->label(),
                'groupKey' => $category->group->value,
                'oneOff' => $category->is_one_off,
                'spent' => $spent,
                'levels' => $levels,
            ];
        }

        $summaries = [];

        foreach ($budgets as $budget) {
            $summaries[] = [
                'id' => $budget->id,
                'name' => $budget->name,
                'total' => $allowed[$budget->id] ?? 0,
                'spentOnBudgeted' => $spentOnBudgeted[$budget->id] ?? 0,
                'difference' => ($spentOnBudgeted[$budget->id] ?? 0) - ($allowed[$budget->id] ?? 0),
            ];
        }

        return ['budgets' => $summaries, 'lines' => $lines, 'spent' => $spentTotal, 'income' => $income];
    }
}
