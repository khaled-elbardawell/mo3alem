@extends('layouts.public', ['activeNavigation' => 'home'])

@section('content')
    @php
        $tools = [
            ['wheel', 'عجلة الأسماء', 'اختر طالبًا عشوائيًا واستدعِ صفك بضغطة واحدة.', 'tools.wheel', 'activities', 'fa-dharmachakra', 'bg-fuchsia-100 text-fuchsia-700', 'أسماء اختيار عشوائي مسابقات'],
            ['smart-board', 'السبورة الذكية', 'اشرح وتفاعل مع طلابك داخل الحصة.', 'tools.smart-board', 'activities', 'fa-chalkboard', 'bg-emerald-100 text-emerald-700', 'شرح تفاعل حصة'],
            ['typing-trainer', 'مدرب الطباعة', 'تدريب عملي على سرعة ودقة الكتابة.', 'tools.typing-trainer', 'activities', 'fa-keyboard', 'bg-sky-100 text-sky-700', 'كتابة تدريب'],
            ['certificates', 'إنشاء الشهادات', 'صمّم شهادات جاهزة للتكريم والطباعة.', 'tools.certificates', 'design', 'fa-award', 'bg-amber-100 text-amber-700', 'تصميم تكريم طلاب'],
            ['qr', 'إنشاء رمز QR', 'حوّل الروابط والملفات إلى رمز سهل المشاركة.', 'tools.qr', 'design', 'fa-qrcode', 'bg-violet-100 text-violet-700', 'مشاركة روابط ملفات'],
            ['short-url', 'اختصار الروابط', 'روابط قصيرة وواضحة لمشاركتها مع طلابك.', 'tools.short-url', 'productivity', 'fa-link', 'bg-indigo-100 text-indigo-700', 'روابط مشاركة'],
            ['screen-recorder', 'تسجيل الشاشة', 'سجّل شرحك على جهازك ونزّل الفيديو مباشرة.', 'tools.screen-recorder', 'productivity', 'fa-video', 'bg-rose-100 text-rose-700', 'فيديو شرح'],
        ];
    @endphp

    @if($campaigns['top'])
        <div class="mx-auto w-[min(calc(100%_-_2rem),1040px)] pt-5 sm:pt-6"><x-public.advertisement :campaign="$campaigns['top']" /></div>
    @endif

    <section class="mx-auto w-[min(calc(100%_-_2rem),1280px)] pt-6 pb-9 sm:pt-8 sm:pb-12" id="tools" data-tool-directory>
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div><h1 class="text-3xl font-black text-[#111a35] sm:text-4xl">أدوات المعلم</h1><p class="mt-1 font-medium text-slate-600">اختر المهمة التي تريد إنجازها اليوم.</p></div>
            <p class="text-sm font-bold text-violet-700" data-tool-count aria-live="polite">٧ أدوات متاحة</p>
        </div>
        <label class="relative mt-6 block max-w-2xl" for="toolSearch">
            <span class="sr-only">ابحث عن أداة</span><i class="fa-solid fa-magnifying-glass pointer-events-none absolute top-1/2 right-4 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
            <input class="min-h-13 w-full rounded-2xl border border-violet-200 bg-white pr-12 pl-4 font-bold outline-none placeholder:text-slate-400 focus:border-violet-500 focus:ring-4 focus:ring-violet-100" id="toolSearch" type="search" placeholder="ابحث عن أداة أو مهمة…" autocomplete="off" data-tool-search>
        </label>
        <div class="mt-4 flex flex-wrap gap-2 pb-2" role="group" aria-label="تصنيف الأدوات" data-tool-filters>
            @foreach([['all', 'كل الأدوات'], ['activities', 'أنشطة صفية'], ['design', 'تصميم ومشاركة'], ['productivity', 'إنتاجية']] as [$key, $label])
                <button @class(['min-h-11 shrink-0 rounded-xl border px-4 text-sm font-black transition-colors', 'border-violet-700 bg-violet-700 text-white' => $key === 'all', 'border-violet-200 bg-white text-slate-700 hover:bg-violet-50' => $key !== 'all']) type="button" data-tool-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">{{ $label }}</button>
            @endforeach
        </div>
        <div @class(['mt-5 grid items-start gap-5', 'xl:grid-cols-[minmax(0,1fr)_260px]' => $campaigns['side']])>
            <div class="min-w-0">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" data-tool-grid>
                    @auth
                        @if(auth()->user()->isTeacher())
                            <a class="flex min-h-48 flex-col rounded-2xl border border-violet-300 bg-violet-50 p-5 shadow-sm transition hover:shadow-lg" href="{{ route('teacher.classrooms.index') }}" data-classroom-card>
                                <span class="grid size-12 place-items-center rounded-xl bg-white text-xl text-violet-700"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
                                <strong class="mt-4 text-xl font-black text-[#111a35]">صفوفي</strong><span class="mt-1 text-sm leading-6 font-medium text-slate-600">أضف طلابك مرة واحدة، ثم استدعِ الصف في الأدوات.</span>
                                <span class="mt-auto pt-4 text-sm font-black text-violet-700">إدارة الصفوف ←</span>
                            </a>
                        @endif
                    @endauth
                    @foreach($tools as [$key, $title, $description, $route, $category, $icon, $tone, $search])
                        <a class="group flex min-h-48 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-violet-300 hover:shadow-lg focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-violet-600" href="{{ route($route) }}" data-tool-card="{{ $key }}" data-category="{{ $category }}" data-search="{{ $title.' '.$search }}">
                            <span class="grid size-12 place-items-center rounded-xl text-xl {{ $tone }}"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
                            <strong class="mt-4 text-xl font-black text-[#111a35]">{{ $title }}</strong><span class="mt-1 text-sm leading-6 font-medium text-slate-600">{{ $description }}</span>
                            <span class="mt-auto pt-4 text-sm font-black text-violet-700">افتح الأداة ←</span>
                        </a>
                    @endforeach
                </div>
                <div class="mt-5 hidden rounded-2xl border border-dashed border-violet-200 bg-white p-8 text-center" data-tool-empty role="status"><strong class="block text-lg font-black text-[#111a35]">لا توجد أداة مطابقة</strong><p class="mt-2 text-sm font-medium text-slate-600">جرّب كلمة أخرى أو اعرض كل الأدوات.</p></div>
            </div>
            @if($campaigns['side'])
                <x-public.advertisement :campaign="$campaigns['side']" placement="side" class="min-h-72 w-full max-w-[300px] justify-self-center xl:sticky xl:top-25 xl:h-[620px] xl:max-w-none" />
            @endif
        </div>
    </section>

    <section class="border-t border-slate-200 bg-white py-10" id="platforms"><div class="mx-auto w-[min(calc(100%_-_2rem),1280px)]">
        <h2 class="text-2xl font-black text-[#111a35] sm:text-3xl">منصاتنا التعليمية</h2><p class="mt-1 font-medium text-slate-600">خدمات مستقلة تكمل أدوات معلم.</p>
        <div class="mt-5 grid gap-4 md:grid-cols-3">
            @foreach([['معلم الحاسب', 'https://cmp-tch.com/', 'assets/external-services/maalem-alhaseb.png', 'محتوى متخصص يساعدك على شرح علوم الحاسب بطريقة أقرب لطلابك.'], ['محك', 'https://www.mahak-ksa.com/', 'assets/external-services/mahak.png', 'أنشئ اختباراتك واقرأ النتائج بوضوح لتعرف ما أتقنه طلابك.'], ['إنجازي', 'https://enjazzy.com/', 'assets/external-services/enjazzy.svg', 'نظّم الأنشطة والواجبات وتابع إنجاز طلابك في مكان واحد.']] as [$title, $url, $image, $description])
                <a class="flex min-h-60 flex-col items-start rounded-2xl border border-slate-200 p-5 transition hover:border-violet-300 hover:shadow-md" href="{{ $url }}" target="_blank" rel="noopener noreferrer"><img class="h-20 w-40 max-w-full object-contain object-right" src="{{ asset($image) }}" alt="" loading="lazy"><span class="mt-3 block min-w-0"><strong class="block text-lg font-black text-[#111a35]">{{ $title }}</strong><span class="block text-sm leading-6 text-slate-600">{{ $description }}</span></span><span class="mt-auto pt-4 text-sm font-black text-violet-700">زيارة المنصة ↗</span></a>
            @endforeach
        </div>
    </div></section>

    <section class="mx-auto w-[min(calc(100%_-_2rem),900px)] py-10 sm:py-14" id="faq" aria-labelledby="faq-title">
        <h2 id="faq-title" class="text-2xl font-black text-[#111a35] sm:text-3xl">الأسئلة الشائعة</h2>
        <p class="mt-2 text-sm leading-7 text-slate-600">تعرّف على الأدوات، وإدارة صفوفك، وحفظ أعمالك ومشاركتها.</p>
        <div class="mt-5 grid gap-2">
        @foreach([
            ['ما منصة معلم، وما الأدوات التي توفرها؟', 'معلم مساحة عربية تساعدك على تجهيز الحصة وتنظيم أنشطتها. تضم سبع أدوات: عجلة الأسماء، ورموز QR، وتصميم الشهادات، واختصار الروابط، والسبورة الذكية، ومدرب الطباعة، وتسجيل الشاشة والمونتاج، إلى جانب لوحة لإدارة صفوفك وطلابك وأعمالك المحفوظة.'],
            ['هل أحتاج إلى حساب لاستخدام الموقع؟', 'يمكنك تجربة معظم الأدوات مباشرة كزائر. تحتاج إلى حساب لحفظ الموارد وإدارتها، وإنشاء الروابط المختصرة ورموز QR الديناميكية، وإدارة الصفوف وتحدّيات الطباعة. أنشئ حسابك أو تابع باستخدام Google، ثم افتح لوحة المعلم للوصول إلى أعمالك.'],
            ['كيف أنشئ صفًا وأضيف طلابي؟', 'من «صفوفي وطلابي» أنشئ صفًا، ثم أضف الأسماء يدويًا أو استورد ملف CSV أو XLSX تكون الأسماء في عموده الأول. يمكنك البحث عن الطلاب وإدارة عضويتهم في الصف، ثم استدعاء الصف في الأدوات التي تدعم ذلك بدل كتابة الأسماء كل مرة.'],
            ['كيف أستخدم عجلة الأسماء في الحصة؟', 'اكتب الأسماء أو الصقها أو استوردها من صفك، ثم دوّر العجلة لاختيار اسم عشوائي. يمكنك إبقاء الفائز أو استبعاده من السحوبات التالية ومراجعة النتائج وتصديرها. احفظ المسابقة في حسابك لتعود إلى المشاركين والنتائج لاحقًا.'],
            ['ما الفرق بين رمز QR الثابت والديناميكي؟', 'الرمز الثابت يحتوي الرابط أو النص أو بيانات Wi-Fi مباشرة، ولا يتغير محتواه بعد تنزيله. الرمز الديناميكي محفوظ في حسابك ويمر عبر رابط من الموقع، مما يتيح تعديل وجهته دون إعادة طباعة الرمز. يمكنك تخصيص التصميم والألوان والشعار وتنزيل الرمز بالصيغة المتاحة في الأداة.'],
            ['هل أستطيع إصدار شهادات لجميع طلاب الصف؟', 'نعم. اختر قالبًا أو جهّز تصميمك، وعدّل النصوص والخلفية، ثم أدخل الأسماء أو استوردها من صفك. يمكنك تنزيل شهادة فردية بصيغة PNG أو PDF، أو تحديد مجموعة طلاب وتنزيل شهاداتهم في ملف ZIP. حفظ التصميم في حسابك يتيح إعادة استخدامه لاحقًا.'],
            ['كيف أختصر رابطًا وأشاركه مع الطلاب؟', 'بعد تسجيل الدخول، أضف الرابط الأصلي في أداة اختصار الروابط لتحصل على رابط قصير قابل للنسخ والمشاركة، مع رمز QR خاص به. تجد روابطك في لوحة المعلم، ومنها يمكنك تعديل الرابط وإدارة حالته وصلاحيته.'],
            ['ماذا أستطيع أن أفعل بالسبورة الذكية؟', 'جهّز مساحة للحصة تضم الكتابة والرسم والصور والأدوات الصفية مثل المؤقت والاختيار العشوائي والاستطلاع. يمكنك استدعاء أسماء الصف، وترتيب الأدوات، واستخدام وضع العرض. وعند بدء جلسة مشاركة، ينضم الطلاب عبر رابط أو رمز للمشاركة في الأنشطة المدعومة.'],
            ['ما الفرق بين مدرب الطباعة وتحدّيات الطباعة؟', 'مدرب الطباعة يتيح التدريب الفردي على النصوص بالعربية والإنجليزية مع قياس السرعة والدقة. أما التحدّيات فينشئها المعلم بنصوص ومواعيد محددة، ويشارك رابطها أو رمزها مع الطلاب. يدخل الطالب باسمه أو برمز مشاركته حسب إعداد التحدّي، ويتابع المعلم النتائج من لوحته دون حاجة الطالب إلى حساب معلم.'],
            ['هل يمكن تسجيل الشاشة وتحرير الفيديو من الموقع؟', 'نعم، بحسب دعم المتصفح والأذونات يمكنك تسجيل الشاشة أو الكاميرا والصوت، أو استيراد فيديو، ثم قص المقاطع وترتيبها وإضافة النصوص وتصدير العمل. يتوفر WebM، ويتاح MP4 عندما يدعمه المتصفح. التسجيل والمونتاج يجريان محليًا، ولا تُرفع ملفات الفيديو إلى حسابك.'],
            ['أين أجد أعمالي، وهل تنتقل بين الأجهزة؟', 'الموارد التي تحفظها في حسابك تظهر في لوحة المعلم عند الدخول من جهاز آخر، مثل المسابقات والروابط ورموز QR وتصاميم الشهادات والسبورات. أما المسودات المحلية ومشاريع تسجيل الشاشة فتبقى في المتصفح والجهاز نفسيهما؛ تسجيل الدخول لا يزامنها. نزّل نسخة من الملفات المهمة قبل مسح بيانات المتصفح.'],
            ['هل توجد حدود للحفظ أو الاستيراد؟', 'نعم، توجد حدود تختلف حسب الأداة، مثل عدد طلاب الصف والموارد المحفوظة وحجم الملفات ودفعات تصدير الشهادات. تعرض الأداة الحد أو رسالة توضيحية عند الوصول إليه. عدد التصاميم المحفوظة مختلف عن عدد الملفات التي تستطيع تنزيلها من التصميم.'],
            ['هل تعمل الأدوات على الهاتف؟ وهل تحتاج إلى إنترنت؟', 'الواجهات تتكيّف مع الهاتف واللوحي والكمبيوتر، ويكون العمل على التصميم والمونتاج أسهل على شاشة كبيرة. تحتاج إلى اتصال لفتح الموقع والدخول وحفظ موارد الحساب والمشاركة المباشرة. تسجيل الشاشة وصوت النظام وبعض صيغ التصدير تعتمد على الجهاز والمتصفح، وقد لا تتوفر على الهاتف.'],
            ['ما علاقة معلم بمنصات معلم الحاسب ومحك وإنجازي؟', 'هذه خدمات تعليمية مستقلة تكمل أدوات معلم: معلم الحاسب للمحتوى المتخصص، ومحك للاختبارات وقراءة النتائج، وإنجازي لتنظيم الأنشطة والواجبات. روابطها متاحة في قسم «منصاتنا التعليمية»، وقد تحتاج كل منصة إلى حسابها الخاص.'],
        ] as [$question, $answer])
            <details class="group rounded-xl border border-slate-200 bg-white p-4"><summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-black text-[#111a35] [&::-webkit-details-marker]:hidden">{{ $question }}<i class="fa-solid fa-chevron-down text-xs text-violet-700 transition group-open:rotate-180" aria-hidden="true"></i></summary><p class="mt-3 border-t border-slate-100 pt-3 text-sm leading-7 text-slate-600">{{ $answer }}</p></details>
        @endforeach
    </div></section>
    @if($campaigns['bottom'])
        <div class="mx-auto w-[min(calc(100%_-_2rem),1040px)] pb-10"><x-public.advertisement :campaign="$campaigns['bottom']" placement="bottom" /></div>
    @endif
@endsection
