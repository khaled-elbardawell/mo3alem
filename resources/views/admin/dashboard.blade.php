@extends('admin.layouts.admin')

@use('Illuminate\Support\Number')

@section('title', 'نظرة عامة')

@section('content')
    @php
        $resources = [
            ['key' => 'competitions', 'label' => 'مسابقات العجلة', 'icon' => 'fa-trophy'],
            ['key' => 'typing_challenges', 'label' => 'تحدّيات الطباعة', 'icon' => 'fa-keyboard'],
            ['key' => 'certificates', 'label' => 'الشهادات', 'icon' => 'fa-award'],
            ['key' => 'smart_boards', 'label' => 'السبورات', 'icon' => 'fa-chalkboard'],
            ['key' => 'short_links', 'label' => 'الروابط المختصرة', 'icon' => 'fa-link'],
            ['key' => 'qr_codes', 'label' => 'رموز QR', 'icon' => 'fa-qrcode'],
        ];
        $worksCount = collect($resources)->sum(fn (array $resource): int => $metrics[$resource['key']]);
        $shortcuts = [
            ['route' => 'admin.users.index', 'label' => 'إدارة الحسابات', 'description' => 'المعلمون والمديرون وحالة كل حساب.', 'icon' => 'fa-users'],
            ['route' => 'admin.ad-campaigns.index', 'label' => 'الحملات الإعلانية', 'description' => Number::format($metrics['active_campaigns'], locale: 'ar').' حملة نشطة الآن.', 'icon' => 'fa-rectangle-ad'],
            ['route' => 'admin.qr-templates.index', 'label' => 'قوالب QR', 'description' => 'تجهيز تصاميم الرموز المتاحة للمعلمين.', 'icon' => 'fa-qrcode'],
            ['route' => 'admin.certificate-templates.index', 'label' => 'قوالب الشهادات', 'description' => 'إدارة القوالب والخلفيات الجاهزة.', 'icon' => 'fa-award'],
            ['route' => 'admin.typing-lessons.index', 'label' => 'دروس الطباعة', 'description' => 'تنظيم الدروس والنصوص التدريبية.', 'icon' => 'fa-keyboard'],
            ['route' => 'admin.settings.edit', 'label' => 'إعدادات الموقع', 'description' => 'تحديث معلومات الموقع وروابط الفوتر.', 'icon' => 'fa-sliders'],
        ];
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="mb-2 text-xs font-bold text-violet-700">لوحة الإدارة</p>
            <h1 class="text-2xl font-extrabold sm:text-3xl">مرحبًا، {{ auth()->user()->name }}</h1>
            <p class="mt-2 text-sm leading-6 text-slate-500">حسابات المنصة ومحتواها، في مكان واحد.</p>
        </div>
        <a class="teacher-button teacher-button-primary" href="{{ route('admin.teachers.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>إضافة معلم</a>
    </div>

    <section class="mt-6" aria-labelledby="current-platform-state">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 id="current-platform-state" class="text-lg font-extrabold">الحالة الحالية</h2>
            <time class="text-xs text-slate-500" datetime="{{ $today->toDateString() }}">{{ $today->locale('ar')->translatedFormat('l، j F Y') }}</time>
        </div>
        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-slate-200 bg-slate-200 sm:grid-cols-4">
            @foreach([
                ['label' => 'حسابات', 'value' => $metrics['users']],
                ['label' => 'صفوف', 'value' => $metrics['classrooms']],
                ['label' => 'طلاب', 'value' => $metrics['students']],
                ['label' => 'أعمال محفوظة', 'value' => $worksCount],
            ] as $stat)
                <div class="flex flex-col-reverse gap-1 bg-white px-5 py-5"><dt class="text-sm text-slate-500">{{ $stat['label'] }}</dt><dd class="text-2xl font-extrabold">{{ Number::format($stat['value'], locale: 'ar') }}</dd></div>
            @endforeach
        </dl>
    </section>

    <section class="mt-7" aria-labelledby="admin-shortcuts-title">
        <h2 id="admin-shortcuts-title" class="mb-3 text-lg font-extrabold">إدارة المنصة</h2>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($shortcuts as $shortcut)
                <a class="group flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-violet-300 hover:bg-violet-50/30" href="{{ route($shortcut['route']) }}">
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-violet-50 text-violet-600"><i class="fa-solid {{ $shortcut['icon'] }}" aria-hidden="true"></i></span>
                    <span class="min-w-0"><strong class="block text-sm font-bold group-hover:text-violet-700">{{ $shortcut['label'] }}</strong><span class="mt-1 block text-xs leading-6 text-slate-500">{{ $shortcut['description'] }}</span></span>
                    <span class="ms-auto text-slate-400 group-hover:text-violet-700" aria-hidden="true">←</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="mt-7" aria-labelledby="platform-resources-title">
        <div class="mb-3"><h2 id="platform-resources-title" class="text-lg font-extrabold">موارد المنصة</h2><p class="mt-1 text-xs leading-6 text-slate-500">الأعمال الموجودة حاليًا في حسابات المستخدمين، دون العناصر المحذوفة.</p></div>
        <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($resources as $resource)
                <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4">
                    <i class="fa-solid {{ $resource['icon'] }} w-5 text-center text-violet-600" aria-hidden="true"></i><dt class="text-sm font-bold">{{ $resource['label'] }}</dt><dd class="ms-auto text-lg font-extrabold">{{ Number::format($metrics[$resource['key']], locale: 'ar') }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="mt-7" aria-labelledby="recent-accounts-title">
        <div class="mb-3 flex items-center justify-between gap-3"><h2 id="recent-accounts-title" class="text-lg font-extrabold">أحدث الحسابات</h2><a class="text-sm font-bold text-violet-700 hover:underline" href="{{ route('admin.users.index') }}">إدارة الحسابات <span aria-hidden="true">←</span></a></div>
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <table class="teacher-table">
                <caption class="sr-only">أحدث خمسة حسابات مسجلة في المنصة</caption>
                <thead><tr><th scope="col">الحساب</th><th scope="col" class="hidden sm:table-cell">تاريخ الإنشاء</th><th scope="col"><span class="sr-only">الإجراءات</span></th></tr></thead>
                <tbody>
                    @foreach($recentUsers as $user)
                        <tr>
                            <td><a class="font-bold hover:text-violet-700 hover:underline" href="{{ route('admin.users.edit', $user) }}">{{ $user->name }}</a><p class="mt-1 text-xs text-slate-500">{{ $user->isAdmin() ? 'مدير' : 'معلم' }} @if($user->status === \App\Enums\General\UserStatus::Suspended)<span class="ms-2 rounded bg-red-50 px-2 py-1 text-red-700">معلّق</span>@endif</p></td>
                            <td class="hidden text-xs text-slate-500 sm:table-cell"><time datetime="{{ $user->created_at->toAtomString() }}">{{ $user->created_at->locale('ar')->translatedFormat('j F Y') }}</time></td>
                            <td><a class="teacher-row-action" href="{{ route('admin.users.edit', $user) }}" aria-label="إدارة حساب {{ $user->name }}">إدارة</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-6 flex flex-wrap gap-2">
        <a class="teacher-button" href="{{ route('admin.audit-logs') }}"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>سجل الإدارة</a>
        <a class="teacher-button" href="{{ route('admin.analytics') }}"><i class="fa-solid fa-chart-line" aria-hidden="true"></i>نشاط الأدوات</a>
    </div>
@endsection