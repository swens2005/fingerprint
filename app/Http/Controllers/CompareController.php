<?php

namespace App\Http\Controllers;

use App\Reports\Period;
use App\Reports\PeriodComparison;
use App\Support\Money\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * @phpstan-import-type Line from PeriodComparison
 * @phpstan-import-type Totals from PeriodComparison
 */
class CompareController extends Controller
{
    /** Without a choice: the last three months against the three before. */
    public const int DEFAULT_MONTHS = 3;

    public function index(Request $request, PeriodComparison $comparison): Response
    {
        $recent = Period::default()->tail(self::DEFAULT_MONTHS);

        $second = Period::from($request->query('from2'), $request->query('to2'), $recent);
        $first = Period::from($request->query('from'), $request->query('to'), $recent->before());
        // One-off spending is counted unless it is switched off.
        $withOneOff = $request->query('one_off', '1') !== '0';

        $data = $comparison->build($first, $second, $withOneOff);

        return Inertia::render('compare/index', [
            'first' => ['from' => $first->fromKey(), 'to' => $first->toKey(), 'label' => $first->label()],
            'second' => ['from' => $second->fromKey(), 'to' => $second->toKey(), 'label' => $second->label()],
            'withOneOff' => $withOneOff,
            'spending' => array_map($this->present(...), $data['spending']),
            'income' => array_map($this->present(...), $data['income']),
            'spendingTotals' => $this->totals($data['spendingTotals']),
            'incomeTotals' => $this->totals($data['incomeTotals']),
        ]);
    }

    /**
     * @param  Line  $line
     * @return array<string, mixed>
     */
    private function present(array $line): array
    {
        return [
            'id' => $line['id'],
            'name' => $line['name'],
            'group' => $line['group'],
            'oneOff' => $line['oneOff'],
            'first' => Money::format($line['first']),
            'second' => Money::format($line['second']),
            'difference' => self::inWords($line['difference']),
            'status' => match ($line['status']) {
                'new' => 'New',
                'gone' => 'Gone',
                default => null,
            },
        ];
    }

    /**
     * @param  Totals  $totals
     * @return array{first: string, second: string, difference: string}
     */
    private function totals(array $totals): array
    {
        return [
            'first' => Money::format($totals['first']),
            'second' => Money::format($totals['second']),
            'difference' => self::inWords($totals['difference']),
        ];
    }

    /**
     * Always in words, never by a sign or a color alone.
     */
    private static function inWords(int $difference): string
    {
        return match (true) {
            $difference > 0 => Money::format($difference).' more a month',
            $difference < 0 => Money::format(-$difference).' less a month',
            default => 'No change',
        };
    }
}
