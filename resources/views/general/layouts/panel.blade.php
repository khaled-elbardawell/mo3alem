<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $panelTitle) | معلم</title>
    <link rel="icon" href="{{ asset('assets/icon.png') }}" sizes="32x32">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="teacher-panel admin-panel min-h-screen bg-slate-50 pt-20 font-['RB',sans-serif] text-slate-900 antialiased">
    <x-site.site-header />
    <a class="sr-only focus:not-sr-only focus:fixed focus:top-24 focus:right-4 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3" href="#admin-content">انتقل إلى المحتوى</a>
    <div class="mx-auto grid max-w-[1440px] items-start lg:grid-cols-[220px_minmax(0,1fr)]">
        <aside class="sticky top-20 hidden h-[calc(100dvh-5rem)] overflow-y-auto border-l border-slate-200 bg-white px-3 py-7 lg:block">
            <p class="px-3 pb-5 text-base font-extrabold">{{ $panelTitle }}</p>
            <x-general.panel-navigation :items="$panelNavigation" label="أقسام لوحة الإدارة" />
            <a class="mt-6 flex min-h-11 items-center gap-3 border-t border-slate-100 px-3 pt-5 text-sm font-bold text-slate-500 hover:text-violet-700" href="{{ route('home') }}#tools"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>استكشف الأدوات</a>
        </aside>
        <div class="min-w-0">
            <details class="mx-4 mt-4 rounded-xl border border-slate-200 bg-white lg:hidden" data-admin-menu>
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 font-bold [&::-webkit-details-marker]:hidden"><span><i class="fa-solid fa-bars ms-2" aria-hidden="true"></i>أقسام لوحة الإدارة</span><i class="fa-solid fa-chevron-down text-xs text-slate-400" aria-hidden="true"></i></summary>
                <div class="border-t border-slate-100 p-2"><x-general.panel-navigation :items="$panelNavigation" label="أقسام لوحة الإدارة" /></div>
            </details>
            <main id="admin-content" class="min-w-0 px-4 py-6 sm:px-7 lg:p-8" tabindex="-1">
                @if(session('status'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 font-bold text-emerald-800" role="status">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-red-800" role="alert"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
