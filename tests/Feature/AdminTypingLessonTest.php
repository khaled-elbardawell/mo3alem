<?php

use App\Enums\General\UserRole;
use App\Models\AdminAuditLog;
use App\Models\TypingLesson;
use App\Models\TypingLessonPassage;
use App\Models\User;

test('an administrator can manage typing lessons and passages used by the public trainer', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->post(route('admin.typing-lessons.store'), [
        'language' => 'ar',
        'title' => 'درس الحروف الجديدة',
        'subtitle' => 'تدريب على حرفي س وش',
        'level' => 'مبتدئ',
        'goal_wpm' => 12,
        'sort_order' => 50,
        'is_active' => 1,
    ])->assertRedirect();

    $lesson = TypingLesson::query()->where('title', 'درس الحروف الجديدة')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.typing-lessons.edit', $lesson))
        ->assertSuccessful()
        ->assertSee('فقرات التدريب');

    $this->actingAs($admin)->post(route('admin.typing-lessons.passages.store', $lesson), [
        'title' => 'الفقرة الأولى',
        'content' => 'سس شش سش شس سلام شمس',
        'sort_order' => 1,
        'is_active' => 1,
    ])->assertRedirect(route('admin.typing-lessons.edit', $lesson));

    $passage = $lesson->passages()->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.typing-lessons.passages.edit', [$lesson, $passage]))
        ->assertSuccessful()
        ->assertSee('نص التدريب');

    $response = $this->get(route('tools.typing-trainer'))->assertSuccessful();
    $arabicLessons = collect($response->viewData('typingLessons')['ar']);
    $toolLesson = $arabicLessons->firstWhere('id', $lesson->public_key);

    expect($toolLesson)->not->toBeNull()
        ->and($toolLesson['passages'][0])->toMatchArray([
            'id' => $passage->public_key,
            'title' => 'الفقرة الأولى',
            'text' => 'سس شش سش شس سلام شمس',
            'version' => 1,
        ]);

    $this->actingAs($admin)->put(route('admin.typing-lessons.passages.update', [$lesson, $passage]), [
        'title' => 'الفقرة الأولى',
        'content' => 'سس شش سش شس سلام شمس مدرسة',
        'sort_order' => 1,
        'is_active' => 1,
    ])->assertRedirect(route('admin.typing-lessons.edit', $lesson));

    expect($passage->fresh()->content_version)->toBe(2);
    expect(AdminAuditLog::query()->where('subject_type', $passage->getMorphClass())->count())->toBe(2);
});

test('hidden passages and lessons are not exposed by the typing trainer', function () {
    $hiddenLesson = TypingLesson::factory()->create(['language' => 'en', 'is_active' => false]);
    $visibleLesson = TypingLesson::factory()->create(['language' => 'en', 'is_active' => true]);
    TypingLessonPassage::factory()->for($hiddenLesson, 'lesson')->create(['is_active' => true]);
    TypingLessonPassage::factory()->for($visibleLesson, 'lesson')->create(['is_active' => false]);

    $englishLessons = collect($this->get(route('tools.typing-trainer'))
        ->assertSuccessful()
        ->viewData('typingLessons')['en']);

    expect($englishLessons->pluck('id'))
        ->not->toContain($hiddenLesson->public_key)
        ->not->toContain($visibleLesson->public_key);
});

test('an administrator can delete and restore typing lessons and passages', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $lesson = TypingLesson::factory()->create();
    $passage = TypingLessonPassage::factory()->for($lesson, 'lesson')->create();

    $this->actingAs($admin)
        ->delete(route('admin.typing-lessons.passages.destroy', [$lesson, $passage]))
        ->assertRedirect(route('admin.typing-lessons.edit', $lesson));
    $this->assertSoftDeleted($passage);

    $this->actingAs($admin)
        ->patch(route('admin.typing-lessons.passages.restore', [$lesson, $passage->id]))
        ->assertRedirect(route('admin.typing-lessons.edit', $lesson));
    $this->assertNotSoftDeleted($passage->fresh());

    $this->actingAs($admin)->delete(route('admin.typing-lessons.destroy', $lesson))->assertRedirect();
    $this->assertSoftDeleted($lesson);

    $this->actingAs($admin)->patch(route('admin.typing-lessons.restore', $lesson->id))->assertRedirect();
    $this->assertNotSoftDeleted($lesson->fresh());
});

test('regular users cannot manage typing lessons', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.typing-lessons.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.typing-lessons.store'), [])->assertForbidden();
});
