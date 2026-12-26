<?php

use App\Models\User;

test('smart board guest actions remember the board when opening authentication', function () {
    $loginUrl = route('tools.smart-board.auth', ['action' => 'login']);

    $this->get(route('tools.smart-board'))
        ->assertOk()
        ->assertSee('href="'.$loginUrl.'"', false)
        ->assertDontSee('href="'.route('login').'"', false)
        ->assertViewHas('smartBoardConfig', fn (array $config): bool =>
            $config['routes']['login'] === $loginUrl
            && $config['routes']['register'] === route('tools.smart-board.auth', ['action' => 'register'])
        );
});

test('smart board authentication handoff remembers a fixed local return destination', function (string $action) {
    $this->get(route('tools.smart-board.auth', ['action' => $action, 'redirect' => 'https://example.com']))
        ->assertRedirect(route($action))
        ->assertSessionHas('url.intended', route('tools.smart-board'));
})->with(['login', 'register']);

test('signing in from the smart board returns to the board after a failed attempt', function () {
    $user = User::factory()->create();

    $this->get(route('tools.smart-board.auth', ['action' => 'login']))
        ->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk();

    $this->from(route('login'))->post(route('login'), [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ])->assertSessionHasErrors('email')
        ->assertSessionHas('url.intended', route('tools.smart-board'));

    $this->assertGuest();

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('tools.smart-board'))
        ->assertSessionMissing('url.intended');

    $this->assertAuthenticatedAs($user);
    $this->get(route('tools.smart-board'))->assertOk();
});

test('creating an account from smart board authentication returns to the board', function (string $action) {
    $this->get(route('tools.smart-board.auth', ['action' => $action]))
        ->assertRedirect(route($action));
    $this->get(route($action))->assertOk();
    $this->get(route('register'))->assertOk();

    $this->post(route('register'), [
        'name' => 'Board Teacher',
        'email' => 'board-teacher@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('tools.smart-board'))
        ->assertSessionMissing('url.intended');

    $this->assertAuthenticated();
})->with(['login', 'register']);

test('smart board authentication rejects unknown actions', function () {
    $this->get('/tools/smart-board/auth/logout')->assertNotFound();
});
