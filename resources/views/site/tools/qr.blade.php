@extends('general.layouts.app', ['immersive' => true, 'fullWidth' => true])

@section('htmlClass', 'qr-page')

@section('content')
    <div class="qr-studio" id="qrStudio" data-mobile-view="settings">
        <div id="qrAppConfig" hidden
            data-config="{{ json_encode($qrConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">
        </div>

        <header class="qr-topbar" id="qrRibbon" aria-label="شريط أداة QR">
            <x-site.tool-brand title="إنشاء رمز QR" />
            <h1 class="sr-only">أداة إنشاء رمز QR</h1>
            <div class="qr-document-title">
                <p class="truncate text-sm font-black text-slate-700" id="qrWorkingTitle">رمز QR جديد</p>
                <button class="hidden size-8 shrink-0 place-items-center rounded-lg text-violet-700 hover:bg-violet-50"
                    id="renameQrTitleBtn" type="button" aria-label="تعديل عنوان رمز QR" title="تعديل العنوان">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                </button>
            </div>
            <div class="qr-topbar-actions" id="qrRibbonActions">
                <details class="relative" id="qrFileMenu">
                    <summary class="qr-header-button list-none cursor-pointer" aria-label="خيارات الرمز" title="خيارات الرمز"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary>
                    <nav class="qr-file-menu" aria-label="خيارات الرمز">
                        <a class="qr-menu-action" id="createNewQrLink" href="{{ route('tools.qr') }}"><i class="fa-regular fa-file" aria-hidden="true"></i> رمز جديد</a>
                        @auth
                            <div id="qrAuthenticatedActions">
                                <a class="qr-menu-action" id="qrMyCodesLink" href="{{ route('dashboard', ['section' => 'qr']) }}"><i class="fa-regular fa-folder-open" aria-hidden="true"></i> رموزي</a>
                            </div>
                        @endauth
                        <button class="qr-menu-action" id="qrFullscreenBtn" type="button"><i class="fa-solid fa-expand" aria-hidden="true"></i> <span>ملء الشاشة</span></button>
                    </nav>
                </details>
                <button class="qr-header-button qr-save-button inline-flex" id="saveQrBtn" type="button">
                    <i class="fa-regular fa-floppy-disk" aria-hidden="true"></i><span id="saveQrButtonLabel">حفظ</span>
                </button>
                <button class="qr-header-button qr-export-button" id="generateQrBtn" type="button" data-open-qr-export data-qr-primary-action>
                    <i class="fa-solid fa-download" data-qr-primary-icon aria-hidden="true"></i>
                    <span class="hidden sm:inline" data-qr-primary-label="full">تنزيل ومشاركة</span>
                    <span class="sm:hidden" data-qr-primary-label="short">تنزيل</span>
                </button>
            </div>
        </header>

        <section class="qr-workspace" id="qrBuilder" aria-label="محرر رمز QR">
            <div class="qr-editor-shell" id="qrEditorShell">
                <nav class="qr-editor-rail" id="qrEditorRail" aria-label="أدوات محرر QR">
                    @foreach ([['content', 'fa-link', 'المحتوى'], ['appearance', 'fa-palette', 'المظهر'], ['center', 'fa-image', 'الشعار'], ['frames', 'fa-border-all', 'الإطار']] as [$panel, $icon, $label])
                        <button class="qr-rail-tab" type="button" data-qr-sidebar-tab="{{ $panel }}"
                            aria-controls="qrSettings" @if ($panel === 'content') data-selected aria-pressed="true" @else aria-pressed="false" @endif>
                            <i class="fa-solid {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                        </button>
                    @endforeach
                    <button class="qr-rail-tab qr-preview-tab" id="qrMobilePreviewBtn" type="button" aria-controls="qrPreviewPanel" aria-pressed="false">
                        <i class="fa-regular fa-eye" aria-hidden="true"></i><span>المعاينة</span>
                    </button>
                </nav>
                <section class="qr-settings" id="qrSettings" aria-labelledby="qrSettingsTitle">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-black text-violet-700" id="qrSettingsKicker">الخطوة الأساسية</p>
                            <h2 class="mt-1 text-xl font-black text-[#111a35]" id="qrSettingsTitle">محتوى الرمز</h2>
                        </div>
                        <span
                            class="grid h-11 w-11 place-items-center rounded-2xl bg-violet-100 text-xl text-violet-700"><i
                                class="fa-solid fa-sliders" aria-hidden="true"></i></span>
                    </div>

                    <p class="mt-2 text-sm font-bold text-slate-500" id="qrFormStatus" role="status" aria-live="polite"></p>
                    <form class="mt-4 grid gap-5" id="qrForm" novalidate>
                        <fieldset class="grid gap-3" data-qr-sidebar-panel="content">
                            <legend class="sr-only">إعدادات محتوى رمز QR</legend>
                            <div class="grid gap-3">
                                <div class="flex items-center justify-between gap-3">
                                    <h3 class="text-sm font-black text-slate-800">طريقة عمل الرمز</h3>
                                    <span
                                        class="hidden rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-black text-slate-600"
                                        id="qrModeLockMessage">النوع ثابت بعد الحفظ</span>
                                </div>
                                <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="طريقة عمل رمز QR">
                                    <label class="group relative cursor-pointer">
                                        <input class="peer sr-only" type="radio" name="mode" value="static"
                                            checked>
                                        <span
                                            class="flex flex-col justify-center gap-1 rounded-2xl border border-slate-200 bg-white p-3 text-slate-600 transition peer-checked:border-violet-500 peer-checked:bg-violet-50 peer-checked:text-violet-800 peer-focus-visible:ring-4 peer-focus-visible:ring-violet-100 peer-disabled:cursor-not-allowed">
                                            <span class="inline-flex items-center gap-2 text-sm font-black"><i
                                                    class="fa-solid fa-qrcode" aria-hidden="true"></i> ثابت</span>
                                            <span class="text-[11px] font-bold">جاهز للتنزيل دون حساب</span>
                                        </span>
                                    </label>
                                    <label class="group relative cursor-pointer">
                                        <input class="peer sr-only" type="radio" name="mode" value="dynamic">
                                        <span
                                            class="flex flex-col justify-center gap-1 rounded-2xl border border-slate-200 bg-white p-3 text-slate-600 transition peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-800 peer-focus-visible:ring-4 peer-focus-visible:ring-emerald-100 peer-disabled:cursor-not-allowed">
                                            <span class="flex flex-wrap items-center gap-1.5 text-sm font-black"><span
                                                    class="inline-flex items-center gap-2"><i
                                                        class="fa-solid fa-arrows-rotate" aria-hidden="true"></i>
                                                    ديناميكي</span></span>
                                            <span class="text-[11px] font-bold">غيّر الرابط بعد الطباعة</span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <h3 class="text-sm font-black text-slate-800">نوع المحتوى</h3>
                            <div class="grid grid-cols-3 gap-2" id="qrContentTypeGrid" role="radiogroup"
                                aria-label="نوع محتوى الرمز">
                                @foreach ([['value' => 'url', 'label' => 'رابط', 'icon' => 'fa-link'], ['value' => 'text', 'label' => 'نص', 'icon' => 'fa-align-right'], ['value' => 'wifi', 'label' => 'Wi-Fi', 'icon' => 'fa-wifi']] as $type)
                                    <label class="group relative"
                                        @if ($type['value'] !== 'url') data-static-content-type @endif>
                                        <input class="peer sr-only" type="radio" name="content_type"
                                            value="{{ $type['value'] }}" @checked($type['value'] === 'url')>
                                        <span
                                            class="flex min-h-20 flex-col items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-2 text-sm font-black text-slate-600 transition peer-checked:border-violet-500 peer-checked:bg-violet-50 peer-checked:text-violet-800 peer-focus-visible:ring-4 peer-focus-visible:ring-violet-100">
                                            <i class="fa-solid {{ $type['icon'] }} text-lg" aria-hidden="true"></i>
                                            {{ $type['label'] }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="grid gap-2" data-content-panel="url">
                                <label class="text-sm font-black text-slate-700" for="qrUrl">الرابط</label>
                                <input
                                    class="min-h-12 rounded-xl border border-slate-200 px-4 text-left outline-none transition focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                                    id="qrUrl" type="url" dir="ltr" placeholder="https://example.com"
                                    autocomplete="url">
                            </div>
                            <div class="hidden gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4"
                                id="qrDynamicSettings">
                                <div class="flex items-start gap-3">
                                    <span
                                        class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-emerald-700 shadow-sm"><i
                                            class="fa-solid fa-link" aria-hidden="true"></i></span>
                                    <div>
                                        <h3 class="text-sm font-black text-emerald-950">رابط ثابت، وجهة قابلة للتعديل
                                        </h3>
                                        <p class="mt-1 text-xs font-bold leading-5 text-emerald-800">يجب حفظ الرمز في
                                            حسابك قبل تنزيله. بعد ذلك يمكنك تغيير الوجهة دون إعادة الطباعة.</p>
                                        <p class="mt-1 text-xs font-bold leading-5 text-emerald-800">يمكنك حفظ حتى {{ $qrConfig['limits']['savedDynamicQrCodes'] }} رموز QR ديناميكية في حسابك.</p>
                                    </div>
                                </div>
                                @guest
                                    <div class="grid gap-3 rounded-xl border border-emerald-200 bg-white p-3 shadow-sm"
                                        id="qrDynamicAccountPrompt">
                                        <div class="flex items-start gap-2.5">
                                            <span
                                                class="grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><i
                                                    class="fa-solid fa-lock" aria-hidden="true"></i></span>
                                            <div>
                                                <h4 class="text-sm font-black text-slate-900">سجّل الدخول لتفعيل الرابط
                                                    الديناميكي</h4>
                                                <p class="mt-1 text-xs font-bold leading-5 text-slate-600">سنحفظ الرابط
                                                    والتصميم، وبعدها يمكنك تغيير الوجهة ومتابعة عدد المسحات.</p>
                                            </div>
                                        </div>
                                        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-1">
                                            <a class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-3 text-sm font-black text-white hover:bg-emerald-800"
                                                href="{{ route('tools.qr.auth', 'register') }}" data-qr-register-link><i
                                                    class="fa-solid fa-user-plus" aria-hidden="true"></i> إنشاء حساب
                                                مجاني</a>
                                            <a class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-emerald-200 px-3 text-sm font-black text-emerald-800 hover:bg-emerald-50"
                                                href="{{ route('tools.qr.auth', 'login') }}" data-qr-login-link>لدي حساب —
                                                تسجيل الدخول</a>
                                        </div>
                                    </div>
                                @else
                                    @unless ($qrConfig['canSave'])
                                        <div class="grid gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3"
                                            id="qrDynamicAccessPrompt">
                                            <p class="text-xs font-black leading-5 text-amber-900"><i
                                                    class="fa-solid fa-envelope-circle-check ml-1" aria-hidden="true"></i>
                                                حفظ الرابط الديناميكي متاح لحساب معلم أو مدير نشط.</p>
                                            <a class="inline-flex min-h-10 items-center justify-center rounded-xl bg-amber-700 px-3 text-sm font-black text-white hover:bg-amber-800"
                                                href="{{ route('profile.edit') }}">حسابي</a>
                                        </div>
                                    @endunless
                                @endguest
                                <div class="hidden gap-2" id="qrDynamicSavedPanel">
                                    <label class="text-xs font-black text-emerald-950" for="qrPublicUrl">رابط الرمز
                                        الديناميكي</label>
                                    <div class="flex gap-2">
                                        <input
                                            class="min-w-0 flex-1 rounded-xl border border-emerald-200 bg-white px-3 py-2 text-left text-xs font-bold text-slate-600"
                                            id="qrPublicUrl" type="url" dir="ltr" readonly>
                                        <button
                                            class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-700 text-white hover:bg-emerald-800"
                                            id="copyQrPublicUrl" type="button" aria-label="نسخ الرابط الديناميكي"><i
                                                class="fa-regular fa-copy" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                                <label
                                    class="flex items-center justify-between gap-3 rounded-xl bg-white p-3 text-sm font-black text-slate-700">
                                    <span>الرابط فعال</span>
                                    <input class="size-5 accent-emerald-700" id="qrIsActive" type="checkbox" checked>
                                </label>
                                <label class="grid gap-2 text-xs font-black text-slate-700" for="qrExpiresAt">
                                    انتهاء الصلاحية <span class="font-bold text-slate-500">اختياري</span>
                                    <input
                                        class="min-h-11 rounded-xl border border-emerald-200 bg-white px-3 text-left outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100"
                                        id="qrExpiresAt" type="datetime-local" dir="ltr">
                                </label>
                            </div>
                            <div class="hidden gap-2" data-content-panel="text">
                                <label class="text-sm font-black text-slate-700" for="qrText">النص</label>
                                <textarea
                                    class="min-h-28 resize-y rounded-xl border border-slate-200 px-4 py-3 outline-none transition focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                                    id="qrText" maxlength="2000" placeholder="اكتب النص الذي تريد مشاركته"></textarea>
                            </div>
                            <div class="hidden gap-3" data-content-panel="wifi">
                                <label class="grid gap-2 text-sm font-black text-slate-700">اسم الشبكة
                                    <input
                                        class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                                        id="qrWifiSsid" maxlength="100" autocomplete="off">
                                </label>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="grid gap-2 text-sm font-black text-slate-700">نوع الحماية
                                        <select
                                            class="min-h-12 rounded-xl border border-slate-200 bg-white px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                                            id="qrWifiEncryption">
                                            <option value="WPA">WPA/WPA2</option>
                                            <option value="WEP">WEP</option>
                                            <option value="nopass">بدون كلمة مرور</option>
                                        </select>
                                    </label>
                                    <label class="grid gap-2 text-sm font-black text-slate-700">كلمة المرور
                                        <input
                                            class="min-h-12 rounded-xl border border-slate-200 px-4 text-left outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                                            id="qrWifiPassword" type="text" dir="ltr" maxlength="100"
                                            autocomplete="off">
                                    </label>
                                </div>
                                <label class="flex items-center gap-2 text-sm font-bold text-slate-600">
                                    <input class="size-4 accent-violet-700" id="qrWifiHidden" type="checkbox">
                                    شبكة مخفية
                                </label>
                            </div>
                        </fieldset>

                        <fieldset class="hidden gap-5" data-qr-sidebar-panel="appearance">
                            <legend class="sr-only">مظهر الرمز</legend>
                            <div class="grid gap-3">
                                <h3 class="text-sm font-black text-slate-800">نمط الرمز</h3>
                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3" role="radiogroup"
                                    aria-label="نمط الرمز">
                                    @foreach ([['value' => 'classic', 'label' => 'كلاسيكي', 'image' => 'مربع كلاسيكي.png'], ['value' => 'dots', 'label' => 'نقاط', 'image' => 'نقاط ودوائر.png'], ['value' => 'rounded', 'label' => 'مستديرة', 'image' => 'مستديرة ناعم.png']] as $style)
                                        <label class="cursor-pointer">
                                            <input class="peer sr-only" type="radio" name="qr_style"
                                                value="{{ $style['value'] }}" @checked($style['value'] === 'classic')>
                                            <span
                                                class="grid min-h-36 place-items-center gap-2 rounded-2xl border border-slate-200 bg-white p-2 text-xs font-black text-slate-700 shadow-sm transition hover:border-violet-300 hover:bg-violet-50/40 peer-checked:border-violet-500 peer-checked:bg-violet-50 peer-checked:text-violet-800 peer-checked:ring-4 peer-checked:ring-violet-100 peer-focus-visible:ring-4 peer-focus-visible:ring-violet-100">
                                                <img class="aspect-square w-full max-w-20 rounded-lg object-contain"
                                                    src="{{ asset('assets/qr-shapes/' . $style['image']) }}"
                                                    alt="مثال نمط {{ $style['label'] }}" loading="lazy">
                                                <span>{{ $style['label'] }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="grid gap-3 border-t border-slate-100 pt-5">
                                <h3 class="text-sm font-black text-slate-800">الألوان</h3>
                                <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-1">
                                    @foreach ([['id' => 'qrForegroundColor', 'label' => 'لون الرمز', 'value' => '#111827'], ['id' => 'qrEyeColor', 'label' => 'لون الزوايا', 'value' => '#6d28d9'], ['id' => 'qrBackgroundColor', 'label' => 'الخلفية', 'value' => '#ffffff']] as $color)
                                        <label class="grid gap-2 text-xs font-black text-slate-600"
                                            for="{{ $color['id'] }}">
                                            {{ $color['label'] }}
                                            <span
                                                class="flex min-h-12 items-center gap-2 rounded-xl border border-slate-200 bg-white p-2">
                                                <input class="h-8 w-10 shrink-0 rounded-lg border-0 bg-transparent p-0"
                                                    id="{{ $color['id'] }}" type="color"
                                                    value="{{ $color['value'] }}">
                                                <span class="truncate text-left font-mono text-[11px]" dir="ltr"
                                                    data-color-value="{{ $color['id'] }}">{{ $color['value'] }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs font-bold leading-6 text-amber-900"
                                    id="qrContrastWarning" role="status">
                                    التباين منخفض وقد يصعب مسح الرمز. اختر لون رمز أغمق أو خلفية أفتح.
                                </p>
                            </div>
                        </fieldset>

                        <fieldset class="hidden gap-3" data-qr-sidebar-panel="center">
                            <legend class="text-sm font-black text-slate-800">العنصر في المنتصف</legend>
                            <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-label="العنصر في منتصف الرمز">
                                @foreach ([['value' => 'none', 'label' => 'بدون', 'icon' => 'fa-ban'], ['value' => 'image', 'label' => 'صورة', 'icon' => 'fa-image'], ['value' => 'text', 'label' => 'نص', 'icon' => 'fa-font']] as $center)
                                    <label>
                                        <input class="peer sr-only" type="radio" name="center_type"
                                            value="{{ $center['value'] }}" @checked($center['value'] === 'none')>
                                        <span
                                            class="flex min-h-14 items-center justify-center gap-2 rounded-xl border border-slate-200 text-sm font-black text-slate-600 peer-checked:border-violet-500 peer-checked:bg-violet-50 peer-checked:text-violet-800 peer-focus-visible:ring-4 peer-focus-visible:ring-violet-100">
                                            <i class="fa-solid {{ $center['icon'] }}"
                                                aria-hidden="true"></i>{{ $center['label'] }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="hidden gap-2" data-center-panel="image">
                                <label
                                    class="flex min-h-12 items-center justify-center gap-2 rounded-xl border border-dashed border-violet-300 bg-violet-50 px-4 text-sm font-black text-violet-800"
                                    for="qrLogo">
                                    <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                                    اختر PNG أو JPG أو WebP
                                </label>
                                <input class="sr-only" id="qrLogo" type="file"
                                    accept="image/png,image/jpeg,image/webp">
                                <p class="text-xs font-bold text-slate-500" id="qrLogoName">حتى 1 ميجابايت، ونضع خلفه
                                    مساحة آمنة تلقائيًا.</p>
                            </div>
                            <div class="hidden gap-2" data-center-panel="text">
                                <label class="text-sm font-black text-slate-700" for="qrCenterText">نص قصير</label>
                                <input
                                    class="min-h-12 rounded-xl border border-slate-200 px-4 text-center text-lg font-black outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                                    id="qrCenterText" maxlength="15" placeholder="معلّم">
                            </div>
                        </fieldset>

                        <fieldset class="hidden min-w-0 gap-3 overflow-hidden" data-qr-sidebar-panel="frames">
                            <legend class="text-sm font-black text-slate-800">قالب الإطار</legend>
                            <p class="text-xs font-bold leading-5 text-slate-500">اختر إطارًا جاهزًا أو اترك الرمز دون
                                قالب.</p>
                            <div class="flex w-full max-w-full min-w-0 snap-x snap-mandatory gap-2 overflow-x-auto overscroll-x-contain pb-2 [scrollbar-width:thin] lg:grid lg:max-h-[560px] lg:grid-cols-2 lg:overflow-y-auto lg:pl-1"
                                role="radiogroup" dir="ltr" aria-label="قالب الإطار">
                                <label class="cursor-pointer" dir="rtl">
                                    <input class="peer sr-only" type="radio" name="qr_frame" value="none"
                                        checked>
                                    <span
                                        class="grid min-h-36 w-32 shrink-0 snap-start place-items-center gap-2 rounded-2xl border border-slate-200 bg-white p-2 text-xs font-black text-slate-700 shadow-sm transition hover:border-violet-300 hover:bg-violet-50/40 peer-checked:border-violet-500 peer-checked:bg-violet-50 peer-checked:text-violet-800 peer-checked:ring-4 peer-checked:ring-violet-100 peer-focus-visible:ring-4 peer-focus-visible:ring-violet-100 lg:w-full">
                                        <span
                                            class="grid aspect-square w-full max-w-24 place-items-center rounded-xl border border-dashed border-slate-200 bg-slate-50 text-2xl text-slate-400"
                                            aria-hidden="true"><i class="fa-solid fa-xmark"></i></span>
                                        <span>بدون قالب</span>
                                    </span>
                                </label>
                                @foreach ($qrConfig['templates'] as $template)
                                    <label class="cursor-pointer" dir="rtl">
                                        <input class="peer sr-only" type="radio" name="qr_frame"
                                            value="{{ $template['key'] }}"
                                            data-template-url="{{ $template['url'] }}">
                                        <span
                                            class="grid min-h-36 w-32 shrink-0 snap-start place-items-center gap-2 rounded-2xl border border-slate-200 bg-white p-2 text-xs font-black text-slate-700 shadow-sm transition hover:border-violet-300 hover:bg-violet-50/40 peer-checked:border-violet-500 peer-checked:bg-violet-50 peer-checked:text-violet-800 peer-checked:ring-4 peer-checked:ring-violet-100 peer-focus-visible:ring-4 peer-focus-visible:ring-violet-100 lg:w-full">
                                            <img class="aspect-square w-full max-w-24 rounded-xl object-contain"
                                                src="{{ $template['url'] }}"
                                                alt="معاينة {{ $template['label'] }}" loading="lazy">
                                            <span>{{ $template['label'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <button class="sr-only" type="submit">تنزيل ومشاركة</button>
                    </form>
                </section>

                <section class="qr-preview-panel" id="qrPreviewPanel" aria-labelledby="qrPreviewTitle">
                    <div class="qr-preview-card">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-black text-[#111a35]" id="qrPreviewTitle">المعاينة</h2>
                            </div>
                            <span
                                class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-black text-slate-600"
                                id="qrPreviewWaitingBadge"><i class="fa-regular fa-clock"
                                    aria-hidden="true"></i><span id="qrPreviewWaitingLabel">بانتظار
                                    المحتوى</span></span>
                            <span
                                class="hidden items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-black text-emerald-700"
                                id="qrPreviewReadyBadge"><i class="fa-solid fa-circle text-[7px]"
                                    aria-hidden="true"></i>
                                جاهز للمسح</span>
                        </div>

                        <div class="qr-preview-stage" id="qrPreviewStage">
                            <div class="qr-preview-content">
                                <div class="grid place-items-center gap-4 py-6 text-center text-slate-500"
                                    id="qrPreviewEmptyState">
                                    <span
                                        class="grid size-20 place-items-center rounded-3xl border border-dashed border-violet-200 bg-white/80 text-3xl text-violet-300"><i
                                            class="fa-solid fa-qrcode" aria-hidden="true"></i></span>
                                    <div class="grid gap-1">
                                        <span class="text-lg font-black text-slate-700">ابدأ بكتابة المحتوى</span>
                                        <span class="text-sm font-bold">أضف رابطًا أو نصًا، وسيظهر رمزك هنا تلقائيًا.</span>
                                        <button class="mt-3 min-h-11 rounded-xl bg-violet-700 px-4 text-sm font-black text-white hover:bg-violet-800" id="qrStartContentBtn" type="button">إضافة المحتوى</button>
                                    </div>
                                </div>
                                <div class="hidden w-full max-w-sm place-items-center gap-4 rounded-3xl border border-emerald-200 bg-white/90 p-6 text-center shadow-xl shadow-emerald-900/5"
                                    id="qrDynamicLockedState">
                                    <span
                                        class="grid size-20 place-items-center rounded-3xl bg-emerald-100 text-3xl text-emerald-700"><i
                                            class="fa-solid fa-lock" aria-hidden="true"></i></span>
                                    @guest
                                        <div class="grid gap-2">
                                            <h3 class="text-xl font-black text-slate-900">فعّل QR الديناميكي بحساب مجاني
                                            </h3>
                                            <p class="text-sm font-bold leading-6 text-slate-600">سجّل الدخول لحفظ الرابط،
                                                تغييره لاحقًا، ومتابعة المسحات.</p>
                                        </div>
                                        <div class="grid w-full gap-2 sm:grid-cols-2">
                                            <a class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-3 text-sm font-black text-white hover:bg-emerald-800"
                                                href="{{ route('tools.qr.auth', 'register') }}"
                                                data-qr-register-link>إنشاء حساب مجاني</a>
                                            <a class="inline-flex min-h-11 items-center justify-center rounded-xl border border-emerald-200 px-3 text-sm font-black text-emerald-800 hover:bg-emerald-50"
                                                href="{{ route('tools.qr.auth', 'login') }}" data-qr-login-link>تسجيل
                                                الدخول</a>
                                        </div>
                                    @else
                                        @if ($qrConfig['canSave'])
                                            <div class="grid gap-2">
                                                <h3 class="text-xl font-black text-slate-900">احفظ الرمز لتفعيل رابطه</h3>
                                                <p class="text-sm font-bold leading-6 text-slate-600">بعد الحفظ ستظهر
                                                    المعاينة الفعلية ويمكنك تنزيلها مباشرة.</p>
                                            </div>
                                            <button
                                                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 text-sm font-black text-white hover:bg-emerald-800"
                                                type="button" data-open-dynamic-save><i class="fa-regular fa-floppy-disk"
                                                    aria-hidden="true"></i> حفظ وتفعيل الرمز</button>
                                        @else
                                            <div class="grid gap-2">
                                                <h3 class="text-xl font-black text-slate-900">الحفظ غير متاح لهذا الحساب</h3>
                                                <p class="text-sm font-bold leading-6 text-slate-600">حفظ الرابط الديناميكي متاح لحساب معلم أو مدير نشط.</p>
                                            </div>
                                            <a class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-amber-700 px-4 text-sm font-black text-white hover:bg-amber-800"
                                                href="{{ route('profile.edit') }}">حسابي</a>
                                        @endif
                                    @endguest
                                </div>
                                <img class="hidden h-auto w-full drop-shadow-[0_22px_35px_rgba(49,46,129,0.15)]"
                                    id="qrPreviewImage" alt="معاينة رمز QR المخصص">
                                <div class="hidden place-items-center gap-3 py-6 text-center text-slate-500"
                                    id="qrPreviewLoader">
                                    <i class="fa-solid fa-circle-notch animate-spin text-3xl text-violet-600"
                                        aria-hidden="true"></i>
                                    <span class="font-black">نجهّز المعاينة…</span>
                                </div>
                            </div>
                        </div>

                        <div class="qr-preview-note">
                            <i class="fa-solid fa-mobile-screen" aria-hidden="true"></i>
                            <p>جرّب مسح الرمز بكاميرا هاتفك قبل مشاركته أو طباعته.</p>
                        </div>
                        <p id="qrPreviewStatus" class="text-center text-xs font-bold text-slate-500" role="status" aria-live="polite"></p>
                        <p class="text-center text-xs font-bold text-slate-500" id="qrDraftIndicator">مسودة محفوظة على هذا الجهاز</p>
                    </div>
                </section>

            </div>
        </section>

        <dialog
            class="fixed inset-x-0 bottom-0 top-auto m-0 max-h-[calc(100vh_-_1rem)] w-full overflow-auto rounded-t-3xl border-0 bg-white p-0 text-right shadow-[0_30px_100px_rgba(17,24,39,0.3)] backdrop:bg-slate-950/45 backdrop:backdrop-blur-[4px] sm:inset-0 sm:m-auto sm:w-[min(520px,calc(100vw_-_32px))] sm:rounded-3xl"
            id="qrExportDialog" aria-labelledby="qrExportDialogTitle">
            <div class="p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-700"><i
                                class="fa-solid fa-circle-check" aria-hidden="true"></i> جاهز للاستخدام</span>
                        <h2 class="mt-3 text-2xl font-black text-[#111a35]" id="qrExportDialogTitle">تنزيل ومشاركة الرمز
                        </h2>
                        <p class="mt-1 text-sm font-bold leading-6 text-slate-500">اختر الصيغة المناسبة، أو انسخ الصورة
                            مباشرة.</p>
                    </div>
                    <button
                        class="grid size-9 shrink-0 place-items-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50"
                        type="button" data-close-qr-export aria-label="إغلاق"><i class="fa-solid fa-xmark"
                            aria-hidden="true"></i></button>
                </div>

                <div class="mt-5 hidden grid-cols-2 gap-2 sm:grid-cols-3" id="qrDownloadActions">
                    <button
                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 text-sm font-black text-white hover:bg-slate-800"
                        id="downloadQrPng" type="button"><i class="fa-solid fa-image" aria-hidden="true"></i>
                        تنزيل PNG</button>
                    <button
                        class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-black text-slate-700 hover:bg-slate-50"
                        id="downloadQrSvg" type="button"><i class="fa-solid fa-bezier-curve" aria-hidden="true"></i>
                        تنزيل SVG</button>
                    <button
                        class="col-span-2 inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-violet-200 bg-white px-4 text-sm font-black text-violet-800 hover:bg-violet-50 sm:col-span-1"
                        id="copyQrImage" type="button"><i class="fa-regular fa-copy" aria-hidden="true"></i>
                        نسخ الصورة</button>
                </div>

                <button
                    class="mt-3 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-violet-50 px-4 text-sm font-black text-violet-800 hover:bg-violet-100"
                    type="button" data-save-from-qr-export>
                    <i class="fa-regular fa-floppy-disk" aria-hidden="true"></i>
                    حفظ التصميم للعودة إليه لاحقًا
                </button>
            </div>
        </dialog>

        <dialog
            class="fixed inset-0 m-auto rounded-3xl border-0 p-0 text-right shadow-[0_30px_100px_rgba(17,24,39,0.3)] backdrop:bg-slate-950/45 backdrop:backdrop-blur-[4px]"
            id="saveQrDialog" aria-labelledby="saveQrDialogTitle">
            <form class="w-[min(460px,calc(100vw_-_32px))] p-5 sm:p-6" id="saveQrForm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-black text-[#111a35]" id="saveQrDialogTitle">حفظ رمز QR</h2>
                        <p class="mt-1 text-sm font-bold leading-6 text-slate-500">أعطه اسمًا واضحًا لتجده بسهولة داخل
                            حسابك.</p>
                    </div>
                    <button
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50"
                        type="button" data-close-save-dialog aria-label="إغلاق"><i class="fa-solid fa-xmark"
                            aria-hidden="true"></i></button>
                </div>
                <label class="mt-5 grid gap-2 text-sm font-black text-slate-700" for="qrSaveTitle">اسم التصميم
                    <input
                        class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100"
                        id="qrSaveTitle" maxlength="120" placeholder="مثال: رابط نشاط الصف الخامس" autocomplete="off">
                </label>
                <p class="mt-2 min-h-5 text-xs font-bold text-slate-500" id="qrSaveStatus" role="status"
                    aria-live="polite"></p>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button class="min-h-11 rounded-xl border border-slate-200 font-black text-slate-600 hover:bg-slate-50"
                        type="button" data-close-save-dialog>إلغاء</button>
                    <button
                        class="min-h-11 rounded-xl bg-violet-700 font-black text-white hover:bg-violet-800 disabled:cursor-wait disabled:opacity-60"
                        id="confirmSaveQrBtn" type="submit">حفظ في حسابي</button>
                </div>
            </form>
        </dialog>

        <dialog
            class="fixed inset-0 m-auto rounded-3xl border-0 p-0 text-right shadow-[0_30px_100px_rgba(17,24,39,0.3)] backdrop:bg-slate-950/45 backdrop:backdrop-blur-[4px]"
            id="guestQrDialog" aria-labelledby="guestQrDialogTitle">
            <div class="w-[min(480px,calc(100vw_-_32px))] p-5 sm:p-6">
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-violet-100 text-xl text-violet-700"><i
                        class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i></span>
                <h2 class="mt-4 text-2xl font-black text-[#111a35]" id="guestQrDialogTitle">احفظ تصميمك قبل أن يضيع</h2>
                <ul class="mt-4 grid gap-2 text-sm font-bold text-slate-600">
                    <li class="flex gap-2"><i class="fa-solid fa-check mt-1 text-emerald-500" aria-hidden="true"></i>
                        افتحه وعدّله من أي جهاز.</li>
                    <li class="flex gap-2"><i class="fa-solid fa-check mt-1 text-emerald-500" aria-hidden="true"></i>
                        حمّله مجددًا دون إعادة التصميم.</li>
                    <li class="flex gap-2"><i class="fa-solid fa-check mt-1 text-emerald-500" aria-hidden="true"></i>
                        مسودتك الحالية ستبقى بانتظارك.</li>
                </ul>
                <div class="mt-6 grid gap-2">
                    <a class="min-h-12 rounded-xl bg-violet-700 px-4 py-3 text-center font-black text-white hover:bg-violet-800"
                        id="qrRegisterLink" href="{{ route('tools.qr.auth', 'register') }}" data-qr-register-link>إنشاء
                        حساب مجاني</a>
                    <a class="min-h-12 rounded-xl border border-violet-200 px-4 py-3 text-center font-black text-violet-800 hover:bg-violet-50"
                        id="qrLoginLink" href="{{ route('tools.qr.auth', 'login') }}" data-qr-login-link>لدي حساب — تسجيل
                        الدخول</a>
                    <button class="min-h-10 text-sm font-bold text-slate-500 hover:text-slate-800" type="button"
                        data-close-guest-dialog>المتابعة دون حفظ</button>
                </div>
            </div>
        </dialog>
    </div>
@endsection
