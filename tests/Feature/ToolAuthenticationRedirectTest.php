<?php

use App\Models\User;

dataset('tool authentication destinations', [
    'wheel' => ['tools.wheel'],
    'QR codes' => ['tools.qr'],
    'certificates' => ['tools.certificates'],
    'short links' => ['tools.short-url'],
    'smart board' => ['tools.smart-board'],
]);

test('tool authentication only uses the configured destination', function (string $destination, string $action) {
    $this->get(route($destination.'.auth', [
        'action' => $action,
        'toolRoute' => 'admin.dashboard',
        'redirect' => 'https://example.com/untrusted',
    ]))
        ->assertRedirect(route($action))
        ->assertSessionHas('url.intended', route($destination));
})->with('tool authentication destinations')->with(['login', 'register']);

test('each tool rejects unsupported authentication actions', function (string $destination) {
    $this->get(route($destination.'.auth', ['action' => 'logout']))->assertNotFound();
})->with('tool authentication destinations');

test('each tool restores its destination after successful login', function (string $destination) {
    $user = User::factory()->create();

    $this->get(route($destination.'.auth', ['action' => 'login']))->assertRedirect(route('login'));
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route($destination))
        ->assertSessionMissing('url.intended');

    $this->assertAuthenticatedAs($user);
})->with('tool authentication destinations');
