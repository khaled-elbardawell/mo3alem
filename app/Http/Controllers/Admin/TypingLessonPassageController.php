<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Admin\StoreTypingLessonPassageRequest;
use App\Http\Requests\Admin\UpdateTypingLessonPassageRequest;
use App\Models\TypingLesson;
use App\Models\TypingLessonPassage;
use App\Services\Admin\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TypingLessonPassageController extends Controller
{
    public function create(TypingLesson $typingLesson): View
    {
        return view('admin.typing-lessons.passage-form', [
            'lesson' => $typingLesson,
            'passage' => new TypingLessonPassage([
                'sort_order' => ($typingLesson->passages()->withTrashed()->max('sort_order') ?? 0) + 1,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(
        StoreTypingLessonPassageRequest $request,
        TypingLesson $typingLesson,
        AdminAuditService $audit,
    ): RedirectResponse {
        $passage = $typingLesson->passages()->create([
            ...$request->validated(),
            'public_key' => 'typing-passage-'.Str::lower((string) Str::ulid()),
        ]);

        $audit->record($request, 'typing-lesson-passage.created', $passage, null, $passage->toArray());

        return redirect()->route('admin.typing-lessons.edit', $typingLesson)
            ->with('status', 'تمت إضافة فقرة التدريب.');
    }

    public function edit(TypingLesson $typingLesson, TypingLessonPassage $passage): View
    {
        return view('admin.typing-lessons.passage-form', [
            'lesson' => $typingLesson,
            'passage' => $passage,
        ]);
    }

    public function update(
        UpdateTypingLessonPassageRequest $request,
        TypingLesson $typingLesson,
        TypingLessonPassage $passage,
        AdminAuditService $audit,
    ): RedirectResponse {
        $before = $passage->toArray();
        $data = $request->validated();

        if ($data['content'] !== $passage->content) {
            $data['content_version'] = $passage->content_version + 1;
        }

        $passage->update($data);
        $audit->record($request, 'typing-lesson-passage.updated', $passage, $before, $passage->fresh()->toArray());

        return redirect()->route('admin.typing-lessons.edit', $typingLesson)
            ->with('status', 'تم تحديث فقرة التدريب.');
    }

    public function destroy(
        Request $request,
        TypingLesson $typingLesson,
        TypingLessonPassage $passage,
        AdminAuditService $audit,
    ): RedirectResponse {
        $before = $passage->toArray();
        $passage->delete();
        $audit->record($request, 'typing-lesson-passage.deleted', $passage, $before);

        return redirect()->route('admin.typing-lessons.edit', $typingLesson)
            ->with('status', 'تم حذف الفقرة ويمكن استعادتها لاحقًا.');
    }

    public function restore(
        Request $request,
        TypingLesson $typingLesson,
        TypingLessonPassage $passage,
        AdminAuditService $audit,
    ): RedirectResponse {
        $passage->restore();
        $audit->record($request, 'typing-lesson-passage.restored', $passage, null, $passage->fresh()->toArray());

        return redirect()->route('admin.typing-lessons.edit', $typingLesson)
            ->with('status', 'تمت استعادة فقرة التدريب.');
    }
}
