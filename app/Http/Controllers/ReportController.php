<?php

namespace App\Http\Controllers;

use App\Reports\MonthlyReport;
use App\Reports\Period;
use App\Support\Money\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * @phpstan-import-type Row from MonthlyReport
 */
class ReportController extends Controller
{
    public function index(Request $request, MonthlyReport $report): Response
    {
        $period = Period::from($request->query('from'), $request->query('to'));
        // One-off spending is shown unless it is switched off.
        $withOneOff = $request->query('one_off', '1') !== '0';

        $data = $report->build($period, $withOneOff);

        return Inertia::render('reports/index', [
            'from' => $period->fromKey(),
            'to' => $period->toKey(),
            'periodLabel' => $period->label(),
            'withOneOff' => $withOneOff,
            'months' => array_map(fn (string $key): array => ['key' => $key, 'label' => Period::monthLabel($key)], $data['months']),
            'sections' => array_map(fn (array $section): array => [
                'group' => $section['group'],
                'label' => $section['label'],
                'rows' => array_map($this->present(...), $section['rows']),
                'totals' => $this->present($section['totals']),
            ], $data['sections']),
            'unsorted' => $data['unsorted'] === null ? null : $this->present($data['unsorted']),
            'income' => $this->present($data['income']),
            'spending' => $this->present($data['spending']),
            'net' => $this->present($data['net']),
            'leftOut' => $data['leftOut'] === 0 ? null : Money::format($data['leftOut']),
        ]);
    }

    /**
     * Amounts as text; no money math happens in the browser.
     *
     * @param  Row  $row
     * @return array<string, mixed>
     */
    private function present(array $row): array
    {
        return [
            'id' => $row['id'],
            'name' => $row['name'],
            'oneOff' => $row['oneOff'],
            'cells' => array_map(Money::format(...), $row['cells']),
            'total' => Money::format($row['total']),
            'average' => Money::format($row['average']),
        ];
    }
}
