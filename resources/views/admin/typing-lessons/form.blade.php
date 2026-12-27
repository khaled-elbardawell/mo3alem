@extends('admin.layouts.admin')

@section('title', $lesson->exists ? 'تعديل درس الطباعة' : 'درس طباعة جديد')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-black text-violet-600">دروس الطباعة</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight sm:text-4xl">{{ $lesson->exists ? 'تعديل الدرس' : 'درس جديد' }}</h1>
            <p class="mt-2 leading-7 text-slate-500">بيانات الدرس تحدد طريقة ظهوره، ويمكنك إدارة نصوص التدريب بعد حفظه.</p>
        </div>
        <a class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-violet-200 bg-white px-4 font-bold text-violet-700 hover:bg-violet-50" href="{{ route('admin.typing-lessons.index') }}"><i class="fa-solid fa-arrow-right"></i> كل الدروس</a>
    </div>

    <form class="mt-7 grid gap-6 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-7" method="POST" action="{{ $lesson->exists ? route('admin.typing-lessons.update', $lesson) : route('admin.typing-lessons.store') }}">
        @csrf
        @if($lesson->exists) @method('PUT') @endif

        <div class="grid gap-5 lg:grid-cols-2">
            <label class="grid gap-2 text-sm font-bold text-slate-700">عنوان الدرس
                <input class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="title" value="{{ old('title', $lesson->title) }}" maxlength="120" required>
            </label>
            <label class="grid gap-2 text-sm font-bold text-slate-700">الوصف المختصر
                <input class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="subtitle" value="{{ old('subtitle', $lesson->subtitle) }}" maxlength="180" required>
            </label>
            <label class="grid gap-2 text-sm font-bold text-slate-700">اللغة
                <select class="min-h-12 rounded-xl border border-slate-200 bg-white px-4" name="language" required>
                    <option value="ar" @selected(old('language', $lesson->language) === 'ar')>العربية</option>
                    <option value="en" @selected(old('language', $lesson->language) === 'en')>الإنجليزية</option>
                </select>
            </label>
            <label class="grid gap-2 text-sm font-bold text-slate-700">المستوى
                <input class="min-h-12 rounded-xl border border-slate-200 px-4" name="level" value="{{ old('level', $lesson->level) }}" maxlength="40" list="typingLessonLevels" required>
                <datalist id="typingLessonLevels"><option value="مبتدئ"><option value="أساسي"><option value="متوسط"><option value="متقدم"><option value="تحدي"></datalist>
            </label>
            <label class="grid gap-2 text-sm font-bold text-slate-700">هدف السرعة (WPM)
                <input class="min-h-12 rounded-xl border border-slate-200 px-4" type="number" min="1" max="200" name="goal_wpm" value="{{ old('goal_wpm', $lesson->goal_wpm) }}" required>
            </label>
            <label class="grid gap-2 text-sm font-bold text-slate-700">ترتيب الظهور
                <input class="min-h-12 rounded-xl border border-slate-200 px-4" type="number" min="0" max="10000" name="sort_order" value="{{ old('sort_order', $lesson->sort_order) }}" required>
            </label>
        </div>

        <label class="flex min-h-12 items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input class="size-5 accent-violet-700" type="checkbox" name="is_active" value="1" @checked(old('is_active', $lesson->is_active))>
            نشر الدرس في مدرب الطباعة
        </label>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a class="min-h-12 rounded-xl border border-slate-200 px-6 py-3 text-center font-bold text-slate-600 hover:bg-slate-50" href="{{ route('admin.typing-lessons.index') }}">إلغاء</a>
            <button class="min-h-12 rounded-xl bg-violet-700 px-7 font-black text-white hover:bg-violet-800" type="submit">{{ $lesson->exists ? 'حفظ التعديلات' : 'إنشاء الدرس' }}</button>
        </div>
    </form>

    @if($lesson->exists)
        <section class="mt-8 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-black">فقرات التدريب</h2>
                    <p class="mt-1 text-sm font-medium text-slate-500">يمكن أن يحتوي الدرس على فقرة واحدة أو عدة فقرات مرتبة.</p>
                </div>
                <a class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-violet-700 px-4 font-black text-white hover:bg-violet-800" href="{{ route('admin.typing-lessons.passages.create', $lesson) }}"><i class="fa-solid fa-plus"></i> إضافة فقرة</a>
            </div>

            <div class="mt-5 grid gap-3">
                @forelse($lesson->passages as $passage)
                    <article @class([
                        'grid gap-4 rounded-2xl border p-4 lg:grid-cols-[1fr_auto] lg:items-center',
                        'border-red-200 bg-red-50/40' => $passage->trashed(),
                        'border-slate-200 bg-slate-50/60' => ! $passage->trashed(),
                    ])>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                                <span class="rounded-full bg-violet-100 px-2.5 py-1 text-violet-700">الترتيب {{ $passage->sort_order }}</span>
                                <span class="rounded-full bg-slate-200 px-2.5 py-1 text-slate-600">الإصدار {{ $passage->content_version }}</span>
                                @if($passage->trashed())
                                    <span class="rounded-full bg-red-100 px-2.5 py-1 text-red-700">محذوفة</span>
                                @elseif($passage->is_active)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-emerald-700">ظاهرة</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-amber-700">مخفية</span>
                                @endif
                            </div>
                            <h3 class="mt-2 font-black">{{ $passage->title ?: 'فقرة تدريب' }}</h3>
                            <p class="mt-1 line-clamp-2 text-sm leading-7 text-slate-500" dir="{{ $lesson->language === 'ar' ? 'rtl' : 'ltr' }}">{{ $passage->content }}</p>
                        </div>
                        <div class="flex gap-2">
                            @if($passage->trashed())
                                <form method="POST" action="{{ route('admin.typing-lessons.passages.restore', [$lesson, $passage]) }}">
                                    @csrf @method('PATCH')
                                    <button class="min-h-10 rounded-xl bg-emerald-600 px-4 text-sm font-bold text-white hover:bg-emerald-700">استعادة</button>
                                </form>
                            @else
                                <a class="inline-flex min-h-10 items-center rounded-xl bg-violet-100 px-4 text-sm font-bold text-violet-700 hover:bg-violet-200" href="{{ route('admin.typing-lessons.passages.edit', [$lesson, $passage]) }}">تعديل</a>
                                <form method="POST" action="{{ route('admin.typing-lessons.passages.destroy', [$lesson, $passage]) }}" data-confirm="حذف فقرة التدريب هذه؟">
                                    @csrf @method('DELETE')
                                    <button class="min-h-10 rounded-xl bg-red-100 px-4 text-sm font-bold text-red-700 hover:bg-red-200">حذف</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-violet-200 bg-violet-50/40 p-8 text-center text-slate-500">
                        <p class="font-bold">لا توجد فقرات لهذا الدرس بعد.</p>
                        <p class="mt-1 text-sm">لن يظهر الدرس للمتدربين حتى تضيف فقرة ظاهرة واحدة على الأقل.</p>
                    </div>
                @endforelse
            </div>
        </section>
    @endif
@endsection
