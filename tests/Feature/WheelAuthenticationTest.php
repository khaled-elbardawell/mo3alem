<?php

use App\Models\User;

test('wheel guest actions use the wheel authentication handoff', function () {
    $loginUrl = route('tools.wheel.auth', ['action' => 'login']);

    $this->get(route('tools.wheel'))
        ->assertOk()
        ->assertSee('href="'.$loginUrl.'"', false)
        ->assertDontSee('href="'.route('login').'"', false)
        ->assertViewHas('wheelConfig', fn (array $config): bool =>
            $config['routes']['login'] === $loginUrl
            && $config['routes']['register'] === route('tools.wheel.auth', ['action' => 'register'])
        );
});

test('wheel authentication handoff remembers the return destination', function (string $action) {
    $this->get(route('tools.wheel.auth', ['action' => $action]))
        ->assertRedirect(route($action))
        ->assertSessionHas('url.intended', route('tools.wheel'));
})->with(['login', 'register']);

test('signing in from the wheel returns to the wheel even after a failed attempt', function () {
    $user = User::factory()->create();

    $this->get(route('tools.wheel.auth', ['action' => 'login']))
        ->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk();

    $this->from(route('login'))->post(route('login'), [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ])->assertSessionHasErrors('email')
        ->assertSessionHas('url.intended', route('tools.wheel'));

    $this->assertGuest();

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('tools.wheel'))
        ->assertSessionMissing('url.intended');

    $this->assertAuthenticatedAs($user);
    $this->get(route('tools.wheel'))->assertOk();
});

test('creating an account from wheel authentication returns to the wheel', function (string $action) {
    $this->get(route('tools.wheel.auth', ['action' => $action]))
        ->assertRedirect(route($action));
    $this->get(route($action))->assertOk();
    $this->get(route('register'))->assertOk();

    $this->post(route('register'), [
        'name' => 'Wheel Teacher',
        'email' => 'wheel-teacher@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('tools.wheel'))
        ->assertSessionMissing('url.intended');

    $this->assertAuthenticated();
})->with(['login', 'register']);

test('wheel authentication handoff rejects unknown actions', function () {
    $this->get('/tools/wheel/auth/logout')->assertNotFound();
});
