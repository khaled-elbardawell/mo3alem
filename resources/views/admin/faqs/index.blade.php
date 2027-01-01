@extends('admin.layouts.admin')

@section('title', 'الأسئلة الشائعة')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-black text-violet-600">محتوى صفحة الأسئلة الشائعة</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight sm:text-4xl">الأسئلة الشائعة</h1>
            <p class="mt-2 leading-7 text-slate-500">أضف الأسئلة وإجاباتها، وعدل ترتيبها وحالة ظهورها للزوار.</p>
        </div>
        <a class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-violet-700 px-5 font-black text-white hover:bg-violet-800" href="{{ route('admin.faqs.create') }}">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> إضافة سؤال
        </a>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        @forelse($faqs as $faq)
            <article class="flex min-w-0 flex-col rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                    <span class="rounded-full bg-violet-100 px-2.5 py-1 text-violet-700">الترتيب {{ $faq->sort_order }}</span>
                    @if($faq->is_active)
                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-emerald-700">ظاهر</span>
                    @else
                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-amber-700">مخفي</span>
                    @endif
                </div>
                <h2 class="mt-3 wrap-anywhere text-lg font-black">{{ $faq->question }}</h2>
                <p class="mt-2 mb-4 line-clamp-3 whitespace-pre-line wrap-anywhere text-sm leading-7 text-slate-500">{{ $faq->answer }}</p>
                <div class="mt-auto grid grid-cols-2 gap-2 border-t border-slate-100 pt-4">
                    <a class="inline-flex min-h-11 items-center justify-center rounded-xl bg-violet-50 px-4 font-bold text-violet-700 hover:bg-violet-100" href="{{ route('admin.faqs.edit', $faq) }}" aria-label="تعديل السؤال: {{ $faq->question }}">تعديل</a>
                    <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" data-confirm="هل تريد حذف هذا السؤال نهائيًا من الأسئلة الشائعة؟">
                        @csrf
                        @method('DELETE')
                        <button class="min-h-11 w-full rounded-xl bg-red-50 px-4 font-bold text-red-700 hover:bg-red-100" type="submit" aria-label="حذف السؤال: {{ $faq->question }}">حذف</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="rounded-3xl border border-dashed border-violet-200 bg-white p-10 text-center text-slate-500 lg:col-span-2">
                <i class="fa-solid fa-circle-question text-4xl text-violet-300" aria-hidden="true"></i>
                <p class="mt-3 font-bold">لا توجد أسئلة شائعة بعد. أضف السؤال الأول ليظهر في صفحة الأسئلة الشائعة.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $faqs->links() }}</div>
@endsection
