<?php

use App\Categorize\Group;
use App\Models\Category;
use App\Models\Import;
use App\Models\Rule;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->import = Import::factory()->create();
});

function bakery(array $more = []): Transaction
{
    return Transaction::factory()->for(test()->import)->create(['counterparty' => 'Corner Bakery', ...$more]);
}

// Categories

test('the categories page lists categories in order with their counts', function () {
    $second = Category::factory()->create(['name' => 'Second', 'position' => 2, 'group' => Group::Bills]);
    $first = Category::factory()->create(['name' => 'First', 'position' => 1, 'is_one_off' => true]);
    Rule::factory()->for($second)->count(2)->create();
    bakery(['category_id' => $second->id, 'category_source' => 'manual']);

    $this->get(route('categories.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('categories/index')
            ->where('categories.0.name', 'First')
            ->where('categories.0.isOneOff', true)
            ->where('categories.1.groupLabel', 'Bills')
            ->where('categories.1.transactions', 1)
            ->where('categories.1.rules', 2)
            ->has('groups', 6));
});

test('a category can be added, changed and removed', function () {
    $this->post(route('categories.store'), ['name' => 'Hobbies', 'group' => 'extras', 'is_one_off' => '0'])
        ->assertRedirect(route('categories.index'))
        ->assertInertiaFlash('toast.message', 'Hobbies added.');

    $category = Category::sole();
    expect($category->group)->toBe(Group::Extras)->and($category->is_one_off)->toBeFalse()->and($category->position)->toBe(1);

    $this->get(route('categories.edit', $category))->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('categories/edit')->where('category.name', 'Hobbies'));

    $this->put(route('categories.update', $category), ['name' => 'Moving', 'group' => 'bills', 'is_one_off' => '1'])
        ->assertRedirect(route('categories.index'));

    expect($category->refresh()->only(['name', 'is_one_off']))->toBe(['name' => 'Moving', 'is_one_off' => true])
        ->and($category->group)->toBe(Group::Bills);

    $this->delete(route('categories.destroy', $category))->assertRedirect(route('categories.index'));
    expect(Category::count())->toBe(0);
});

test('removing a category removes its rules and unsorts its transactions', function () {
    $category = Category::factory()->create();
    Rule::factory()->for($category)->create();
    $manual = bakery(['category_id' => $category->id, 'category_source' => 'manual']);

    $this->delete(route('categories.destroy', $category));

    expect(Rule::count())->toBe(0)
        ->and($manual->refresh()->only(['category_id', 'category_source']))->toBe(['category_id' => null, 'category_source' => null]);
});

test('a category needs a unique name and a real group', function (array $input, string $field) {
    Category::factory()->create(['name' => 'Taken']);

    $this->post(route('categories.store'), $input)->assertSessionHasErrors($field);
    expect(Category::count())->toBe(1);
})->with([
    'no name' => [['name' => '', 'group' => 'bills'], 'name'],
    'a taken name' => [['name' => 'Taken', 'group' => 'bills'], 'name'],
    'a long name' => [['name' => str_repeat('a', 81), 'group' => 'bills'], 'name'],
    'an unknown group' => [['name' => 'New', 'group' => 'housing'], 'group'],
]);

test('a category keeps its own name when it is saved again', function () {
    $category = Category::factory()->create(['name' => 'Same']);

    $this->put(route('categories.update', $category), ['name' => 'Same', 'group' => 'food'])->assertSessionHasNoErrors();
});

// Rules

