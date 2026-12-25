<?php

use App\Models\Classroom;
use App\Models\Competition;
use App\Models\SavedWheel;
use App\Models\Student;
use App\Models\User;
use App\UserRole;

test('the teacher dashboard starts with competitions and links to all teaching areas', function () {
    $user = User::factory()->create();
    Competition::factory()->for($user)->create(['title' => 'مسابقة العلوم']);
    SavedWheel::factory()->for($user)->create([
        'title' => 'قائمة الصف الخامس',
        'active_title' => 'قائمة الصف الخامس',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertViewIs('users.dashboard')
        ->assertSee('لوحة المعلم')
        ->assertSee('أقسام لوحة المعلم')
        ->assertSee('فتح قائمة لوحة المعلم')
        ->assertSee(route('teacher.classrooms.index'), false)
        ->assertSee('إضافة طلاب إلى صف')
        ->assertSee('id="mobileMenuBtn"', false)
        ->assertSee('مسابقة العلوم')
        ->assertSee(route('user.competitions.show', $user->competitions()->first()), false)
        ->assertDontSee('قائمة الصف الخامس');

    $this->actingAs($user)
        ->get(route('dashboard', ['section' => 'lists']))
        ->assertSuccessful()
        ->assertSee('قائمة الصف الخامس')
        ->assertSee(route('user.saved-wheels.show', $user->savedWheels()->first()), false)
        ->assertDontSee('مسابقة العلوم');
});

test('dashboard competition search and deletion stay scoped to the current user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $matchingCompetition = Competition::factory()->for($user)->create([
        'title' => 'المسابقة الخاصة',
    ]);
    Competition::factory()->for($user)->create(['title' => 'مسابقة أخرى']);
    $otherCompetition = Competition::factory()->for($otherUser)->create([
        'title' => 'المسابقة الخاصة بالمستخدم الآخر',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard', ['search' => 'الخاصة']))
        ->assertSuccessful()
        ->assertSee('المسابقة الخاصة')
        ->assertDontSee('مسابقة أخرى')
        ->assertDontSee('المسابقة الخاصة بالمستخدم الآخر');

    $this->actingAs($user)
        ->delete(route('competitions.destroy', $matchingCompetition))
        ->assertRedirect();

    $this->assertSoftDeleted($matchingCompetition);

    $this->actingAs($user)
        ->delete(route('competitions.destroy', $otherCompetition))
        ->assertForbidden();
});

test('teacher sidebar and summary contain only that teachers resources', function () {
    $teacher = User::factory()->create();
    $otherTeacher = User::factory()->create();
    Classroom::factory()->for($teacher, 'teacher')->create();
    Student::factory()->for($teacher, 'teacher')->create();
    Classroom::factory()->for($otherTeacher, 'teacher')->create();
    Student::factory()->for($otherTeacher, 'teacher')->create();

    $this->actingAs($teacher)->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('summary', ['classrooms' => 1, 'students' => 1, 'competitions' => 0])
        ->assertSee('لوحة المعلم')
        ->assertSee(route('dashboard', ['section' => 'qr']), false)
        ->assertSee(route('teacher.classrooms.index'), false)
        ->assertDontSee(route('admin.users.index'), false);

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('لوحة الإدارة')
        ->assertSee(route('admin.users.index'), false);
});
