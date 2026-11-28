<?php

namespace App\Demo;

use App\Categorize\Categorizer;
use App\Categorize\StarterSet;
use App\Import\Importer;
use App\Import\ImportResult;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\Category;
use App\Models\Rule;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Fills an empty database for the public demo: the starter categories and
 * rules, a few rules of the made-up household's own, its 18 months of bank
 * lines, some lines sorted by hand, amounts for the three budgets and the
 * account every visitor shares.
 *
 * Everything here is invented (see Household).
 */
class DemoData
{
    /**
     * Rules the household added itself, as an owner would: their landlords
     * and their movers are in nobody's starter set.
     *
     * @var array<string, string> text => category
     */
    public const array OWN_RULES = [
        'WOONSTICHTING DE KADE' => 'Rent or mortgage',
        'LINDENHOF VASTGOED' => 'Rent or mortgage',
        'VERHUISSERVICE' => 'One-off costs',
        'BASISPAKKET' => 'Bank costs & interest',
    ];

    /**
     * Euros a month per category: conservative, normal, extravagant.
     *
     * @var array<string, array{int, int, int}>
     */
    public const array BUDGETS = [
        'Rent or mortgage' => [1325, 1325, 1325],
        'Energy & water' => [160, 170, 185],
        'Taxes & government' => [35, 35, 35],
        'Health insurance' => [157, 157, 157],
        'Other insurance' => [20, 20, 20],
        'Internet & phone' => [67, 67, 80],
        'Public transport' => [55, 70, 95],
        'Subscriptions' => [14, 26, 40],
        'Eating out & delivery' => [40, 70, 130],
        'Groceries' => [420, 480, 560],
        'Health & pharmacy' => [10, 15, 25],
        'Personal care' => [20, 30, 45],
        'Pets' => [40, 45, 60],
        'Cash' => [20, 30, 50],
        'Payments to people' => [15, 25, 40],
        'Shopping' => [40, 80, 150],
        'Bank costs & interest' => [4, 4, 4],
    ];

    public function __construct(
        private readonly StarterSet $starter,
        private readonly Household $household,
        private readonly Importer $importer,
    ) {}

    /**
     * @param  CarbonImmutable  $until  The last day with transactions.
     */
    public function fill(CarbonImmutable $until): ImportResult
    {
        $this->starter->installIfEmpty();
        $this->ownRules();

        $result = $this->importer->importRows(
            $this->household->rows($until),
            'made-up-household.xls',
            hash('sha256', 'made-up household until '.$until->toDateString()),
        );

        $this->sortByHand($until);
        $this->budgets();
        $this->visitor();

        return $result;
    }

    private function ownRules(): void
    {
        $position = (int) Rule::query()->max('position');

        foreach (self::OWN_RULES as $text => $category) {
            Rule::query()->firstOrCreate(
                ['match_text' => $text],
                ['category_id' => $this->category($category)->id, 'position' => ++$position],
            );
        }
    }

    /**
     * What the household bought for the new home is a one-off, whatever
     * the rules made of it: the deposit, the furniture, the fridge.
     */
    private function sortByHand(CarbonImmutable $until): void
    {
        $moved = Household::movedOn($until);

        $forTheMove = Transaction::query()
            ->where('amount_cents', '<', 0)
            ->where(fn (Builder $query) => $query
                ->where('memo', 'like', 'Borg %')
                ->orWhere('counterparty', 'like', 'IKEA%')
                ->orWhere('counterparty', 'like', 'Coolblue%'));

        Transaction::bookedBetween($forTheMove, $moved->subMonthNoOverflow()->toDateString(), $moved->endOfMonth()->toDateString());

        $forTheMove->update([
            'category_id' => $this->category('One-off costs')->id,
            'rule_id' => null,
            'category_source' => Categorizer::BY_HAND,
        ]);
    }

    private function budgets(): void
    {
        foreach (Budget::levels() as $level => $budget) {
            foreach (self::BUDGETS as $category => $euros) {
                BudgetLine::query()->updateOrCreate(
                    ['budget_id' => $budget->id, 'category_id' => $this->category($category)->id],
                    ['amount_cents' => $euros[$level] * 100],
                );
            }
        }
    }

    /**
     * The account every visitor shares. Nobody can type its password:
     * "Open the lab" signs visitors in.
     */
    private function visitor(): void
    {
        User::query()->firstOrCreate(
            ['email' => Demo::VISITOR_EMAIL],
            ['name' => Demo::VISITOR_NAME, 'password' => Str::random(64)],
        );
    }

    private function category(string $name): Category
    {
        return Category::query()->where('name', $name)->sole();
    }
}
