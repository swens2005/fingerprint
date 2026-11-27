<?php

namespace App\Categorize;

use App\Models\Category;
use App\Models\Rule;
use Illuminate\Support\Facades\DB;

/**
 * Categories and rules for a fresh install: general ones that suit most
 * households in the Netherlands. They name only large public brands and
 * common words. Anything about one person's life (a landlord, an employer,
 * a limit) is added by that person and lives in their own database
 * (docs/decisions/0003-personal-settings-are-data.md).
 */
class StarterSet
{
    /**
     * name => [group, one-off, texts that put a transaction there].
     *
     * The order is the order rules are tried in: specific things first
     * ("UBER EATS" before a taxi ride could be mistaken for it).
     *
     * @var array<string, array{0: Group, 1: bool, 2: list<string>}>
     */
    public const array CATEGORIES = [
        'Salary & income' => [Group::Income, false, ['SALARIS', 'LOON ']],
        'Own accounts' => [Group::Transfers, false, ['SPAARREKENING']],
        'Rent or mortgage' => [Group::Bills, false, ['HYPOTHEEK']],
        'Energy & water' => [Group::Bills, false, ['VATTENFALL', 'ENECO', 'ESSENT', 'GREENCHOICE', 'WATERNET', 'VITENS']],
        'Taxes & government' => [Group::Bills, false, ['BELASTINGDIENST', 'WATERSCHAP', 'GEMEENTE ']],
        'Health insurance' => [Group::Bills, false, ['ZILVEREN KRUIS', 'MENZIS', 'ZORGVERZEKER']],
        'Other insurance' => [Group::Bills, false, ['VERZEKERING']],
        'Internet & phone' => [Group::Bills, false, ['ZIGGO', 'ODIDO', 'VODAFONE', 'KPN']],
        'Public transport' => [Group::Bills, false, ['OV-CHIPKAART', 'NS GROEP', 'NS REIZIGERS']],
        'Subscriptions' => [Group::Bills, false, ['NETFLIX', 'SPOTIFY', 'DISNEY PLUS', 'VIDEOLAND']],
        'Eating out & delivery' => [Group::Food, false, ['THUISBEZORGD', 'UBER EATS', 'DOMINO', 'MCDONALD', 'RESTAURANT']],
        'Groceries' => [Group::Food, false, ['ALBERT HEIJN', 'JUMBO', 'LIDL', 'ALDI', 'PLUS SUPERMARKT', 'DIRK VDBROEK', 'PICNIC']],
        'Health & pharmacy' => [Group::Extras, false, ['APOTHEEK', 'TANDARTS', 'HUISARTS']],
        'Personal care' => [Group::Extras, false, ['KRUIDVAT', 'ETOS', 'KAPPER']],
        'Pets' => [Group::Extras, false, ['DIERENARTS', 'DIERENKLINIEK', 'ZOOPLUS']],
        'Home & furniture' => [Group::Extras, false, ['IKEA', 'HORNBACH', 'GAMMA', 'PRAXIS', 'COOLBLUE', 'MEDIA MARKT']],
        'Travel' => [Group::Extras, false, ['BOOKING.COM', 'KLM', 'TRANSAVIA']],
        'Cash' => [Group::Extras, false, ['GELDMAAT']],
        'Payments to people' => [Group::Extras, false, ['TIKKIE', 'BETAALVERZOEK']],
        'Shopping' => [Group::Extras, false, ['BOL.COM', 'AMAZON', 'ZALANDO', 'HEMA', 'WEHKAMP']],
        'Loans & credit card' => [Group::Debt, false, []],
        'Bank costs & interest' => [Group::Debt, false, []],
        'One-off costs' => [Group::Extras, true, []],
    ];

    /**
     * Installs the set when there are no categories at all. Returns
     * whether anything was installed.
     */
    public function installIfEmpty(): bool
    {
        if (Category::query()->exists()) {
            return false;
        }

        DB::transaction(function (): void {
            $categoryPosition = 0;
            $rulePosition = 0;

            foreach (self::CATEGORIES as $name => [$group, $oneOff, $texts]) {
                $category = Category::query()->create([
                    'name' => $name,
                    'group' => $group,
                    'position' => ++$categoryPosition,
                    'is_one_off' => $oneOff,
                ]);

                foreach ($texts as $text) {
                    Rule::query()->create([
                        'category_id' => $category->id,
                        'match_text' => $text,
                        'position' => ++$rulePosition,
                    ]);
                }
            }
        });

        return true;
    }
}
