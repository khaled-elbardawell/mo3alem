<?php

use App\Models\Classroom;
use App\Models\SavedWheel;
use App\Models\Student;
use App\Models\User;
use App\Notifications\TeacherInvitation;
use App\UserRole;
use App\UserStatus;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('legacy user accounts become teachers without changing their identity or saved content', function () {
    $user = User::factory()->studentAccount()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $wheel = SavedWheel::factory()->for($user)->create();
    $password = $user->password;

    (require database_path('migrations/2026_12_24_221218_migrate_existing_users_to_teachers.php'))->up();

    expect($user->fresh()->role)->toBe(UserRole::Teacher)
        ->and($user->fresh()->password)->toBe($password)
        ->and($wheel->fresh()->user_id)->toBe($user->id)
        ->and($admin->fresh()->role)->toBe(UserRole::Admin);
});

test('public registration creates teachers even when a different role is submitted', function () {
    $this->post(route('register'), [
        'name' => 'معلم جديد',
        'email' => 'teacher@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ])->assertRedirect(route('home'));

    expect(User::where('email', 'teacher@example.com')->firstOrFail()->role)->toBe(UserRole::Teacher);

    $this->post(route('logout'))->assertRedirect(route('home'));

    $this->post(route('register'), [
        'name' => 'معلمة جديدة',
        'email' => 'teacher2@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'user',
    ])->assertRedirect(route('home'));

    expect(User::where('email', 'teacher2@example.com')->firstOrFail()->role)->toBe(UserRole::Teacher);
});

test('admin creates and reinvites a teacher and may suspend their account', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->post(route('admin.teachers.store'), [
        'name' => 'معلم',
        'email' => 'invite@example.com',
    ])->assertRedirect(route('admin.users.index', ['tab' => 'teachers']));

    $teacher = User::where('email', 'invite@example.com')->firstOrFail();
    expect($teacher->role)->toBe(UserRole::Teacher);
    Notification::assertSentTo($teacher, TeacherInvitation::class, fn (TeacherInvitation $notification): bool => Password::broker()->tokenExists($teacher, $notification->token));

    $this->actingAs($admin)->post(route('admin.users.invite', $teacher))->assertRedirect();
    Notification::assertSentToTimes($teacher, TeacherInvitation::class, 2);

    DB::table(config('session.table', 'sessions'))->insert([
        'id' => 'teacher-session', 'user_id' => $teacher->id, 'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest', 'payload' => '', 'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)->put(route('admin.users.update', $teacher), [
        'name' => $teacher->name, 'email' => $teacher->email,
        'role' => 'teacher', 'status' => 'suspended',
    ])->assertRedirect();

    expect($teacher->fresh()->status)->toBe(UserStatus::Suspended)
        ->and(DB::table(config('session.table', 'sessions'))->where('user_id', $teacher->id)->exists())->toBeFalse();
});

test('admin may safely delete and restore a teacher without losing their classrooms', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();

    $this->actingAs($admin)->delete(route('admin.users.destroy', $teacher))->assertRedirect();
    $this->assertSoftDeleted($teacher);
    $this->assertNotSoftDeleted($classroom);

    $this->actingAs($admin)->patch(route('admin.users.restore', $teacher))->assertRedirect();
    $this->assertNotSoftDeleted($teacher->fresh());
    expect($classroom->fresh()->teacher_id)->toBe($teacher->id);
});

