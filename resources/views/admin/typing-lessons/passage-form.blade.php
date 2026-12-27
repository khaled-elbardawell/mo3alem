@extends('admin.layouts.admin')

@section('title', $passage->exists ? 'تعديل فقرة التدريب' : 'فقرة تدريب جديدة')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-black text-violet-600">{{ $lesson->title }}</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight sm:text-4xl">{{ $passage->exists ? 'تعديل فقرة التدريب' : 'فقرة تدريب جديدة' }}</h1>
            <p class="mt-2 leading-7 text-slate-500">اكتب النص الذي سيتدرّب المستخدم على طباعته وحدد ترتيبه داخل الدرس.</p>
        </div>
        <a class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-violet-200 bg-white px-4 font-bold text-violet-700 hover:bg-violet-50" href="{{ route('admin.typing-lessons.edit', $lesson) }}"><i class="fa-solid fa-arrow-right"></i> العودة للدرس</a>
    </div>

    <form class="mt-7 grid max-w-5xl gap-6 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-7" method="POST" action="{{ $passage->exists ? route('admin.typing-lessons.passages.update', [$lesson, $passage]) : route('admin.typing-lessons.passages.store', $lesson) }}">
        @csrf
        @if($passage->exists) @method('PUT') @endif

        <label class="grid gap-2 text-sm font-bold text-slate-700">عنوان الفقرة <span class="font-medium text-slate-400">(اختياري)</span>
            <input class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="title" value="{{ old('title', $passage->title) }}" maxlength="120" placeholder="مثال: تدريب الكلمات">
        </label>

        <label class="grid gap-2 text-sm font-bold text-slate-700">نص التدريب
            <textarea class="min-h-52 rounded-2xl border border-slate-200 px-4 py-3 text-lg leading-9 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="content" maxlength="3000" dir="{{ $lesson->language === 'ar' ? 'rtl' : 'ltr' }}" required>{{ old('content', $passage->content) }}</textarea>
            <span class="text-xs font-medium text-slate-400">حتى 3000 حرف. عند تغيير النص بعد نشره سيُنشأ إصدار جديد لحماية دقة نتائج المستخدمين.</span>
        </label>

        <div class="grid gap-5 sm:grid-cols-2">
            <label class="grid gap-2 text-sm font-bold text-slate-700">ترتيب الفقرة
                <input class="min-h-12 rounded-xl border border-slate-200 px-4" type="number" min="0" max="10000" name="sort_order" value="{{ old('sort_order', $passage->sort_order) }}" required>
            </label>
            <label class="flex min-h-12 items-center gap-3 self-end rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-bold text-slate-700">
                <input type="hidden" name="is_active" value="0">
                <input class="size-5 accent-violet-700" type="checkbox" name="is_active" value="1" @checked(old('is_active', $passage->is_active))>
                إظهار الفقرة في الدرس
            </label>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a class="min-h-12 rounded-xl border border-slate-200 px-6 py-3 text-center font-bold text-slate-600 hover:bg-slate-50" href="{{ route('admin.typing-lessons.edit', $lesson) }}">إلغاء</a>
            <button class="min-h-12 rounded-xl bg-violet-700 px-7 font-black text-white hover:bg-violet-800" type="submit">حفظ الفقرة</button>
        </div>
    </form>
@endsection
