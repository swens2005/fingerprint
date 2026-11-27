<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

function ownerConfig(array $overrides = []): void
{
    config(['fingerprint.owner' => [
        'name' => 'Owner',
        'email' => 'owner@example.com',
        'password_hash' => Hash::make('first password'),
        ...$overrides,
    ]]);
}

test('creates the owner when there is no user', function () {
    ownerConfig();

    $this->artisan('fingerprint:owner')->expectsOutput('Owner account created.')->assertSuccessful();

    $user = User::sole();
    expect($user->name)->toBe('Owner')
        ->and($user->email)->toBe('owner@example.com')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('first password', $user->password))->toBeTrue();
});

test('updates the same user on a later run', function () {
    ownerConfig();
    $this->artisan('fingerprint:owner')->assertSuccessful();
    $id = User::sole()->id;

    ownerConfig(['name' => 'New Name', 'email' => 'New@Example.com', 'password_hash' => Hash::make('second password')]);
    $this->artisan('fingerprint:owner')->expectsOutput('Owner account updated.')->assertSuccessful();

    $user = User::sole();
    expect($user->id)->toBe($id)
        ->and($user->name)->toBe('New Name')
        ->and($user->email)->toBe('new@example.com')
        ->and(Hash::check('second password', $user->password))->toBeTrue();
});

test('says so when nothing changed', function () {
    ownerConfig();
    $this->artisan('fingerprint:owner')->assertSuccessful();

    $this->artisan('fingerprint:owner')->expectsOutput('Owner account already up to date.')->assertSuccessful();
});

test('keeps two-factor settings', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    ownerConfig();
    $this->artisan('fingerprint:owner')->assertSuccessful();

    $user->refresh();
    expect(decrypt($user->two_factor_secret))->toBe('secret')
        ->and($user->two_factor_confirmed_at)->not->toBeNull();
});

test('refuses a plain-text password', function () {
    ownerConfig(['password_hash' => 'correct horse battery staple']);

    $this->artisan('fingerprint:owner')->assertFailed();

    expect(User::count())->toBe(0);
});

test('refuses a hash made with more rounds than the app uses', function () {
    ownerConfig(['password_hash' => password_hash('x', PASSWORD_BCRYPT, ['cost' => config('hashing.bcrypt.rounds') + 1])]);

    $this->artisan('fingerprint:owner')->assertFailed();

    expect(User::count())->toBe(0);
});

test('refuses when a setting is missing or invalid', function (array $overrides) {
    ownerConfig($overrides);

    $this->artisan('fingerprint:owner')->assertFailed();

    expect(User::count())->toBe(0);
})->with([
    'no name' => [['name' => '']],
    'no email' => [['email' => '']],
    'bad email' => [['email' => 'not-an-email']],
    'no hash' => [['password_hash' => '']],
]);

test('never touches anything when there is more than one user', function () {
    User::factory()->count(2)->create();
    ownerConfig();

    $this->artisan('fingerprint:owner')->assertFailed();

    expect(User::where('email', 'owner@example.com')->exists())->toBeFalse();
});
