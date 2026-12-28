<?php

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Models\AdminAuditLog;
use App\Models\Certificate;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\QrCode;
use App\Models\ShortLink;
use App\Models\SmartBoard;
use App\Models\Student;
use App\Models\TypingChallenge;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;

test('email verification routes and registration notifications are disabled', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    event(new Registered($user));

    expect($user)->not->toBeInstanceOf(MustVerifyEmail::class);
    foreach (['verification.notice', 'verification.send', 'verification.verify'] as $route) {
        expect(Route::has($route))->toBeFalse();
    }
    Notification::assertNothingSent();
});

test('teacher creation requires a valid confirmed password', function (array $passwordData) {
    Notification::fake();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->actingAs($admin)->postJson(route('admin.teachers.store'), [
        'name' => 'Teacher', 'email' => 'teacher@example.com', ...$passwordData,
    ])->assertUnprocessable()->assertJsonValidationErrors('password');
    expect(User::where('email', 'teacher@example.com')->exists())->toBeFalse();
    Notification::assertNothingSent();
})->with([
    'missing' => [[]],
    'short' => [['password' => 'short', 'password_confirmation' => 'short']],
    'mismatch' => [['password' => 'TeacherPassword123', 'password_confirmation' => 'different']],
]);

test('teachers cannot create accounts or reset another accounts password', function () {
    $teacher = User::factory()->create();
    $other = User::factory()->create();
    $originalPassword = $other->password;
    $this->actingAs($teacher)->postJson(route('admin.teachers.store'), [])->assertForbidden();
    $this->putJson(route('admin.users.update', $other), [
        'password' => 'ChangedPassword123', 'password_confirmation' => 'ChangedPassword123',
    ])->assertForbidden();
    expect($other->fresh()->password)->toBe($originalPassword);
});

test('administrators can reset existing teacher passwords without mail and invalidate old sessions and setup links', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $teacher = User::factory()->unverified()->create(['must_change_password' => true]);
    $rememberToken = $teacher->remember_token;
    $invitationToken = Password::broker()->createToken($teacher);
    DB::table(config('session.table', 'sessions'))->insert([
        'id' => 'old-teacher-session', 'user_id' => $teacher->id,
        'payload' => '', 'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)->put(route('admin.users.update', $teacher), [
        'name' => $teacher->name, 'email' => $teacher->email,
        'role' => 'teacher', 'status' => 'active',
        'password' => 'NewTeacherPassword123', 'password_confirmation' => 'NewTeacherPassword123',
    ])->assertSessionHasNoErrors()->assertRedirect();
    $teacher->refresh();
    expect(Hash::check('NewTeacherPassword123', $teacher->password))->toBeTrue()
        ->and($teacher->must_change_password)->toBeFalse()
        ->and($teacher->email_verified_at)->toBeNull()
        ->and($teacher->remember_token)->not->toBe($rememberToken)
        ->and(Password::broker()->tokenExists($teacher, $invitationToken))->toBeFalse()
        ->and(DB::table(config('session.table', 'sessions'))->where('user_id', $teacher->id)->exists())->toBeFalse();
    $audit = AdminAuditLog::where('action', 'user.updated')->sole();
    expect($audit->after_values)->not->toHaveKey('password')->not->toHaveKey('remember_token');
    Notification::assertNothingSent();
    $this->post(route('logout'));
    $this->post(route('login'), ['email' => $teacher->email, 'password' => 'NewTeacherPassword123'])
        ->assertRedirectToRoute('dashboard');
    $this->get(route('dashboard'))->assertSuccessful();
});

test('blank password fields preserve the existing password and email changes send no mail', function () {
    Notification::fake();
    $teacher = User::factory()->create();
    $originalPassword = $teacher->password;
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
        ->put(route('admin.users.update', $teacher), [
            'name' => $teacher->name, 'email' => 'changed@example.com', 'role' => 'teacher', 'status' => 'active',
            'password' => '', 'password_confirmation' => '',
        ])->assertSessionHasNoErrors()->assertRedirect();
    expect($teacher->fresh()->password)->toBe($originalPassword)
        ->and($teacher->fresh()->email)->toBe('changed@example.com')
        ->and($teacher->fresh()->email_verified_at)->toBeNull();
    Notification::assertNothingSent();
});

test('password resets reject mismatched confirmation without changing credentials', function () {
    $teacher = User::factory()->create();
    $originalPassword = $teacher->password;
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
        ->putJson(route('admin.users.update', $teacher), [
            'name' => $teacher->name, 'email' => $teacher->email, 'role' => 'teacher', 'status' => 'active',
            'password' => 'NewPassword123', 'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    expect($teacher->fresh()->password)->toBe($originalPassword);
});

test('tool save permissions depend on role and account state rather than email verification', function (UserRole $role, UserStatus $status, bool $allowed) {
    $user = User::factory()->unverified()->create(['role' => $role, 'status' => $status]);
    $this->actingAs($user);
    foreach ([
        Classroom::class, Student::class, TypingChallenge::class,
        Competition::class, QrCode::class, Certificate::class,
        ShortLink::class, SmartBoard::class,
    ] as $model) {
        expect(Gate::forUser($user)->allows('create', $model))->toBe($allowed);
    }
    foreach ([
        ['tools.wheel', 'wheelConfig'], ['tools.qr', 'qrConfig'],
        ['tools.certificates', 'certificateConfig'], ['tools.smart-board', 'smartBoardConfig'],
    ] as [$route, $configuration]) {
        $response = $this->get(route($route))->assertSuccessful()
            ->assertViewHas($configuration, fn (array $config): bool => $config['canSave'] === $allowed && ! $config['verified'])
            ->assertDontSee('/email/verify');

        if (getenv('EMAIL_INDEPENDENT_BROWSER_FIXTURES') && $role === UserRole::Teacher && $allowed) {
            File::ensureDirectoryExists(storage_path('framework/testing/email-independent'));
            File::put(storage_path('framework/testing/email-independent/'.$route.'.html'), $response->getContent());
        }
    }
})->with([
    [UserRole::Teacher, UserStatus::Active, true],
    [UserRole::Admin, UserStatus::Active, true],
    [UserRole::User, UserStatus::Active, false],
    [UserRole::Teacher, UserStatus::Suspended, false],
    [UserRole::Admin, UserStatus::Suspended, false],
]);
