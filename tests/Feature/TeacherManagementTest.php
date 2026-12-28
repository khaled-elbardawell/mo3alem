<?php

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

test('classroom addition controls follow the sixty student capacity regardless of search results', function (UserRole $role) {
    $teacher = User::factory()->create(['role' => $role]);
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $students = Student::factory()->count(59)->for($teacher, 'teacher')->create();
    $classroom->students()->attach($students->modelKeys(), ['teacher_id' => $teacher->id]);
    $this->actingAs($teacher);

    $assertAdditionControls = function (bool $full) use ($classroom): void {
        $response = $this->get(route('teacher.classrooms.show', [$classroom, 'search' => 'No matching students']))
            ->assertSuccessful()
            ->assertViewHas('students', fn (LengthAwarePaginator $students): bool => $students->total() === 0)
            ->assertSee(($full ? '60' : '59').' طالبًا من أصل 60');
        $notice = 'وصل الصف إلى الحد الأقصى (60 طالبًا).';
        if ($full) {
            $response->assertSee($notice);
        } else {
            $response->assertDontSee($notice);
        }

        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new DOMXPath($document);
        $controls = $xpath->query('//*[@id="student-name" or @id="students-file"] | //form[.//*[@id="student-name" or @id="students-file"]]/button');
        expect($controls)->toHaveCount(4);
        foreach ($controls as $control) {
            expect($control->hasAttribute('disabled'))->toBe($full);
        }
    };

    $assertAdditionControls(false);
    $studentId = $this->postJson(route('teacher.classrooms.students.store', $classroom), ['name' => 'الطالب الستون'])
        ->assertCreated()->json('data.id');
    $assertAdditionControls(true);
    $this->deleteJson(route('teacher.classrooms.students.destroy', [$classroom, $studentId]))->assertSuccessful();
    $assertAdditionControls(false);
})->with([UserRole::Teacher, UserRole::Admin]);

test('legacy user accounts become teachers without changing their identity or saved content', function () {
    $user = User::factory()->studentAccount()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $competition = Competition::factory()->for($user)->create();
    $password = $user->password;

    (require database_path('migrations/2026_12_24_221218_migrate_existing_users_to_teachers.php'))->up();

    expect($user->fresh()->role)->toBe(UserRole::Teacher)
        ->and($user->fresh()->password)->toBe($password)
        ->and($competition->fresh()->user_id)->toBe($user->id)
        ->and($admin->fresh()->role)->toBe(UserRole::Admin);
});

