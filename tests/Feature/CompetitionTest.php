<?php

use App\Models\Classroom;
use App\Models\Competition;
use App\Models\DailyMetric;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

function competitionPayload(array $overrides = []): array
{
    return array_replace([
        'title' => 'مسابقة الفصل',
        'names' => ['أحمد', 'سارة'],
    ], $overrides);
}

test('a competition starts with a snapshot of its classroom without changing students', function () {
    $user = User::factory()->create();
    $classroom = Classroom::factory()->for($user, 'teacher')->create();
    $student = Student::factory()->for($user, 'teacher')->create(['name' => 'أحمد']);
    $classroom->students()->attach($student, ['teacher_id' => $user->id]);

    $created = $this->actingAs($user)->postJson(route('competitions.store'), [
        'title' => 'مسابقة الفصل', 'classroom_id' => $classroom->id,
    ])->assertCreated()->assertJsonPath('data.names', ['أحمد'])->json('data');
    $student->update(['name' => 'سارة']);
    expect(Competition::findOrFail($created['id'])->names)->toBe(['أحمد'])
        ->and(DailyMetric::whereDate('date', today())->value('competitions'))->toBe(1);
});

test('competition results are stored as a complete round history', function () {
    $user = User::factory()->create();
    $competition = Competition::factory()->for($user)->create([
        'version' => 3,
    ]);
    $results = [
        [
            'round' => 1,
            'name' => 'أحمد',
            'date' => now()->subMinute()->toISOString(),
            'position' => 1,
        ],
        [
            'round' => 2,
            'name' => 'سارة',
            'date' => now()->toISOString(),
            'position' => 2,
        ],
    ];

    $this->actingAs($user)
        ->patchJson(route('competitions.update', $competition), [
            'version' => 3,
            'names' => ['أحمد', 'سارة', 'ليان'],
            'results' => $results,
        ])
        ->assertSuccessful()
        ->assertJsonPath('data.version', 4)
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.results_count', 2)
        ->assertJsonPath('data.results.1.round', 2);

    expect($competition->fresh()->results)->toBe($results);
});

test('blank rows from imported competition names are ignored', function () {
    $user = User::factory()->create();
    $competition = Competition::factory()->for($user)->create();

    $this->actingAs($user)
        ->patchJson(route('competitions.update', $competition), [
            'version' => $competition->version,
            'names' => ['أحمد', '', '   ', null, ' سارة '],
        ])
        ->assertSuccessful()
        ->assertJsonPath('data.names', ['أحمد', 'سارة'])
        ->assertJsonPath('data.names_count', 2);
});

test('a stale competition update returns the latest server state', function () {
    $user = User::factory()->create();
    $competition = Competition::factory()->for($user)->create(['version' => 4]);

    $this->actingAs($user)
        ->patchJson(route('competitions.update', $competition), [
            'version' => 3,
            'names' => ['قديم'],
        ])
        ->assertConflict()
        ->assertJsonPath('conflict', true)
        ->assertJsonPath('data.version', 4);
});

test('a user cannot access another users competition or classroom', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $competition = Competition::factory()->for($owner)->create();
    $classroom = Classroom::factory()->for($owner, 'teacher')->create();

    $this->actingAs($intruder)
        ->getJson(route('competitions.show', $competition))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->postJson(route('competitions.store'), ['title' => 'مسابقة', 'classroom_id' => $classroom->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('classroom_id');
});

test('editing competition participants never changes the classroom roster', function () {
    $user = User::factory()->create();
    $classroom = Classroom::factory()->for($user, 'teacher')->create();
    $student = Student::factory()->for($user, 'teacher')->create(['name' => 'أحمد']);
    $classroom->students()->attach($student, ['teacher_id' => $user->id]);
    $competition = $this->actingAs($user)->postJson(route('competitions.store'), [
        'title' => 'المسابقة', 'classroom_id' => $classroom->id,
    ])->assertCreated()->json('data');
    $this->patchJson(route('competitions.update', $competition['id']), [
        'version' => 1, 'names' => ['ليان'],
    ])->assertSuccessful()->assertJsonPath('data.names', ['ليان']);
    expect($classroom->students()->pluck('name')->all())->toBe(['أحمد']);
});

test('competitions use searchable cursor pagination with forty items per page', function () {
    $user = User::factory()->create();

    Competition::factory()->count(45)->for($user)->sequence(
        fn ($sequence) => [
            'title' => $sequence->index === 44 ? 'مسابقة البحث الخاصة' : "مسابقة {$sequence->index}",
            'updated_at' => now()->subSeconds($sequence->index),
        ],
    )->create();

    $firstPage = $this->actingAs($user)
        ->getJson(route('competitions.index'))
        ->assertSuccessful()
        ->assertJsonCount(40, 'data')
        ->assertJsonPath('has_more', true);

    $this->actingAs($user)
        ->getJson(route('competitions.index', ['cursor' => $firstPage->json('next_cursor')]))
        ->assertSuccessful()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('has_more', false);

    $this->actingAs($user)
        ->getJson(route('competitions.index', ['search' => 'البحث الخاصة']))
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'مسابقة البحث الخاصة');
});

test('competition payload and account limits are enforced', function () {
    $user = User::factory()->create();
    $competition = Competition::factory()->for($user)->create();

    $this->actingAs($user)
        ->patchJson(route('competitions.update', $competition), [
            'version' => 1,
            'names' => array_map(fn (int $number): string => 'اسم '.$number, range(1, 2001)),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('names');

    $this->actingAs($user)
        ->postJson(route('competitions.store'), [
            'title' => 'مصدران غير مسموحين',
            'classroom_id' => Classroom::factory()->for($user, 'teacher')->create()->id,
            'names' => ['أحمد'],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('names');

    Competition::factory()->count(99)->for($user)->create();

    $this->actingAs($user)
        ->postJson(route('competitions.store'), competitionPayload([
            'title' => 'المسابقة الإضافية',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('title');
});

test('competition creation is limited to five per minute', function () {
    $user = User::factory()->create();
    RateLimiter::clear(md5("competition-creationminute:{$user->id}"));
    RateLimiter::clear(md5("competition-creationday:{$user->id}"));

    foreach (range(1, 5) as $number) {
        $this->actingAs($user)
            ->postJson(route('competitions.store'), competitionPayload([
                'title' => "مسابقة {$number}",
            ]))
            ->assertCreated();
    }

    $this->actingAs($user)
        ->postJson(route('competitions.store'), competitionPayload([
            'title' => 'المسابقة السادسة',
        ]))
        ->assertTooManyRequests();
});
