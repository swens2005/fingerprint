<?php

namespace App\Categorize;

use App\Models\Rule;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Sorts transactions into categories by the rules.
 *
 * A rule's text is looked for, ignoring case, in the transaction's name, a
 * bar and its note: "NAME | NOTE". The bar lets a rule say where the name
 * ends: "SMITH |" matches a name that ends in Smith, not "Smithson Ltd".
 *
 * Rules are tried in order and the first match wins. A category set by
 * hand is never touched.
 */
class Categorizer
{
    public const string BY_RULE = 'rule';

    public const string BY_HAND = 'manual';

    /**
     * Applies the rules to every transaction that was not sorted by hand,
     * or to those in $only. Returns how many transactions changed.
     *
     * @param  Builder<Transaction>|null  $only
     */
    public function apply(?Builder $only = null): int
    {
        $rules = $this->rules();
        $changed = 0;

        ($only ?? Transaction::query())
            ->where(fn (Builder $query) => $query
                ->whereNull('category_source')
                ->orWhere('category_source', '!=', self::BY_HAND))
            ->select(['id', 'counterparty', 'memo', 'category_id', 'rule_id', 'category_source'])
            ->chunkById(500, function (Collection $transactions) use ($rules, &$changed): void {
                /** @var Collection<int, Transaction> $transactions */
                foreach ($transactions as $transaction) {
                    $rule = $this->match($transaction->counterparty, $transaction->memo, $rules);

                    $to = [
                        'category_id' => $rule?->category_id,
                        'rule_id' => $rule?->id,
                        'category_source' => $rule === null ? null : self::BY_RULE,
                    ];

                    if ($transaction->only(array_keys($to)) !== $to) {
                        Transaction::query()->whereKey($transaction->id)->update($to);
                        $changed++;
                    }
                }
            });

        return $changed;
    }

    /**
     * The first rule that matches, or null.
     *
     * @param  iterable<Rule>  $rules  In order of position.
     */
    public function match(string $counterparty, string $memo, iterable $rules): ?Rule
    {
        $text = self::haystack($counterparty, $memo);

        foreach ($rules as $rule) {
            $needle = mb_strtoupper(trim($rule->match_text));

            if ($needle !== '' && str_contains($text, $needle)) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * How many transactions a text would match, whatever their category.
     * For showing a rule's reach before and after it is saved.
     */
    public function reach(string $matchText): int
    {
        $needle = mb_strtoupper(trim($matchText));

        if ($needle === '') {
            return 0;
        }

        $count = 0;

        Transaction::query()->select(['id', 'counterparty', 'memo'])->chunkById(1000, function (Collection $transactions) use ($needle, &$count): void {
            /** @var Collection<int, Transaction> $transactions */
            foreach ($transactions as $transaction) {
                $count += (int) str_contains(self::haystack($transaction->counterparty, $transaction->memo), $needle);
            }
        });

        return $count;
    }

    public static function haystack(string $counterparty, string $memo): string
    {
        return mb_strtoupper("{$counterparty} | {$memo}");
    }

    /**
     * @return Collection<int, Rule>
     */
    private function rules(): Collection
    {
        return Rule::query()->orderBy('position')->orderBy('id')->get(['id', 'category_id', 'match_text', 'position']);
    }
}
