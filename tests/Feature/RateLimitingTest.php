<?php

use App\Models\ApiClient;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\RateLimiter;

test('resource creation retains separate minute and daily caller budgets', function (string $name, int $minute, int $day) {
    $request = Request::create('/', server: ['REMOTE_ADDR' => '192.0.2.10']);
    $request->setUserResolver(fn () => User::factory()->make(['id' => 42]));
    $limits = RateLimiter::limiter($name)($request);

    expect($limits)->toHaveCount(2)
        ->and($limits[0]->key)->toBe('minute:42')
        ->and($limits[0]->maxAttempts)->toBe($minute)
        ->and($limits[0]->decaySeconds)->toBe(60)
        ->and($limits[1]->key)->toBe('day:42')
        ->and($limits[1]->maxAttempts)->toBe($day)
        ->and($limits[1]->decaySeconds)->toBe(86400);

    $request->setUserResolver(fn () => null);
    expect(RateLimiter::limiter($name)($request)[0]->key)->toBe('minute:192.0.2.10');
})->with([
    ['competition-creation', 5, 30],
    ['qr-code-creation', 10, 100],
    ['short-link-creation', 10, 100],
    ['certificate-creation', 10, 100],
    ['smart-board-creation', 10, 100],
    ['smart-board-session-creation', 5, 50],
]);

test('public limits retain per-IP minute and hourly windows', function (string $name, int $minute, int $hour) {
    $request = Request::create('/', server: ['REMOTE_ADDR' => '192.0.2.10']);
    $limits = RateLimiter::limiter($name)($request);

    expect($limits[0]->key)->toBe('minute:192.0.2.10')
        ->and($limits[0]->maxAttempts)->toBe($minute)
        ->and($limits[0]->decaySeconds)->toBe(60)
        ->and($limits[1]->key)->toBe('hour:192.0.2.10')
        ->and($limits[1]->maxAttempts)->toBe($hour)
        ->and($limits[1]->decaySeconds)->toBe(3600);
})->with([
    ['social-authentication', 10, 50],
    ['qr-redirect', 120, 2000],
    ['short-link-redirect', 120, 2000],
]);

test('typing entry protects the student session and shared classroom network separately', function () {
    $request = Request::create('/', server: ['REMOTE_ADDR' => '192.0.2.20']);
    $request->setLaravelSession(app('session.store'));
    $limits = RateLimiter::limiter('typing-entry')($request);

    expect($limits[0]->key)->toBe('session:'.$request->session()->getId())
        ->and($limits[0]->maxAttempts)->toBe(15)
        ->and($limits[1]->key)->toBe('network:192.0.2.20')
        ->and($limits[1]->maxAttempts)->toBe(600);
});

test('board response limits are isolated by public session code', function () {
    $request = Request::create('/smart-board-sessions/ABC123/responses', 'POST', server: ['REMOTE_ADDR' => '192.0.2.30']);
    $route = new Route('POST', 'smart-board-sessions/{smartBoardSession}/responses', fn () => null);
    $route->bind($request);
    $request->setRouteResolver(fn () => $route);
    $limit = RateLimiter::limiter('smart-board-responses')($request);

    expect($limit)->toBeInstanceOf(Limit::class)
        ->and($limit->key)->toBe('192.0.2.30:ABC123')
        ->and($limit->maxAttempts)->toBe(20);
});

test('trusted API budgets are scoped to the client identity', function () {
    $request = Request::create('/api/v1/users', 'POST');
    $request->setUserResolver(fn () => ApiClient::factory()->make(['id' => 7]));
    $limits = RateLimiter::limiter('trusted-user-creation')($request);

    expect($limits[0]->key)->toBe('minute:api-client:7')
        ->and($limits[0]->maxAttempts)->toBe(30)
        ->and($limits[1]->key)->toBe('day:api-client:7')
        ->and($limits[1]->maxAttempts)->toBe(1000);
});

test('configured budgets are used by the registered limiter', function () {
    config(['general.rate_limits.competition-creation.minute' => 2]);
    $request = Request::create('/', server: ['REMOTE_ADDR' => '192.0.2.40']);

    expect(RateLimiter::limiter('competition-creation')($request)[0]->maxAttempts)->toBe(2);
});

test('resource limits enforce throttling independently for each signed-in user', function () {
    config(['general.rate_limits.competition-creation.minute' => 2]);
    app('router')->post('/_tests/creation-budget', fn () => response()->noContent())
        ->middleware(['web', 'auth', 'throttle:competition-creation']);

    $this->actingAs(User::factory()->create());
    $this->post('/_tests/creation-budget')->assertNoContent();
    $this->post('/_tests/creation-budget')->assertNoContent();
    $this->post('/_tests/creation-budget')->assertTooManyRequests();

    $this->actingAs(User::factory()->create());
    $this->post('/_tests/creation-budget')->assertNoContent();
});
