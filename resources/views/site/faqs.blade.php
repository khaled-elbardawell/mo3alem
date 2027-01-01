@extends('site.layouts.public', ['activeNavigation' => 'faqs'])

@section('content')
    <section class="mx-auto w-[min(calc(100%_-_2rem),900px)] py-10 sm:py-14" id="faq" aria-labelledby="faq-title">
        <h1 id="faq-title" class="text-2xl font-black text-[#111a35] sm:text-3xl">الأسئلة الشائعة</h1>
        <p class="mt-2 text-sm leading-7 text-slate-600">تعرف على الأدوات، وإدارة صفوفك، وحفظ أعمالك ومشاركتها.</p>
        <div class="mt-5 grid gap-2">
        @forelse($faqs as $faq)
            <details class="group rounded-xl border border-slate-200 bg-white p-4">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-black text-[#111a35] [&::-webkit-details-marker]:hidden">
                    <span class="min-w-0 wrap-anywhere">{{ $faq->question }}</span>
                    <i class="fa-solid fa-chevron-down shrink-0 text-xs text-violet-700 transition group-open:rotate-180" aria-hidden="true"></i>
                </summary>
                <p class="mt-3 whitespace-pre-line wrap-anywhere border-t border-slate-100 pt-3 text-sm leading-7 text-slate-600">{{ $faq->answer }}</p>
            </details>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-500">لا توجد أسئلة شائعة حاليًا.</p>
        @endforelse
    </div></section>
@endsection