test('the rules page lists rules in order with what each one sorted', function () {
    $category = Category::factory()->create(['name' => 'Groceries']);
    $late = Rule::factory()->for($category)->create(['match_text' => 'LATE', 'position' => 5]);
    Rule::factory()->for($category)->create(['match_text' => 'EARLY', 'position' => 2]);
    bakery(['category_id' => $category->id, 'rule_id' => $late->id, 'category_source' => 'rule']);

    $this->get(route('rules.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('rules/index')
            ->where('rules.0.matchText', 'EARLY')
            ->where('rules.1.matchText', 'LATE')
            ->where('rules.1.category', 'Groceries')
            ->where('rules.1.matches', 1)
            ->where('start.matchText', '')
            ->has('categories', 1));
});

test('a new rule is tried first and sorts transactions at once', function () {
    $category = Category::factory()->create();
    $other = Category::factory()->create();
    Rule::factory()->for($other)->create(['match_text' => 'BAKERY', 'position' => 1]);
    $bakery = bakery(['category_id' => $other->id, 'category_source' => 'rule']);

    $this->post(route('rules.store'), ['match_text' => 'Corner Bakery', 'category_id' => $category->id])
        ->assertRedirect(route('rules.index'))
        ->assertInertiaFlash('toast.message', 'Rule added. 1 transaction changed.');

    expect(Rule::query()->orderBy('position')->pluck('match_text')->all())->toBe(['Corner Bakery', 'BAKERY'])
        ->and($bakery->refresh()->category_id)->toBe($category->id);
});

test('changing or removing a rule sorts the transactions again', function () {
    $groceries = Category::factory()->create();
    $eatingOut = Category::factory()->create();
    $rule = Rule::factory()->for($groceries)->create(['match_text' => 'BAKERY']);
    $bakery = bakery();

    $this->get(route('rules.edit', $rule))->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('rules/edit')->where('reach', 1)->where('rule.matchText', 'BAKERY'));

    $this->put(route('rules.update', $rule), ['match_text' => 'BAKERY', 'category_id' => $eatingOut->id])
        ->assertInertiaFlash('toast.message', 'Rule saved. 1 transaction changed.');
    expect($bakery->refresh()->category_id)->toBe($eatingOut->id);

    $this->delete(route('rules.destroy', $rule))
        ->assertInertiaFlash('toast.message', 'Rule removed. 1 transaction changed.');
    expect($bakery->refresh()->category_id)->toBeNull()->and(Rule::count())->toBe(0);
});

test('a rule moves up and down, and stays put at the ends', function () {
    $category = Category::factory()->create();
    // Equal positions, as an old file might have left them.
    [$a, $b, $c] = [
        Rule::factory()->for($category)->create(['match_text' => 'A', 'position' => 1]),
        Rule::factory()->for($category)->create(['match_text' => 'B', 'position' => 1]),
        Rule::factory()->for($category)->create(['match_text' => 'C', 'position' => 9]),
    ];
    $order = fn () => Rule::query()->orderBy('position')->orderBy('id')->pluck('match_text')->all();

    $this->patch(route('rules.move', $c), ['direction' => 'up'])->assertRedirect(route('rules.index'));
    expect($order())->toBe(['A', 'C', 'B']);

    $this->patch(route('rules.move', $a), ['direction' => 'down']);
    expect($order())->toBe(['C', 'A', 'B']);

    $this->patch(route('rules.move', $c), ['direction' => 'up']);
    $this->patch(route('rules.move', $b), ['direction' => 'down']);
    expect($order())->toBe(['C', 'A', 'B']);

    $this->patch(route('rules.move', $a), ['direction' => 'sideways'])->assertSessionHasErrors('direction');
});

test('moving a rule changes which one wins', function () {
    $groceries = Category::factory()->create();
    $eatingOut = Category::factory()->create();
    Rule::factory()->for($groceries)->create(['match_text' => 'BAKERY', 'position' => 1]);
    $second = Rule::factory()->for($eatingOut)->create(['match_text' => 'CORNER', 'position' => 2]);
    $bakery = bakery();

    $this->patch(route('rules.move', $second), ['direction' => 'up'])
        ->assertInertiaFlash('toast.message', 'Rule moved. 1 transaction changed.');

    expect($bakery->refresh()->category_id)->toBe($eatingOut->id);
});

test('a rule needs a text of two characters or more and a real category', function (array $input, string $field) {
    $input['category_id'] ??= Category::factory()->create()->id;

    $this->post(route('rules.store'), $input)->assertSessionHasErrors($field);
    expect(Rule::count())->toBe(0);
})->with([
    'no text' => [['match_text' => ''], 'match_text'],
    'one character' => [['match_text' => 'A'], 'match_text'],
    'a long text' => [['match_text' => str_repeat('A', 121)], 'match_text'],
    'no category' => [['match_text' => 'BAKERY', 'category_id' => ''], 'category_id'],
    'an unknown category' => [['match_text' => 'BAKERY', 'category_id' => 999], 'category_id'],
]);

