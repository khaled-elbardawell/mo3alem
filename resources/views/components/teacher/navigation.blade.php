@php
    $currentSection = in_array(request('section'), ['competitions', 'links', 'qr', 'certificates', 'boards'], true) ? request('section') : 'overview';
    $navigation = [
        ['route' => 'dashboard', 'active' => 'dashboard', 'section' => 'overview', 'icon' => 'fa-house', 'label' => 'الرئيسية'],
        ['route' => 'teacher.classrooms.index', 'active' => 'teacher.classrooms.*', 'icon' => 'fa-chalkboard-user', 'label' => 'صفوفي وطلابي'],
        ['route' => 'teacher.typing.index', 'active' => 'teacher.typing.*', 'icon' => 'fa-keyboard', 'label' => 'تحدّيات الطباعة'],
        ['heading' => 'مواردي'],
        ['route' => 'dashboard', 'active' => ['dashboard', 'user.competitions.*'], 'section' => 'competitions', 'icon' => 'fa-trophy', 'label' => 'مسابقاتي'],
        ['route' => 'dashboard', 'active' => ['dashboard', 'user.short-links.*'], 'section' => 'links', 'icon' => 'fa-link', 'label' => 'روابطي'],
        ['route' => 'dashboard', 'active' => 'dashboard', 'section' => 'qr', 'icon' => 'fa-qrcode', 'label' => 'رموز QR'],
        ['route' => 'dashboard', 'active' => 'dashboard', 'section' => 'certificates', 'icon' => 'fa-award', 'label' => 'شهاداتي'],
        ['route' => 'dashboard', 'active' => 'dashboard', 'section' => 'boards', 'icon' => 'fa-chalkboard', 'label' => 'سبوراتي'],
        ['heading' => 'الحساب'],
        ['route' => 'profile.edit', 'active' => 'profile.edit', 'icon' => 'fa-user-gear', 'label' => 'حسابي'],
    ];

    if (auth()->user()->isAdmin()) {
        $navigation[] = ['heading' => 'الإدارة'];
        $navigation[] = ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'fa-chart-pie', 'label' => 'لوحة الإدارة'];
    }
@endphp
<nav class="grid gap-1" aria-label="أقسام لوحة المعلم">
    @foreach($navigation as $item)
        @if(isset($item['heading']))
            <p class="px-3 pt-5 pb-2 text-xs font-bold text-slate-400">{{ $item['heading'] }}</p>
        @else
            @php
                $isActive = request()->routeIs(...(array) $item['active']) && (! request()->routeIs('dashboard') || ($item['section'] ?? null) === $currentSection);
                $parameters = isset($item['section']) && $item['section'] !== 'overview' ? ['section' => $item['section']] : [];
            @endphp
            <a @class(['flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-bold transition-colors', 'bg-violet-50 text-violet-800' => $isActive, 'text-slate-600 hover:bg-slate-50 hover:text-violet-700' => ! $isActive]) href="{{ route($item['route'], $parameters) }}" @if($isActive) aria-current="page" @endif>
                <i class="fa-solid {{ $item['icon'] }} w-5 text-center" aria-hidden="true"></i>{{ $item['label'] }}
            </a>
        @endif
    @endforeach
</nav>
