<?php

use App\Enums\General\UserRole;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\TypingAttempt;
use App\Models\TypingChallenge;
use App\Models\TypingLesson;
use App\Models\TypingLessonPassage;
use App\Models\TypingParticipant;
use App\Models\User;
use App\Services\Site\TypingResultService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

function courseDevice(TypingParticipant $participant): void
{
    session()->setId(str_repeat('a', 40));
    test()->withCredentials()->withCookie(config('session.cookie'), session()->getId());
    session()->put('typing_participants.'.$participant->typing_challenge_id, $participant->id);
    $participant->update(['session_hash' => hash('sha256', session()->getId())]);
}
function courseClass(int $count = 1, UserRole $role = UserRole::Teacher): Classroom
{
    $classroom = Classroom::factory()->for(User::factory()->state(['role' => $role]), 'teacher')->create();
    $students = Student::factory()->count($count)->create(['teacher_id' => $classroom->teacher_id]);
    $classroom->students()->attach($students->modelKeys(), ['teacher_id' => $classroom->teacher_id]);

    return $classroom;
}
function courseData(Classroom $classroom): array
{
    return ['title' => 'تحدّي المسار', 'classroom_id' => $classroom->id, 'language' => 'ar', 'access_mode' => 'name'];
}

test('new challenges snapshot every active passage in one language in lesson order', function (string $accessMode, ?string $title) {
    TypingLesson::query()->update(['is_active' => false]);
    $first = TypingLesson::factory()->create(['language' => 'ar', 'sort_order' => 1, 'title' => 'أول درس']);
    $last = TypingLesson::factory()->create(['language' => 'ar', 'sort_order' => 2]);
    TypingLessonPassage::factory()->create(['typing_lesson_id' => $last->id, 'content' => 'آخر نص']);
    $passage = TypingLessonPassage::factory()->create(['typing_lesson_id' => $first->id, 'title' => $title, 'sort_order' => 1, 'content' => 'أول نص']);
    TypingLessonPassage::factory()->create(['typing_lesson_id' => $first->id, 'sort_order' => 2, 'content' => 'ثاني نص']);
    TypingLessonPassage::factory()->create(['typing_lesson_id' => $first->id, 'is_active' => false, 'content' => 'مخفي']);
    TypingLessonPassage::factory()->create(['typing_lesson_id' => TypingLesson::factory()->create(['language' => 'en'])->id, 'content' => 'english']);
    $classroom = courseClass(2);
    $this->actingAs($classroom->teacher)->post(route('teacher.typing.store'), [...courseData($classroom), 'access_mode' => $accessMode])->assertSessionHasNoErrors()->assertRedirect();
    $challenge = TypingChallenge::sole();
    expect(array_column($challenge->passages, 'text'))->toBe(['أول نص', 'ثاني نص', 'آخر نص'])
        ->and($challenge->passages[0]['title'])->toBe(filled($title) ? 'أول درس — '.$title : 'أول درس')
        ->and($challenge->status)->toBe('published')->and($challenge->opens_at)->toBeNull()->and($challenge->closes_at)->toBeNull()
        ->and($challenge->participants)->toHaveCount(2);
    $old = $challenge->passages;
    $passage->update(['content' => 'تعديل', 'title' => 'عنوان جديد']);
    $first->update(['title' => 'درس جديد']);
    expect($challenge->fresh()->passages)->toBe($old);
    if ($accessMode === 'password') {
        expect(strlen($challenge->participants->first()->access_code))->toBe(6);
    }
})->with(['name', 'password'])->with([[null], [''], ['   '], ['عنوان']]);

test('creation validates classroom ownership roster language and optional dates', function () {
    $classroom = courseClass();
    $this->actingAs(User::factory()->create())->postJson(route('teacher.typing.store'), courseData($classroom))->assertForbidden();
    $this->actingAs($classroom->teacher)->postJson(route('teacher.typing.store'), [...courseData($classroom), 'opens_at' => now()->addDays(3)->toISOString(), 'closes_at' => now()->addDay()->toISOString()])->assertUnprocessable();
    $this->postJson(route('teacher.typing.store'), [...courseData($classroom), 'language' => 'fr'])->assertUnprocessable();
    $classroom->students()->detach();
    $this->postJson(route('teacher.typing.store'), courseData($classroom))->assertUnprocessable()->assertJsonValidationErrors('classroom_id');
});

