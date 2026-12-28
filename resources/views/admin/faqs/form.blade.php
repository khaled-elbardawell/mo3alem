@extends('admin.layouts.admin')

@section('title', $faq->exists ? 'تعديل السؤال' : 'إضافة سؤال')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-black text-violet-600">الأسئلة الشائعة</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight sm:text-4xl">{{ $faq->exists ? 'تعديل السؤال' : 'إضافة سؤال' }}</h1>
            <p class="mt-2 leading-7 text-slate-500">تظهر الأسئلة المنشورة في الصفحة الرئيسية حسب ترتيب الظهور، من الأصغر إلى الأكبر.</p>
        </div>
        <a class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-violet-200 bg-white px-4 font-bold text-violet-700 hover:bg-violet-50" href="{{ route('admin.faqs.index') }}">
            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i> كل الأسئلة
        </a>
    </div>

    <form class="mt-7 grid gap-5 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-7" method="POST" action="{{ $faq->exists ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}">
        @csrf
        @if($faq->exists) @method('PUT') @endif

        <label class="grid gap-2 text-sm font-bold text-slate-700">السؤال
            <input class="min-h-12 min-w-0 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="question" value="{{ old('question', $faq->question) }}" maxlength="255" required>
        </label>

        <label class="grid gap-2 text-sm font-bold text-slate-700">الإجابة
            <textarea class="min-w-0 rounded-xl border border-slate-200 px-4 py-3 leading-7 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="answer" rows="7" maxlength="10000" required>{{ old('answer', $faq->answer) }}</textarea>
        </label>

        <label class="grid gap-2 text-sm font-bold text-slate-700">ترتيب الظهور
            <input class="min-h-12 min-w-0 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100 sm:max-w-64" type="number" min="0" max="10000" name="sort_order" value="{{ old('sort_order', $faq->sort_order) }}" required>
        </label>

        <label class="flex min-h-12 items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-bold text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input class="size-5 shrink-0 accent-violet-700" type="checkbox" name="is_active" value="1" @checked(old('is_active', $faq->is_active))>
            إظهار السؤال في الصفحة الرئيسية
        </label>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a class="min-h-12 rounded-xl border border-slate-200 px-6 py-3 text-center font-bold text-slate-600 hover:bg-slate-50" href="{{ route('admin.faqs.index') }}">إلغاء</a>
            <button class="min-h-12 rounded-xl bg-violet-700 px-7 font-black text-white hover:bg-violet-800" type="submit">{{ $faq->exists ? 'حفظ التعديلات' : 'إضافة السؤال' }}</button>
        </div>
    </form>
@endsection
