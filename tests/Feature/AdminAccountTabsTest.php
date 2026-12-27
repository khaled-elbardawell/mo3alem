<?php

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Models\User;

test('account tabs show only teachers or admins and keep legacy role links useful', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'email' => 'admin@example.com']);
    $teacher = User::factory()->create(['email' => 'teacher@example.com']);
    $studentAccount = User::factory()->studentAccount()->create(['email' => 'student@example.com']);

    $this->actingAs($admin)->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee($teacher->email)
        ->assertDontSee($admin->email)
        ->assertDontSee($studentAccount->email)
        ->assertSee('المعلمون')
        ->assertSee('المديرون')
        ->assertSee(route('admin.teachers.create'));

    $this->actingAs($admin)->get(route('admin.users.index', ['tab' => 'admins']))
        ->assertOk()
        ->assertSee($admin->email)
        ->assertDontSee($teacher->email)
        ->assertDontSee($studentAccount->email)
        ->assertSee(route('admin.users.create'));

    $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'admin']))
        ->assertOk()
        ->assertSee($admin->email)
        ->assertDontSee($teacher->email);

    $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'user']))
        ->assertOk()
        ->assertDontSee($studentAccount->email);
});

test('admin creation screen creates an admin and returns to its tab', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->get(route('admin.users.create'))
        ->assertOk()
        ->assertSee('إضافة مدير')
        ->assertSee('name="role" value="admin"', false)
        ->assertDontSee('value="user"', false);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'أدمن جديد',
        'email' => 'new-admin@example.com',
        'password' => 'SecurePass123',
        'password_confirmation' => 'SecurePass123',
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ])->assertRedirect(route('admin.users.index', ['tab' => 'admins']));

    expect(User::where('email', 'new-admin@example.com')->firstOrFail()->role)->toBe(UserRole::Admin);
});