test('name entry begins immediately and duplicate names have independent results', function () {
    $challenge = TypingChallenge::factory()->create();
    $participants = TypingParticipant::factory()->count(2)->create(['typing_challenge_id' => $challenge->id, 'name_snapshot' => 'أحمد']);
    $this->withCredentials()->withCookie(config('session.cookie'), str_repeat('a', 40));
    $this->postJson(route('typing.play.join', $challenge->public_code), ['participant_id' => $participants[1]->id])->assertSuccessful()->assertJsonPath('data.attempt.passage_index', 0);
    expect($participants[0]->attempts()->count())->toBe(0)->and($participants[1]->attempts()->count())->toBe(1);
    $this->postJson(route('typing.play.join', $challenge->public_code), ['participant_id' => TypingParticipant::factory()->create()->id])->assertNotFound();
});

test('password entry rejects wrong credentials and never exposes passwords to students', function () {
    $challenge = TypingChallenge::factory()->password()->create();
    $participant = TypingParticipant::factory()->create(['typing_challenge_id' => $challenge->id]);
    $this->withCredentials()->withCookie(config('session.cookie'), str_repeat('a', 40));
    $url = route('typing.play.join', $challenge->public_code);
    $this->postJson($url, ['participant_id' => $participant->id, 'password' => 'wrong'])->assertUnprocessable();
    $this->postJson($url, ['participant_id' => $participant->id])->assertUnprocessable();
    $response = $this->postJson($url, ['participant_id' => $participant->id, 'password' => strtolower($participant->access_code)])->assertSuccessful();
    expect($response->getContent())->not->toContain($participant->access_code);
    $this->get(route('typing.play.show', $challenge->public_code))->assertSuccessful()->assertDontSee($participant->access_code);
});

test('course completion scores exact characters once and moves to the next passage', function () {
    $this->freezeTime();
    $participant = TypingParticipant::factory()->create();
    $challenge = $participant->challenge;
    courseDevice($participant);
    $this->postJson(route('typing.play.start', $challenge->public_code))->assertSuccessful();
    $this->postJson(route('typing.play.start', $challenge->public_code))->assertSuccessful();
    expect($participant->attempts()->count())->toBe(1);
    $attempt = $participant->attempts()->sole();
    $url = route('typing.play.complete', [$challenge->public_code, $attempt]);
    $this->postJson($url, ['characters' => 'ت'])->assertUnprocessable();
    $this->travel(10)->seconds();
    $this->postJson($url, ['characters' => 'xت ن', 'elapsed_ms' => 1])->assertSuccessful()->assertJsonPath('data.participant.completed', 1)->assertJsonPath('data.participant.completed_indices', [0]);
    expect($attempt->fresh()->elapsed_ms)->toBe(10000)->and($attempt->fresh()->keystrokes)->toBe(4);
    $this->postJson($url, ['characters' => 'ت ن'])->assertSuccessful();
    expect($attempt->fresh()->keystrokes)->toBe(4);
    $this->postJson(route('typing.play.start', $challenge->public_code))->assertSuccessful()->assertJsonPath('data.attempt.passage_index', 1);
    $next = $participant->attempts()->latest('id')->first();
    $this->travel(5)->seconds();
    $this->postJson(route('typing.play.complete', [$challenge->public_code, $next]), ['characters' => 'ن ت'])->assertSuccessful()->assertJsonPath('data.participant.finished', true)->assertJsonPath('data.participant.rank', 1)->assertJsonPath('data.participant.completed_indices', [0, 1]);
    $this->postJson(route('typing.play.start', $challenge->public_code))->assertSuccessful()->assertJsonPath('data.attempt', null);
    expect($participant->attempts()->count())->toBe(2);
});

test('student course shows the snapshot index and hand guide with only their saved progress', function () {
    $challenge = TypingChallenge::factory()->create(['passages' => [
        ['title' => 'صف الارتكاز', 'text' => 'ت ن'],
        ['title' => 'الصف العلوي', 'text' => 'ق ع'],
    ]]);
    $participant = TypingParticipant::factory()->create(['typing_challenge_id' => $challenge->id]);
    $other = TypingParticipant::factory()->create(['typing_challenge_id' => $challenge->id]);
    TypingAttempt::factory()->create(['typing_participant_id' => $other->id, 'passage_index' => 0, 'status' => 'completed']);
    $url = route('typing.play.show', $challenge->public_code);
    $this->get($url)->assertSuccessful()->assertSee('قبل أن تبدأ')->assertSee('home-row-hands.png')
        ->assertSeeInOrder(['جاهز؟ اختر اسمك وابدأ التعلم', 'اسم الطالب', 'ابدأ التعلم', 'قبل أن تبدأ', 'home-row-hands.png'])
        ->assertSeeInOrder(['صف الارتكاز', 'الصف العلوي'])->assertSee('data-play-help-dialog', false)
        ->assertViewHas('state', fn (array $state): bool => $state['participant'] === null);
    courseDevice($participant);
    TypingAttempt::factory()->create(['typing_participant_id' => $participant->id, 'passage_index' => 1, 'status' => 'completed']);
    $this->get($url)->assertSuccessful()->assertViewHas('state', fn (array $state): bool => $state['participant']['completed_indices'] === [1]
        && $state['participant']['finished'] === false);
    $challenge->update(['status' => 'closed']);
    $this->get($url)->assertSuccessful()->assertViewHas('state', fn (array $state): bool => $state['status'] === 'closed'
        && $state['participant']['completed_indices'] === [1] && $state['attempt'] === null);
});

