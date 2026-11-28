<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;

/*
 * Story 22: CI rebuilds the published demo by calling one address with a
 * token (docs/decisions/0007-publishing-the-demo.md).
 */

beforeEach(function () {
    config(['fingerprint.demo' => true, 'fingerprint.deploy_token' => 'correct-token']);
});

test('the right token resets the demo', function () {
    // The reset itself (story 21) rebuilds the tables, which cannot run
    // inside a test's transaction; here only the call is checked.
    Artisan::shouldReceive('call')->once()
        ->withArgs(function (string $command, array $arguments, BufferedOutput $output) {
            $output->writeln('The demo is reset.');

            return $command === 'fingerprint:demo-reset' && $arguments === [];
        })
        ->andReturn(0);

    $this->withToken('correct-token')
        ->postJson(route('deploy.reset'))
        ->assertOk()
        ->assertExactJson(['ok' => true, 'output' => 'The demo is reset.']);
});

test('a copy that is not the demo has no reset address', function () {
    config(['fingerprint.demo' => false]);
    Artisan::shouldReceive('call')->never();

    $this->withToken('correct-token')->postJson(route('deploy.reset'))->assertNotFound();
});

test('it hides itself from a wrong or missing token', function (?string $token) {
    Artisan::shouldReceive('call')->never();

    $request = $token === null ? $this : $this->withToken($token);

    $request->postJson(route('deploy.reset'))->assertNotFound();
})->with([
    'wrong token' => 'wrong-token',
    'no token' => null,
]);

test('it is off when no token is set', function () {
    config(['fingerprint.deploy_token' => '']);
    Artisan::shouldReceive('call')->never();

    $this->withToken('')->postJson(route('deploy.reset'))->assertNotFound();
});

test('it reports a reset that fails', function () {
    Artisan::shouldReceive('call')->once()
        ->withArgs(function (string $command, array $arguments, BufferedOutput $output) {
            $output->writeln('Nothing was changed.');

            return true;
        })
        ->andReturn(1);

    $this->withToken('correct-token')
        ->postJson(route('deploy.reset'))
        ->assertStatus(500)
        ->assertJson(['ok' => false, 'output' => 'Nothing was changed.']);
});

test('it reports only the exception\'s class when the reset throws', function () {
    Artisan::shouldReceive('call')->once()->andThrow(new RuntimeException('details about the host'));

    $this->withToken('correct-token')
        ->postJson(route('deploy.reset'))
        ->assertStatus(500)
        ->assertExactJson(['ok' => false, 'error' => 'RuntimeException', 'code' => null]);
});

test('it reports the driver code, not the message, for a database error', function () {
    $pdo = new PDOException("SQLSTATE[HY000] [1045] Access denied for user 'some-user'");
    $pdo->errorInfo = ['HY000', 1045, "Access denied for user 'some-user'"];

    Artisan::shouldReceive('call')->once()->andThrow(
        new QueryException('mariadb', 'select 1', [], $pdo),
    );

    $this->withToken('correct-token')
        ->postJson(route('deploy.reset'))
        ->assertStatus(500)
        ->assertExactJson(['ok' => false, 'error' => 'QueryException', 'code' => 1045])
        ->assertDontSee('some-user');
});

test('it only takes POST', function () {
    $this->withToken('correct-token')
        ->getJson(route('deploy.reset'))
        ->assertMethodNotAllowed();
});

test('it is limited to five calls a minute', function () {
    foreach (range(1, 5) as $attempt) {
        $this->withToken('wrong-token')->postJson(route('deploy.reset'))->assertNotFound();
    }

    $this->withToken('wrong-token')->postJson(route('deploy.reset'))->assertTooManyRequests();
});

test('it starts no session and sets no cookies', function () {
    Artisan::shouldReceive('call')->once()->andReturn(0);

    $this->withToken('correct-token')
        ->postJson(route('deploy.reset'))
        ->assertOk()
        ->assertCookieMissing(config('session.cookie'))
        ->assertCookieMissing('XSRF-TOKEN');
});

test('a shared link shows a picture and a line about the app', function () {
    $html = $this->get(route('login'))->assertOk()->getContent();

    expect($html)
        ->toContain('<meta property="og:title" content="Fingerprint')
        ->toContain('<meta property="og:image" content="'.asset('og.jpg').'">')
        ->toContain('<meta name="twitter:card" content="summary_large_image">');

    [$width, $height] = getimagesize(public_path('og.jpg'));

    expect([$width, $height])->toBe([1200, 630]);
});
