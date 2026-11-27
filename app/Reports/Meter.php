<?php

namespace App\Reports;

use App\Support\Money\Money;

/**
 * A test tube for one category: the liquid is what was spent, and each
 * budget level that sets an amount is a mark on the glass.
 *
 * Positions are whole thousandths of the tube's width, worked out here in
 * integers so that the page does no math on money.
 *
 * @phpstan-type Mark array{name: string, at: int}
 * @phpstan-type Tube array{fill: int, over: bool, marks: list<Mark>, label: string, says: string}
 */
final class Meter
{
    /**
     * The tube is a little longer than its largest value, so the last mark
     * never sits on the rim.
     */
    private const HEADROOM_PERCENT = 112;

    /**
     * @param  int  $spent  cents; positive means money went out
     * @param  list<array{name: string, amount: int|null}>  $levels  in the order of the levels
     * @return Tube|null null when no level sets an amount
     */
    public static function for(int $spent, array $levels): ?array
    {
        $set = array_values(array_filter($levels, fn (array $level): bool => $level['amount'] !== null));

        if ($set === []) {
            return null;
        }

        $scale = max($spent, 1, ...array_map(fn (array $level): int => (int) $level['amount'], $set));
        $at = fn (int $cents): int => max(0, min(1000, intdiv($cents * 100_000, $scale * self::HEADROOM_PERCENT)));

        $within = null;
        $marks = [];
        $budgets = [];

        foreach ($set as $level) {
            $amount = (int) $level['amount'];
            $marks[] = ['name' => $level['name'], 'at' => $at($amount)];
            $budgets[] = $level['name'].' '.Money::format($amount);
            $within ??= $spent <= $amount ? $level['name'] : null;
        }

        return [
            'fill' => $at($spent),
            'over' => $within === null,
            'marks' => $marks,
            // Read out in place of the drawing.
            'label' => Money::format($spent).' spent a month. Budgets: '.implode(', ', $budgets).'.',
            'says' => $within === null
                ? 'Warning: over every budget that is set.'
                : "Within the {$within} budget.",
        ];
    }
}
