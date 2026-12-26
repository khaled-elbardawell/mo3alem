@props(['title'])

<a {{ $attributes->class(["inline-flex min-h-12 shrink-0 items-center gap-2 rounded-xl px-0 font-['Tajawal',system-ui,sans-serif] font-black text-violet-800 hover:bg-violet-50 focus-visible:outline-2 focus-visible:outline-violet-400 lg:gap-3 lg:px-2"]) }}
    href="{{ route('home') }}" aria-label="العودة إلى الرئيسية" data-tool-brand>
    <img class="size-8 object-contain lg:size-11" src="{{ asset('assets/icon.png') }}" alt="" width="44" height="44">
    <span class="hidden whitespace-nowrap border-r border-slate-200 pr-3 text-sm text-slate-600 sm:inline" data-tool-brand-title>الأدوات <span class="mx-1 text-slate-300" aria-hidden="true">/</span> <strong class="text-violet-700">{{ $title }}</strong></span>
</a>