test('unfinished passage resumes after reload and another students attempt cannot be submitted', function () {
    $participant = TypingParticipant::factory()->create();
    courseDevice($participant);
    $challenge = $participant->challenge;
    $this->postJson(route('typing.play.start', $challenge->public_code))->assertSuccessful();
    $this->get(route('typing.play.show', $challenge->public_code))->assertSuccessful();
    $this->postJson(route('typing.play.start', $challenge->public_code))->assertSuccessful();
    expect($participant->attempts()->count())->toBe(1);
    $other = TypingAttempt::factory()->create();
    $this->postJson(route('typing.play.complete', [$challenge->public_code, $other]), ['characters' => 'ت ن'])->assertNotFound();
});

test('scheduled courses reject early starts and exact deadline completions', function () {
    $this->freezeTime();
    $challenge = TypingChallenge::factory()->create(['opens_at' => now()->addMinute(), 'closes_at' => now()->addMinutes(2)]);
    $participant = TypingParticipant::factory()->create(['typing_challenge_id' => $challenge->id]);
    courseDevice($participant);
    $this->postJson(route('typing.play.start', $challenge->public_code))->assertConflict();
    $this->travel(60)->seconds();
    $this->postJson(route('typing.play.start', $challenge->public_code))->assertSuccessful();
    $attempt = $participant->attempts()->sole();
    $this->travel(60)->seconds();
    $this->postJson(route('typing.play.complete', [$challenge->public_code, $attempt]), ['characters' => 'ت ن'])->assertConflict();
    expect($attempt->fresh()->status)->toBe('stopped')->and($challenge->fresh()->status)->toBe('closed');
});

test('closing preserves completed results and cannot be done by another teacher', function () {
    $participant = TypingParticipant::factory()->create();
    $challenge = $participant->challenge;
    $attempt = TypingAttempt::factory()->create(['typing_participant_id' => $participant->id, 'status' => 'completed', 'position' => 3, 'keystrokes' => 3, 'elapsed_ms' => 1000, 'finished_at' => now()]);
    $this->actingAs(User::factory()->create())->post(route('teacher.typing.close', $challenge))->assertForbidden();
    $this->actingAs($challenge->teacher)->post(route('teacher.typing.close', $challenge))->assertRedirect();
    expect($challenge->fresh()->status)->toBe('closed')->and($attempt->fresh()->status)->toBe('completed');
});

