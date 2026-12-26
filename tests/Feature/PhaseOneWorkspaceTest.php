<?php

use App\Models\Classroom;
use App\Models\Competition;
use App\Models\Student;
use App\Models\User;

test('only the classroom owner can read its roster', function () {
    $owner = User::factory()->create();
    $otherTeacher = User::factory()->create();
    $classroom = Classroom::factory()->for($owner, 'teacher')->create();
    $student = Student::factory()->for($owner, 'teacher')->create(['name' => 'Mona']);
    $classroom->students()->attach($student->id, ['teacher_id' => $owner->id]);

    $this->getJson(route('teacher.classrooms.roster', $classroom))->assertUnauthorized();
    $this->actingAs($otherTeacher)->getJson(route('teacher.classrooms.roster', $classroom))->assertForbidden();
    $this->actingAs($owner)->getJson(route('teacher.classrooms.roster', $classroom))
        ->assertSuccessful()
        ->assertJsonPath('data.id', $classroom->id)
        ->assertJsonPath('data.students.0.name', 'Mona');
});

test('the drawer lists active classrooms and writes classroom and student changes as JSON', function () {
    $teacher = User::factory()->create();
    $otherTeacher = User::factory()->create();
    $deleted = Classroom::factory()->for($teacher, 'teacher')->create();
    $deleted->delete();
    Classroom::factory()->for($otherTeacher, 'teacher')->create();

    $this->actingAs($teacher)->getJson(route('teacher.classrooms.index'))
        ->assertSuccessful()
        ->assertJsonPath('data', []);

    $classroomId = $this->actingAs($teacher)->postJson(route('teacher.classrooms.store'), [
        'name' => 'الصف الخامس',
    ])->assertCreated()->assertJsonPath('data.name', 'الصف الخامس')->json('data.id');

    $classroom = Classroom::query()->findOrFail($classroomId);
    $studentId = $this->actingAs($teacher)->postJson(route('teacher.classrooms.students.store', $classroom), [
        'name' => 'ليلى',
    ])->assertCreated()->assertJsonPath('data.name', 'ليلى')->json('data.id');

    $student = Student::query()->findOrFail($studentId);
    $this->actingAs($teacher)->putJson(route('teacher.classrooms.update', $classroom), [
        'name' => 'الصف السادس',
    ])->assertSuccessful()->assertJsonPath('data.name', 'الصف السادس');
    $this->actingAs($teacher)->putJson(route('teacher.classrooms.students.update', [$classroom, $student]), [
        'name' => 'ليلى أحمد',
    ])->assertSuccessful()->assertJsonPath('data.name', 'ليلى أحمد');

    $this->actingAs($teacher)->getJson(route('teacher.classrooms.roster', $classroom))
        ->assertJsonPath('data.students.0.name', 'ليلى أحمد');
    $this->actingAs($teacher)->deleteJson(route('teacher.classrooms.students.destroy', [$classroom, $student]))
        ->assertSuccessful()->assertJsonPath('message', 'أُزيل الطالب من الصف.');

    expect($classroom->students()->count())->toBe(0);
});

test('a competition snapshots classroom students and keeps results after roster changes', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $first = Student::factory()->for($teacher, 'teacher')->create(['name' => 'First']);
    $second = Student::factory()->for($teacher, 'teacher')->create(['name' => 'Second']);
    $classroom->students()->attach([$first->id, $second->id], ['teacher_id' => $teacher->id]);

    $competitionId = $this->actingAs($teacher)->postJson(route('competitions.store'), [
        'title' => 'Class activity',
        'classroom_id' => $classroom->id,
    ])->assertCreated()->assertJsonPath('data.names', ['First', 'Second'])->json('data.id');

    $competition = Competition::query()->findOrFail($competitionId);
    $this->actingAs($teacher)->patchJson(route('competitions.update', $competition), [
        'version' => $competition->version,
        'results' => [['round' => 1, 'name' => 'First', 'date' => now()->toISOString()]],
    ])->assertSuccessful();

    $first->update(['name' => 'Renamed']);
    $classroom->students()->detach($second->id);

    expect($competition->fresh()->names)->toBe(['First', 'Second'])
        ->and($competition->fresh()->results[0]['name'])->toBe('First');
});

test('students with the same name remain in the classroom but appear once in a wheel competition', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $first = Student::factory()->for($teacher, 'teacher')->create(['name' => '  Sara  Ali ']);
    $second = Student::factory()->for($teacher, 'teacher')->create(['name' => 'sara ali']);
    $classroom->students()->attach([$first->id, $second->id], ['teacher_id' => $teacher->id]);

    $this->actingAs($teacher)->postJson(route('competitions.store'), [
        'title' => 'Class activity',
        'classroom_id' => $classroom->id,
    ])->assertCreated()
        ->assertJsonPath('data.names', ['Sara Ali'])
        ->assertJsonPath('data.names_count', 1);

    expect($classroom->students()->count())->toBe(2);
});

test('a teacher cannot start a competition from another teachers classroom', function () {
    $owner = User::factory()->create();
    $otherTeacher = User::factory()->create();
    $classroom = Classroom::factory()->for($owner, 'teacher')->create();

    $this->actingAs($otherTeacher)->postJson(route('competitions.store'), [
        'title' => 'Private class',
        'classroom_id' => $classroom->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('classroom_id');
});

test('temporary manual names are deduplicated when saved as a competition', function () {
    $teacher = User::factory()->create();

    $competitionId = $this->actingAs($teacher)->postJson(route('competitions.store'), [
        'title' => 'One-off activity',
        'names' => ['First', 'First', 'Second'],
    ])->assertCreated()->assertJsonPath('data.names', ['First', 'Second'])->json('data.id');

    expect(Competition::query()->findOrFail($competitionId)->saved_wheel_id)->toBeNull();
});
