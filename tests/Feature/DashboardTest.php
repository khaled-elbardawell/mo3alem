<?php

use App\Enums\General\UserRole;
use App\Models\Certificate;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\QrCode;
use App\Models\ShortLink;
use App\Models\SmartBoard;
use App\Models\Student;
use App\Models\TypingChallenge;
use App\Models\User;

test('the teacher dashboard starts with a simple overview and links to all teaching areas', function () {
    $user = User::factory()->create();
    Competition::factory()->for($user)->create(['title' => 'مسابقة العلوم']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertViewIs('teacher.dashboard')
        ->assertSee('لوحة المعلم')
        ->assertSee('أقسام لوحة المعلم')
        ->assertSee('data-teacher-menu', false)
        ->assertSee('class="site-header', false)
        ->assertViewHas('section', 'overview')
        ->assertSee(route('teacher.classrooms.index'), false)
        ->assertSee('ابدأ نشاطًا')
        ->assertSee('id="mobileMenuBtn"', false)
        ->assertSee('مسابقة العلوم')
        ->assertSee(route('user.competitions.show', $user->competitions()->first()), false)
        ->assertDontSee('قوائم الأسماء');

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
        ->get(route('dashboard', ['section' => 'competitions', 'search' => 'الخاصة']))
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
        ->assertViewHas('summary', ['classrooms' => 1, 'students' => 1, 'works' => 0])
        ->assertSee('لوحة المعلم')
        ->assertSee(route('dashboard', ['section' => 'qr']), false)
        ->assertSee(route('teacher.classrooms.index'), false)
        ->assertDontSee(route('admin.users.index'), false);

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('section', 'overview')
        ->assertSee('id="teacher-content"', false)
        ->assertSee('لوحة الإدارة')
        ->assertSee(route('admin.dashboard'), false)
        ->assertDontSee(route('admin.users.index'), false);
});

test('overview includes every resource type with owner scoped counts and recent links', function (UserRole $role) {
    $teacher = User::factory()->create(['role' => $role]);
    $other = User::factory()->create();
    $resources = [
        'competitions' => Competition::class, 'typing' => TypingChallenge::class,
        'certificates' => Certificate::class, 'boards' => SmartBoard::class,
        'links' => ShortLink::class, 'qr' => QrCode::class,
    ];
    $items = [];
    foreach ($resources as $section => $model) {
        $owner = $section === 'typing' ? 'teacher' : 'user';
        $items[$section] = $model::factory()->for($teacher, $owner)->create([
            'title' => 'My '.$section,
            'updated_at' => now()->subMinutes(count($items)),
        ]);
        $model::factory()->for($other, $owner)->create(['title' => 'Private '.$section]);
    }
    $deleted = Competition::factory()->for($teacher)->create(['title' => 'Deleted work']);
    $deleted->delete();

    $response = $this->actingAs($teacher)->get(route('dashboard'))
        ->assertOk()->assertSee('آخر أعمالك')->assertDontSee('آخر المسابقات')
        ->assertDontSee('Deleted work')
        ->assertViewHas('resourceCounts', array_fill_keys(array_keys($resources), 1));
    expect($response->viewData('summary')['works'])->toBe(6)
        ->and($response->viewData('recentWorks')->pluck('section')->all())->toBe(array_keys($resources));
    foreach (array_keys($resources) as $section) {
        $response->assertSee('My '.$section)->assertDontSee('Private '.$section);
    }
    foreach ([
        route('user.competitions.show', $items['competitions']),
        route('teacher.typing.show', $items['typing']),
        route('tools.certificates', ['certificate' => $items['certificates']]),
        route('tools.smart-board', ['board' => $items['boards']]),
        route('user.short-links.show', $items['links']),
        route('tools.qr', ['qr' => $items['qr']]),
    ] as $url) {
        $response->assertSee($url, false);
    }
})->with([UserRole::Teacher, UserRole::Admin]);

test('overview shows the six latest edits across tools without losing total counts', function () {
    $teacher = User::factory()->create();
    Competition::factory()->for($teacher)->count(8)->sequence(fn ($sequence) => [
        'title' => 'Work '.$sequence->index,
        'updated_at' => now()->subMinutes($sequence->index + 1),
    ])->create();
    Certificate::factory()->for($teacher)->create(['title' => 'Newest certificate']);

    $response = $this->actingAs($teacher)->get(route('dashboard'))->assertOk()
        ->assertSee('Newest certificate')->assertSee('Work 4')->assertDontSee('Work 5');
    expect($response->viewData('recentWorks'))->toHaveCount(6)
        ->and($response->viewData('recentWorks')->first()['section'])->toBe('certificates')
        ->and($response->viewData('summary')['works'])->toBe(9);
});

test('empty overview invites the teacher to start with any tool', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
        ->assertSee('لا توجد أعمال محفوظة بعد')
        ->assertSee('اختر أي أداة')
        ->assertViewHas('recentWorks', fn ($works) => $works->isEmpty())
        ->assertViewHas('resourceCounts', fn ($counts) => count($counts) === 6 && array_sum($counts) === 0);
});

test('resource tables support pagination sorting empty searches and owner scoping', function (string $section, string $model, UserRole $role) {
    $teacher = User::factory()->create(['role' => $role]);
    $other = User::factory()->create();
    $model::factory()->for($teacher)->count(13)->sequence(fn ($sequence) => ['title' => sprintf('Resource %02d', $sequence->index)])->create();
    $model::factory()->for($other)->create(['title' => 'Private resource']);

    $response = $this->actingAs($teacher)->get(route('dashboard', ['section' => $section, 'sort' => 'title']))
        ->assertSuccessful()->assertSee('teacher-table', false)->assertDontSee('Private resource');
    expect($response->viewData('items')->total())->toBe(13)
        ->and($response->viewData('items')->count())->toBe(12)
        ->and($response->viewData('items')->first()->title)->toBe('Resource 00');
    $this->get(route('dashboard', ['section' => $section, 'sort' => 'title', 'page' => 2]))
        ->assertSuccessful()->assertSee('Resource 12')->assertDontSee('Resource 00');
    $this->get(route('dashboard', ['section' => $section, 'search' => 'missing']))
        ->assertSuccessful()->assertSee('لا توجد نتائج مطابقة')->assertSee('مسح البحث');
})->with([
    ['competitions', Competition::class], ['links', ShortLink::class],
    ['qr', QrCode::class], ['certificates', Certificate::class],
    ['boards', SmartBoard::class],
])->with([UserRole::Teacher, UserRole::Admin]);

test('classroom student search is scoped and retains the total classroom count', function () {
    $teacher = User::factory()->create();
    $classroom = Classroom::factory()->for($teacher, 'teacher')->create();
    $students = Student::factory()->for($teacher, 'teacher')->sequence(['name' => 'أحمد'], ['name' => 'سارة'])->count(2)->create();
    $classroom->students()->attach($students->modelKeys(), ['teacher_id' => $teacher->id]);
    Student::factory()->create(['name' => 'أحمد الخاص']);
    $response = $this->actingAs($teacher)->get(route('teacher.classrooms.show', [$classroom, 'search' => 'أحمد']))
        ->assertSuccessful()->assertSee('أحمد')->assertDontSee('سارة')->assertDontSee('أحمد الخاص');
    expect($response->viewData('students')->total())->toBe(1)
        ->and($response->viewData('classroom')->students_count)->toBe(2);
});
