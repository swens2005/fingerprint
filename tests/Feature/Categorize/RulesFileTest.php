<?php

use App\Categorize\Group;
use App\Categorize\RulesFile;
use App\Models\Category;
use App\Models\Import;
use App\Models\Rule;
use App\Models\Transaction;

function rulesJson(array $overrides = []): string
{
    return json_encode([
        'categories' => [
            ['name' => 'Rent', 'group' => 'bills', 'one_off' => false],
            ['name' => 'Moving', 'group' => 'extras', 'one_off' => true],
        ],
        'rules' => [
            ['category' => 'Rent', 'match' => 'LANDLORD LTD'],
            ['category' => 'Moving', 'match' => 'MOVERS'],
            ['category' => 'Rent', 'match' => 'RENT MONTH'],
        ],
        ...$overrides,
    ]);
}

test('a rules file creates its categories and rules, in order', function () {
    expect(app(RulesFile::class)->import(rulesJson()))->toBe(['categories' => 2, 'rules' => 3]);

    $moving = Category::query()->where('name', 'Moving')->sole();

    expect($moving->group)->toBe(Group::Extras)
        ->and($moving->is_one_off)->toBeTrue()
        ->and(Rule::query()->orderBy('position')->pluck('match_text')->all())->toBe(['LANDLORD LTD', 'MOVERS', 'RENT MONTH']);
});

test('rules are added after the ones that are here, or replace them', function () {
    $existing = Category::factory()->create(['name' => 'Rent', 'group' => Group::Extras]);
    Rule::factory()->for($existing)->create(['match_text' => 'OLD RULE', 'position' => 7]);

    app(RulesFile::class)->import(rulesJson());

    expect(Category::count())->toBe(2)
        ->and($existing->refresh()->group)->toBe(Group::Bills)
        ->and(Rule::query()->orderBy('position')->pluck('match_text')->all())->toBe(['OLD RULE', 'LANDLORD LTD', 'MOVERS', 'RENT MONTH']);

    app(RulesFile::class)->import(rulesJson(), replace: true);

    expect(Rule::query()->orderBy('position')->pluck('match_text')->all())->toBe(['LANDLORD LTD', 'MOVERS', 'RENT MONTH']);
});

test('a rule may name a category that is in the app but not in the file', function () {
    Category::factory()->create(['name' => 'Groceries']);

    app(RulesFile::class)->import(json_encode(['categories' => [], 'rules' => [['category' => 'Groceries', 'match' => 'MARKET']]]));

    expect(Rule::sole()->category->name)->toBe('Groceries');
});

test('a file that is wrong changes nothing and says which entry', function (string $json, string $message) {
    Category::factory()->create(['name' => 'Kept']);

    expect(fn () => app(RulesFile::class)->import($json, replace: true))->toThrow(InvalidArgumentException::class, $message);
    expect(Category::pluck('name')->all())->toBe(['Kept'])->and(Rule::count())->toBe(0);
})->with([
    'not JSON' => ['{nope', 'not valid JSON'],
    'no lists' => ['{"categories": 1}', 'needs a "categories" list'],
    'a category without a name' => [rulesJson(['categories' => [['group' => 'bills']]]), 'Category 1 needs a name'],
    'an unknown group' => [rulesJson(['categories' => [['name' => 'Rent', 'group' => 'housing']]]), 'Category 1 needs a group'],
    'a rule without text' => [rulesJson(['rules' => [['category' => 'Rent', 'match' => ' ']]]), 'Rule 1 needs a text'],
    'a rule for an unknown category' => [rulesJson(['rules' => [['category' => 'Rent', 'match' => 'A'], ['category' => 'Nope', 'match' => 'SECRET NAME']]]), 'Rule 2 names a category that does not exist'],
]);

test('an error never repeats a rule\'s text', function () {
    try {
        app(RulesFile::class)->import(rulesJson(['rules' => [['category' => 'Nope', 'match' => 'SECRET NAME']]]));
    } catch (InvalidArgumentException $e) {
        expect($e->getMessage())->not->toContain('SECRET')->not->toContain('Nope');

        return;
    }

    $this->fail('No error.');
});

test('export gives back what import took', function () {
    app(RulesFile::class)->import(rulesJson());

    expect(json_encode(app(RulesFile::class)->export()))->toBe(rulesJson());
});

test('the command loads a file, applies the rules and prints counts only', function () {
    $transaction = Transaction::factory()->for(Import::factory())->create(['counterparty' => 'Landlord Ltd']);
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fingerprint-rules-test.json';
    file_put_contents($path, rulesJson());

    try {
        $this->artisan('fingerprint:rules', ['action' => 'import', 'path' => $path])
            ->expectsOutput('Loaded 2 categories and 3 rules.')
            ->expectsOutput('Rules applied: 1 transaction changed.')
            ->doesntExpectOutputToContain('LANDLORD')
            ->assertSuccessful();

        expect($transaction->refresh()->category?->name)->toBe('Rent');

        $out = $path.'.out';
        $this->artisan('fingerprint:rules', ['action' => 'export', 'path' => $out])
            ->expectsOutput('Saved 2 categories and 3 rules.')
            ->assertSuccessful();

        expect(json_decode((string) file_get_contents($out), true))->toBe(json_decode(rulesJson(), true));
        unlink($out);
    } finally {
        unlink($path);
    }
});

test('the command installs the starter set once and refuses nonsense', function () {
    $this->artisan('fingerprint:rules', ['action' => 'starter'])->expectsOutput('Starter categories and rules installed.')->assertSuccessful();
    $this->artisan('fingerprint:rules', ['action' => 'starter'])->expectsOutputToContain('nothing was installed')->assertSuccessful();
    $this->artisan('fingerprint:rules', ['action' => 'import', 'path' => 'C:\\nowhere.json'])->assertFailed();
    $this->artisan('fingerprint:rules', ['action' => 'dance'])->assertFailed();
});
