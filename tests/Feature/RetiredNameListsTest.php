<?php

use App\Enums\General\UserRole;
use App\Models\Classroom;
use App\Models\Competition;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('retired list endpoints are unavailable for teachers and administrators', function (string $method, string $path) {
    $this->actingAs(User::factory()->create())->json($method, $path)->assertNotFound();
    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))->json($method, $path)->assertNotFound();
})->with([
    ['GET', '/saved-wheels'], ['POST', '/saved-wheels'], ['GET', '/saved-wheels/1'],
    ['PATCH', '/saved-wheels/1'], ['DELETE', '/saved-wheels/1'],
    ['GET', '/dashboard/lists/1'], ['POST', '/dashboard/lists/1/names'],
    ['DELETE', '/dashboard/lists/1/names/0'], ['GET', '/admin/saved-wheels'],
    ['GET', '/admin/saved-wheels/1/edit'], ['PATCH', '/admin/saved-wheels/1'],
    ['DELETE', '/admin/saved-wheels/1'], ['PATCH', '/admin/saved-wheels/1/restore'],
]);

test('competition creation requires classroom or direct participants', function (array $source) {
    $this->actingAs(User::factory()->create())
        ->postJson(route('competitions.store'), ['title' => 'مسابقة', ...$source])
        ->assertUnprocessable()->assertJsonValidationErrors('names');
})->with([
    'no source' => [[]],
    'retired list' => [['saved_wheel_id' => 1]],
    'retired creation' => [['new_list_title' => 'قائمة قديمة']],
    'empty participants' => [['names' => []]],
    'null participants' => [['names' => null]],
]);

test('retiring lists preserves existing competition participants results and classrooms', function () {
    User::query()->count();
    $originalConnection = DB::getDefaultConnection();
    config(['database.connections.retired_lists_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
    DB::setDefaultConnection('retired_lists_test');
    try {
        $this->artisan('migrate', ['--database' => 'retired_lists_test', '--force' => true])->assertSuccessful();
        $user = User::factory()->create();
        $classroom = Classroom::factory()->for($user, 'teacher')->create();
        $student = Student::factory()->for($user, 'teacher')->create();
        $classroom->students()->attach($student, ['teacher_id' => $user->id]);
        $competition = Competition::factory()->for($user)->create([
            'names' => ['أحمد', 'سارة'], 'names_count' => 2,
            'results' => [['round' => 1, 'name' => 'أحمد', 'position' => 1, 'date' => now()->toISOString()]],
            'results_count' => 1,
        ]);
        $names = $competition->names;
        $results = $competition->results;

        Schema::create('saved_wheels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        });
        Schema::create('saved_wheel_names', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('saved_wheel_id')->constrained()->cascadeOnDelete();
            $table->string('name');
        });
        Schema::table('competitions', function (Blueprint $table): void {
            $table->foreignId('saved_wheel_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('sync_source_list')->default(false);
        });
        Schema::table('daily_metrics', function (Blueprint $table): void {
            $table->unsignedBigInteger('saved_wheels')->default(0);
            $table->unsignedBigInteger('names_saved')->default(0);
        });
        $legacyId = DB::table('saved_wheels')->insertGetId(['user_id' => $user->id]);
        DB::table('saved_wheel_names')->insert(['saved_wheel_id' => $legacyId, 'name' => 'قديم']);
        DB::table('competitions')->where('id', $competition->id)->update(['saved_wheel_id' => $legacyId]);

        (require database_path('migrations/2026_12_27_013824_remove_retired_name_lists.php'))->up();

        expect(Schema::hasTable('saved_wheels'))->toBeFalse()
            ->and(Schema::hasTable('saved_wheel_names'))->toBeFalse()
            ->and(Schema::hasColumn('competitions', 'saved_wheel_id'))->toBeFalse()
            ->and(Schema::hasColumn('competitions', 'sync_source_list'))->toBeFalse()
            ->and(Schema::hasColumn('daily_metrics', 'saved_wheels'))->toBeFalse()
            ->and(Schema::hasColumn('daily_metrics', 'names_saved'))->toBeFalse()
            ->and($competition->fresh()->names)->toBe($names)
            ->and($competition->fresh()->results)->toBe($results)
            ->and($classroom->students()->sole()->id)->toBe($student->id);
    } finally {
        DB::setDefaultConnection($originalConnection);
        DB::purge('retired_lists_test');
    }
});

test('old list links no longer load server data into the wheel', function () {
    $response = $this->actingAs(User::factory()->create())
        ->get(route('tools.wheel', ['wheel' => 1]))->assertSuccessful();
    expect($response->viewData('wheelConfig'))->not->toHaveKey('savedWheel')
        ->and($response->viewData('wheelConfig')['routes'])->not->toHaveKey('index');
    $this->get(route('dashboard', ['section' => 'lists']))->assertSuccessful()
        ->assertViewHas('section', 'overview')->assertDontSee('قوائم الأسماء');
});
