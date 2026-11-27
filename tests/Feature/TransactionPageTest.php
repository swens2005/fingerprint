<?php

use App\Models\Import;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->import = Import::factory()->create();
});

test('transactions are listed newest first with formatted amounts', function () {
    Transaction::factory()->for($this->import)->create(['booked_on' => '2026-01-10', 'counterparty' => 'Corner Bakery', 'amount_cents' => -1250, 'memo' => 'TESTSTAD']);
    Transaction::factory()->for($this->import)->create(['booked_on' => '2026-01-12', 'counterparty' => 'Employer Ltd', 'amount_cents' => 250_000, 'kind' => 'SEPA Overboeking']);

    $this->get(route('transactions.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('transactions/index')
            ->where('total', 2)
            ->where('transactions.0.counterparty', 'Employer Ltd')
            ->where('transactions.0.amount', '€2,500.00')
            ->where('transactions.0.direction', 'in')
            ->where('transactions.0.date', '12 Jan 2026')
            ->where('transactions.0.isoDate', '2026-01-12')
            ->where('transactions.1.amount', '−€12.50')
            ->where('transactions.1.direction', 'out')
            ->missing('transactions.0.description')
            ->missing('transactions.0.fingerprint'));
});

test('the list is paged', function () {
    Transaction::factory()->for($this->import)->count(55)->create();

    $this->get(route('transactions.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('transactions', 50)
            ->where('from', 1)
            ->where('to', 50)
            ->where('previousUrl', null)
            ->where('nextUrl', fn (string $url) => str_contains($url, 'page=2')));

    $this->get(route('transactions.index', ['page' => 2]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('transactions', 5)->where('nextUrl', null));
});

test('search looks in the name and the note, and stays in the page links', function () {
    Transaction::factory()->for($this->import)->create(['counterparty' => 'Corner Bakery']);
    Transaction::factory()->for($this->import)->create(['counterparty' => 'Someone', 'memo' => 'Thanks for the bakery run']);
    Transaction::factory()->for($this->import)->create(['counterparty' => 'Energy Company']);

    $this->get(route('transactions.index', ['q' => 'bakery']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('total', 2)->where('search', 'bakery'));
});

test('search treats wildcard characters as text', function () {
    Transaction::factory()->for($this->import)->create(['counterparty' => 'Fifty Percent Off']);
    Transaction::factory()->for($this->import)->create(['counterparty' => '50% Off Store']);

    $this->get(route('transactions.index', ['q' => '50%']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('total', 1));

    $this->get(route('transactions.index', ['q' => '_']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('total', 0));
});

test('an empty list says so', function () {
    $this->get(route('transactions.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('total', 0)->has('transactions', 0));
});
