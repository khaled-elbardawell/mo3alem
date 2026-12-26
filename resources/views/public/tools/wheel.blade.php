@extends('layouts.app', ['fullWidth' => true, 'immersive' => true])

@section('content')
    <div
        class="wheel-app h-dvh overflow-hidden bg-[#f8f8fe] font-['Tajawal',system-ui,sans-serif] text-[#111827] [&_a:focus-visible]:outline-2 [&_button:focus-visible]:outline-2 [&_.confetti]:pointer-events-none [&_.confetti]:fixed [&_.confetti]:z-[109] [&_.confetti]:h-[18px] [&_.confetti]:w-2.5 [&_.confetti]:rounded-[3px] [&_.confetti]:opacity-0 [&_.confetti]:animate-confetti-burst">
        <div id="wheelAppConfig" hidden
            data-config="{{ json_encode($wheelConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">
        </div>

        <div id="wheel" data-mobile-view="wheel">
            <header class="wheel-toolbar relative z-30 shrink-0 border-b border-slate-200 bg-white px-3 py-2 sm:px-5" aria-label="شريط أداة العجلة">
                <div class="mx-auto flex w-full max-w-[1600px] flex-wrap items-center gap-1 sm:gap-2">
                    <a class="inline-flex min-h-12 items-center gap-3 rounded-xl px-2 font-black text-violet-800 hover:bg-violet-50" href="{{ route('home') }}" aria-label="العودة إلى الرئيسية">
                        <img class="size-11 object-contain" src="{{ asset('assets/icon.png') }}" alt="" />
                        <span class="hidden border-r border-slate-200 pr-3 text-sm text-slate-600 sm:inline">الأدوات <span class="mx-1 text-slate-300">/</span> <strong class="text-violet-700">عجلة الأسماء</strong></span>
                    </a>
                    <div class="min-w-0 flex-1"></div>
                    <button class="inline-flex min-h-11 min-w-11 items-center justify-center gap-1.5 rounded-xl px-2 text-[13px] font-bold text-slate-600 hover:bg-slate-50" type="button" id="toolbarFullscreenBtn" aria-label="ملء الشاشة" title="ملء الشاشة"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5" /></svg><span class="hidden sm:inline">ملء الشاشة</span></button>
                    <button class="inline-flex min-h-11 min-w-11 items-center justify-center gap-1.5 rounded-xl px-2 text-[13px] font-bold text-slate-600 hover:bg-slate-50" type="button" id="toolbarSoundBtn" aria-label="كتم الصوت" title="كتم الصوت" aria-pressed="false"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4 6 8H3v8h3l5 4Z" /><path data-sound-waves d="M15 8a6 6 0 0 1 0 8m3-11a10 10 0 0 1 0 14" /><path data-sound-muted class="hidden" d="m16 9 6 6m0-6-6 6" /></svg><span class="hidden sm:inline">الصوت</span></button>
                    <span class="mx-1 hidden h-6 w-px bg-slate-200 sm:block" data-toolbar-divider aria-hidden="true"></span>
                    @auth
                        <button class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-violet-700 px-3 text-[13px] font-black text-white hover:bg-violet-800 disabled:opacity-50" type="button" id="saveCurrentSessionBtn" @disabled(!auth()->user()->hasVerifiedEmail())><i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i> حفظ المسابقة</button>
                    @else
                        <button class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-violet-700 px-3 text-[13px] font-black text-white hover:bg-violet-800" type="button" id="guestSaveBtn" aria-controls="guestSaveDialog"><i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i> حفظ المسابقة</button>
                    @endauth
                    <details class="group relative" id="wheelMoreMenu">
                        <summary class="inline-flex min-h-11 min-w-11 cursor-pointer list-none items-center justify-center gap-1.5 rounded-xl px-2 text-[13px] font-bold text-slate-700 hover:bg-slate-50 [&::-webkit-details-marker]:hidden" aria-label="المزيد من خيارات العجلة">
                            <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /></svg><span class="hidden sm:inline">المزيد</span>
                        </summary>
                        <div class="absolute left-0 z-40 mt-2 grid w-[min(300px,calc(100vw_-_24px))] gap-1 rounded-2xl border border-slate-200 bg-white p-2 shadow-2xl [&_button]:min-h-11 [&_button]:rounded-xl [&_button]:px-3 [&_button]:text-right [&_button]:font-bold [&_button:hover]:bg-violet-50">
                            <button type="button" id="newWheelBtn"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i> عجلة جديدة</button>
                            <button type="button" id="shuffleBtn"><i class="fa-solid fa-shuffle me-2" aria-hidden="true"></i> خلط الأسماء</button>
                            <button type="button" id="showResultsBtn"><i class="fa-solid fa-trophy me-2" aria-hidden="true"></i> النتائج</button>
                        </div>
                    </details>
                </div>
            </header>
            @auth
                @if(auth()->user()->isTeacher())
                    <x-public.teacher-workspace-drawer work-title="مسابقاتي" />
                @endif
            @else
                <dialog class="fixed inset-0 m-auto w-[min(420px,calc(100vw_-_32px))] rounded-2xl border-0 p-6 text-right shadow-2xl backdrop:bg-slate-950/45" id="guestSaveDialog" aria-labelledby="guestSaveTitle">
                    <h2 class="text-xl font-black text-slate-900" id="guestSaveTitle">احفظ المسابقة في حسابك</h2>
                    <p class="mt-3 text-sm leading-7 text-slate-600">يمكنك استخدام العجلة دون حساب. تُحفظ مسودتك تلقائيًا في هذا المتصفح؛ وللوصول إلى مسابقاتك من أي جهاز، سجّل الدخول.</p>
                    <div class="mt-5 grid gap-2">
                        <a class="flex min-h-11 items-center justify-center rounded-xl bg-violet-700 px-4 font-black text-white" href="{{ route('tools.wheel.auth', ['action' => 'login']) }}">تسجيل الدخول للحفظ</a>
                        <form method="dialog"><button class="min-h-11 w-full rounded-xl border border-slate-200 px-4 font-bold text-slate-700">متابعة بدون حساب</button></form>
                    </div>
                </dialog>
                <dialog class="fixed inset-0 m-auto w-[min(420px,calc(100vw_-_32px))] rounded-2xl border-0 p-6 text-right shadow-2xl backdrop:bg-slate-950/45" id="guestClassroomDialog" aria-labelledby="guestClassroomTitle">
                    <h2 class="m-0 text-xl font-black text-slate-900" id="guestClassroomTitle">استدعاء صف محفوظ</h2>
                    <p class="mt-3 text-sm leading-7 text-slate-600">استخدم العجلة الآن دون حساب. لاستدعاء صفوفك المحفوظة، سجّل الدخول. ستبقى الأسماء الحالية في هذا المتصفح.</p>
                    <div class="mt-5 flex gap-2">
                        <button class="min-h-11 rounded-xl border border-slate-200 px-4 font-bold text-slate-700" type="button" id="closeGuestClassroomDialog">متابعة بدون حساب</button>
                        <a class="inline-flex min-h-11 items-center rounded-xl bg-violet-700 px-4 font-black text-white" href="{{ route('tools.wheel.auth', ['action' => 'login']) }}">تسجيل الدخول</a>
                    </div>
                </dialog>
            @endauth
            <div class="fixed inset-0 z-[120] hidden items-center justify-center bg-slate-950/45 p-5 backdrop-blur-sm"
                id="importLoader" role="status" aria-live="assertive" aria-hidden="true">
                <div class="grid w-[min(100%,390px)] justify-items-center gap-4 rounded-3xl border border-white/60 bg-white p-6 text-center shadow-2xl"
                    aria-labelledby="importLoaderTitle" aria-describedby="importLoaderProgress">
                    <span class="grid h-14 w-14 place-items-center rounded-full bg-violet-50 text-2xl text-violet-700"
                        aria-hidden="true">
                        <i class="fa-solid fa-spinner animate-spin"></i>
                    </span>
                    <div class="grid gap-1">
                        <strong class="text-lg font-black text-slate-900" id="importLoaderTitle">جارٍ قراءة
                            الملف…</strong>
                        <span class="text-sm font-bold text-slate-500" id="importLoaderProgress">يتم تجهيز الأسماء</span>
                    </div>
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100" role="progressbar"
                        aria-label="تقدم استيراد الملف" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"
                        id="importProgressTrack">
                        <span
                            class="block h-full w-0 rounded-full bg-linear-to-l from-violet-700 to-indigo-500 transition-[width] duration-200"
                            id="importProgressBar"></span>
                    </div>
                    <small class="font-bold text-slate-500">يمكن استيراد ملفات TXT وCSV حتى 20 ميجابايت.</small>
                </div>
            </div>

            <div class="wheel-heading mx-auto flex w-full max-w-[1600px] shrink-0 items-center justify-between gap-3 px-4 py-3 sm:px-5">
                <div class="min-w-0">
                    <h1 class="m-0 text-xl font-black text-[#111a35] sm:text-2xl">عجلة الأسماء</h1>
                    <p class="mt-0.5 flex min-w-0 items-center gap-2 text-xs font-bold text-slate-500"><span class="size-2 shrink-0 rounded-full bg-teal-500"></span><span class="truncate" data-selected-classroom>أضف أسماء أو استدعِ صفًا للبدء</span></p>
                </div>
                <div class="shrink-0 text-xs font-bold text-slate-500">
                    @auth
                        @if(auth()->user()->hasVerifiedEmail())
                            <span class="hidden sm:inline"><i class="fa-solid fa-circle-check me-1 text-teal-600" aria-hidden="true"></i> مساحة المعلم</span>
                        @else
                            <a class="text-amber-700 underline" href="{{ route('verification.notice') }}">فعّل بريدك لحفظ المسابقات</a>
                        @endif
                    @else
                        <span><i class="fa-solid fa-laptop me-1" aria-hidden="true"></i> مسودة على جهازك</span>
                    @endauth
                </div>
            </div>
            <p class="wheel-notice mx-4 text-xs font-bold text-violet-700 empty:hidden" id="wheelActionStatus" role="status" aria-live="polite"></p>
            <nav class="wheel-mobile-nav mx-3 mb-3 grid shrink-0 grid-cols-3 gap-1 rounded-2xl border border-slate-200 bg-white p-1 lg:hidden" aria-label="أقسام أداة العجلة">
                <button class="wheel-view-button" type="button" data-wheel-view="wheel" aria-pressed="true" aria-controls="wheelStage"><i class="fa-solid fa-dharmachakra" aria-hidden="true"></i> العجلة</button>
                <button class="wheel-view-button" type="button" data-wheel-view="names" id="mobileNamesBtn" aria-pressed="false" aria-controls="namesPanel"><i class="fa-solid fa-users" aria-hidden="true"></i> الأسماء <span id="mobileParticipantCount">0</span></button>
                <button class="wheel-view-button" type="button" data-wheel-view="results" aria-pressed="false" aria-controls="resultsPanel"><i class="fa-solid fa-trophy" aria-hidden="true"></i> النتائج</button>
            </nav>
            <section class="app-shell mx-auto grid min-h-0 w-full max-w-[1600px] flex-1 gap-3 px-3 pb-3 sm:px-5 sm:pb-5 [&>*]:min-w-0" aria-label="تطبيق العجلة">

                <section
                    class="wheel-stage rounded-[22px] border border-[#e1e3ec] bg-white p-4 shadow-[0_8px_30px_rgba(20,20,60,0.04)]" id="wheelStage" aria-label="تدوير العجلة">
                    <div class="flex w-full shrink-0 items-center justify-between gap-2">
                        <h2 class="m-0 text-sm font-black text-slate-500">اختيار عشوائي · فرصة متساوية</h2>
                        <div class="flex gap-1">
                            <button class="min-h-10 rounded-xl px-3 text-sm font-black text-violet-700 hover:bg-violet-50 disabled:opacity-40" type="button" id="stageShuffleBtn"><i class="fa-solid fa-shuffle me-1" aria-hidden="true"></i> خلط</button>
                            <button class="hidden min-h-10 rounded-xl border border-violet-200 px-3 text-sm font-bold text-violet-700 [.wheel-stage:fullscreen_&]:block" type="button" id="exitStageFullscreenBtn" aria-label="الخروج من ملء الشاشة">إنهاء العرض</button>
                        </div>
                    </div>
                    <div class="wheel-canvas-area">
                    <div class="wheel-wrap relative aspect-square"
                        id="wheelWrap">
                        <canvas
                            class="block h-full w-full origin-center drop-shadow-[0_24px_40px_rgba(45,21,89,0.14)] transition-transform duration-[5s] ease-[cubic-bezier(0.11,0.75,0.13,1)] will-change-transform"
                            id="wheelCanvas" width="720" height="720" aria-label="عجلة اختيار الأسماء"></canvas>
                        <button
                            class="wheel-center absolute top-1/2 left-1/2 z-[2] grid h-[clamp(62px,15%,88px)] w-[clamp(62px,15%,88px)] -translate-x-1/2 -translate-y-1/2 cursor-pointer place-items-center rounded-full border-0 bg-white text-[clamp(28px,5vw,45px)] font-black text-[#6d28d9] shadow-[inset_0_0_0_8px_#f4f0ff,0_12px_30px_rgba(0,0,0,0.16)] transition-[transform,box-shadow] duration-200 hover:scale-[1.04] hover:shadow-[inset_0_0_0_8px_#f4f0ff,0_16px_34px_rgba(51,65,85,0.24)] active:scale-[0.97] disabled:cursor-not-allowed disabled:scale-100 disabled:opacity-[0.58] disabled:shadow-none max-[620px]:shadow-[inset_0_0_0_6px_#f4f0ff,0_10px_24px_rgba(0,0,0,0.14)] [&.is-loading_i]:animate-spin-control"
                            type="button" id="centerSpinBtn" aria-label="حرك العجلة">
                            <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5M6.1 6.1A8 8 0 0 1 20 12M4 12a8 8 0 0 0 13.9 5.9" /></svg>
                        </button>
                        <div class="wheel-pointer absolute -top-3 left-1/2 z-[3] h-10 w-10 -translate-x-1/2 animate-pointer-pulse bg-violet-700 [clip-path:polygon(10%_0,90%_0,50%_100%)]"
                            aria-hidden="true"></div>
                    </div>
                    </div>
                    <p class="m-0 text-center text-xs font-bold text-slate-500" id="wheelDensityNote" aria-live="polite"></p>

                    <div
                        class="wheel-actions grid w-[min(100%,520px)] grid-cols-[minmax(180px,1fr)] max-[620px]:grid-cols-1 [.wheel-stage:fullscreen_&]:w-[min(520px,calc(100vw_-_32px))] [.wheel-stage:fullscreen_&]:grid-cols-[minmax(160px,420px)] [.wheel-stage:fullscreen_&]:justify-center">
                        <button class="mb-2 min-h-11 rounded-xl border border-violet-200 bg-violet-50 px-4 font-black text-violet-700 hover:bg-violet-100" type="button" id="emptyStageNamesBtn">أضف أسماء للبدء</button>
                        <button
                            class="btn btn--primary spin-btn relative isolate inline-flex min-h-[52px] cursor-pointer items-center justify-center justify-self-stretch gap-[9px] overflow-hidden whitespace-nowrap rounded-xl border-0 bg-linear-to-br from-[#7c3aed] to-[#5b21b6] px-5 text-lg font-extrabold text-white shadow-[0_12px_28px_rgba(51,65,85,0.24)] transition-[transform,box-shadow,border-color,background] duration-200 before:absolute before:inset-0 before:translate-x-[115%] before:animate-button-sheen before:bg-[linear-gradient(90deg,transparent,rgba(255,255,255,0.34),transparent)] before:content-[''] hover:-translate-y-px disabled:cursor-not-allowed disabled:translate-y-0 disabled:opacity-[0.58] disabled:shadow-none max-[620px]:min-h-12 max-[620px]:text-base [&>*]:relative [&>*]:z-[1] [&.is-loading_i]:animate-spin-control [.wheel-stage:fullscreen_&]:min-h-[52px] [.wheel-stage:fullscreen_&]:w-full [.wheel-stage:fullscreen_&]:px-5 [.wheel-stage:fullscreen_&]:text-lg"
                            type="button" id="spinBtn" aria-label="حرك العجلة واختيار اسم">
                            <span class="spin-btn__text">حرك العجلة</span>
                            <i class="fa-solid fa-rotate"></i>
                        </button>
                    </div>

                    <div class="result-card w-[min(100%,520px)] rounded-2xl bg-violet-100 px-[18px] py-3 text-center [.wheel-stage:fullscreen_&]:w-[min(520px,calc(100vw_-_32px))]"
                        id="resultCard" role="status" aria-live="polite">
                        <i class="fa-solid fa-trophy text-slate-600" aria-hidden="true"></i><span class="mx-2 font-extrabold text-slate-700">آخر اختيار:</span>
                        <strong class="break-words text-lg font-black text-[#6d28d9]" id="resultName">—</strong>
                    </div>
                    <p class="wheel-keyboard-hint m-0 hidden text-xs font-bold text-slate-400 lg:block">اضغط <kbd class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-sans">Space</kbd> لتدوير العجلة</p>
                </section>

                <aside
                    class="panel names-panel rounded-[22px] border border-[#e1e3ec] bg-white p-3.5 shadow-[0_8px_30px_rgba(15,23,42,0.04)]"
                    id="namesPanel" aria-label="أسماء العجلة" tabindex="-1">
                    <div class="mb-3 flex shrink-0 items-center justify-between gap-2">
                        <h2 class="m-0 flex items-center gap-2 text-lg font-black text-[#111a35]"><i class="fa-solid fa-users text-violet-600" aria-hidden="true"></i> المشاركون <span class="rounded-lg bg-violet-100 px-2 text-sm text-violet-700" id="participantCount">0</span></h2>
                        @auth
                            @if(auth()->user()->isTeacher())
                                <button class="min-h-10 rounded-xl px-2 text-xs font-black text-violet-700 hover:bg-violet-50" type="button" id="openSavedWorksBtn"><i class="fa-regular fa-folder-open me-1" aria-hidden="true"></i> مسابقاتي</button>
                            @endif
                        @endauth
                    </div>
                    <div class="wheel-name-source mb-3 grid shrink-0 gap-1.5 rounded-xl bg-slate-50 p-2" aria-label="مصدر الأسماء">
                        @auth
                            @if(auth()->user()->isTeacher())
                                <div class="flex gap-1.5">
                                    <select class="min-h-10 min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-2 text-sm font-bold text-slate-800" id="classroomSelect" aria-label="اختر صفًا محفوظًا"><option value="">استدعاء صف محفوظ</option></select>
                                    <button class="grid min-h-10 w-10 shrink-0 place-items-center rounded-lg border border-slate-200 bg-white text-violet-700" id="recallClassroomBtn" type="button" aria-label="تحديث الصفوف" title="تحديث الصفوف"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5M6.1 6.1A8 8 0 0 1 20 12M4 12a8 8 0 0 0 13.9 5.9" /></svg></button>
                                    <button class="grid min-h-10 w-10 shrink-0 place-items-center rounded-lg border border-slate-200 bg-white text-violet-700" id="manageClassroomsBtn" type="button" aria-label="إدارة صفوفي" title="إدارة صفوفي"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 17h16M8 4v6m8 4v6" /></svg></button>
                                </div>
                            @else
                                <button class="min-h-11 rounded-xl border border-violet-200 px-3 font-black text-violet-700" id="recallClassroomBtn" type="button">استدعاء صف</button>
                            @endif
                        @else
                            <button class="min-h-11 rounded-xl border border-violet-200 px-3 font-black text-violet-700" id="recallClassroomBtn" type="button">استدعاء صف محفوظ</button>
                        @endauth
                    </div>
                    @auth
                        <details @class(['mb-3 rounded-xl border border-violet-100 bg-violet-50/50 p-2', 'hidden' => auth()->user()->isTeacher()]) id="savedCompetitionsDetails">
                            <summary class="cursor-pointer px-2 py-1 text-sm font-black text-violet-700">المسابقات المحفوظة</summary>
                        <section class="hidden grid gap-3.5" id="competitionsBrowser"
                            aria-labelledby="competitionsBrowserTitle">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="m-0 text-lg font-black text-slate-900" id="competitionsBrowserTitle">مسابقاتي
                                    </h3>
                                    <p class="mt-1 text-xs font-bold leading-5 text-slate-500">افتح مسابقة سابقة أو ابدأ مسابقة
                                        جديدة بخطوتين.</p>
                                </div>
                                <button
                                    class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-violet-700 px-3.5 text-sm font-black text-white shadow-sm transition hover:bg-violet-800 disabled:cursor-not-allowed disabled:opacity-55"
                                    id="createCompetitionBtn" type="button" @disabled(!auth()->user()->hasVerifiedEmail())>
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                    مسابقة جديدة
                                </button>
                            </div>

                            <label class="relative block">
                                <span class="sr-only">البحث في المسابقات</span>
                                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute top-1/2 right-3.5 -translate-y-1/2 text-slate-400"
                                    aria-hidden="true"></i>
                                <input
                                    class="min-h-12 w-full rounded-xl border border-slate-200 bg-white pr-10 pl-3.5 text-sm font-bold text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                                    id="competitionsSearch" type="search" maxlength="120" autocomplete="off"
                                    placeholder="ابحث باسم المسابقة…" />
                            </label>

                            @unless (auth()->user()->hasVerifiedEmail())
                                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm leading-6 text-amber-900">
                                    يمكنك فتح مسابقاتك، ولإنشاء مسابقة أو حفظ تعديلاتك يلزم
                                    <a class="font-black underline" href="{{ route('verification.notice') }}">تفعيل البريد</a>.
                                </div>
                            @endunless

                            <p class="m-0 min-h-5 text-xs font-bold text-slate-500" id="competitionsStatus" role="status"
                                aria-live="polite"></p>
                            <div class="grid max-h-[410px] gap-2.5 overflow-y-auto pe-1" id="competitionsCards"></div>
                            <div class="hidden min-h-36 place-items-center rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 text-center"
                                id="competitionsEmpty">
                                <div class="grid justify-items-center gap-2 text-slate-500">
                                    <span class="grid h-11 w-11 place-items-center rounded-full bg-violet-100 text-violet-700">
                                        <i class="fa-solid fa-trophy" aria-hidden="true"></i>
                                    </span>
                                    <strong class="text-sm font-black text-slate-800">لا توجد مسابقات مطابقة</strong>
                                    <span class="text-xs font-bold">ابدأ مسابقة جديدة أو غيّر عبارة البحث.</span>
                                </div>
                            </div>
                            <div class="hidden items-center justify-center gap-2 py-3 text-sm font-black text-violet-700"
                                id="competitionsLoader" role="status">
                                <i class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                                جارٍ تحميل المسابقات…
                            </div>
                        </section>
                        </details>
                    @endauth

                    <div class="wheel-editor" id="wheelEditor">
                        @auth
                            <div class="mb-3.5 grid gap-2.5" id="savedWheelEditorHeader">
                                <button
                                    class="inline-flex min-h-10 w-fit items-center justify-center gap-2 rounded-xl border border-violet-200 bg-white px-3 text-sm font-black text-violet-700 transition hover:border-violet-300 hover:bg-violet-50 disabled:cursor-wait disabled:opacity-60"
                                    id="backToSavedWheelsBtn" type="button">
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    <span id="backToWorkspaceLabel">العودة</span>
                                </button>

                                <div class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5"
                                    id="savedWheelActiveState">
                                    <span
                                        class="row-span-2 grid h-8 w-8 place-items-center rounded-lg bg-white text-emerald-700"
                                        aria-hidden="true"><i class="fa-solid fa-cloud-arrow-up"></i></span>
                                    <strong class="truncate text-sm font-black text-emerald-900"
                                        id="activeSavedWheelTitle"></strong>
                                    <span class="text-xs font-bold text-emerald-700" id="activeWorkspaceHint">يتم حفظ
                                        التغييرات تلقائيًا</span>
                                </div>

                                <p class="m-0 min-h-5 text-xs font-bold text-slate-500" id="saveStatus" role="status"
                                    aria-live="polite"></p>

                                <div class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900"
                                    id="saveConflict">
                                    عُدّلت القائمة من جهاز آخر.
                                    <div class="mt-2 flex gap-3">
                                        <button class="font-black underline" id="reloadConflictBtn" type="button">تحميل نسخة
                                            الخادم</button>
                                        <button class="font-black underline" id="copyConflictBtn" type="button">حفظ الحالية
                                            كنسخة</button>
                                    </div>
                                </div>
                            </div>
                        @endauth

                        <div class="panel-tabs hidden" hidden
                            aria-label="تبويبات اللوحة" role="tablist">
                            <button class="active" type="button" data-tab="data" id="dataTab" role="tab"
                                aria-selected="true" aria-controls="dataPage" tabindex="0">
                                <i class="fa-solid fa-list"></i>
                                <span id="dataTabLabel">الأسماء (0)</span>
                            </button>
                            <button class="hidden" style="display:none" type="button" data-tab="results" id="resultsTab" role="tab" hidden
                                aria-selected="false" aria-controls="resultsPage" tabindex="-1">
                                <i class="fa-solid fa-trophy"></i>
                                <span id="resultsTabLabel">النتائج (0)</span>
                            </button>
                        </div>

                        <div class="tab-page active" id="dataPage" role="region" aria-label="قائمة المشاركين">
                            <div class="wheel-name-actions grid shrink-0 grid-cols-2 gap-2"
                                aria-label="إجراءات قائمة الأسماء">
                                <div class="col-span-2 flex min-h-11 gap-2"><label class="min-w-0 flex-1"><span class="sr-only">أضف اسمًا</span><input class="h-full w-full rounded-xl border border-slate-300 px-3 font-bold outline-none focus:border-violet-500" id="quickNameInput" type="text" maxlength="120" placeholder="أضف اسمًا…"></label><button class="min-w-12 rounded-xl bg-violet-700 text-xl font-black text-white" id="quickAddNameBtn" type="button" aria-label="إضافة الاسم">+</button></div>
                                <button
                                    class="hidden"
                                    id="addNameBtn" type="button" hidden>
                                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                                    إضافة اسم
                                </button>
                                <button
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-violet-500 bg-white px-3 text-sm font-black text-violet-700 hover:bg-violet-50"
                                    id="pasteNamesBtn" type="button" aria-controls="pasteNamesDialog">
                                    <i class="fa-solid fa-paste" aria-hidden="true"></i>
                                    لصق أسماء
                                </button>
                                <button
                                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-violet-500 bg-white px-3 text-sm font-black text-violet-700 hover:bg-violet-50"
                                    id="importTrigger" type="button" aria-controls="importLoader"
                                    aria-disabled="false">
                                    <i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i>
                                    استيراد أسماء
                                </button>
                                <input class="sr-only" id="importInput" type="file"
                                    accept=".txt,.csv,text/plain,text/csv" />
                            </div>

                            <label class="relative mt-2 block shrink-0"><span class="sr-only">البحث في المشاركين</span><input class="min-h-10 w-full rounded-xl border border-slate-200 bg-[#fafaff] pr-10 pl-3 text-sm font-bold outline-none focus:border-violet-500" id="namesSearch" type="search" placeholder="البحث في المشاركين…"><i class="fa-solid fa-magnifying-glass pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-slate-400" aria-hidden="true"></i></label>
                            <div
                                class="count-row list-controls flex shrink-0 items-center justify-between gap-2 px-1 py-2 text-xs text-slate-600">
                                <label
                                    class="count-select col-start-2 inline-flex cursor-pointer items-center gap-[9px] [&_input]:h-[18px] [&_input]:w-[18px] [&_input]:cursor-pointer [&_input]:accent-[#6d28d9]">
                                    <input id="selectAllNames" type="checkbox" />
                                    <strong class="font-bold">إشراك الكل</strong>
                                </label>
                                <strong
                                    class="font-bold text-violet-700"
                                    id="selectedCount">عدد المحدد (0)</strong>
                            </div>

                            <div class="virtual-list relative mt-3 h-[300px] overflow-auto border-y border-[#e7e2f0] bg-white [&.is-empty]:grid [&.is-empty]:place-items-center [&::-webkit-scrollbar]:w-[9px] [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-[#c4bdce] [&_.name-row]:flex [&_.name-row]:h-[46px] [&_.name-row]:items-center [&_.name-row]:gap-2 [&_.name-row]:border-b [&_.name-row]:border-[#f0eef7] [&_.name-row]:px-2 [&_.name-row]:[direction:rtl] [&_.name-row_input]:accent-[#6d28d9] [&_.name-row__name]:flex-1 [&_.name-row__name]:overflow-hidden [&_.name-row__name]:text-ellipsis [&_.name-row__name]:whitespace-nowrap [&_.name-row__name]:font-bold [&_.name-row__name]:text-[#344054] [&_.name-row__btn]:grid [&_.name-row__btn]:size-8 [&_.name-row__btn]:place-items-center"
                                id="virtualList" role="listbox" aria-label="قائمة الأسماء" aria-live="polite"
                                aria-describedby="namesPasteHint" tabindex="0">
                                <div class="virtual-spacer hidden" id="virtualSpacer"></div>
                                <div class="virtual-items relative z-[1]" id="virtualItems"></div>
                                <div class="empty-state empty-state--names grid w-[min(100%,360px)] justify-items-center gap-1.5 rounded-2xl border border-dashed border-[rgba(51,65,85,0.2)] bg-[#fbf9ff] px-4 py-[18px] text-center text-[#667085] [&[hidden]]:hidden"
                                    id="emptyNames" hidden>
                                    <span
                                        class="grid h-[42px] w-[42px] place-items-center rounded-full bg-[#f4efff] text-lg text-[#6d28d9]"><i
                                            class="fa-solid fa-list-check"></i></span>
                                    <strong class="font-black text-[#1e293b]">لا توجد أسماء حالياً</strong>
                                    <p class="m-0 text-xs leading-[1.7] font-bold">اكتب اسمًا بالأعلى أو الصق قائمة طلابك.</p>
                                </div>
                            </div>

                            <p class="mt-2 flex shrink-0 items-start gap-2 text-[11px] leading-4 font-bold text-slate-400"
                                id="namesPasteHint">
                                <i class="fa-regular fa-clipboard mt-0.5 text-violet-600" aria-hidden="true"></i>
                                <span>الأسماء المحددة فقط تدخل السحب. للصق عمود من Excel استخدم «لصق أسماء».</span>
                            </p>
                            <p class="mt-2 text-xs font-bold text-violet-800 empty:hidden" id="namesPasteStatus" role="status" aria-live="polite"></p>

                            <div
                                class="panel-footer mt-2 grid shrink-0 grid-cols-2 gap-2 text-xs">
                                <button
                                    class="danger-btn danger-btn--soft inline-flex min-h-[42px] cursor-pointer items-center justify-center gap-2 whitespace-nowrap rounded-xl border border-[rgba(239,68,68,0.22)] bg-[#fff7f7] px-3.5 font-black text-[#b42318] transition-[transform,box-shadow,border-color,background] duration-200 hover:-translate-y-px disabled:cursor-not-allowed disabled:translate-y-0 disabled:opacity-45 disabled:shadow-none"
                                    id="clearSelectedBtn" type="button">
                                    <i class="fa-solid fa-trash"></i>
                                    حذف المحدد
                                </button>
                                <button
                                    class="danger-btn inline-flex min-h-[42px] cursor-pointer items-center justify-center gap-2 whitespace-nowrap rounded-xl border border-[rgba(239,68,68,0.22)] bg-white px-3.5 font-black text-[#ef4444] transition-[transform,box-shadow,border-color,background] duration-200 hover:-translate-y-px disabled:cursor-not-allowed disabled:translate-y-0 disabled:opacity-45 disabled:shadow-none"
                                    id="clearBtn" type="button">
                                    <i class="fa-solid fa-trash"></i>
                                    مسح القائمة
                                </button>
                            </div>
                        </div>


                    </div>
                </aside>
                <aside class="results-panel rounded-[22px] border border-[#e1e3ec] bg-white p-3.5 shadow-[0_8px_30px_rgba(15,23,42,0.04)]" id="resultsPanel" aria-label="النتائج والإعدادات">
                    <div class="wheel-side-tabs mb-4 grid shrink-0 grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1" role="tablist" aria-label="النتائج والإعدادات">
                        <button class="wheel-view-button" id="wheelResultsTab" type="button" role="tab" aria-selected="true" aria-controls="resultsPage" data-side-tab="results"><i class="fa-solid fa-trophy" aria-hidden="true"></i> النتائج <span id="sideResultsCount">0</span></button>
                        <button class="wheel-view-button" id="wheelSettingsTab" type="button" role="tab" aria-selected="false" aria-controls="spinSettingsPage" tabindex="-1" data-side-tab="settings"><i class="fa-solid fa-sliders" aria-hidden="true"></i> الإعدادات</button>
                    </div>
                        <div class="tab-page" id="resultsPage" role="tabpanel" tabindex="0" aria-labelledby="wheelResultsTab">
                            <div
                                class="results-head mb-3 grid shrink-0 gap-3">
                                <strong class="font-black text-[#1e293b]" id="winnersTitle">الفائزون بالترتيب (0)</strong>
                                <div
                                    class="results-head__actions grid grid-cols-2 gap-2">
                                    <button class="tool-btn inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-violet-200 bg-white px-2.5 text-sm font-extrabold text-violet-700 disabled:opacity-50" type="button" id="exportResultsBtn"><i class="fa-solid fa-download" aria-hidden="true"></i> تصدير</button>
                                    <button
                                        class="tool-btn inline-flex min-h-10 cursor-pointer items-center justify-center gap-[7px] whitespace-nowrap rounded-xl border border-[#e7e2f0] bg-white px-2.5 text-sm font-extrabold text-[#475467] transition-[transform,box-shadow,border-color,background] duration-200 hover:-translate-y-px disabled:cursor-not-allowed disabled:translate-y-0 disabled:opacity-[0.58] disabled:shadow-none"
                                        type="button" id="restoreAllResultsBtn">
                                        <i class="fa-solid fa-rotate-left"></i>
                                        إرجاع الكل
                                    </button>
                                    <button
                                        class="tool-btn col-span-2 inline-flex min-h-10 cursor-pointer items-center justify-center gap-[7px] whitespace-nowrap rounded-xl border border-[#e7e2f0] bg-white px-2.5 text-sm font-extrabold text-[#475467] transition-[transform,box-shadow,border-color,background] duration-200 hover:-translate-y-px disabled:cursor-not-allowed disabled:translate-y-0 disabled:opacity-[0.58] disabled:shadow-none"
                                        type="button" id="clearResultsBtn">
                                        <i class="fa-solid fa-eraser"></i>
                                        مسح النتائج
                                    </button>
                                </div>
                            </div>
                            <ol class="winners-list m-0 min-h-[282px] max-h-[282px] overflow-auto rounded-2xl border border-[#e7e2f0] bg-white py-0 pr-[22px] pl-0 [&_li]:grid [&_li]:grid-cols-[minmax(0,1fr)_auto] [&_li]:items-center [&_li]:gap-2.5 [&_li]:border-b [&_li]:border-[#f0eef7] [&_li]:px-2.5 [&_li]:py-3 [&_li]:font-extrabold [&_li]:text-[#344054] [&_.winner-entry]:min-w-0 [&_.winner-restore-btn]:grid [&_.winner-restore-btn]:h-[34px] [&_.winner-restore-btn]:w-[34px] [&_.winner-restore-btn]:cursor-pointer [&_.winner-restore-btn]:place-items-center [&_.winner-restore-btn]:rounded-[10px] [&_.winner-restore-btn]:border [&_.winner-restore-btn]:border-[rgba(51,65,85,0.16)] [&_.winner-restore-btn]:bg-white [&_.winner-restore-btn]:text-[#6d28d9] [&_.winner-restore-btn]:transition-[transform,background,border-color] [&_.winner-restore-btn]:duration-200 [&_.winner-restore-btn:hover:not(:disabled)]:-translate-y-px [&_.winner-restore-btn:hover:not(:disabled)]:border-[#cbd5e1] [&_.winner-restore-btn:hover:not(:disabled)]:bg-[#f4efff] [&_.winner-restore-btn:disabled]:cursor-not-allowed [&_.winner-restore-btn:disabled]:opacity-45 [&_.winner-time]:mt-[3px] [&_.winner-time]:block [&_.winner-time]:text-xs [&_.winner-time]:font-bold [&_.winner-time]:text-[#667085]"
                                id="winnersList"></ol>
                            <div class="empty-state empty-results mx-auto mt-3 grid w-[min(100%,360px)] justify-items-center gap-1.5 rounded-2xl border border-dashed border-[rgba(51,65,85,0.2)] bg-[#fbf9ff] px-4 py-[18px] text-center text-[#667085] [&[hidden]]:hidden"
                                id="emptyResults" role="status">
                                <span
                                    class="grid h-[42px] w-[42px] place-items-center rounded-full bg-[#f4efff] text-lg text-[#6d28d9]"><i
                                        class="fa-regular fa-clock"></i></span>
                                <strong class="font-black text-[#1e293b]">لا توجد نتائج بعد</strong>
                                <p class="m-0 leading-[1.7] font-bold">حرك العجلة لإضافة أول فائز إلى القائمة.</p>
                            </div>
                        </div>
                    <section id="spinSettingsPage" role="tabpanel" tabindex="0" aria-labelledby="wheelSettingsTab" hidden>
                        <h2 class="mb-3 text-lg font-black text-[#111a35]" id="spinSettingsHeading">إعدادات التدوير</h2>
                        <label class="flex min-h-12 items-center justify-between gap-3 border-b border-slate-100 text-sm font-bold"><span><i class="fa-solid fa-user-minus ms-2 text-slate-500" aria-hidden="true"></i>استبعاد الاسم بعد اختياره</span><input class="size-5 accent-violet-700" id="autoExclude" type="checkbox"></label>
                        <label class="flex min-h-12 items-center justify-between gap-3 border-b border-slate-100 text-sm font-bold"><span><i class="fa-solid fa-volume-high ms-2 text-slate-500" aria-hidden="true"></i>تشغيل الصوت أثناء التدوير</span><input class="size-5 accent-violet-700" id="soundEnabled" type="checkbox" checked></label>
                        <label class="flex min-h-12 items-center justify-between gap-3 border-b border-slate-100 text-sm font-bold"><span><i class="fa-solid fa-stopwatch ms-2 text-slate-500" aria-hidden="true"></i>مدة التدوير</span><select class="min-h-10 rounded-xl border border-slate-300 px-3 font-bold" id="spinDuration"><option value="3">3 ثوانٍ</option><option value="5" selected>5 ثوانٍ</option><option value="8">8 ثوانٍ</option><option value="12">12 ثانية</option></select></label>
                        <div class="flex min-h-12 items-center justify-between gap-3 text-sm font-bold"><label for="autoSpin"><i class="fa-solid fa-rotate ms-2 text-slate-500" aria-hidden="true"></i>تحريك تلقائي</label><div class="flex items-center gap-2"><input class="size-5 accent-violet-700" id="autoSpin" type="checkbox"><input class="w-14 rounded-lg border border-slate-300 px-1 py-2 text-center" id="autoSpinDelay" type="number" min="1" max="60" step="1" value="5" aria-label="مدة التحريك التلقائي بالثواني"><span>ثوانٍ</span></div></div>
                    </section>
                    <div class="wheel-session-tip mt-auto rounded-xl border border-violet-100 bg-violet-50/60 p-3 text-xs leading-6 text-slate-500">
                        <strong class="block font-black text-violet-800">جاهزة لحصتك</strong>
                        أضف الأسماء، اختر المشاركين، ثم حرّك العجلة. ستجد كل اختياراتك هنا.
                    </div>
                </aside>
            </section>


        </div>


        <dialog
            class="name-dialog fixed inset-0 m-auto rounded-[20px] border-0 p-0 shadow-[0_28px_90px_rgba(17,24,39,0.22)] backdrop:bg-[rgba(17,24,39,0.35)] backdrop:backdrop-blur-[4px]"
            id="nameDialog">
            <form class="w-[min(420px,calc(100vw_-_40px))] p-6" method="dialog">
                <h3 class="mt-0 mb-4 text-2xl">إضافة اسم جديد</h3>
                <input
                    class="min-h-12 w-full rounded-[14px] border border-[#e7e2f0] px-3.5 outline-none focus:border-[#cbd5e1] focus:shadow-[0_0_0_4px_rgba(51,65,85,0.12)]"
                    id="nameInput" type="text" placeholder="اكتب الاسم هنا" />
                <div class="dialog-actions mt-[18px] flex justify-start gap-2.5">
                    <button
                        class="btn btn--ghost inline-flex min-h-11 cursor-pointer items-center justify-center gap-[9px] whitespace-nowrap rounded-xl border border-[#e7e2f0] bg-white px-5 font-extrabold text-[#1f2937] transition-[transform,box-shadow,border-color,background] duration-200 hover:-translate-y-px disabled:cursor-not-allowed disabled:opacity-[0.58] disabled:shadow-none disabled:hover:translate-y-0"
                        value="cancel" type="submit">
                        إلغاء
                    </button>
                    <button
                        class="btn btn--primary inline-flex min-h-11 cursor-pointer items-center justify-center gap-[9px] whitespace-nowrap rounded-xl border-0 bg-linear-to-br from-[#7c3aed] to-[#5b21b6] px-5 font-extrabold text-white shadow-[0_12px_28px_rgba(51,65,85,0.24)] transition-[transform,box-shadow,border-color,background] duration-200 hover:-translate-y-px disabled:cursor-not-allowed disabled:opacity-[0.58] disabled:shadow-none disabled:hover:translate-y-0"
                        value="confirm" id="confirmAddName" type="submit">
                        إضافة
                    </button>
                </div>
            </form>
        </dialog>

        <dialog
            class="fixed inset-0 m-auto max-h-[calc(100dvh_-_32px)] overflow-y-auto rounded-[20px] border-0 p-0 text-right shadow-[0_28px_90px_rgba(17,24,39,0.22)] backdrop:bg-slate-950/40 backdrop:backdrop-blur-[4px]"
            id="pasteNamesDialog" aria-labelledby="pasteNamesDialogTitle" aria-describedby="pasteNamesDialogDescription">
            <form class="w-[min(520px,calc(100vw_-_32px))] p-5 sm:p-6" method="dialog">
                <div class="flex items-start gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-violet-100 text-lg text-violet-700"
                        aria-hidden="true">
                        <i class="fa-solid fa-paste"></i>
                    </span>
                    <div>
                        <h3 class="m-0 text-xl font-black text-slate-900" id="pasteNamesDialogTitle">لصق قائمة أسماء</h3>
                        <p class="mt-1 text-sm leading-6 font-semibold text-slate-500" id="pasteNamesDialogDescription">
                            الصق عمودًا من Excel أو أسماء مفصولة بأسطر، أو بفواصل، أو بعلامات تبويب.
                        </p>
                    </div>
                </div>

                <label class="mt-5 block text-sm font-black text-slate-700" for="pasteNamesInput">الأسماء</label>
                <textarea
                    class="mt-2 min-h-48 w-full resize-y rounded-[14px] border border-[#e7e2f0] px-3.5 py-3 leading-7 outline-none placeholder:text-slate-400 focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                    id="pasteNamesInput" rows="8" placeholder="أحمد&#10;سارة&#10;محمد"></textarea>

                <fieldset class="mt-4 grid gap-2 sm:grid-cols-2">
                    <legend class="sr-only">طريقة تطبيق الأسماء</legend>
                    <label
                        class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-violet-200 bg-violet-50 p-3 text-sm text-slate-700 has-checked:border-violet-500 has-checked:ring-2 has-checked:ring-violet-100">
                        <input class="mt-0.5 accent-violet-700" type="radio" name="paste_names_mode" value="append" checked>
                        <span><strong class="block font-black">إضافة للقائمة</strong><span class="mt-0.5 block text-xs font-semibold text-slate-500">إبقاء الأسماء الحالية.</span></span>
                    </label>
                    <label
                        class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-200 bg-white p-3 text-sm text-slate-700 has-checked:border-violet-500 has-checked:bg-violet-50 has-checked:ring-2 has-checked:ring-violet-100">
                        <input class="mt-0.5 accent-violet-700" type="radio" name="paste_names_mode" value="replace">
                        <span><strong class="block font-black">استبدال القائمة</strong><span class="mt-0.5 block text-xs font-semibold text-slate-500">حذف الأسماء الحالية أولًا.</span></span>
                    </label>
                </fieldset>

                <p class="mt-4 min-h-12 rounded-xl bg-slate-50 px-3.5 py-3 text-sm leading-6 font-bold text-slate-600"
                    id="pasteNamesPreview" role="status" aria-live="polite">
                    الصق الأسماء لمعاينة العدد قبل الإضافة.
                </p>

                <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-start">
                    <button
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#e7e2f0] bg-white px-5 font-extrabold text-slate-700 transition hover:bg-slate-50"
                        value="cancel" type="submit">
                        إلغاء
                    </button>
                    <button
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border-0 bg-linear-to-br from-violet-600 to-violet-800 px-5 font-extrabold text-white shadow-lg shadow-violet-900/15 transition hover:-translate-y-px disabled:cursor-not-allowed disabled:opacity-50 disabled:shadow-none"
                        id="confirmPasteNames" value="confirm" type="submit" disabled>
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        تطبيق الأسماء
                    </button>
                </div>
            </form>
        </dialog>

        @auth
            <dialog
                class="fixed inset-0 m-auto max-h-[calc(100dvh_-_32px)] overflow-y-auto rounded-3xl border-0 p-0 text-right shadow-[0_30px_100px_rgba(17,24,39,0.28)] backdrop:bg-slate-950/45 backdrop:backdrop-blur-[4px]"
                id="createCompetitionDialog" aria-labelledby="createCompetitionDialogTitle">
                <form class="w-[min(560px,calc(100vw_-_32px))] p-5 sm:p-6" id="createCompetitionForm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 class="m-0 text-xl font-black text-slate-900" id="createCompetitionDialogTitle">مسابقة جديدة
                            </h3>
                            <p class="mt-1 text-sm font-bold leading-6 text-slate-500">
                                اكتب اسم المسابقة؛ ستُحفظ أسماء الطلاب الحالية ونتائج اللفات.
                            </p>
                        </div>
                        <button
                            class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-900"
                            type="button" data-close-competition-dialog aria-label="إغلاق نافذة إنشاء المسابقة">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    @if (auth()->user()->hasVerifiedEmail())
                        <div class="mt-5 grid gap-4">
                            <label class="grid gap-1.5 text-sm font-black text-slate-700">
                                اسم المسابقة
                                <input
                                    class="min-h-12 rounded-xl border border-slate-200 px-3.5 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                                    id="competitionTitle" maxlength="120" autocomplete="off"
                                    placeholder="مثال: مسابقة حفظ سورة الملك">
                            </label>

                            <div class="rounded-xl border border-violet-100 bg-violet-50 p-3 text-sm font-bold leading-6 text-violet-900" id="competitionSourceSummary">
                                ستُستخدم الأسماء الحالية. يمكنك استدعاء صف من زر «إدارة» قبل إنشاء المسابقة.
                            </div>

                            <p class="m-0 min-h-5 text-xs font-bold text-slate-500" id="createCompetitionStatus"
                                role="status" aria-live="polite"></p>
                            <div class="grid grid-cols-2 gap-2.5">
                                <button
                                    class="min-h-11 rounded-xl border border-slate-200 bg-white px-4 font-black text-slate-600 hover:bg-slate-50"
                                    type="button" data-close-competition-dialog>إلغاء</button>
                                <button
                                    class="min-h-11 rounded-xl bg-violet-700 px-4 font-black text-white hover:bg-violet-800 disabled:cursor-wait disabled:opacity-60"
                                    id="confirmCreateCompetitionBtn" type="submit">
                                    إنشاء وفتح المسابقة
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-7 text-amber-900">
                            فعّل بريدك الإلكتروني أولًا لتتمكن من إنشاء المسابقات وحفظها.
                            <a class="mt-3 flex min-h-11 items-center justify-center rounded-xl bg-amber-600 px-4 font-black text-white!"
                                href="{{ route('verification.notice') }}">تفعيل البريد</a>
                        </div>
                    @endif
                </form>
            </dialog>



        @endauth

        <div class="celebration pointer-events-none fixed inset-0 z-[110] hidden place-items-center bg-[radial-gradient(circle_at_50%_42%,rgba(245,158,11,0.16),transparent_34%),radial-gradient(circle,rgba(51,65,85,0.2),transparent_50%)] [&.is-show]:pointer-events-auto [&.is-show]:grid"
            id="celebration" role="dialog" aria-modal="true" aria-labelledby="celebrationTitle"
            aria-describedby="celebrationPrompt" aria-hidden="true">
            <div
                class="celebration__box relative min-w-[min(440px,calc(100vw_-_36px))] animate-celebration rounded-[26px] border border-[rgba(51,65,85,0.18)] bg-white/[0.94] p-7 text-center shadow-[0_30px_90px_rgba(30,41,59,0.25)]">
                <button
                    class="celebration__close absolute top-3 left-3 grid h-[38px] w-[38px] cursor-pointer place-items-center rounded-full border border-[rgba(51,65,85,0.14)] bg-white text-lg text-[#1e293b] shadow-[0_10px_24px_rgba(30,41,59,0.12)] hover:border-[rgba(220,38,38,0.22)] hover:text-[#dc2626]"
                    type="button" id="celebrationCloseBtn" aria-label="إبقاء الفائز وإغلاق النافذة">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <div
                    class="celebration__icon mx-auto mb-3 grid h-[76px] w-[76px] animate-trophy-pulse place-items-center rounded-full bg-linear-to-br from-[#fbbf24] to-[#f59e0b] text-[34px] text-white">
                    <i class="fa-solid fa-trophy"></i>
                </div>
                <span class="block font-black text-[#667085]" id="celebrationTitle">مبروك للفائز</span>
                <strong class="mt-1.5 block text-[clamp(28px,5vw,44px)] font-black text-[#6d28d9]"
                    id="celebrationName">—</strong>
                <p class="mt-3 text-sm leading-6 font-bold text-slate-600" id="celebrationPrompt">
                    هل تريد حذف الفائز من العجلة أم إبقاءه للسحب مرة أخرى؟
                </p>
                <div class="mt-5 grid grid-cols-2 gap-3 max-[460px]:grid-cols-1">
                    <button
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 font-black text-red-700 transition hover:border-red-300 hover:bg-red-100 focus:outline-2 focus:outline-offset-2 focus:outline-red-500"
                        type="button" id="removeCelebrationWinnerBtn">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        حذف الفائز
                    </button>
                    <button
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-violet-700 px-4 font-black text-white transition hover:bg-violet-800 focus:outline-2 focus:outline-offset-2 focus:outline-violet-600"
                        type="button" id="keepCelebrationWinnerBtn">
                        <i class="fa-solid fa-user-check" aria-hidden="true"></i>
                        إبقاء الفائز
                    </button>
                </div>
            </div>
        </div>

    </div>
@endsection
