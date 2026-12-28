@props(['active' => ''])

<header class="site-header fixed inset-x-0 top-0 z-50 border-b border-violet-100 bg-white/95 backdrop-blur-xl">
    <div class="mx-auto flex min-h-20 w-[min(calc(100%_-_2rem),1280px)] items-center justify-between gap-5">
        <a class="brand shrink-0" href="{{ route('home') }}" aria-label="معلم - الصفحة الرئيسية"><img class="h-14 w-auto sm:h-16" src="{{ asset('assets/logo.png') }}" alt="معلم"></a>
        <nav class="nav-links hidden items-center gap-7 text-sm font-black text-slate-700 lg:flex" aria-label="التنقل الرئيسي">
            <a class="hover:text-violet-700" href="{{ route('home') }}#tools" @if($active === 'home') data-scrollspy-target="tools" @endif>الأدوات</a>
            <a class="hover:text-violet-700" href="{{ route('home') }}#platforms" @if($active === 'home') data-scrollspy-target="platforms" @endif>منصاتنا</a>
            <a class="hover:text-violet-700" href="{{ route('home') }}#faq" @if($active === 'home') data-scrollspy-target="faq" @endif>الأسئلة الشائعة</a>
        </nav>
        <div class="hidden items-center gap-2 lg:flex">
            @auth
                <details class="group relative">
                    <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-violet-200 bg-white px-4 font-black text-violet-800 [&::-webkit-details-marker]:hidden"><i class="fa-regular fa-user" aria-hidden="true"></i><span class="max-w-36 truncate">{{ auth()->user()->name }}</span><i class="fa-solid fa-chevron-down text-xs group-open:rotate-180" aria-hidden="true"></i></summary>
                    <div class="absolute top-[calc(100%+8px)] left-0 grid min-w-52 gap-1 rounded-xl border border-violet-100 bg-white p-2 text-sm font-bold shadow-xl">
                        @if(auth()->user()->canUseTeacherWorkspace())<a class="rounded-lg px-3 py-2 hover:bg-violet-50" href="{{ route('dashboard') }}">لوحة المعلم</a><a class="rounded-lg px-3 py-2 hover:bg-violet-50" href="{{ route('teacher.classrooms.index') }}">صفوفي وطلابي</a>@endif
                        @if(auth()->user()->isAdmin())<a class="rounded-lg px-3 py-2 hover:bg-violet-50" href="{{ route('admin.dashboard') }}">لوحة الإدارة</a>@endif
                        <a class="rounded-lg px-3 py-2 hover:bg-violet-50" href="{{ route('profile.edit') }}">حسابي</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full rounded-lg px-3 py-2 text-right text-red-700 hover:bg-red-50" type="submit">تسجيل الخروج</button></form>
                    </div>
                </details>
            @else
                <a class="inline-flex min-h-11 items-center rounded-xl border border-violet-200 bg-white px-4 font-black text-violet-800 hover:bg-violet-50" href="{{ route('register') }}">إنشاء حساب</a>
                <a class="inline-flex min-h-11 items-center rounded-xl bg-violet-700 px-4 font-black text-white hover:bg-violet-800" href="{{ route('login') }}">تسجيل الدخول</a>
            @endauth
        </div>
        <button class="grid size-11 place-items-center rounded-xl border border-violet-200 text-violet-700 lg:hidden" id="mobileMenuBtn" type="button" aria-label="فتح القائمة" aria-controls="mobileDrawer" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
    </div>
    <nav class="mobile-drawer mx-auto mb-3 hidden w-[min(calc(100%_-_2rem),1280px)] gap-1 rounded-2xl border border-violet-100 bg-white p-3 shadow-xl [&.is-open]:grid" id="mobileDrawer" aria-label="التنقل على الهاتف">
        <a class="rounded-xl px-4 py-3 font-black hover:bg-violet-50" href="{{ route('home') }}#tools">الأدوات</a>
        <a class="rounded-xl px-4 py-3 font-black hover:bg-violet-50" href="{{ route('home') }}#platforms">منصاتنا</a>
        <a class="rounded-xl px-4 py-3 font-black hover:bg-violet-50" href="{{ route('home') }}#faq">الأسئلة الشائعة</a>
        <div class="mt-2 grid grid-cols-2 gap-2 border-t border-slate-100 pt-3 text-center text-sm font-black">
            @auth
                @if(auth()->user()->canUseTeacherWorkspace())<a class="rounded-xl bg-violet-700 px-3 py-3 text-white" href="{{ route('dashboard') }}">لوحة المعلم</a>@endif
                @if(auth()->user()->isAdmin())<a class="rounded-xl bg-violet-700 px-3 py-3 text-white" href="{{ route('admin.dashboard') }}">لوحة الإدارة</a>@endif
                <a class="rounded-xl border border-violet-200 px-3 py-3 text-violet-800" href="{{ route('profile.edit') }}">حسابي</a>
                <form class="col-span-2" method="POST" action="{{ route('logout') }}">@csrf<button class="min-h-11 w-full rounded-xl bg-red-50 px-3 py-2 text-red-700" type="submit">تسجيل الخروج</button></form>
            @else
                <a class="rounded-xl bg-violet-700 px-3 py-3 text-white" href="{{ route('login') }}">تسجيل الدخول</a>
                <a class="rounded-xl border border-violet-200 px-3 py-3 text-violet-800" href="{{ route('register') }}">إنشاء حساب</a>
            @endauth
        </div>
    </nav>
</header>
