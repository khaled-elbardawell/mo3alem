<?php

use App\Enums\General\UserRole;
use App\Enums\General\UserStatus;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\TypingChallenge;
use App\Models\TypingLesson;
use App\Models\TypingLessonPassage;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('administrators can switch between separate admin and teacher workspaces', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $home = $this->actingAs($admin)->get(route('home'))->assertSuccessful();
    $header = (string) str($home->getContent())->between('<header', '</header>');

    foreach (['dashboard', 'admin.dashboard'] as $destination) {
        expect(substr_count($header, 'href="'.route($destination).'"'))->toBe(2);
    }

    $this->get(route('dashboard'))->assertSuccessful()
        ->assertViewHas('section', 'overview')
        ->assertViewHas('summary', ['classrooms' => 0, 'students' => 0, 'works' => 0])
        ->assertSee('id="teacher-content"', false)
        ->assertSee(route('admin.dashboard'), false)
        ->assertDontSee('id="admin-content"', false)
        ->assertDontSee(route('admin.users.index'), false);
    $this->get(route('admin.dashboard'))->assertSuccessful()
        ->assertSee('id="admin-content"', false)
        ->assertSee(route('dashboard'), false)
        ->assertSee(route('admin.users.index'), false);
    $this->get(route('teacher.classrooms.index'))->assertSuccessful()
        ->assertSee('id="teacher-content"', false);

    expect($admin->fresh()->role)->toBe(UserRole::Admin)
        ->and($admin->isTeacher())->toBeFalse();

});

test('administrators manage their own classrooms students imports and rosters', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $classroomId = $this->actingAs($admin)->postJson(route('teacher.classrooms.store'), ['name' => 'صف المدير'])
        ->assertCreated()->json('data.id');
    $classroom = $admin->classrooms()->findOrFail($classroomId);
    $studentId = $this->postJson(route('teacher.classrooms.students.store', $classroom), ['name' => 'أحمد'])
        ->assertCreated()->json('data.id');
    $student = $admin->students()->findOrFail($studentId);

    $this->putJson(route('teacher.classrooms.students.update', [$classroom, $student]), ['name' => 'أحمد علي'])
        ->assertSuccessful()->assertJsonPath('data.name', 'أحمد علي');
    $this->postJson(route('teacher.classrooms.import', $classroom), [
        'file' => UploadedFile::fake()->createWithContent('students.csv', "name\nسارة\nليلى\n"),
    ])->assertSuccessful()->assertJsonPath('count', 2);
    $this->getJson(route('teacher.classrooms.roster', $classroom))->assertSuccessful()
        ->assertJsonCount(3, 'data.students');

    expect($classroom->students()->pluck('students.teacher_id')->unique()->all())->toBe([$admin->id]);

    $this->delete(route('teacher.students.destroy', $student))->assertRedirect();
    $this->assertSoftDeleted($student);
    $this->patch(route('teacher.students.restore', $student))->assertRedirect();
    $this->assertNotSoftDeleted($student->fresh());
    $this->delete(route('teacher.classrooms.destroy', $classroom))->assertRedirect();
    $this->assertSoftDeleted($classroom);
    $this->patch(route('teacher.classrooms.restore', $classroom))->assertRedirect();
    $this->assertNotSoftDeleted($classroom->fresh());
});

test('administrator teacher access never bypasses another owners classroom student or challenge policies', function (UserRole $otherRole) {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $other = User::factory()->create(['role' => $otherRole]);
    $ownClassroom = Classroom::factory()->for($admin, 'teacher')->create(['name' => 'My classroom']);
    $otherClassroom = Classroom::factory()->for($other, 'teacher')->create(['name' => 'Private classroom']);
    $student = Student::factory()->for($other, 'teacher')->create(['name' => 'Private student']);
    $otherClassroom->students()->attach($student->id, ['teacher_id' => $other->id]);
    $challenge = TypingChallenge::factory()->for($other, 'teacher')->for($otherClassroom)->create(['title' => 'Private challenge']);

    $this->actingAs($admin)->get(route('dashboard'))->assertSuccessful()
        ->assertViewHas('summary', ['classrooms' => 1, 'students' => 0, 'works' => 0])
        ->assertSee('My classroom')->assertDontSee('Private classroom')->assertDontSee('Private challenge');
    $this->getJson(route('teacher.classrooms.index'))->assertSuccessful()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ownClassroom->id);
    $this->get(route('teacher.classrooms.show', $otherClassroom))->assertForbidden();
    $this->getJson(route('teacher.classrooms.roster', $otherClassroom))->assertForbidden();
    $this->putJson(route('teacher.classrooms.update', $otherClassroom), ['name' => 'Changed'])->assertForbidden();
    $this->get(route('teacher.classrooms.students.edit', [$otherClassroom, $student]))->assertForbidden();
    $this->delete(route('teacher.students.destroy', $student))->assertForbidden();
    $this->postJson(route('teacher.classrooms.students.attach', $ownClassroom), ['student_id' => $student->id])
        ->assertUnprocessable()->assertJsonValidationErrors('student_id');
    $this->get(route('teacher.typing.index'))->assertSuccessful()->assertDontSee('Private challenge');
    $this->get(route('teacher.typing.show', $challenge))->assertForbidden();
    $this->post(route('teacher.typing.close', $challenge))->assertForbidden();
})->with([UserRole::Teacher, UserRole::Admin]);

