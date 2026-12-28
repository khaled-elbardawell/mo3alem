<?php

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('a guest may register without email verification', function () {
    Notification::fake();

    $response = $this->post(route('register'), [
        'name' => 'أحمد',
        'email' => 'ahmad@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::query()->where('email', 'ahmad@example.com')->firstOrFail();

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertNotSentTo($user, VerifyEmail::class);
});

test('an active user may login and a suspended user may not', function () {
    $activeUser = User::factory()->create();
    $suspendedUser = User::factory()->create(['status' => UserStatus::Suspended]);

    $this->post(route('login'), [
        'email' => $activeUser->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->post(route('logout'))->assertRedirect(route('home'));

    $this->post(route('login'), [
        'email' => $suspendedUser->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('admins open the admin dashboard and student accounts keep the public destination', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $studentAccount = User::factory()->studentAccount()->create();

    $this->post(route('login'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->post(route('logout'))->assertRedirect(route('home'));

    $this->post(route('login'), [
        'email' => $studentAccount->email,
        'password' => 'password',
    ])->assertRedirect(route('home'));
});

test('a user with a temporary password must change it before using protected features', function () {
    $user = User::factory()->create();
    $user->forceFill(['must_change_password' => true])->save();

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('profile.edit'));

    $this->get(route('dashboard'))
        ->assertRedirect(route('profile.edit'));

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('يجب تغيير كلمة المرور المؤقتة');

    $this->from(route('profile.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'NewSecurePassword123',
            'password_confirmation' => 'NewSecurePassword123',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->must_change_password)->toBeFalse()
        ->and(Hash::check('NewSecurePassword123', $user->fresh()->password))->toBeTrue();
});

test('password reset routes are disabled because email delivery is unavailable', function () {
    expect(app('router')->getRoutes()->getByName('password.request'))->toBeNull()
        ->and(app('router')->getRoutes()->getByName('password.email'))->toBeNull()
        ->and(app('router')->getRoutes()->getByName('password.reset'))->toBeNull()
        ->and(app('router')->getRoutes()->getByName('password.update'))->toBeNull();
});

test('profile email changes are rejected without affecting verification', function (bool $verified) {
    Notification::fake();
    $user = User::factory()->create(['email_verified_at' => $verified ? now() : null]);
    $originalEmail = $user->email;
    $verifiedAt = $user->email_verified_at;

    $this->actingAs($user)
        ->putJson(route('user-profile-information.update'), [
            'name' => 'Changed name',
            'email' => 'changed@example.com',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect($user->fresh()->email)->toBe($originalEmail)
        ->and($user->fresh()->email_verified_at?->toAtomString())->toBe($verifiedAt?->toAtomString())
        ->and($user->fresh()->name)->toBe($user->name);
    Notification::assertNothingSent();
})->with([true, false]);

test('profile names can be updated without changing the email or verification', function (bool $includeEmail) {
    Notification::fake();
    $user = User::factory()->create();
    $verifiedAt = $user->email_verified_at;

    $this->actingAs($user)->from(route('profile.edit'))
        ->put(route('user-profile-information.update'), [
            'name' => 'Updated name',
            ...($includeEmail ? ['email' => $user->email] : []),
        ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('Updated name')
        ->and($user->fresh()->email)->toBe($user->email)
        ->and($user->fresh()->email_verified_at->toAtomString())->toBe($verifiedAt->toAtomString());
    Notification::assertNothingSent();
})->with([true, false]);

test('profile email is read only and never displays a submitted replacement', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['_old_input' => ['email' => 'replacement@example.com']])
        ->get(route('profile.edit'))->assertOk()
        ->assertSee('value="'.$user->email.'" readonly', false)
        ->assertDontSee('name="email"', false)
        ->assertDontSee('replacement@example.com')
        ->assertSee('البريد الإلكتروني ثابت ولا يمكن تعديله.');
});

test('authentication routes are handled by Fortify', function () {
    expect(app('router')->getRoutes()->getByName('login')?->getActionName())
        ->toContain('Laravel\\Fortify');
    expect(app('router')->getRoutes()->getByName('register.store')?->getActionName())
        ->toContain('Laravel\\Fortify');
});

test('Fortify authentication pages render successfully', function () {
    $this->get(route('login'))->assertOk();
    $this->get(route('register'))->assertOk();

    $this->get(route('login'))
        ->assertDontSee('نسيت كلمة السر؟');

    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertOk();
});