test('teacher reports exports and password rotation are private', function () {
    $challenge = TypingChallenge::factory()->password()->create();
    $participant = TypingParticipant::factory()->create(['typing_challenge_id' => $challenge->id, 'name_snapshot' => '=1+1']);
    $this->actingAs(User::factory()->create());
    foreach (['show', 'cards', 'export'] as $route) {
        $this->get(route('teacher.typing.'.$route, $challenge))->assertForbidden();
    }
    $this->actingAs($challenge->teacher);
    $this->get(route('teacher.typing.index'))->assertSuccessful();
    $this->get(route('teacher.typing.create'))->assertSuccessful();
    $this->get(route('teacher.typing.show', $challenge))->assertSuccessful()->assertSee('تحديث النتائج');
    $this->get(route('teacher.typing.cards', $challenge))->assertSuccessful()->assertHeader('Cache-Control', 'no-store, private');
    $this->get(route('teacher.typing.student', $participant->student))->assertSuccessful();
    $response = $this->get(route('teacher.typing.export', $challenge))->assertSuccessful();
    $path = tempnam(sys_get_temp_dir(), 'typing-xlsx');
    try {
        file_put_contents($path, $response->streamedContent());
        $book = IOFactory::load($path);
        $sheet = $book->getActiveSheet();
        expect($sheet->getCell('B2')->getValue())->toBe('=1+1')->and($sheet->getCell('B2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getCell('C2')->getValue())->toBe($participant->access_code)
            ->and($sheet->getCell('D2')->getValue())->toBe(route('typing.play.show', $challenge->public_code));
        $book->disconnectWorksheets();
    } finally {
        unlink($path);
    }
    $old = $participant->access_code;
    $this->post(route('teacher.typing.rotate', [$challenge, $participant]))->assertRedirect();
    expect($participant->fresh()->access_code)->not->toBe($old)->and(strlen($participant->fresh()->access_code))->toBe(6);
});

test('finished course ranks use the whole course and share ties', function () {
    $challenge = TypingChallenge::factory()->create();
    foreach ([1000, 1000, 2000] as $duration) {
        $participant = TypingParticipant::factory()->create(['typing_challenge_id' => $challenge->id]);
        foreach ([0, 1] as $index) {
            TypingAttempt::factory()->create(['typing_participant_id' => $participant->id, 'passage_index' => $index, 'status' => 'completed', 'position' => 3, 'keystrokes' => 3, 'elapsed_ms' => $duration, 'finished_at' => now()]);
        }
    }
    TypingParticipant::factory()->create(['typing_challenge_id' => $challenge->id]);
    $rows = app(TypingResultService::class)->standings($challenge);
    expect(array_column($rows, 'rank'))->toBe([1, 1, 3, null])->and($rows[0]['elapsed_ms'])->toBe(2000);
});

test('server scheduler closes dated courses and leaves undated courses open', function () {
    $expired = TypingChallenge::factory()->create(['closes_at' => now()->subSecond()]);
    $open = TypingChallenge::factory()->create();
    $this->artisan('typing:expire')->assertSuccessful();
    expect($expired->fresh()->status)->toBe('closed')->and($open->fresh()->status)->toBe('published');
});

test('student passwords and sessions are invalidated when a password is reissued', function () {
    $challenge = TypingChallenge::factory()->password()->create();
    $participant = TypingParticipant::factory()->create(['typing_challenge_id' => $challenge->id]);
    courseDevice($participant);
    $old = $participant->access_code;
    $this->actingAs($challenge->teacher)->post(route('teacher.typing.rotate', [$challenge, $participant]))->assertRedirect();
    $this->postJson(route('typing.play.start', $challenge->public_code))->assertForbidden();
    $this->postJson(route('typing.play.join', $challenge->public_code), ['participant_id' => $participant->id, 'password' => $old])->assertUnprocessable();
});

test('classroom capacity is enforced for manual adds attachment imports and restore', function (UserRole $role) {
    $classroom = courseClass(59, $role);
    $teacher = $classroom->teacher;
    $this->actingAs($teacher);
    $this->post(route('teacher.classrooms.students.store', $classroom), ['name' => 'الطالب الستون'])->assertRedirect();
    $this->postJson(route('teacher.classrooms.students.store', $classroom), ['name' => 'زيادة'])->assertUnprocessable()->assertJsonValidationErrors('name');
    $extra = Student::factory()->create(['teacher_id' => $teacher->id]);
    $this->postJson(route('teacher.classrooms.students.attach', $classroom), ['student_id' => $extra->id])->assertUnprocessable();
    $this->post(route('teacher.classrooms.students.attach', $classroom), ['student_id' => $classroom->students()->first()->id])->assertRedirect();
    $this->postJson(route('teacher.classrooms.import', $classroom), ['file' => UploadedFile::fake()->createWithContent('students.csv', "name\nNew Student\n")])->assertUnprocessable();
    $student = $classroom->students()->first();
    $student->delete();
    $this->post(route('teacher.classrooms.students.store', $classroom), ['name' => 'بديل'])->assertRedirect();
    $this->patchJson(route('teacher.students.restore', $student))->assertUnprocessable();
    expect($classroom->students()->count())->toBe(60)->and($student->fresh()->trashed())->toBeTrue();
})->with([UserRole::Teacher, UserRole::Admin]);

test('imports are atomic when remaining classroom places are insufficient', function (UserRole $role) {
    $classroom = courseClass(59, $role);
    $this->actingAs($classroom->teacher);
    $this->postJson(route('teacher.classrooms.import', $classroom), ['file' => UploadedFile::fake()->createWithContent('students.csv', "name\nOne\nTwo\n")])->assertUnprocessable();
    expect($classroom->students()->count())->toBe(59)->and($classroom->teacher->students()->count())->toBe(59);
    $this->post(route('teacher.classrooms.import', $classroom), ['file' => UploadedFile::fake()->createWithContent('students.csv', "name\nOne\n")])->assertRedirect();
    expect($classroom->students()->count())->toBe(60);
})->with([UserRole::Teacher, UserRole::Admin]);

test('retired realtime routes and schema no longer exist', function () {
    expect(Schema::hasTable('typing_join_requests'))->toBeFalse();
    foreach (['mode', 'duration_seconds', 'attempts_limit', 'starts_at', 'passage_text', 'typing_lesson_passage_id'] as $column) {
        expect(Schema::hasColumn('typing_challenges', $column))->toBeFalse();
    }
    foreach (['approved', 'ready_at', 'last_seen_at', 'client_id', 'code_hash'] as $column) {
        expect(Schema::hasColumn('typing_participants', $column))->toBeFalse();
    }
    expect(Route::has('typing.play.state'))->toBeFalse()
        ->and(Route::has('teacher.typing.decide'))->toBeFalse();
});
