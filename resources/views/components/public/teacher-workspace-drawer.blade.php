@props(['workTitle' => 'أعمالي'])

@php
    $workspaceRoutes = [
        'classrooms' => route('teacher.classrooms.index'),
        'createClassroom' => route('teacher.classrooms.store'),
        'roster' => route('teacher.classrooms.roster', '__CLASSROOM__'),
        'updateClassroom' => route('teacher.classrooms.update', '__CLASSROOM__'),
        'addStudent' => route('teacher.classrooms.students.store', '__CLASSROOM__'),
        'updateStudent' => route('teacher.classrooms.students.update', ['classroom' => '__CLASSROOM__', 'student' => '__STUDENT__']),
        'removeStudent' => route('teacher.classrooms.students.destroy', ['classroom' => '__CLASSROOM__', 'student' => '__STUDENT__']),
        'importStudents' => route('teacher.classrooms.import', '__CLASSROOM__'),
    ];
@endphp

<div data-teacher-workspace data-config="{{ json_encode($workspaceRoutes, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">
    <div class="mx-auto flex w-[min(calc(100%_-_2rem),1760px)] items-center justify-between gap-3 py-3">
        <p class="min-w-0 truncate text-sm font-bold text-slate-600" data-selected-classroom>استخدم الأداة الآن، واستدعِ طلاب صفك عندما تحتاجهم.</p>
        <button class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl bg-violet-700 px-4 text-sm font-black text-white hover:bg-violet-800" type="button" data-workspace-open aria-haspopup="dialog" aria-controls="teacherWorkspaceDialog"><i class="fa-solid fa-sliders" aria-hidden="true"></i> إدارة</button>
    </div>

    <dialog class="fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-dvh w-[min(430px,100vw)] max-w-none overflow-y-auto border-0 bg-white p-0 text-right shadow-2xl backdrop:bg-slate-950/45" id="teacherWorkspaceDialog" data-workspace-dialog aria-label="إدارة الصفوف والأعمال">
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-200 bg-white p-4">
            <div><p class="text-xs font-black text-violet-700">مساحة عمل المعلم</p><h2 class="text-xl font-black text-[#111a35]">إدارة</h2></div>
            <button class="grid size-10 place-items-center rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50" type="button" data-workspace-close aria-label="إغلاق الإدارة"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <div class="grid grid-cols-2 gap-2 p-4" role="tablist" aria-label="أقسام الإدارة">
            <button class="min-h-11 rounded-xl bg-violet-700 px-3 text-sm font-black text-white" type="button" role="tab" aria-selected="true" data-workspace-tab="classes">صفوفي وطلابي</button>
            <button class="min-h-11 rounded-xl border border-violet-200 px-3 text-sm font-black text-violet-700" type="button" role="tab" aria-selected="false" data-workspace-tab="works">{{ $workTitle }}</button>
        </div>
        <div class="px-4 pb-6" data-workspace-panel="classes" role="tabpanel">
            <form class="flex gap-2" data-workspace-create-classroom>
                <label class="min-w-0 flex-1"><span class="sr-only">اسم الصف الجديد</span><input class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-violet-500" name="name" maxlength="120" placeholder="اسم صف جديد" required></label>
                <button class="min-h-11 rounded-xl bg-violet-700 px-3 text-sm font-black text-white" type="submit">إضافة</button>
            </form>
            <p class="mt-2 min-h-5 text-xs font-bold text-slate-600" data-workspace-status role="status" aria-live="polite"></p>
            <div class="mt-3 grid max-h-52 gap-2 overflow-y-auto" data-workspace-classrooms></div>
            <button class="mt-2 hidden w-full min-h-10 rounded-xl border border-violet-200 text-sm font-black text-violet-700" type="button" data-workspace-more>المزيد من الصفوف</button>

            <section class="mt-5 hidden border-t border-slate-200 pt-4" data-workspace-classroom-detail>
                <div class="flex items-center justify-between gap-2"><h3 class="min-w-0 truncate text-lg font-black text-[#111a35]" data-workspace-classroom-title></h3><button class="min-h-10 shrink-0 rounded-xl bg-violet-700 px-3 text-sm font-black text-white" type="button" data-workspace-use-classroom>استخدام الصف</button></div>
                <form class="mt-3 flex gap-2" data-workspace-rename-classroom><label class="min-w-0 flex-1"><span class="sr-only">تعديل اسم الصف</span><input class="min-h-10 w-full rounded-xl border border-slate-200 px-3 text-sm" name="name" maxlength="120" required></label><button class="rounded-xl border border-violet-200 px-3 text-sm font-black text-violet-700" type="submit">حفظ</button></form>
                <form class="mt-4 flex gap-2" data-workspace-add-student><label class="min-w-0 flex-1"><span class="sr-only">اسم الطالب الجديد</span><input class="min-h-10 w-full rounded-xl border border-slate-200 px-3 text-sm" name="name" maxlength="120" placeholder="إضافة طالب" required></label><button class="rounded-xl border border-violet-200 px-3 text-sm font-black text-violet-700" type="submit">إضافة</button></form>
                <form class="mt-3 flex items-center gap-2" data-workspace-import-students><label class="min-w-0 flex-1 text-xs font-bold text-slate-600">استيراد CSV أو XLSX<input class="mt-1 block w-full min-w-0 text-xs" type="file" name="file" accept=".csv,.xlsx" required></label><button class="min-h-10 rounded-xl border border-violet-200 px-3 text-sm font-black text-violet-700" type="submit">استيراد</button></form>
                <p class="mt-3 text-xs font-bold text-slate-500" data-workspace-students-count></p>
                <div class="mt-2 grid max-h-64 gap-1 overflow-y-auto" data-workspace-students></div>
            </section>
        </div>
        <div class="hidden px-4 pb-6" data-workspace-panel="works" role="tabpanel"><div data-workspace-works></div></div>
    </dialog>
</div>
