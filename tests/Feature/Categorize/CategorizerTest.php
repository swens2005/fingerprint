<?php

use App\Categorize\Categorizer;
use App\Categorize\Group;
use App\Categorize\StarterSet;
use App\Import\Importer;
use App\Models\Category;
use App\Models\Import;
use App\Models\Rule;
use App\Models\Transaction;
use Tests\Support\BankExportBuilder;

afterEach(fn () => BankExportBuilder::cleanUp());

function rule(string $text, Category $category, int $position): Rule
{
    return Rule::factory()->for($category)->create(['match_text' => $text, 'position' => $position]);
}

function transaction(string $counterparty, string $memo = '', array $more = []): Transaction
{
    return Transaction::factory()->for(test()->import)->create(['counterparty' => $counterparty, 'memo' => $memo, ...$more]);
}

beforeEach(function () {
    $this->import = Import::factory()->create();
    $this->groceries = Category::factory()->create(['name' => 'Groceries', 'group' => Group::Food]);
    $this->eatingOut = Category::factory()->create(['name' => 'Eating out', 'group' => Group::Food]);
});

test('a rule sorts transactions whose name or note contains its text, ignoring case', function () {
    $rule = rule('corner bakery', $this->groceries, 1);

    $byName = transaction('CORNER BAKERY 12');
    $byNote = transaction('Someone', 'for the Corner Bakery run');
    $other = transaction('Book Store');

    expect(app(Categorizer::class)->apply())->toBe(2)
        ->and($byName->refresh()->only(['category_id', 'rule_id', 'category_source']))
        ->toBe(['category_id' => $this->groceries->id, 'rule_id' => $rule->id, 'category_source' => 'rule'])
        ->and($byNote->refresh()->category_id)->toBe($this->groceries->id)
        ->and($other->refresh()->category_id)->toBeNull()
        ->and($other->category_source)->toBeNull();
});

test('the first rule that fits wins', function () {
    rule('PIZZA', $this->eatingOut, 1);
    rule('SUPERMARKET', $this->groceries, 2);

    $both = transaction('Supermarket Test', 'frozen pizza');

    app(Categorizer::class)->apply();
    expect($both->refresh()->category_id)->toBe($this->eatingOut->id);

    Rule::query()->where('match_text', 'PIZZA')->update(['position' => 3]);

    expect(app(Categorizer::class)->apply())->toBe(1)
        ->and($both->refresh()->category_id)->toBe($this->groceries->id);
});

test('a bar after the text matches the end of the name only', function () {
    rule('SMITH |', $this->groceries, 1);

    $exact = transaction('J Smith', 'thanks');
    $longer = transaction('Smithson Ltd', 'invoice');

    app(Categorizer::class)->apply();

    expect($exact->refresh()->category_id)->toBe($this->groceries->id)
        ->and($longer->refresh()->category_id)->toBeNull();
});

test('a category set by hand is never overwritten', function () {
    rule('BAKERY', $this->groceries, 1);

    $manual = transaction('Corner Bakery', '', ['category_id' => $this->eatingOut->id, 'category_source' => 'manual']);

    expect(app(Categorizer::class)->apply())->toBe(0)
        ->and($manual->refresh()->category_id)->toBe($this->eatingOut->id)
        ->and($manual->sortedByHand())->toBeTrue();
});

test('applying twice changes nothing the second time', function () {
    rule('BAKERY', $this->groceries, 1);
    transaction('Corner Bakery');

    expect(app(Categorizer::class)->apply())->toBe(1)
        ->and(app(Categorizer::class)->apply())->toBe(0);
});

test('when a rule goes, its transactions go to the next rule or become unsorted', function () {
    $specific = rule('CORNER BAKERY', $this->eatingOut, 1);
    rule('BAKERY', $this->groceries, 2);

    $bakery = transaction('Corner Bakery');
    app(Categorizer::class)->apply();
    expect($bakery->refresh()->category_id)->toBe($this->eatingOut->id);

    $specific->delete();
    app(Categorizer::class)->apply();
    expect($bakery->refresh()->category_id)->toBe($this->groceries->id);

    Rule::query()->delete();
    app(Categorizer::class)->apply();
    expect($bakery->refresh()->only(['category_id', 'rule_id', 'category_source']))
        ->toBe(['category_id' => null, 'rule_id' => null, 'category_source' => null]);
});

test('reach counts every transaction a text is found in', function () {
    transaction('Corner Bakery');
    transaction('Other Bakery', '', ['category_id' => $this->eatingOut->id, 'category_source' => 'manual']);
    transaction('Book Store');

    expect(app(Categorizer::class)->reach('bakery'))->toBe(2)
        ->and(app(Categorizer::class)->reach('  '))->toBe(0);
});

test('imported transactions are sorted straight away', function () {
    rule('CORNER BAKERY', $this->groceries, 1);

    app(Importer::class)->import(
        BankExportBuilder::make()->card('20260103', -1250, 'Corner Bakery')->card('20260104', -900, 'Book Store')->save(),
        'export.xls',
    );

    expect(Transaction::query()->where('counterparty', 'Corner Bakery')->sole()->category_id)->toBe($this->groceries->id)
        ->and(Transaction::query()->where('counterparty', 'Book Store')->sole()->category_id)->toBeNull();
});

test('the starter set installs once, and only into an empty app', function () {
    Category::query()->delete();

    expect(app(StarterSet::class)->installIfEmpty())->toBeTrue()
        ->and(Category::count())->toBe(count(StarterSet::CATEGORIES))
        ->and(Rule::count())->toBeGreaterThan(40)
        ->and(Category::query()->where('is_one_off', true)->count())->toBe(1)
        ->and(app(StarterSet::class)->installIfEmpty())->toBeFalse()
        ->and(Category::count())->toBe(count(StarterSet::CATEGORIES));

    // Rules are tried in the order they are listed.
    expect(Rule::query()->orderBy('position')->pluck('position')->all())->toBe(range(1, Rule::count()));
});

test('the starter set names no person: only capitals, digits and common signs', function () {
    foreach (StarterSet::CATEGORIES as [, , $texts]) {
        foreach ($texts as $text) {
            expect($text)->toMatch('/^[A-Z0-9 .&\'-]{3,}$/');
        }
    }
});
