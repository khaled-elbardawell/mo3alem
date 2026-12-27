<?php

use App\Models\TypingChallenge;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('course migrations retain existing results and expand untouched challenges before removing live fields', function () {
    TypingChallenge::query()->count();
    $original = DB::getDefaultConnection();
    config(['database.connections.typing_migration_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false]]);
    DB::setDefaultConnection('typing_migration_test');
    try {
        foreach (['users', 'classrooms', 'students'] as $table) {
            Schema::create($table, fn (Blueprint $blueprint) => $blueprint->id());
            DB::table($table)->insert(['id' => 1]);
        }
        Schema::create('typing_lessons', function (Blueprint $table): void {
            $table->id();
            $table->string('language');
            $table->string('title');
            $table->boolean('is_active');
            $table->integer('sort_order');
            $table->timestamp('deleted_at')->nullable();
        });
        Schema::create('typing_lesson_passages', function (Blueprint $table): void {
            $table->id();
            $table->integer('typing_lesson_id');
            $table->string('title')->nullable();
            $table->text('content');
            $table->boolean('is_active');
            $table->integer('sort_order');
            $table->timestamp('deleted_at')->nullable();
        });
        DB::table('typing_lessons')->insert(['id' => 1, 'language' => 'ar', 'title' => 'الدرس', 'is_active' => true, 'sort_order' => 0]);
        foreach (['نص أول', 'نص ثانٍ'] as $index => $text) {
            DB::table('typing_lesson_passages')->insert(['typing_lesson_id' => 1, 'title' => null, 'content' => $text, 'is_active' => true, 'sort_order' => $index]);
        }
        (require database_path('migrations/2026_12_26_212455_create_typing_challenge_tables.php'))->up();
        foreach ([1, 2] as $id) {
            DB::table('typing_challenges')->insert(['id' => $id, 'teacher_id' => 1, 'classroom_id' => 1, 'title' => 'قديم', 'classroom_name' => 'الصف', 'public_code' => 'ROOM000'.$id,
                'mode' => $id === 1 ? 'open' : 'live', 'status' => 'published', 'language' => 'ar', 'passage_title' => 'الفقرة القديمة', 'passage_text' => 'نص محفوظ', 'passage_hash' => str_repeat('a', 64),
                'duration_seconds' => 300, 'attempts_limit' => 3, 'opens_at' => now('UTC'), 'closes_at' => now('UTC')->addDay()]);
            DB::table('typing_participants')->insert(['id' => $id, 'typing_challenge_id' => $id, 'student_id' => 1, 'name_snapshot' => 'أحمد']);
        }
        DB::table('typing_attempts')->insert(['typing_participant_id' => 1, 'number' => 1, 'request_key' => 'original-request', 'client_id' => 'original-client', 'status' => 'completed',
            'position' => 8, 'keystrokes' => 10, 'elapsed_ms' => 12345, 'starts_at' => now('UTC'), 'expires_at' => now('UTC')->addMinutes(5), 'finished_at' => now('UTC')]);
        foreach (['225517_add_course_fields_to_typing_challenges', '225518_convert_typing_challenges_to_courses', '225519_remove_typing_live_race_fields'] as $migration) {
            (require database_path('migrations/2026_12_26_'.$migration.'.php'))->up();
        }
        $saved = DB::table('typing_challenges')->find(1);
        $untouched = DB::table('typing_challenges')->find(2);
        expect(json_decode($saved->passages, true))->toBe([['title' => 'الفقرة القديمة', 'text' => 'نص محفوظ']])
            ->and(array_column(json_decode($untouched->passages, true), 'text'))->toBe(['نص أول', 'نص ثانٍ'])
            ->and($saved->access_mode)->toBe('password')->and($untouched->access_mode)->toBe('name')
            ->and(DB::table('typing_attempts')->first()->elapsed_ms)->toBe(12345)
            ->and(DB::table('typing_attempts')->first()->status)->toBe('completed')
            ->and(Schema::hasTable('typing_join_requests'))->toBeFalse()
            ->and(Schema::hasColumn('typing_attempts', 'expires_at'))->toBeFalse();
    } finally {
        DB::setDefaultConnection($original);
        DB::purge('typing_migration_test');
    }
});