test('administrators can publish classroom typing challenges that students can join', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $classroom = Classroom::factory()->for($admin, 'teacher')->create();
    $student = Student::factory()->for($admin, 'teacher')->create();
    $classroom->students()->attach($student->id, ['teacher_id' => $admin->id]);
    TypingLessonPassage::factory()->for(TypingLesson::factory()->create(['language' => 'ar']), 'lesson')->create();

    $this->actingAs($admin)->post(route('teacher.typing.store'), [
        'title' => 'تحدّي صف المدير', 'classroom_id' => $classroom->id,
        'language' => 'ar', 'access_mode' => 'name',
    ])->assertSessionHasNoErrors()->assertRedirect();
    $challenge = TypingChallenge::query()->where('teacher_id', $admin->id)->sole();
    $participant = $challenge->participants()->sole();

    $this->get(route('teacher.typing.show', $challenge))->assertSuccessful();
    $this->post(route('logout'))->assertRedirect();
    $this->get(route('typing.play.show', $challenge->public_code))->assertSuccessful();
    $this->postJson(route('typing.play.join', $challenge->public_code), ['participant_id' => $participant->id])
        ->assertSuccessful()->assertJsonPath('data.attempt.passage_index', 0);

    $this->actingAs($admin)->post(route('teacher.typing.close', $challenge))->assertRedirect();
    expect($challenge->fresh()->status)->toBe('closed');
});

test('administrator tools expose the same classroom selectors as teacher tools', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->get(route('tools.wheel'))->assertSuccessful()
        ->assertSee('id="classroomSelect"', false)
        ->assertSee('data-teacher-workspace', false);
    $this->get(route('tools.certificates'))->assertSuccessful()
        ->assertViewHas('certificateConfig', fn (array $config): bool => $config['routes']['classrooms'] === route('teacher.classrooms.index'));
    $this->get(route('tools.smart-board'))->assertSuccessful()
        ->assertViewHas('smartBoardConfig', fn (array $config): bool => $config['routes']['classrooms'] === route('teacher.classrooms.index'));
});

test('administrator login honors classrooms as an intended destination and otherwise opens administration', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->get(route('teacher.classrooms.index'))->assertRedirectToRoute('login');
    $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirectToRoute('teacher.classrooms.index')->assertSessionMissing('url.intended');
    $this->get(route('teacher.classrooms.index'))->assertSuccessful();
    $this->post(route('logout'))->assertRedirect();
    $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirectToRoute('admin.dashboard');
});

test('administrator classroom writes do not require email verification', function () {
    $admin = User::factory()->unverified()->create(['role' => UserRole::Admin]);
    $classroom = Classroom::factory()->for($admin, 'teacher')->create();

    $this->actingAs($admin)->get(route('teacher.classrooms.index'))->assertSuccessful();
    $this->postJson(route('teacher.classrooms.store'), ['name' => 'New classroom'])->assertCreated();
    $this->postJson(route('teacher.classrooms.students.store', $classroom), ['name' => 'New student'])->assertCreated();
    $this->postJson(route('teacher.typing.store'), [])->assertUnprocessable()->assertJsonValidationErrors('title');
});

test('suspended administrators cannot enter the teacher workspace', function (string $destination) {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Suspended]);

    $this->actingAs($admin)->get(route($destination))->assertRedirectToRoute('login');
    $this->assertGuest();
})->with(['dashboard', 'teacher.classrooms.index', 'teacher.typing.index']);

test('student accounts gain no teacher workspace or administration access', function (string $destination) {
    $this->actingAs(User::factory()->studentAccount()->create())->get(route($destination))->assertForbidden();
})->with(['dashboard', 'teacher.classrooms.index', 'teacher.typing.index', 'admin.dashboard']);
