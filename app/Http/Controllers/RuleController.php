<?php

namespace App\Http\Controllers;

use App\Categorize\Categorizer;
use App\Models\Category;
use App\Models\Rule;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule as Validate;
use Inertia\Inertia;
use Inertia\Response;

class RuleController extends Controller
{
    public function __construct(private readonly Categorizer $categorizer) {}

    public function index(Request $request): Response
    {
        // "Make a rule" on a transaction starts the form with its name.
        $from = $request->integer('from') > 0 ? Transaction::query()->find($request->integer('from')) : null;

        return Inertia::render('rules/index', [
            'rules' => Rule::query()
                ->with('category')
                ->withCount('transactions')
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->map(fn (Rule $rule): array => [
                    ...$this->present($rule),
                    'category' => $rule->category->name,
                    'matches' => $rule->transactions_count,
                ])
                ->all(),
            'categories' => $this->categoryOptions(),
            'start' => [
                'matchText' => $from instanceof Transaction ? mb_substr($from->counterparty, 0, 120) : '',
                'categoryId' => $from instanceof Transaction ? $from->category_id : null,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        // A new rule is tried first: it is usually more exact than the
        // ones that are here already.
        DB::transaction(function () use ($data): void {
            Rule::query()->increment('position');
            Rule::query()->create([...$data, 'position' => 1]);
        });

        return $this->applied('Rule added.');
    }

    public function edit(Rule $rule): Response
    {
        return Inertia::render('rules/edit', [
            'rule' => $this->present($rule),
            'categories' => $this->categoryOptions(),
            'reach' => $this->categorizer->reach($rule->match_text),
        ]);
    }

    public function update(Request $request, Rule $rule): RedirectResponse
    {
        $rule->update($this->validated($request));

        return $this->applied('Rule saved.');
    }

    public function destroy(Rule $rule): RedirectResponse
    {
        $rule->delete();

        return $this->applied('Rule removed.');
    }

    /**
     * Swaps the rule with the one before or after it.
     */
    public function move(Request $request, Rule $rule): RedirectResponse
    {
        /** @var array{direction: string} $data */
        $data = $request->validate(['direction' => ['required', Validate::in(['up', 'down'])]]);

        $ordered = Rule::query()->orderBy('position')->orderBy('id')->get();
        $index = $ordered->search(fn (Rule $other): bool => $other->is($rule));
        $swapWith = $ordered->get((int) $index + ($data['direction'] === 'up' ? -1 : 1));

        if ($index === false || ! $swapWith instanceof Rule) {
            return to_route('rules.index');
        }

        DB::transaction(function () use ($ordered, $rule, $swapWith): void {
            // Renumber first, so equal positions can't block a swap.
            foreach ($ordered->values() as $position => $other) {
                $other->update(['position' => $position + 1]);
            }

            [$a, $b] = [$rule->refresh()->position, $swapWith->refresh()->position];
            $rule->update(['position' => $b]);
            $swapWith->update(['position' => $a]);
        });

        return $this->applied('Rule moved.');
    }

    /**
     * Every change to a rule sorts the transactions again.
     */
    private function applied(string $message): RedirectResponse
    {
        $changed = $this->categorizer->apply();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $message.' '.match ($changed) {
                0 => 'No transactions changed.',
                1 => '1 transaction changed.',
                default => "{$changed} transactions changed.",
            },
        ]);

        return to_route('rules.index');
    }

    /**
     * @return array{match_text: string, category_id: int}
     */
    private function validated(Request $request): array
    {
        /** @var array{match_text: string, category_id: int|string} $data */
        $data = $request->validate([
            'match_text' => ['required', 'string', 'min:2', 'max:120'],
            'category_id' => ['required', 'integer', Validate::exists('categories', 'id')],
        ], [
            'match_text.required' => 'Give the text to look for.',
            'match_text.min' => 'Use at least 2 characters, or the rule matches almost everything.',
            'category_id.required' => 'Choose a category.',
            'category_id.exists' => 'Choose a category.',
        ]);

        return ['match_text' => $data['match_text'], 'category_id' => (int) $data['category_id']];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Rule $rule): array
    {
        return [
            'id' => $rule->id,
            'matchText' => $rule->match_text,
            'categoryId' => $rule->category_id,
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function categoryOptions(): array
    {
        return array_values(Category::query()->ordered()->get(['id', 'name'])
            ->map(fn (Category $category): array => ['id' => $category->id, 'name' => $category->name])
            ->all());
    }
}
