<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\General\Controller;
use App\Http\Requests\Admin\StoreTypingLessonRequest;
use App\Http\Requests\Admin\UpdateTypingLessonRequest;
use App\Models\TypingLesson;
use App\Services\Admin\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TypingLessonController extends Controller
{
    public function index(Request $request): View
    {
        $language = $request->string('language')->toString();
        $lessons = TypingLesson::query()
            ->withTrashed()
            ->withCount(['passages' => fn ($query) => $query->withTrashed()])
            ->when(in_array($language, ['ar', 'en'], true), fn ($query) => $query->where('language', $language))
            ->orderBy('language')
            ->ordered()
            ->paginate(config('admin.pagination.default'))
            ->withQueryString();

        return view('admin.typing-lessons.index', compact('lessons', 'language'));
    }

    public function create(): View
    {
        return view('admin.typing-lessons.form', [
            'lesson' => new TypingLesson([
                'language' => 'ar',
                'level' => 'مبتدئ',
                'goal_wpm' => 10,
                'sort_order' => (TypingLesson::withTrashed()->max('sort_order') ?? 0) + 1,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(StoreTypingLessonRequest $request, AdminAuditService $audit): RedirectResponse
    {
        $lesson = TypingLesson::query()->create([
            ...$request->validated(),
            'public_key' => 'typing-lesson-'.Str::lower((string) Str::ulid()),
        ]);

        $audit->record($request, 'typing-lesson.created', $lesson, null, $lesson->toArray());

        return redirect()->route('admin.typing-lessons.edit', $lesson)
            ->with('status', 'تم إنشاء الدرس. يمكنك الآن إضافة فقرات التدريب.');
    }

    public function edit(TypingLesson $typingLesson): View
    {
        $typingLesson->load(['passages' => fn ($query) => $query->withTrashed()->ordered()]);

        return view('admin.typing-lessons.form', ['lesson' => $typingLesson]);
    }

    public function update(
        UpdateTypingLessonRequest $request,
        TypingLesson $typingLesson,
        AdminAuditService $audit,
    ): RedirectResponse {
        $before = $typingLesson->toArray();
        $typingLesson->update($request->validated());
        $audit->record($request, 'typing-lesson.updated', $typingLesson, $before, $typingLesson->fresh()->toArray());

        return redirect()->route('admin.typing-lessons.edit', $typingLesson)
            ->with('status', 'تم تحديث الدرس.');
    }

    public function destroy(
        Request $request,
        TypingLesson $typingLesson,
        AdminAuditService $audit,
    ): RedirectResponse {
        $before = $typingLesson->toArray();
        $typingLesson->delete();
        $audit->record($request, 'typing-lesson.deleted', $typingLesson, $before);

        return redirect()->route('admin.typing-lessons.index')
            ->with('status', 'تم حذف الدرس ويمكن استعادته لاحقًا.');
    }

    public function restore(
        Request $request,
        TypingLesson $typingLesson,
        AdminAuditService $audit,
    ): RedirectResponse {
        $typingLesson->restore();
        $audit->record($request, 'typing-lesson.restored', $typingLesson, null, $typingLesson->fresh()->toArray());

        return back()->with('status', 'تمت استعادة الدرس.');
    }
}
