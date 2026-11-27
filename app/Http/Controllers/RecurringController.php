<?php

namespace App\Http\Controllers;

use App\Categorize\Group;
use App\Models\RecurringPayment;
use App\Models\Transaction;
use App\Recurring\RecurringFinder;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecurringController extends Controller
{
    public function index(RecurringFinder $finder): Response
    {
        // The list is rebuilt after every import. Data that was imported
        // before this page existed gets its list on the first visit.
        if (! RecurringPayment::query()->exists()) {
            $finder->refresh();
        }

        // "Today" is the last imported day: the app knows nothing later.
        $newest = Transaction::query()->max('booked_on');
        $asOf = is_string($newest) ? CarbonImmutable::parse(substr($newest, 0, 10), 'UTC') : null;

        $sections = ['spending' => [], 'income' => [], 'transfers' => [], 'hidden' => []];
        $aMonth = ['spending' => 0, 'income' => 0];

        $payments = RecurringPayment::query()
            ->with('lastTransaction.category')
            ->orderBy('expected_next')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        foreach ($payments as $payment) {
            $late = $asOf !== null && $payment->stoppedOrLate($asOf);
            $section = match (true) {
                $payment->is_hidden => 'hidden',
                $payment->lastTransaction?->category?->group === Group::Transfers => 'transfers',
                $payment->amount_cents > 0 => 'income',
                default => 'spending',
            };

            if (! $late && isset($aMonth[$section])) {
                $aMonth[$section] += abs($payment->aMonth());
            }

            $sections[$section][] = $this->present($payment, $late, signed: ! isset($aMonth[$section]));
        }

        return Inertia::render('recurring/index', [
            'asOf' => $asOf?->format('j M Y'),
            'spending' => $sections['spending'],
            'income' => $sections['income'],
            'transfers' => $sections['transfers'],
            'hidden' => $sections['hidden'],
            'spendingAMonth' => Money::format($aMonth['spending']),
            'incomeAMonth' => Money::format($aMonth['income']),
        ]);
    }

    /**
     * Hides a payment from the list, or shows it again.
     */
    public function update(Request $request, RecurringPayment $recurring): RedirectResponse
    {
        $data = $request->validate(['hidden' => ['required', 'boolean']]);

        $recurring->update(['is_hidden' => (bool) $data['hidden']]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $recurring->is_hidden ? "Hidden: {$recurring->name}." : "Shown again: {$recurring->name}.",
        ]);

        return back();
    }

    /**
     * Under "going out" and "coming in" the direction is in the heading,
     * so amounts are shown without a sign. Elsewhere they keep it.
     *
     * @return array<string, mixed>
     */
    private function present(RecurringPayment $payment, bool $late, bool $signed): array
    {
        $show = fn (int $cents): string => Money::format($signed ? $cents : abs($cents));

        return [
            'id' => $payment->id,
            'name' => $payment->name,
            'amount' => $show($payment->amount_cents),
            'aMonth' => $show($payment->aMonth()),
            'direction' => $payment->amount_cents < 0 ? 'out' : 'in',
            'interval' => $payment->interval_kind->label(),
            'times' => $payment->occurrences,
            'category' => $payment->lastTransaction?->category?->name,
            'last' => $payment->last_seen->format('j M Y'),
            'lastIso' => $payment->last_seen->toDateString(),
            'next' => $payment->expected_next->format('j M Y'),
            'nextIso' => $payment->expected_next->toDateString(),
            'late' => $late,
        ];
    }
}
