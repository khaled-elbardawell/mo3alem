<?php

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('an admin creates a teacher with a usable password and sends no email', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->actingAs($admin)->get(route('admin.teachers.create'))->assertSuccessful()
        ->assertSee('name="password"', false)->assertSee('name="password_confirmation"', false);
    $this->post(route('admin.teachers.store'), [
        'name' => 'معلم جديد', 'email' => 'TEACHER@EXAMPLE.COM',
        'password' => 'TeacherPassword123', 'password_confirmation' => 'TeacherPassword123',
        'role' => UserRole::Admin->value,
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index', ['tab' => 'teachers']));
    $teacher = User::where('email', 'teacher@example.com')->sole();
    expect($teacher->role)->toBe(UserRole::Teacher)
        ->and($teacher->email_verified_at)->toBeNull()
        ->and(Hash::check('TeacherPassword123', $teacher->password))->toBeTrue();
    Notification::assertNothingSent();
    $this->post(route('logout'));
    $this->post(route('login'), ['email' => $teacher->email, 'password' => 'TeacherPassword123'])
        ->assertRedirectToRoute('dashboard');
    $this->get(route('teacher.classrooms.index'))->assertSuccessful();
    $this->postJson(route('teacher.classrooms.store'), ['name' => 'صفي الأول'])->assertCreated();
});

test('a previously invited teacher can set a password without email verification', function () {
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
    Notification::assertNothingSent();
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
