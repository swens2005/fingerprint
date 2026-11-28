<?php

use App\Models\Category;
use App\Models\Import;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

test('every page tells the sidebar how many transactions are unsorted', function () {
    $this->actingAs(User::factory()->create());

    $import = Import::factory()->create();
    Transaction::factory()->for($import)->count(2)->create();
    Transaction::factory()->for($import)->create(['category_id' => Category::factory(), 'category_source' => 'manual']);

    $this->get(route('categories.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('unsorted', 2));
});

test('a visitor who is not signed in gets no count', function () {
    Transaction::factory()->create();

    $this->get(route('login'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('unsorted', 0));
});

test('the icons the page links to exist', function () {
    $html = $this->get(route('login'))->assertOk()->getContent();

    foreach (['favicon.ico', 'favicon-96.png', 'apple-touch-icon.png', 'og.jpg'] as $icon) {
        expect($html)->toContain($icon);
        expect(public_path($icon))->toBeFile();
    }
});
