<?php

namespace App\Http\Controllers;

use App\Categorize\Categorizer;
use App\Models\Category;
use App\Models\Transaction;
use App\Support\Money\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule as Validate;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public const int PER_PAGE = 50;

    public const string UNSORTED = 'unsorted';

    public function index(Request $request): Response
    {
        $search = mb_substr(trim((string) $request->string('q')), 0, 100);
        $filter = (string) $request->string('category');
        $category = ctype_digit($filter) ? Category::query()->find((int) $filter) : null;
        $filter = match (true) {
            $filter === self::UNSORTED => self::UNSORTED,
            $category !== null => (string) $category->id,
            default => '',
        };

        $page = Transaction::query()
            ->with('category')
            ->when($search !== '', function (Builder $query) use ($search): void {
                // "%" and "_" are text here, not wildcards. The escape
                // character is named because SQLite has none by default.
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

                $query->where(fn (Builder $where) => $where
                    ->whereRaw("counterparty like ? escape '!'", [$like])
                    ->orWhereRaw("memo like ? escape '!'", [$like]));
            })
            ->when($filter === self::UNSORTED, fn (Builder $query) => $query->whereNull('category_id'))
            ->when($category !== null, fn (Builder $query) => $query->where('category_id', $category?->id))
            ->orderByDesc('booked_on')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('transactions/index', [
            'search' => $search,
            'filter' => $filter,
            'transactions' => array_map(fn (Transaction $transaction): array => $this->present($transaction), $page->items()),
            'total' => $page->total(),
            'from' => $page->firstItem(),
            'to' => $page->lastItem(),
            'previousUrl' => $page->previousPageUrl(),
            'nextUrl' => $page->nextPageUrl(),
            'unsorted' => Transaction::query()->whereNull('category_id')->count(),
            'categories' => array_values(Category::query()->ordered()->get(['id', 'name'])
                ->map(fn (Category $option): array => ['id' => $option->id, 'name' => $option->name])
                ->all()),
        ]);
    }

    /**
     * Sets a transaction's category by hand, or hands it back to the rules
     * when no category is given.
     */
    public function categorize(Request $request, Transaction $transaction, Categorizer $categorizer): RedirectResponse
    {
        /** @var array{category_id?: int|string|null} $data */
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', Validate::exists('categories', 'id')],
        ], ['category_id.exists' => 'Choose a category.']);

        $categoryId = ($data['category_id'] ?? null) === null ? null : (int) $data['category_id'];

        if ($categoryId === null) {
            $transaction->update(['category_id' => null, 'rule_id' => null, 'category_source' => null]);
            $categorizer->apply(Transaction::query()->whereKey($transaction->id));
            $transaction->refresh();

            $message = $transaction->category === null
                ? 'Back to unsorted: no rule matches.'
                : "Back to the rules: {$transaction->category->name}.";
        } else {
            $transaction->update(['category_id' => $categoryId, 'rule_id' => null, 'category_source' => Categorizer::BY_HAND]);
            $message = 'Set to '.$transaction->refresh()->category?->name.'.';
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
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
            'categoryId' => $transaction->category_id,
            'category' => $transaction->category?->name,
            'byHand' => $transaction->sortedByHand(),
        ];
    }
}
