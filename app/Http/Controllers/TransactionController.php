<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\Money\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public const int PER_PAGE = 50;

    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('q'));
        $search = mb_substr($search, 0, 100);

        $page = Transaction::query()
            ->when($search !== '', function ($query) use ($search): void {
                // "%" and "_" are text here, not wildcards. The escape
                // character is named because SQLite has none by default.
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

                $query->where(fn ($where) => $where
                    ->whereRaw("counterparty like ? escape '!'", [$like])
                    ->orWhereRaw("memo like ? escape '!'", [$like]));
            })
            ->orderByDesc('booked_on')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('transactions/index', [
            'search' => $search,
            'transactions' => array_map(fn (Transaction $transaction): array => $this->present($transaction), $page->items()),
            'total' => $page->total(),
            'from' => $page->firstItem(),
            'to' => $page->lastItem(),
            'previousUrl' => $page->previousPageUrl(),
            'nextUrl' => $page->nextPageUrl(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Transaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'date' => $transaction->booked_on->format('j M Y'),
            'isoDate' => $transaction->booked_on->toDateString(),
            'counterparty' => $transaction->counterparty,
            'memo' => $transaction->memo,
            'kind' => $transaction->kind,
            'amount' => Money::format($transaction->amount_cents),
            'direction' => $transaction->amount_cents < 0 ? 'out' : 'in',
        ];
    }
}
