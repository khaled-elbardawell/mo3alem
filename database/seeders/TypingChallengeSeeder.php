<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\TypingLesson;
use App\Models\TypingLessonPassage;
use App\Models\User;
use App\Services\Teacher\TypingChallengeService;
use Illuminate\Database\Seeder;
use LogicException;

class TypingChallengeSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Only available locally or in tests.');
        }
        $teacher = User::factory()->create(['name' => 'معلم تجربة الطباعة']);
        $classroom = Classroom::factory()->create(['teacher_id' => $teacher->id, 'name' => 'صف التجربة']);
        $students = collect(['أحمد', 'أحمد', 'ليان'])->map(fn (string $name) => Student::factory()->create(['teacher_id' => $teacher->id, 'name' => $name]));
        $classroom->students()->attach($students->pluck('id')->all(), ['teacher_id' => $teacher->id]);
        if (app()->environment('testing')) {
            TypingLesson::query()->update(['is_active' => false]);
        }
        foreach (['en' => ['hello world', 'go on'], 'ar' => ['ت ن', 'ن ت']] as $language => $texts) {
            $lesson = TypingLesson::factory()->create(['language' => $language, 'title' => 'مسار المتصفح', 'sort_order' => 1]);
            foreach ($texts as $index => $text) {
                TypingLessonPassage::factory()->create(['typing_lesson_id' => $lesson->id, 'title' => null, 'content' => $text, 'sort_order' => $index]);
            }
        }
        $rooms = [];
        foreach (['name', 'password', 'arabic'] as $mode) {
            $challenge = app(TypingChallengeService::class)->create($teacher, ['title' => 'تحدّي البيت', 'classroom_id' => $classroom->id, 'access_mode' => $mode === 'password' ? 'password' : 'name', 'language' => $mode === 'arabic' ? 'ar' : 'en']);
            $rooms[$mode] = ['id' => $challenge->id, 'room' => $challenge->public_code, 'students' => $challenge->participants->map(fn ($participant): array => ['id' => $participant->id, 'code' => $participant->access_code, 'name' => $participant->name_snapshot])->values()->all()];
        }
        if (app()->environment('testing')) {
            $this->command?->line('TYPING_FIXTURES_JSON:'.json_encode(['email' => $teacher->email, 'classroom' => $classroom->id, 'rooms' => $rooms], JSON_UNESCAPED_UNICODE));
        }
    }
}
