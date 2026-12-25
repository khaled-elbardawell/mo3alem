@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.teacher')

@section('title', auth()->user()->isAdmin() ? 'مواردي' : 'لوحة المعلم')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="text-sm font-black text-violet-600">{{ auth()->user()->isAdmin() ? 'مواردي' : 'مرحبًا، ' . auth()->user()->name }}</div>
            <h1 class="mt-1 text-3xl font-black">{{ auth()->user()->isAdmin() ? 'مواردي' : 'لوحة المعلم' }}</h1>
            <p class="mt-2 text-slate-500">أدر مسابقاتك وقوائمك وروابطك وتصاميم QR وشهاداتك من مكان واحد.</p>
        </div>
        <a class="rounded-xl bg-violet-700 px-5 py-3 font-black text-white hover:bg-violet-800"
            href="{{ match ($section) {
                'qr' => route('tools.qr'),
                'links' => route('tools.short-url'),
                'certificates' => route('tools.certificates'),
                'boards' => route('tools.smart-board'),
                default => route('tools.wheel'),
            } }}">
            {{ match ($section) {
                'qr' => 'إنشاء QR جديد',
                'links' => 'اختصار رابط جديد',
                'certificates' => 'إنشاء شهادة جديدة',
                'boards' => 'إنشاء سبورة جديدة',
                default => 'مسابقة جديدة',
            } }}
        </a>
    </div>

    @unless(auth()->user()->hasVerifiedEmail())
        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900">
            يمكنك عرض بياناتك، لكن الإنشاء والتعديل والحذف متاح بعد تفعيل البريد.
            <a class="font-black underline" href="{{ route('verification.notice') }}">تفعيل البريد</a>
        </div>
    @endunless

    @if($section === 'competitions' && auth()->user()->isTeacher())
        <div class="mt-7 grid gap-3 sm:grid-cols-3">
            @foreach([
                ['label' => 'صفوفي', 'value' => $summary['classrooms'], 'route' => 'teacher.classrooms.index', 'icon' => 'fa-chalkboard-user'],
                ['label' => 'طلابي', 'value' => $summary['students'], 'route' => 'teacher.classrooms.index', 'icon' => 'fa-user-graduate'],
                ['label' => 'مسابقاتي', 'value' => $summary['competitions'], 'route' => 'dashboard', 'icon' => 'fa-trophy'],
            ] as $stat)
                <a class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-violet-300 hover:shadow-md" href="{{ route($stat['route']) }}">
                    <div><p class="text-sm font-bold text-slate-500">{{ $stat['label'] }}</p><p class="mt-2 text-3xl font-black">{{ number_format($stat['value']) }}</p></div>
                    <span class="grid size-12 place-items-center rounded-2xl bg-violet-100 text-lg text-violet-700"><i class="fa-solid {{ $stat['icon'] }}" aria-hidden="true"></i></span>
                </a>
            @endforeach
        </div>
        <div class="mt-5 flex flex-wrap gap-3">
            <a class="rounded-xl border border-violet-200 bg-white px-4 py-3 text-sm font-black text-violet-700 hover:bg-violet-50" href="{{ route('teacher.classrooms.index') }}">إدارة الصفوف</a>
            <a class="rounded-xl border border-violet-200 bg-white px-4 py-3 text-sm font-black text-violet-700 hover:bg-violet-50" href="{{ route('teacher.classrooms.index') }}">إضافة طلاب إلى صف</a>
            <a class="rounded-xl border border-violet-200 bg-white px-4 py-3 text-sm font-black text-violet-700 hover:bg-violet-50" href="{{ route('tools.wheel') }}">إنشاء مسابقة</a>
        </div>
    @endif

    <div class="mt-8 flex items-center justify-between gap-3">
        <h2 class="text-xl font-black">{{ [
            'competitions' => 'مسابقاتي', 'lists' => 'قوائم الأسماء', 'links' => 'روابطي',
            'qr' => 'رموز QR', 'certificates' => 'شهاداتي', 'boards' => 'السبورات',
        ][$section] }}</h2>
    </div>

    <form class="mt-4 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_220px_auto]" method="GET">
        <input type="hidden" name="section" value="{{ $section }}">
        <input class="rounded-xl border border-slate-200 px-4 py-3" type="search" name="search" value="{{ $search }}"
            placeholder="{{ match ($section) {
                'competitions' => 'ابحث باسم المسابقة',
                'lists' => 'ابحث باسم القائمة',
                'links' => 'ابحث باسم الرابط أو المقطع',
                'qr' => 'ابحث باسم تصميم QR',
                'boards' => 'ابحث باسم السبورة',
                default => 'ابحث باسم الشهادة',
            } }}">
        <select class="rounded-xl border border-slate-200 px-4 py-3" name="sort">
            <option value="">آخر تعديل</option>
            <option value="title" @selected($sort === 'title')>الاسم</option>
            @if(in_array($section, ['competitions', 'lists'], true))
                <option value="names" @selected($sort === 'names')>عدد الأسماء</option>
            @endif
            @if($section === 'competitions')
                <option value="results" @selected($sort === 'results')>عدد اللفات</option>
            @endif
            @if($section === 'links')
                <option value="visits" @selected($sort === 'visits')>عدد الزيارات</option>
            @endif
            <option value="oldest" @selected($sort === 'oldest')>الأقدم تعديلًا</option>
        </select>
        <button class="rounded-xl bg-slate-900 px-5 py-3 font-bold text-white" type="submit">تطبيق</button>
    </form>

    @if($items->isEmpty())
        <div class="mt-7 rounded-3xl border border-dashed border-violet-200 bg-white p-10 text-center">
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-violet-100 text-xl text-violet-700">
                <i class="fa-solid {{ match ($section) {
                    'qr' => 'fa-qrcode',
                    'links' => 'fa-link',
                    'certificates' => 'fa-award',
                    'lists' => 'fa-list',
                    'boards' => 'fa-chalkboard',
                    default => 'fa-trophy',
                } }}" aria-hidden="true"></i>
            </span>
            <p class="mt-4 text-xl font-black">
                {{ match ($section) {
                    'competitions' => 'لا توجد مسابقات بعد',
                    'lists' => 'لا توجد قوائم أسماء بعد',
                    'qr' => 'لم تحفظ أي رمز QR بعد',
                    'links' => 'لم تنشئ أي رابط مختصر بعد',
                    'boards' => 'لم تحفظ أي سبورة بعد',
                    default => 'لم تحفظ أي شهادة بعد',
                } }}
            </p>
            <p class="mt-2 text-slate-500">
                {{ match ($section) {
                    'qr' => 'أنشئ رمزك الأول ثم اضغط حفظ لإبقائه داخل حسابك.',
                    'links' => 'اختصر رابطك الأول واختر له مقطعًا واضحًا وسهل المشاركة.',
                    'certificates' => 'صمّم شهادتك الأولى ثم احفظها لتعديلها أو طباعتها لاحقاً.',
                    'boards' => 'أنشئ سبورتك الأولى وأضف أدوات حصتك ثم احفظها في حسابك.',
                    default => 'ابدأ من أدوات معلّم وأنشئ أول عنصر لك.',
                } }}
            </p>
        </div>
    @else
        <div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($items as $item)
                @php
                    $primaryUrl = match ($section) {
                        'competitions' => route('user.competitions.show', $item),
                        'lists' => route('user.saved-wheels.show', $item),
                        'links' => route('user.short-links.show', $item),
                        'qr' => route('tools.qr', ['qr' => $item]),
                        'boards' => route('tools.smart-board', ['board' => $item]),
                        default => route('tools.certificates', ['certificate' => $item]),
                    };
                @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-violet-200 hover:shadow-md"
                    @if($section === 'links' && auth()->user()->hasVerifiedEmail())
                        data-short-link-tools
                        data-short-url="{{ route('short-links.redirect', $item->slug) }}"
                        data-qr-url="{{ route('short-links.qr', $item) }}"
                        data-filename="muallem-{{ $item->slug }}"
                    @endif>
                    <div class="flex items-start justify-between gap-3">
                        <h2 class="min-w-0 truncate text-lg font-black">
                            <a class="hover:text-violet-700" href="{{ $primaryUrl }}">{{ $item->title }}</a>
                        </h2>
                        @if($section === 'competitions')
                            <span @class([
                                'shrink-0 rounded-full px-2.5 py-1 text-xs font-black',
                                'bg-emerald-50 text-emerald-700' => $item->status === 'active',
                                'bg-amber-50 text-amber-700' => $item->status !== 'active',
                            ])>{{ $item->status === 'active' ? 'بدأت' : 'مسودة' }}</span>
                        @elseif($section === 'qr')
                            <div class="flex shrink-0 flex-wrap justify-end gap-1.5">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-black',
                                    'bg-emerald-50 text-emerald-700' => $item->mode === \App\QrCodeMode::Dynamic,
                                    'bg-slate-100 text-slate-600' => $item->mode === \App\QrCodeMode::Static,
                                ])>{{ $item->mode === \App\QrCodeMode::Dynamic ? 'ديناميكي' : 'ثابت' }}</span>
                                <span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-black text-violet-700">
                                    {{ ['url' => 'رابط', 'text' => 'نص', 'wifi' => 'Wi-Fi'][$item->content_type] ?? 'QR' }}
                                </span>
                            </div>
                        @elseif($section === 'links')
                            <span @class([
                                'shrink-0 rounded-full px-2.5 py-1 text-xs font-black',
                                'bg-emerald-50 text-emerald-700' => $item->isAvailableForRedirect(),
                                'bg-amber-50 text-amber-700' => ! $item->isAvailableForRedirect(),
                            ])>{{ $item->isAvailableForRedirect() ? 'نشط' : ($item->isExpired() ? 'منتهي' : 'متوقف') }}</span>
                        @elseif($section === 'certificates')
                            <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-black text-amber-700">
                                {{ $item->template_key === 'custom' ? 'قالب مرفوع' : 'قالب '.str_replace('b', '', $item->template_key) }}
                            </span>
                        @elseif($section === 'boards')
                            <span class="shrink-0 rounded-full bg-violet-50 px-2.5 py-1 text-xs font-black text-violet-700">سبورة ذكية</span>
                        @endif
                    </div>
                    <div class="mt-3 flex flex-wrap justify-between gap-3 text-sm text-slate-500">
                        @if(in_array($section, ['competitions', 'lists'], true))
                            <span>{{ number_format($item->names_count) }} اسم</span>
                        @elseif($section === 'qr')
                            <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-palette text-violet-500" aria-hidden="true"></i> {{ ['classic' => 'كلاسيكي', 'dots' => 'نقاط', 'rounded' => 'مستديرة'][$item->design['style']] ?? 'مخصص' }}</span>
                            @if($item->mode === \App\QrCodeMode::Dynamic)
                                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-chart-simple text-emerald-500" aria-hidden="true"></i> {{ number_format($item->scan_count) }} مسح</span>
                            @endif
                        @elseif($section === 'links')
                            <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-chart-simple text-emerald-500" aria-hidden="true"></i> {{ number_format($item->visit_count) }} زيارة</span>
                            <span class="font-bold text-violet-700" dir="ltr">/short/{{ $item->slug }}</span>
                        @elseif($section === 'certificates')
                            <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-font text-amber-500" aria-hidden="true"></i> {{ count($item->design['elements'] ?? []) }} عناصر نصية</span>
                        @else
                            <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-shapes text-violet-500" aria-hidden="true"></i> {{ count($item->state['widgets'] ?? []) }} أدوات</span>
                        @endif
                        @if($section === 'competitions')
                            <span>{{ number_format($item->results_count) }} لفة</span>
                        @endif
                        <time datetime="{{ $item->updated_at->toAtomString() }}">{{ $item->updated_at->diffForHumans() }}</time>
                    </div>
                    <div class="mt-5 grid gap-2">
                        <a class="rounded-xl bg-violet-700 px-4 py-2.5 text-center font-bold text-white hover:bg-violet-800" href="{{ $primaryUrl }}">
                            {{ match ($section) {
                                'boards' => 'فتح السبورة',
                                'qr', 'certificates' => 'فتح وتعديل التصميم',
                                'links' => 'الإحصائيات والتعديل',
                                default => 'عرض التفاصيل',
                            } }}
                        </a>
                        @if(in_array($section, ['competitions', 'lists'], true))
                            <a class="rounded-xl border border-violet-200 px-4 py-2.5 text-center font-bold text-violet-700 hover:bg-violet-50"
                                href="{{ $section === 'competitions' ? route('tools.wheel', ['competition' => $item]) : route('tools.wheel', ['wheel' => $item]) }}">
                                {{ $section === 'competitions' ? 'متابعة المسابقة' : 'استخدام القائمة' }}
                            </a>
                        @endif
                        @if($section === 'links' && auth()->user()->hasVerifiedEmail())
                            <div class="grid grid-cols-3 gap-2">
                                <button class="rounded-xl border border-violet-200 px-2 py-2.5 text-sm font-bold text-violet-700 hover:bg-violet-50" type="button" data-copy-short-link>نسخ</button>
                                <button class="rounded-xl border border-violet-200 px-2 py-2.5 text-sm font-bold text-violet-700 hover:bg-violet-50 disabled:opacity-50" type="button" data-download-qr="png">QR PNG</button>
                                <button class="rounded-xl border border-violet-200 px-2 py-2.5 text-sm font-bold text-violet-700 hover:bg-violet-50 disabled:opacity-50" type="button" data-download-qr="svg">QR SVG</button>
                            </div>
                            <p class="min-h-5 text-xs font-bold text-emerald-700" data-short-link-status aria-live="polite"></p>
                        @endif
                        @if(auth()->user()->hasVerifiedEmail())
                            <form method="POST" action="{{ match ($section) {
                                'competitions' => route('competitions.destroy', $item),
                                'lists' => route('saved-wheels.destroy', $item),
                                'qr' => route('qr-codes.destroy', $item),
                                'links' => route('short-links.destroy', $item),
                                'boards' => route('smart-boards.destroy', $item),
                                default => route('certificates.destroy', $item),
                            } }}" data-confirm="هل تريد حذف هذا العنصر؟">
                                @csrf
                                @method('DELETE')
                                <button class="w-full rounded-xl px-4 py-2.5 font-bold text-red-700 hover:bg-red-50" type="submit">حذف</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-7">{{ $items->links() }}</div>
    @endif
@endsection