test('a teacher manages a student across two of their classrooms', function () {
    $teacher = User::factory()->create();
    $first = Classroom::factory()->for($teacher, 'teacher')->create();
    $second = Classroom::factory()->for($teacher, 'teacher')->create();

    $this->actingAs($teacher)->post(route('teacher.students.store'), [
        'name' => 'أحمد', 'classroom_id' => $first->id,
    ])->assertRedirect(route('teacher.classrooms.show', $first));

    $student = $teacher->students()->firstOrFail();
    $this->actingAs($teacher)->post(route('teacher.classrooms.students.store', $second), [
        'student_id' => $student->id,
    ])->assertRedirect();

    expect($student->classrooms()->count())->toBe(2);

    $this->actingAs($teacher)->delete(route('teacher.classrooms.students.destroy', [$first, $student]))->assertRedirect();
    expect($student->classrooms()->count())->toBe(1);

    $this->actingAs($teacher)->delete(route('teacher.students.destroy', $student))->assertRedirect();
    $this->assertSoftDeleted($student);
    $this->actingAs($teacher)->patch(route('teacher.students.restore', $student))->assertRedirect();
    $this->assertNotSoftDeleted($student->fresh());
    expect($student->classrooms()->count())->toBe(1);
});

test('deleting a classroom leaves its students available in the teacher roster', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $student = Student::factory()->for($teacher, 'teacher')->create();
    $classroom->students()->attach($student->id, ['teacher_id' => $teacher->id]);

    $this->actingAs($teacher)->delete(route('teacher.classrooms.destroy', $classroom))->assertRedirect();
    $this->assertSoftDeleted($classroom);
    $this->assertNotSoftDeleted($student);

    $this->actingAs($teacher)->patch(route('teacher.classrooms.restore', $classroom))->assertRedirect();
    expect($classroom->students()->count())->toBe(1);
});

test('teacher and admin screens render with their new management links', function () {
    $teacher = User::factory()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $student = Student::factory()->for($teacher, 'teacher')->create();

    $this->actingAs($teacher)->get(route('teacher.classrooms.index'))->assertOk()->assertSee('صفوفي');
    $this->actingAs($teacher)->get(route('teacher.classrooms.show', $classroom))->assertOk()->assertSee('استيراد طلاب');
    $this->actingAs($teacher)->get(route('teacher.students.index'))->assertOk()->assertSee($student->name);
    $this->actingAs($admin)->get(route('admin.teachers.create'))->assertOk()->assertSee('إضافة معلم');
    $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'teacher']))->assertOk()->assertSee($teacher->email)->assertDontSee($admin->email);
});

test('teacher resources and links reject other teachers and student accounts', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $classroom = Classroom::factory()->for($owner, 'teacher')->create();
    $student = Student::factory()->for($owner, 'teacher')->create();

    $this->actingAs($other)->get(route('teacher.classrooms.show', $classroom))->assertForbidden();
    $this->actingAs($other)->get(route('teacher.students.edit', $student))->assertForbidden();
    $this->actingAs($other)->post(route('teacher.classrooms.students.store', $classroom), ['student_id' => $student->id])->assertForbidden();
    $this->actingAs($other)->post(route('teacher.classrooms.students.store', Classroom::factory()->for($other, 'teacher')->create()), ['student_id' => $student->id])->assertSessionHasErrors('student_id');

    $studentAccount = User::factory()->studentAccount()->create();
    $this->actingAs($studentAccount)->get(route('teacher.classrooms.index'))->assertForbidden();
    $this->actingAs($studentAccount)->post(route('saved-wheels.store'), ['title' => 'قائمة', 'names' => []])->assertForbidden();
    $this->actingAs($studentAccount)->getJson(route('qr-codes.index'))->assertForbidden();
    $this->actingAs($studentAccount)->getJson(route('certificates.index'))->assertForbidden();
    $this->actingAs($studentAccount)->getJson(route('smart-boards.index'))->assertForbidden();
    $this->actingAs($studentAccount)->postJson(route('short-links.store'))->assertForbidden();
});

test('the database rejects linking a student to a classroom owned by another teacher', function () {
    $firstTeacher = User::factory()->create();
    $otherTeacher = User::factory()->create();
    $classroom = Classroom::factory()->for($firstTeacher, 'teacher')->create();
    $student = Student::factory()->for($otherTeacher, 'teacher')->create();

    expect(fn () => DB::table('classroom_student')->insert([
        'teacher_id' => $firstTeacher->id,
        'classroom_id' => $classroom->id,
        'student_id' => $student->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
