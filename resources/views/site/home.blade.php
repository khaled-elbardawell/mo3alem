@extends('site.layouts.public', ['activeNavigation' => 'home'])

@section('content')
    @php
        $tools = [
            ['classrooms', 'صفوفي', 'أضف طلابك مرة واحدة، ثم استدعِ الصف في الأدوات.', 'teacher.classrooms.index', 'productivity', 'fa-users', 'bg-violet-100 text-violet-700', 'صفوف طلاب إدارة الصفوف'],
            ['wheel', 'عجلة الأسماء', 'اختر طالبًا عشوائيًا واستدعِ صفك بضغطة واحدة.', 'tools.wheel', 'activities', 'fa-dharmachakra', 'bg-fuchsia-100 text-fuchsia-700', 'أسماء اختيار عشوائي مسابقات'],
            ['qr', 'إنشاء رمز QR', 'حول الروابط والملفات إلى رمز سهل المشاركة.', 'tools.qr', 'design', 'fa-qrcode', 'bg-violet-100 text-violet-700', 'مشاركة روابط ملفات'],
            ['certificates', 'إنشاء الشهادات', 'صمم شهادات جاهزة للتكريم والطباعة.', 'tools.certificates', 'design', 'fa-award', 'bg-amber-100 text-amber-700', 'تصميم تكريم طلاب'],
            ['smart-board', 'السبورة الذكية', 'اشرح وتفاعل مع طلابك داخل الحصة.', 'tools.smart-board', 'activities', 'fa-chalkboard', 'bg-emerald-100 text-emerald-700', 'شرح تفاعل حصة'],
            ['typing-trainer', 'مدرب الطباعة', 'تدريب عملي على سرعة ودقة الكتابة.', 'tools.typing-trainer', 'activities', 'fa-keyboard', 'bg-sky-100 text-sky-700', 'كتابة تدريب'],
            ['short-url', 'اختصار الروابط', 'روابط قصيرة وواضحة لمشاركتها مع طلابك.', 'tools.short-url', 'productivity', 'fa-link', 'bg-indigo-100 text-indigo-700', 'روابط مشاركة'],
            ['screen-recorder', 'تسجيل الشاشة', 'سجل شرحك على جهازك ونزل الفيديو مباشرة.', 'tools.screen-recorder', 'productivity', 'fa-video', 'bg-rose-100 text-rose-700', 'فيديو شرح'],
        ];
    @endphp

    @if($campaigns['top'])
        <div class="mx-auto w-[min(calc(100%_-_2rem),1040px)] pt-5 sm:pt-6"><x-site.advertisement :campaign="$campaigns['top']" /></div>
    @endif

    <section class="mx-auto w-[min(calc(100%_-_2rem),1280px)] pt-6 pb-9 sm:pt-8 sm:pb-12" id="tools">
        <h1 class="text-3xl font-black text-[#111a35] sm:text-4xl">أدوات المعلم</h1>
        <p class="mt-1 font-medium text-slate-600">اختر المهمة التي تريد إنجازها اليوم.</p>
        <div @class(['mt-5 grid items-start gap-5', 'xl:grid-cols-[minmax(0,1fr)_260px]' => $campaigns['side']])>
            <div class="min-w-0">
                <div class="grid auto-rows-fr gap-5 sm:grid-cols-2 xl:grid-cols-3 xl:gap-6" data-tool-grid>
                    @foreach($tools as [$key, $title, $description, $route, $category, $icon, $tone, $search])
                        <x-site.tool-card
                            :tool="$key"
                            :title="$title"
                            :description="$description"
                            :href="route($route)"
                            :icon="$icon"
                            :tone="$tone"
                            :action="$key === 'classrooms' ? 'إدارة الصفوف' : 'استخدم الأداة'"
                            :data-tool-card="$key"
                            :data-category="$category"
                            :data-search="$title.' '.$search"
                        />
                    @endforeach
                </div>
            </div>
            @if($campaigns['side'])
                <x-site.advertisement :campaign="$campaigns['side']" placement="side" class="min-h-72 w-full max-w-[300px] justify-self-center xl:sticky xl:top-25 xl:h-[620px] xl:max-w-none" />
            @endif
        </div>
    </section>

    <section class="border-t border-slate-200 bg-white py-10" id="platforms"><div class="mx-auto w-[min(calc(100%_-_2rem),1280px)]">
        <h2 class="text-2xl font-black text-[#111a35] sm:text-3xl">منصات تعليمية</h2><p class="mt-1 font-medium text-slate-600">خدمات مستقلة تكمل أدوات معلم.</p>
        <div class="mt-5 grid gap-4 md:grid-cols-3">
            @foreach([['إنجازي', 'https://enjazzy.com/', 'assets/external-services/enjazzy.svg', 'نظم إنجازاتك ووثق أعمالك في مكان واحد.'], ['محك', 'https://www.mahak-ksa.com/', 'assets/external-services/mahak.png', 'أنشئ اختبارات ذكية بمحتوى موثوق.'], ['معلم الحاسب', 'https://cmp-tch.com/', 'assets/external-services/maalem-alhaseb.png', 'محتوى متخصص لمعلمي الحاسب الآلي.']] as [$title, $url, $image, $description])
                <a class="flex min-h-60 flex-col items-start rounded-2xl border border-slate-200 p-5 transition hover:border-violet-300 hover:shadow-md" href="{{ $url }}" target="_blank" rel="noopener noreferrer"><img class="h-20 w-40 max-w-full object-contain object-right" src="{{ asset($image) }}" alt="" loading="lazy"><span class="mt-3 block min-w-0"><strong class="block text-lg font-black text-[#111a35]">{{ $title }}</strong><span class="block text-sm leading-6 text-slate-600">{{ $description }}</span></span><span class="mt-auto pt-4 text-sm font-black text-violet-700">زيارة المنصة ↗</span></a>
            @endforeach
        </div>
    </div></section>

    @if($campaigns['bottom'])
        <div class="mx-auto w-[min(calc(100%_-_2rem),1040px)] pb-10"><x-site.advertisement :campaign="$campaigns['bottom']" placement="bottom" /></div>
    @endif
@endsection