test('public registration creates teachers even when a different role is submitted', function () {
    $this->post(route('register'), [
        'name' => 'معلم جديد',
        'email' => 'teacher@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ])->assertRedirect(route('dashboard'));

    expect(User::where('email', 'teacher@example.com')->firstOrFail()->role)->toBe(UserRole::Teacher);

    $this->post(route('logout'))->assertRedirect(route('home'));

    $this->post(route('register'), [
        'name' => 'معلمة جديدة',
        'email' => 'teacher2@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'user',
    ])->assertRedirect(route('dashboard'));

    expect(User::where('email', 'teacher2@example.com')->firstOrFail()->role)->toBe(UserRole::Teacher);
});

test('admin creates a teacher without invitations and may suspend their account', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->post(route('admin.teachers.store'), [
        'name' => 'معلم',
        'email' => 'invite@example.com',
        'password' => 'TeacherPassword123',
        'password_confirmation' => 'TeacherPassword123',
    ])->assertRedirect(route('admin.users.index', ['tab' => 'teachers']));

    $teacher = User::where('email', 'invite@example.com')->firstOrFail();
    expect($teacher->role)->toBe(UserRole::Teacher);
    Notification::assertNothingSent();

    $this->actingAs($admin)->post(route('admin.users.invite', $teacher))->assertRedirectToRoute('admin.users.edit', $teacher);
    Notification::assertNothingSent();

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

    $this->actingAs($teacher)->post(route('teacher.classrooms.students.store', $first), [
        'name' => 'أحمد',
    ])->assertRedirect(route('teacher.classrooms.show', $first));

    $student = $teacher->students()->firstOrFail();
    $this->actingAs($teacher)->post(route('teacher.classrooms.students.attach', $second), [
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

test('teachers add and edit students only from a classroom', function () {
    $teacher = User::factory()->create();
    $this->actingAs($teacher)->post(route('teacher.classrooms.store'), ['name' => 'الصف الخامس'])->assertRedirect();
    $classroom = $teacher->classrooms()->firstOrFail();
    $otherClassroom = Classroom::factory()->for($teacher, 'teacher')->create();

    $this->actingAs($teacher)->get(route('teacher.classrooms.show', $classroom))
        ->assertOk()
        ->assertSee('إضافة طالب يدويًا')
        ->assertSee('استيراد طلاب من ملف')
        ->assertDontSee('سجل الطلاب');

    $this->actingAs($teacher)->post(route('teacher.classrooms.students.store', $classroom), ['name' => 'ليلى'])
        ->assertRedirect(route('teacher.classrooms.show', $classroom));

    $student = $classroom->students()->firstOrFail();
    expect($student->name)->toBe('ليلى');

    $this->actingAs($teacher)->get(route('teacher.classrooms.students.edit', [$classroom, $student]))->assertOk();
    $this->actingAs($teacher)->put(route('teacher.classrooms.students.update', [$classroom, $student]), ['name' => 'ليلى أحمد'])
        ->assertRedirect(route('teacher.classrooms.show', $classroom));
    expect($student->fresh()->name)->toBe('ليلى أحمد');

    $this->actingAs($teacher)->get(route('teacher.classrooms.students.edit', [$otherClassroom, $student]))->assertNotFound();
    $this->actingAs($teacher)->put(route('teacher.classrooms.students.update', [$otherClassroom, $student]), ['name' => 'اسم آخر'])
        ->assertForbidden();
    expect($student->fresh()->name)->toBe('ليلى أحمد');

    $this->actingAs($teacher)->post(route('teacher.classrooms.students.store', $classroom), ['name' => ''])
        ->assertSessionHasErrors('name');
    expect($classroom->students()->count())->toBe(1);

    $this->actingAs($teacher)->get('/teacher/students')->assertNotFound();
});

test('the classroom table searches only the current teachers classrooms', function () {
    $teacher = User::factory()->create();
    $otherTeacher = User::factory()->create();
    $matching = Classroom::factory()->for($teacher, 'teacher')->create(['name' => 'الصف الأول']);
    Classroom::factory()->for($teacher, 'teacher')->create(['name' => 'الصف الثاني']);
    Classroom::factory()->for($otherTeacher, 'teacher')->create(['name' => 'الصف الأول الخاص']);

    $this->actingAs($teacher)->get(route('teacher.classrooms.index', ['search' => 'الأول']))
        ->assertOk()
        ->assertSee('<table', false)
        ->assertSee('data-classroom-dialog', false)
        ->assertSee('data-classroom-edit', false)
        ->assertSee($matching->name)
        ->assertDontSee('الصف الثاني')
        ->assertDontSee('الصف الأول الخاص')
        ->assertViewHas('classrooms', fn ($classrooms) => $classrooms->total() === 1);
});

test('classroom creation and editing use the table modal and keep validation context', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create(['name' => 'الصف القديم']);
    $index = route('teacher.classrooms.index', ['search' => 'الصف']);
    $this->actingAs($teacher);

    $this->from($index)->post(route('teacher.classrooms.store'), [
        'name' => '', 'form_context' => 'create',
    ])->assertRedirect($index)->assertSessionHasErrors('name')->assertSessionHas('_old_input.form_context', 'create');

    $this->from($index)->put(route('teacher.classrooms.update', $classroom), [
        'name' => '', 'form_context' => 'edit', 'classroom_id' => $classroom->id,
    ])->assertRedirect($index)->assertSessionHasErrors('name')
        ->assertSessionHas('_old_input.form_context', 'edit')
        ->assertSessionHas('_old_input.classroom_id', $classroom->id);

    $this->from($index)->put(route('teacher.classrooms.update', $classroom), [
        'name' => 'الصف الجديد',
    ])->assertRedirect($index);
    expect($classroom->fresh()->name)->toBe('الصف الجديد');

    $this->get(route('teacher.classrooms.index'))->assertSee('الصف الجديد');
    $this->get('/teacher/classrooms/'.$classroom->id.'/edit')->assertNotFound();
});

test('invalid classroom name reopens the creation dialog after redirect', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();

    $this->actingAs($teacher)
        ->from(route('teacher.classrooms.index'))
        ->followingRedirects()
        ->post(route('teacher.classrooms.store'), ['name' => '', 'form_context' => 'create'])
        ->assertOk()
        ->assertSee('data-reopen="create"', false);

    $this->actingAs($teacher)
        ->from(route('teacher.classrooms.index'))
        ->followingRedirects()
        ->put(route('teacher.classrooms.update', $classroom), [
            'name' => '', 'form_context' => 'edit', 'classroom_id' => $classroom->id,
        ])
        ->assertOk()
        ->assertSee('data-reopen="edit"', false)
        ->assertSee('data-reopen-id="'.$classroom->id.'"', false);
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
    $this->actingAs($teacher)->get(route('teacher.classrooms.show', $classroom))
        ->assertOk()->assertSee('إضافة طالب يدويًا')->assertSee('استيراد طلاب من ملف')
        ->assertDontSee('إضافة طالب من سجلك');
    $this->actingAs($admin)->get(route('admin.teachers.create'))->assertOk()->assertSee('إضافة معلم');
    $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'teacher']))->assertOk()->assertSee($teacher->email)->assertDontSee($admin->email);
});

test('teacher resources and links reject other teachers and student accounts', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $classroom = Classroom::factory()->for($owner, 'teacher')->create();
    $student = Student::factory()->for($owner, 'teacher')->create();

    $this->actingAs($other)->get(route('teacher.classrooms.show', $classroom))->assertForbidden();
    $this->actingAs($other)->get(route('teacher.classrooms.students.edit', [$classroom, $student]))->assertForbidden();
    $this->actingAs($other)->post(route('teacher.classrooms.students.store', $classroom), ['name' => 'طالب'])->assertForbidden();
    $this->actingAs($other)->post(route('teacher.classrooms.students.attach', Classroom::factory()->for($other, 'teacher')->create()), ['student_id' => $student->id])->assertSessionHasErrors('student_id');

    $studentAccount = User::factory()->studentAccount()->create();
    $this->actingAs($studentAccount)->get(route('teacher.classrooms.index'))->assertForbidden();
    $this->actingAs($studentAccount)->post(route('competitions.store'), ['title' => 'مسابقة', 'names' => ['أحمد']])->assertForbidden();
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
