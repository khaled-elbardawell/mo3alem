@extends(auth()->user()->isAdmin() ? 'admin.layouts.admin' : 'teacher.layouts.teacher')

@php
    $isOverview = $section === 'overview';
    $resourceSection = $section;
    $sectionTitle = ['overview' => 'لوحة المعلم', 'competitions' => 'مسابقاتي', 'links' => 'روابطي', 'qr' => 'رموز QR', 'certificates' => 'شهاداتي', 'boards' => 'سبوراتي'][$resourceSection];
    $createUrl = route(match ($resourceSection) {
        'links' => 'tools.short-url', 'qr' => 'tools.qr', 'certificates' => 'tools.certificates', 'boards' => 'tools.smart-board', default => 'tools.wheel',
    });
    $createLabel = match ($resourceSection) {
        'links' => 'اختصار رابط', 'qr' => 'إنشاء رمز QR', 'certificates' => 'إنشاء شهادة', 'boards' => 'إنشاء سبورة', default => 'مسابقة جديدة',
    };
@endphp
@section('title', $isOverview ? 'لوحة المعلم' : $sectionTitle)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
            <h1 class="break-words text-2xl font-extrabold sm:text-3xl">{{ $isOverview ? 'مرحبًا، ' . auth()->user()->name : $sectionTitle }}</h1>
            <p class="mt-2 text-sm leading-6 text-slate-500">{{ $isOverview ? 'صفوفك وأنشطتك التعليمية، في مكان واحد.' : 'ابحث عن عملك، وافتحه للمتابعة أو التعديل.' }}</p>
        </div>
        <a class="teacher-button teacher-button-primary" href="{{ $isOverview ? route('teacher.classrooms.index') : $createUrl }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>{{ $isOverview ? 'إدارة صفوفي' : $createLabel }}</a>
    </div>

    @unless(auth()->user()->hasVerifiedEmail())
        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">الإنشاء والتعديل متاحان بعد تفعيل البريد. <a class="font-bold underline" href="{{ route('verification.notice') }}">تفعيل البريد</a></div>
    @endunless

    @if($isOverview)
        <div class="mt-6 grid grid-cols-3 divide-x divide-x-reverse divide-slate-100 rounded-xl border border-slate-200 bg-white">
            @foreach([
                ['label' => 'صفوف', 'value' => $summary['classrooms'], 'url' => route('teacher.classrooms.index')],
                ['label' => 'طلاب', 'value' => $summary['students'], 'url' => route('teacher.classrooms.index')],
                ['label' => 'أعمال محفوظة', 'value' => $summary['works'], 'url' => '#my-resources-title'],
            ] as $stat)
                <a class="px-4 py-5 hover:bg-violet-50/50 sm:px-6" href="{{ $stat['url'] }}"><strong class="block text-2xl font-extrabold">{{ number_format($stat['value']) }}</strong><span class="mt-1 block text-sm text-slate-500">{{ $stat['label'] }}</span></a>
            @endforeach
        </div>

        <section class="mt-7" aria-labelledby="recent-classrooms-title">
            <div class="mb-3 flex items-center justify-between gap-3"><h2 id="recent-classrooms-title" class="text-lg font-extrabold">صفوفي</h2><a class="text-sm font-bold text-violet-700 hover:underline" href="{{ route('teacher.classrooms.index') }}">كل الصفوف <span aria-hidden="true">←</span></a></div>
            <div class="grid gap-3 sm:grid-cols-3">
                @forelse($recentClassrooms as $classroom)
                    <a class="flex min-w-0 items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 hover:border-violet-300" href="{{ route('teacher.classrooms.show', $classroom) }}">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-violet-50 text-violet-600"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i></span>
                        <span class="min-w-0"><strong class="block truncate text-sm font-bold">{{ $classroom->name }}</strong><span class="mt-1 block text-xs text-slate-500">{{ number_format($classroom->students_count) }} طالب</span></span>
                    </a>
                @empty
                    <div class="col-span-full flex flex-wrap items-center justify-between gap-4 rounded-xl border border-dashed border-slate-300 bg-white p-6"><div><h3 class="font-bold">ابدأ بإضافة صفك الأول</h3><p class="mt-1 text-sm text-slate-500">أضف الطلاب مرة واحدة، واستخدم الصف في أدواتك.</p></div><a class="teacher-button" href="{{ route('teacher.classrooms.index') }}">إضافة صف</a></div>
                @endforelse
            </div>
        </section>

        @php
            $resourceTypes = [
                'competitions' => ['label' => 'مسابقات العجلة', 'icon' => 'fa-dharmachakra'],
                'typing' => ['label' => 'تحدّيات الطباعة', 'icon' => 'fa-keyboard'],
                'certificates' => ['label' => 'الشهادات', 'icon' => 'fa-award'],
                'boards' => ['label' => 'السبورات', 'icon' => 'fa-chalkboard'],
                'links' => ['label' => 'الروابط المختصرة', 'icon' => 'fa-link'],
                'qr' => ['label' => 'رموز QR', 'icon' => 'fa-qrcode'],
            ];
        @endphp
        <section class="mt-7" aria-labelledby="my-resources-title">
            <h2 id="my-resources-title" class="mb-3 text-lg font-extrabold">أعمالي</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($resourceTypes as $type => $resource)
                    <a class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 hover:border-violet-300" href="{{ $type === 'typing' ? route('teacher.typing.index') : route('dashboard', ['section' => $type]) }}">
                        <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-violet-50 text-violet-600"><i class="fa-solid {{ $resource['icon'] }}" aria-hidden="true"></i></span>
                        <span class="text-sm font-bold">{{ $resource['label'] }}</span>
                        <strong class="ms-auto text-lg font-extrabold">{{ number_format($resourceCounts[$type]) }}</strong>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="mt-7" aria-labelledby="quick-tools-title">
            <h2 id="quick-tools-title" class="mb-3 text-lg font-extrabold">ابدأ نشاطًا</h2>
            <div class="flex flex-wrap gap-2">
                @foreach([
                    ['route' => 'tools.wheel', 'label' => 'عجلة الأسماء', 'icon' => 'fa-dharmachakra'],
                    ['route' => 'teacher.typing.create', 'label' => 'تحدّي طباعة', 'icon' => 'fa-keyboard'],
                    ['route' => 'tools.certificates', 'label' => 'إنشاء شهادة', 'icon' => 'fa-award'],
                    ['route' => 'tools.smart-board', 'label' => 'سبورة جديدة', 'icon' => 'fa-chalkboard'],
                    ['route' => 'tools.short-url', 'label' => 'اختصار رابط', 'icon' => 'fa-link'],
                    ['route' => 'tools.qr', 'label' => 'إنشاء رمز QR', 'icon' => 'fa-qrcode'],
                ] as $tool)
                    <a class="teacher-button" href="{{ route($tool['route']) }}"><i class="fa-solid {{ $tool['icon'] }} text-violet-600" aria-hidden="true"></i>{{ $tool['label'] }}</a>
                @endforeach
            </div>
        </section>

        <section class="mt-7" aria-labelledby="recent-works-title">
            <div class="mb-3"><h2 id="recent-works-title" class="text-lg font-extrabold">آخر أعمالك</h2><p class="mt-1 text-sm text-slate-500">أحدث أعمالك من جميع الأدوات، حسب آخر تعديل.</p></div>
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                @if($recentWorks->isEmpty())
                    <div class="px-5 py-10 text-center"><h3 class="font-bold">لا توجد أعمال محفوظة بعد</h3><p class="mt-2 text-sm text-slate-500">اختر أي أداة من «ابدأ نشاطًا»، وسيظهر عملك هنا بعد حفظه.</p></div>
                @else
                    <table class="teacher-table">
                        <caption class="sr-only">آخر الأعمال من جميع الأدوات</caption>
                        <thead><tr><th scope="col">العمل</th><th scope="col" class="hidden md:table-cell">آخر تعديل</th><th scope="col"><span class="sr-only">الإجراءات</span></th></tr></thead>
                        <tbody>
                            @foreach($recentWorks as $work)
                                @php
                                    $item = $work['item'];
                                    $type = $work['section'];
                                    $url = match ($type) {
                                        'competitions' => route('user.competitions.show', $item),
                                        'typing' => route('teacher.typing.show', $item),
                                        'links' => route('user.short-links.show', $item),
                                        'qr' => route('tools.qr', ['qr' => $item]),
                                        'boards' => route('tools.smart-board', ['board' => $item]),
                                        'certificates' => route('tools.certificates', ['certificate' => $item]),
                                    };
                                @endphp
                                <tr>
                                    <td><a class="font-bold text-slate-900 hover:text-violet-700 hover:underline" href="{{ $url }}">{{ $item->title }}</a><p class="mt-1 text-xs text-slate-500">{{ $resourceTypes[$type]['label'] }}</p></td>
                                    <td class="hidden text-xs text-slate-500 md:table-cell"><time datetime="{{ $item->updated_at->toAtomString() }}">{{ $item->updated_at->locale('ar')->diffForHumans() }}</time></td>
                                    <td><div class="flex justify-end"><a class="teacher-row-action" href="{{ $url }}" aria-label="فتح {{ $item->title }}">فتح</a></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </section>
    @endif

    @unless($isOverview)
    <section class="mt-7" aria-labelledby="resources-title">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 id="resources-title" class="text-lg font-extrabold">{{ $sectionTitle }} <span class="ms-1 text-sm font-medium text-slate-400">({{ number_format($items->total()) }})</span></h2>
        </div>
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            @unless($isOverview)
                <form class="grid items-end gap-3 border-b border-slate-200 p-4 sm:grid-cols-[minmax(0,1fr)_180px_auto_auto]" method="GET" action="{{ route('dashboard') }}">
                    <input type="hidden" name="section" value="{{ $section }}">
                    <label class="grid min-w-0 gap-1.5 text-xs font-bold text-slate-600">البحث<input class="teacher-input" type="search" name="search" value="{{ $search }}" placeholder="{{ $section === 'links' ? 'الاسم أو المقطع المختصر' : 'ابحث بالاسم…' }}"></label>
                    <label class="grid gap-1.5 text-xs font-bold text-slate-600">الترتيب<select class="teacher-input" name="sort"><option value="">آخر تعديل</option><option value="title" @selected($sort === 'title')>الاسم</option>@if($section === 'competitions')<option value="names" @selected($sort === 'names')>عدد المشاركين</option><option value="results" @selected($sort === 'results')>عدد اللفات</option>@endif @if($section === 'links')<option value="visits" @selected($sort === 'visits')>عدد الزيارات</option>@endif<option value="oldest" @selected($sort === 'oldest')>الأقدم</option></select></label>
                    <button class="teacher-button teacher-button-primary" type="submit">بحث</button>
                    @if($search !== '' || $sort !== '')<a class="teacher-button" href="{{ route('dashboard', ['section' => $section]) }}">مسح</a>@endif
                </form>
            @endunless

            @if($items->isEmpty())
                <div class="px-5 py-12 text-center">
                    <i class="fa-regular fa-folder-open mb-3 text-3xl text-slate-300" aria-hidden="true"></i>
                    <h3 class="text-lg font-bold">{{ $search !== '' ? 'لا توجد نتائج مطابقة' : 'لا توجد أعمال هنا بعد' }}</h3>
                    <p class="mt-2 text-sm text-slate-500">{{ $search !== '' ? 'جرّب اسمًا آخر أو امسح البحث لعرض جميع أعمالك.' : 'ابدأ عملًا جديدًا، وستجده هنا بعد حفظه.' }}</p>
                    <a class="teacher-button mt-5" href="{{ $search !== '' ? route('dashboard', ['section' => $resourceSection]) : $createUrl }}">{{ $search !== '' ? 'مسح البحث' : $createLabel }}</a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="teacher-table">
                        <caption class="sr-only">{{ $sectionTitle }}</caption>
                        <thead><tr><th scope="col">الاسم</th><th scope="col" class="hidden md:table-cell">التفاصيل</th><th scope="col" class="hidden xl:table-cell">آخر تعديل</th><th scope="col"><span class="sr-only">الإجراءات</span></th></tr></thead>
                        <tbody>
                            @foreach($items as $item)
                                @php
                                    $primaryUrl = match ($resourceSection) {
                                        'competitions' => route('tools.wheel', ['competition' => $item]),
                                        'links' => route('user.short-links.show', $item),
                                        'qr' => route('tools.qr', ['qr' => $item]),
                                        'boards' => route('tools.smart-board', ['board' => $item]),
                                        default => route('tools.certificates', ['certificate' => $item]),
                                    };
                                    $detail = match ($resourceSection) {
                                        'competitions' => number_format($item->names_count).' مشارك · '.number_format($item->results_count).' لفة',
                                        'links' => number_format($item->visit_count).' زيارة · '.($item->isAvailableForRedirect() ? 'نشط' : ($item->isExpired() ? 'منتهي' : 'متوقف')),
                                        'qr' => ($item->mode === \App\Enums\General\QrCodeMode::Dynamic ? 'ديناميكي · '.number_format($item->scan_count).' مسح' : 'ثابت'),
                                        'certificates' => $item->template_key === 'custom' ? 'قالب مرفوع' : 'قالب '.str_replace('b', '', $item->template_key),
                                        default => count($item->state['widgets'] ?? []).' أدوات',
                                    };
                                @endphp
                                <tr @if($resourceSection === 'links' && auth()->user()->hasVerifiedEmail()) data-short-link-tools data-short-url="{{ route('short-links.redirect', $item->slug) }}" data-qr-url="{{ route('short-links.qr', $item) }}" data-filename="muallem-{{ $item->slug }}" @endif>
                                    <td><a class="font-bold text-slate-900 hover:text-violet-700 hover:underline" href="{{ $primaryUrl }}">{{ $item->title }}</a><p class="mt-1 text-xs text-slate-500 md:hidden">{{ $detail }}</p>@if($resourceSection === 'links')<p class="mt-1 break-all text-xs text-slate-400" dir="ltr">/short/{{ $item->slug }}</p>@endif</td>
                                    <td class="hidden text-slate-500 md:table-cell">{{ $detail }}</td>
                                    <td class="hidden whitespace-nowrap text-xs text-slate-500 xl:table-cell"><time datetime="{{ $item->updated_at->toAtomString() }}" title="{{ $item->updated_at->format('Y-m-d H:i') }}">{{ $item->updated_at->locale('ar')->diffForHumans() }}</time></td>
                                    <td>
                                        <div class="flex items-start justify-end gap-2">
                                            <a class="teacher-row-action" href="{{ $primaryUrl }}" aria-label="فتح {{ $item->title }}">فتح</a>
                                            @if($resourceSection === 'links' && auth()->user()->hasVerifiedEmail())<button class="teacher-row-action" type="button" data-copy-short-link aria-label="نسخ رابط {{ $item->title }}">نسخ</button>@endif
                                            <details class="teacher-row-menu">
                                                <summary aria-label="خيارات {{ $item->title }}" class="grid size-10 cursor-pointer list-none place-items-center rounded-lg text-slate-500 hover:bg-slate-100 [&::-webkit-details-marker]:hidden"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary>
                                                <div class="teacher-row-menu-content">
                                                    @if($resourceSection === 'competitions')<a href="{{ route('user.competitions.show', $item) }}">المشاركون والنتائج</a>@endif
                                                    @if($resourceSection === 'links' && auth()->user()->hasVerifiedEmail())<button type="button" data-download-qr="png">تنزيل QR PNG</button><button type="button" data-download-qr="svg">تنزيل QR SVG</button>@endif
                                                    @if(auth()->user()->hasVerifiedEmail())
                                                        <form method="POST" action="{{ route(match ($resourceSection) { 'competitions' => 'competitions.destroy', 'links' => 'short-links.destroy', 'qr' => 'qr-codes.destroy', 'boards' => 'smart-boards.destroy', default => 'certificates.destroy' }, $item) }}" data-confirm="هل تريد حذف «{{ $item->title }}»؟">@csrf @method('DELETE')<button class="text-red-700" type="submit">حذف</button></form>
                                                    @else
                                                        <a href="{{ route('verification.notice') }}">تفعيل البريد للتعديل</a>
                                                    @endif
                                                </div>
                                            </details>
                                        </div>
                                        @if($resourceSection === 'links')<p class="text-xs text-emerald-700" data-short-link-status aria-live="polite"></p>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @unless($isOverview)<div class="border-t border-slate-100 p-4">{{ $items->links() }}</div>@endunless
            @endif
        </div>
    </section>
    @endunless
@endsection
