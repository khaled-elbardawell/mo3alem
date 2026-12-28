@extends('site.layouts.public')

@section('content')
    <article class="mx-auto w-[min(calc(100%_-_2rem),900px)] py-10 sm:py-14">
        <div class="border-b border-slate-200 pb-6">
            <p class="text-sm font-black text-violet-700">معلم</p>
            <h1 class="mt-2 text-3xl font-black text-[#111a35] sm:text-4xl">سياسة الخصوصية</h1>
            @if($updatedAt)
                <p class="mt-3 text-sm text-slate-500">آخر تحديث: <time datetime="{{ $updatedAt->toDateString() }}">{{ $updatedAt->format('Y-m-d') }}</time></p>
            @endif
        </div>

        @if(filled($contentHtml->toHtml()))
            <x-general.formatted-content :html="$contentHtml" data-privacy-policy-content />
        @else
            <p class="py-8 text-slate-600">لم يتم نشر سياسة الخصوصية بعد.</p>
        @endif

        <a class="mt-8 inline-flex min-h-11 items-center gap-2 rounded-xl bg-violet-50 px-4 font-bold text-violet-700 hover:bg-violet-100" href="{{ route('home') }}">
            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i> العودة إلى الرئيسية
        </a>
    </article>
@endsection
