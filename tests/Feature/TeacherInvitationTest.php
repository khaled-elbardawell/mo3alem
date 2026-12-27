<?php

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Models\User;
use App\Notifications\General\TeacherInvitation;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('an admin can create a teacher and the invitation contains a working setup link', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->post(route('admin.teachers.store'), [
        'name' => 'معلم جديد',
        'email' => 'invited@example.com',
    ])->assertRedirect(route('admin.users.index', ['tab' => 'teachers']));

    $teacher = User::query()->where('email', 'invited@example.com')->firstOrFail();
    Notification::assertSentTo($teacher, TeacherInvitation::class, function (TeacherInvitation $notification) use ($teacher): bool {
        expect($notification->toMail($teacher)->actionUrl)
            ->toBe(route('teacher-invitations.edit', ['token' => $notification->token, 'email' => $teacher->email]));

        return Password::broker()->tokenExists($teacher, $notification->token);
    });
});

test('an invited teacher can set a password and receives email verification', function () {
    Notification::fake();
    $teacher = User::factory()->unverified()->create(['email' => 'invited@example.com']);
    $token = Password::broker()->createToken($teacher);
    $oldPassword = $teacher->password;

    $this->get(route('teacher-invitations.edit', ['token' => $token, 'email' => $teacher->email]))
        ->assertOk()
        ->assertSee('تعيين كلمة المرور');

    $this->post(route('teacher-invitations.update'), [
        'email' => $teacher->email,
        'token' => $token,
        'password' => 'NewSecurePassword123',
        'password_confirmation' => 'NewSecurePassword123',
    ])->assertRedirect(route('login'));

    expect($teacher->fresh()->password)->not->toBe($oldPassword)
        ->and(Hash::check('NewSecurePassword123', $teacher->fresh()->password))->toBeTrue()
        ->and(Password::broker()->tokenExists($teacher, $token))->toBeFalse();
    Notification::assertSentTo($teacher, VerifyEmail::class);
});

test('invalid and expired invitation tokens cannot change the password', function () {
    Notification::fake();
    $teacher = User::factory()->create();
    $token = Password::broker()->createToken($teacher);
    $originalPassword = $teacher->password;

    $this->get(route('teacher-invitations.edit', ['token' => 'wrong', 'email' => $teacher->email]))
        ->assertNotFound();

    $this->post(route('teacher-invitations.update'), [
        'email' => $teacher->email,
        'token' => 'wrong',
        'password' => 'NewSecurePassword123',
        'password_confirmation' => 'NewSecurePassword123',
    ])->assertSessionHasErrors('email');

    expect($teacher->fresh()->password)->toBe($originalPassword);
    Password::broker()->deleteToken($teacher);
    $this->get(route('teacher-invitations.edit', ['token' => $token, 'email' => $teacher->email]))
        ->assertNotFound();
});

test('invitation links are limited to active teacher accounts and enforce password rules', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $suspendedTeacher = User::factory()->create(['status' => UserStatus::Suspended]);

    foreach ([$admin, $suspendedTeacher] as $account) {
        $token = Password::broker()->createToken($account);
        $this->get(route('teacher-invitations.edit', ['token' => $token, 'email' => $account->email]))
            ->assertNotFound();
        $this->post(route('teacher-invitations.update'), [
            'email' => $account->email,
            'token' => $token,
            'password' => 'NewSecurePassword123',
            'password_confirmation' => 'NewSecurePassword123',
        ])->assertSessionHasErrors('email');
    }

    $teacher = User::factory()->create();
    $token = Password::broker()->createToken($teacher);
    $this->post(route('teacher-invitations.update'), [
        'email' => $teacher->email,
        'token' => $token,
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors('password');
});
