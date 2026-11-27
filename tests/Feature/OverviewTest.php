<?php

use App\Models\Category;
use App\Models\Import;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('an empty app says nothing has been imported', function () {
    $this->get(route('overview'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('overview')
            ->where('transactions', 0)
            ->where('covers', null));
});

test('the overview counts transactions, unsorted ones, categories and rules', function () {
    $import = Import::factory()->create();
    $category = Category::factory()->create();
    Transaction::factory()->for($import)->create(['booked_on' => '2026-01-03', 'category_id' => $category->id, 'category_source' => 'manual']);
    Transaction::factory()->for($import)->create(['booked_on' => '2026-03-28']);

    $this->get(route('overview'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('transactions', 2)
            ->where('unsorted', 1)
            ->where('categories', 1)
            ->where('rules', 0)
            ->where('covers', '3 Jan 2026 to 28 Mar 2026'));
});