// Sorting by hand, and turning that into a rule

test('the transactions page shows the category, how it was set, and the unsorted count', function () {
    $category = Category::factory()->create(['name' => 'Groceries']);
    bakery(['booked_on' => '2026-01-03', 'category_id' => $category->id, 'category_source' => 'manual']);
    bakery(['booked_on' => '2026-01-02']);

    $this->get(route('transactions.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('unsorted', 1)
            ->where('transactions.0.category', 'Groceries')
            ->where('transactions.0.byHand', true)
            ->where('transactions.1.category', null)
            ->where('transactions.1.byHand', false)
            ->has('categories', 1));
});

test('the list can show unsorted transactions or one category', function () {
    $category = Category::factory()->create();
    bakery(['category_id' => $category->id, 'category_source' => 'rule']);
    bakery();
    bakery();

    $this->get(route('transactions.index', ['category' => 'unsorted']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('total', 2)->where('filter', 'unsorted'));

    $this->get(route('transactions.index', ['category' => $category->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('total', 1)->where('filter', (string) $category->id));

    $this->get(route('transactions.index', ['category' => 'nonsense']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('total', 3)->where('filter', ''));
});

test('a category set by hand sticks, and can be handed back to the rules', function () {
    $groceries = Category::factory()->create(['name' => 'Groceries']);
    $eatingOut = Category::factory()->create(['name' => 'Eating out']);
    $rule = Rule::factory()->for($groceries)->create(['match_text' => 'BAKERY']);
    $bakery = bakery(['category_id' => $groceries->id, 'rule_id' => $rule->id, 'category_source' => 'rule']);

    $this->from(route('transactions.index'))
        ->patch(route('transactions.categorize', $bakery), ['category_id' => $eatingOut->id])
        ->assertRedirect(route('transactions.index'))
        ->assertInertiaFlash('toast.message', 'Set to Eating out.');

    expect($bakery->refresh()->only(['category_id', 'rule_id', 'category_source']))
        ->toBe(['category_id' => $eatingOut->id, 'rule_id' => null, 'category_source' => 'manual']);

    $this->patch(route('transactions.categorize', $bakery), ['category_id' => ''])
        ->assertInertiaFlash('toast.message', 'Back to the rules: Groceries.');

    expect($bakery->refresh()->only(['category_id', 'rule_id', 'category_source']))
        ->toBe(['category_id' => $groceries->id, 'rule_id' => $rule->id, 'category_source' => 'rule']);
});

test('handing back a transaction no rule fits leaves it unsorted', function () {
    $bakery = bakery(['category_id' => Category::factory()->create()->id, 'category_source' => 'manual']);

    $this->patch(route('transactions.categorize', $bakery), ['category_id' => null])
        ->assertInertiaFlash('toast.message', 'Back to unsorted: no rule matches.');

    expect($bakery->refresh()->category_id)->toBeNull();
});

test('a transaction cannot be set to a category that does not exist', function () {
    $this->patch(route('transactions.categorize', bakery()), ['category_id' => 999])->assertSessionHasErrors('category_id');
});

test('"make a rule" starts the form with the transaction\'s name and category', function () {
    $category = Category::factory()->create();
    $bakery = bakery(['category_id' => $category->id, 'category_source' => 'manual']);

    $this->get(route('rules.index', ['from' => $bakery->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('start.matchText', 'Corner Bakery')
            ->where('start.categoryId', $category->id));

    $this->get(route('rules.index', ['from' => 999999]))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('start.matchText', ''));
});

test('a rule made from a correction sorts the others like it, and leaves the hand-set one alone', function () {
    $category = Category::factory()->create();
    $corrected = bakery(['category_id' => $category->id, 'category_source' => 'manual']);
    $another = bakery();

    $this->post(route('rules.store'), ['match_text' => 'Corner Bakery', 'category_id' => $category->id])
        ->assertInertiaFlash('toast.message', 'Rule added. 1 transaction changed.');

    expect($another->refresh()->category_source)->toBe('rule')
        ->and($corrected->refresh()->category_source)->toBe('manual');
});
