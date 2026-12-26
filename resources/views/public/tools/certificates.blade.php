@extends('layouts.app', ['immersive' => true, 'fullWidth' => true])

@section('htmlClass', 'certificate-page')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cairo:wght@400;500;700;800;900&family=Noto+Kufi+Arabic:wght@400;500;700;800;900&display=swap" rel="stylesheet">
@endpush

@section('content')
    <div id="certificateStudio" class="certificate-studio">
        <div id="certificateAppConfig" hidden
            data-config="{{ json_encode($certificateConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">
        </div>

        <header class="certificate-topbar" id="certificateRibbon" aria-label="شريط أداة الشهادات">
            <div class="certificate-topbar-inner">
                <div class="certificate-identity">
                    <a class="certificate-home" href="{{ route('home') }}" aria-label="العودة إلى الرئيسية" title="العودة إلى الرئيسية"><img src="{{ asset('assets/icon.png') }}" alt="" width="44" height="44"></a>
                    <h1 class="certificate-tool-title"><span class="text-slate-500">الأدوات <span class="mx-1 text-slate-300" aria-hidden="true">/</span></span> إنشاء الشهادات</h1>
                </div>
                <div class="certificate-topbar-actions" id="certificateRibbonScroller">
                    <a class="certificate-topbar-action" id="createNewCertificateLink" href="{{ route('tools.certificates') }}"><i class="fa-regular fa-file" aria-hidden="true"></i> جديد</a>
                    <a class="certificate-topbar-action" href="{{ auth()->check() ? route('dashboard', ['section' => 'certificates']) : route('tools.certificates.auth', 'login') }}"><i class="fa-regular fa-folder-open" aria-hidden="true"></i> شهاداتي</a>
                    <button class="certificate-topbar-action" id="certificatePreviewBtn" type="button"><i class="fa-regular fa-eye" aria-hidden="true"></i> معاينة</button>
                    <button class="certificate-topbar-action certificate-topbar-save" id="saveCertificateBtn" type="button"><i class="fa-regular fa-floppy-disk" aria-hidden="true"></i> <span id="saveCertificateButtonLabel">حفظ</span></button>
                    <button class="certificate-topbar-action certificate-topbar-export" id="printCertificateBtn" type="button"><i class="fa-solid fa-download" aria-hidden="true"></i> تصدير</button>
                </div>
            </div>
        </header>

        <section id="certificateBuilder" class="certificate-workspace" aria-label="محرر الشهادات">
            <div class="certificate-editor-shell" id="certificateEditorShell">
                <aside class="certificate-sidebar" id="certificateRecipientsPanel" data-certificate-sidebar-panel="recipients" aria-labelledby="certificateRecipientsTitle">
                    <x-public.certificate-recipients />
                </aside>
                <aside class="certificate-sidebar hidden" id="certificateTextControls" data-certificate-sidebar-panel="properties" aria-labelledby="certificatePropertiesTitle">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="grid size-9 place-items-center rounded-xl bg-violet-100 text-violet-700"><i class="fa-solid fa-font" aria-hidden="true"></i></span>
                            <div>
                                <p class="text-[11px] font-black text-violet-700">العنصر المحدد</p>
                                <h2 class="text-base font-black text-[#111a35]" id="certificatePropertiesTitle">خصائص النص</h2>
                            </div>
                        </div>
                        <span class="rounded-lg bg-violet-50 px-2 py-1 text-xs font-black text-violet-700">نص</span>
                    </div>

                    <div class="mt-3 min-h-32 place-items-center rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 text-center text-sm font-bold leading-6 text-slate-500" id="certificatePropertiesEmpty">
                        حدد نصاً من الشهادة لتظهر أدواته هنا
                    </div>

                    <form class="mt-3 hidden grid-cols-2 gap-3" id="certificatePropertiesForm">
                        <button class="certificate-secondary col-span-2" type="button" id="certificateBindStudentBtn">اجعل هذا النص اسم الطالب المتغيّر</button>
                        <label class="col-span-2 grid gap-1.5 text-xs font-black text-slate-600" for="certificateTextContent">النص
                            <textarea class="min-h-20 resize-y rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-violet-400 focus:ring-3 focus:ring-violet-100" id="certificateTextContent" maxlength="1000"></textarea>
                        </label>
                        <label class="grid gap-1.5 text-xs font-black text-slate-600" for="certificateFontFamily">الخط
                            <select class="h-11 rounded-xl border border-slate-200 bg-white px-2 text-sm outline-none focus:border-violet-400" id="certificateFontFamily">
                                <option value="Tajawal">Tajawal</option>
                                <option value="Cairo">Cairo</option>
                                <option value="Amiri">Amiri</option>
                                <option value="Noto Kufi Arabic">Noto Kufi</option>
                                <option value="RB">RB</option>
                            </select>
                        </label>
                        <label class="grid gap-1.5 text-xs font-black text-slate-600" for="certificateFontWeight">السماكة
                            <select class="h-11 rounded-xl border border-slate-200 bg-white px-2 text-sm outline-none" id="certificateFontWeight">
                                <option value="400">عادي</option>
                                <option value="500">متوسط</option>
                                <option value="700">عريض</option>
                                <option value="800">عريض جداً</option>
                                <option value="900">أسود</option>
                            </select>
                        </label>
                        <label class="grid gap-1.5 text-xs font-black text-slate-600" for="certificateFontSize">الحجم
                            <input class="h-11 rounded-xl border border-slate-200 bg-white px-3 outline-none focus:border-violet-400" id="certificateFontSize" type="number" min="8" max="240">
                        </label>
                        <label class="grid gap-1.5 text-xs font-black text-slate-600" for="certificateTextColor">اللون
                            <span class="flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-2">
                                <input class="size-7 border-0 bg-transparent p-0" id="certificateTextColor" type="color">
                                <span class="font-mono text-[10px]" id="certificateTextColorValue" dir="ltr">#172b52</span>
                            </span>
                        </label>
                        <fieldset class="col-span-2">
                            <legend class="text-xs font-black text-slate-600">محاذاة النص</legend>
                            <div class="mt-1.5 grid grid-cols-3 gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1" role="radiogroup">
                                @foreach ([['right', 'fa-align-right'], ['center', 'fa-align-center'], ['left', 'fa-align-left']] as [$alignment, $icon])
                                    <label>
                                        <input class="peer sr-only" type="radio" name="certificate_text_align" value="{{ $alignment }}">
                                        <span class="grid min-h-10 place-items-center rounded-lg text-slate-500 peer-checked:bg-white peer-checked:text-violet-800 peer-checked:shadow-sm"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <label class="grid gap-1 text-xs font-black text-slate-600" for="certificateRotation">الدوران <span id="certificateRotationValue">0°</span>
                            <input class="h-8 w-full accent-violet-700" id="certificateRotation" type="range" min="-180" max="180" value="0">
                        </label>
                        <label class="grid gap-1 text-xs font-black text-slate-600" for="certificateOpacity">الشفافية <span id="certificateOpacityValue">100%</span>
                            <input class="h-8 w-full accent-violet-700" id="certificateOpacity" type="range" min="10" max="100" value="100">
                        </label>
                        <label class="col-span-2 flex min-h-11 items-center justify-between rounded-xl border border-slate-200 px-3 text-xs font-black text-slate-600">
                            قفل العنصر
                            <input class="size-5 accent-violet-700" id="certificateElementLocked" type="checkbox">
                        </label>
                        <div class="col-span-2 grid grid-cols-2 gap-2 border-t border-slate-100 pt-3">
                            <button class="grid min-h-10 place-items-center rounded-xl border border-violet-200 text-violet-700 hover:bg-violet-50" id="duplicateCertificateElementBtn" type="button" aria-label="نسخ العنصر" title="نسخ"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                            <button class="grid min-h-10 place-items-center rounded-xl border border-red-200 text-red-700 hover:bg-red-50" id="deleteCertificateElementBtn" type="button" aria-label="حذف العنصر" title="حذف"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button>
                        </div>
                    </form>
                </aside>

                <section class="certificate-stage" aria-labelledby="certificateCanvasTitle">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2" id="certificateCanvasToolbar">
                        <div class="flex items-center gap-1.5">
                            <div class="flex items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1">
                                <button class="grid size-9 place-items-center rounded-lg bg-white text-slate-600 shadow-sm hover:text-violet-700" id="certificateZoomOutBtn" type="button" aria-label="تصغير"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                                <span class="min-w-12 text-center text-xs font-black text-slate-600" id="certificateZoomValue">70%</span>
                                <input class="sr-only" id="certificateZoomRange" type="range" min="25" max="125" value="70" aria-label="مستوى التكبير">
                                <button class="grid size-9 place-items-center rounded-lg bg-white text-slate-600 shadow-sm hover:text-violet-700" id="certificateZoomInBtn" type="button" aria-label="تكبير"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                            </div>
                            <div class="flex items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1" data-certificate-history-controls>
                                <button class="grid size-9 place-items-center rounded-lg bg-white text-slate-600 shadow-sm hover:text-violet-700 disabled:opacity-35" id="certificateUndoBtn" type="button" aria-label="تراجع" title="تراجع"><i class="fa-solid fa-rotate-right" aria-hidden="true"></i></button>
                                <button class="grid size-9 place-items-center rounded-lg bg-white text-slate-600 shadow-sm hover:text-violet-700 disabled:opacity-35" id="certificateRedoBtn" type="button" aria-label="إعادة" title="إعادة"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <h2 class="sr-only" id="certificateCanvasTitle">مساحة العمل</h2>
                        <div class="flex items-center gap-1.5">
                            <button class="grid size-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-violet-50 hover:text-violet-700" id="certificateFitBtn" type="button" aria-label="احتواء الشهادة" title="احتواء"><i class="fa-solid fa-up-right-and-down-left-from-center" aria-hidden="true"></i></button>
                            <button class="grid size-10 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-violet-50 hover:text-violet-700" id="certificateFullscreenBtn" type="button" aria-label="ملء الشاشة" title="ملء الشاشة"><i class="fa-solid fa-expand" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <div class="certificate-viewport" id="certificateViewport">
                        <div class="mx-auto" id="certificateCanvasSizer">
                            <div class="certificate-canvas" id="certificateCanvas" tabindex="0" aria-label="محرر الشهادة">
                                <img class="certificate-background" id="certificateBackground" alt="قالب الشهادة">
                                <div class="certificate-guide certificate-guide-x" id="certificateGuideX" aria-hidden="true"></div>
                                <div class="certificate-guide certificate-guide-y" id="certificateGuideY" aria-hidden="true"></div>
                            </div>
                        </div>
                    </div>

                    <div class="certificate-document-status">
                        <div class="flex min-w-0 items-center gap-1.5">
                            <p class="min-w-0 truncate text-xs font-bold text-slate-600" id="certificateWorkingTitle">شهادة جديدة</p>
                            <button class="hidden size-7 shrink-0 place-items-center rounded-lg text-violet-700 transition hover:bg-violet-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-400" id="renameCertificateTitleBtn" type="button" aria-label="تعديل عنوان الشهادة" title="تعديل العنوان">
                                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p class="certificate-save-indicator" id="certificateSaveIndicator" role="status" aria-live="polite">مسودة محفوظة على هذا الجهاز</p>
                    </div>

                </section>

                    <aside class="certificate-sidebar hidden" id="certificateTemplatesPanel" data-certificate-sidebar-panel="templates" aria-labelledby="certificateTemplatesTitle">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <h2 class="font-black text-[#111a35]" id="certificateTemplatesTitle">القوالب الجاهزة</h2>
                            <span class="rounded-lg bg-violet-50 px-2 py-1 text-[10px] font-black text-violet-700">{{ count($certificateConfig['templates']) }} قالب</span>
                        </div>
                        <div class="mt-3 flex snap-x snap-mandatory gap-2 overflow-x-auto pb-2 [scrollbar-width:thin] lg:grid lg:max-h-[470px] lg:grid-cols-1 lg:overflow-y-auto lg:pl-1" id="certificateTemplates">
                            @foreach ($certificateConfig['templates'] as $template)
                                <button class="group/template w-28 shrink-0 snap-start rounded-xl border border-slate-200 bg-white p-1.5 text-xs font-black text-slate-600 transition hover:border-violet-300 hover:bg-violet-50 data-selected:border-violet-500 data-selected:bg-violet-50 data-selected:text-violet-800 data-selected:ring-3 data-selected:ring-violet-100 lg:w-full" type="button" data-certificate-template="{{ $template['key'] }}">
                                    <img class="aspect-[1.414/1] w-full rounded-lg bg-slate-50 object-cover" src="{{ $template['url'] }}" alt="{{ $template['label'] }}" loading="lazy">
                                    <span class="mt-1.5 block truncate">{{ $template['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                        <label class="mt-2 flex min-h-12 items-center justify-center gap-2 rounded-xl border border-dashed border-violet-300 bg-violet-50 px-3 text-center text-xs font-black text-violet-800 hover:bg-violet-100" for="certificateBackgroundInput"><i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i> رفع قالب خاص</label>
                        <input class="sr-only" id="certificateBackgroundInput" type="file" accept="image/png,image/jpeg,image/webp">
                        <p class="mt-1.5 text-[10px] font-bold leading-4 text-slate-500" id="certificateBackgroundHint">PNG أو JPG أو WebP حتى 4 ميجابايت.</p>

                    </aside>

                    <aside class="certificate-sidebar hidden" id="certificateLayersPanel" data-certificate-sidebar-panel="layers" aria-labelledby="certificateLayersTitle">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2">
                                <span class="grid size-9 place-items-center rounded-xl bg-violet-100 text-violet-700"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
                                <h2 class="font-black text-[#111a35]" id="certificateLayersTitle">طبقات النص</h2>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-black text-slate-500" id="certificateLayersCount">0</span>
                        </div>
                        <p class="mt-3 text-xs font-bold leading-5 text-slate-500">اختر عنصراً لتعديله أو اسحبه داخل الشهادة لتغيير مكانه.</p>
                        <div class="mt-3 grid max-h-[520px] gap-2 overflow-y-auto" id="certificateLayersList"></div>
                    </aside>

                    <nav class="certificate-editor-rail" id="certificateEditorRail" aria-label="أدوات المحرر">
                        <button class="certificate-rail-tab" type="button" data-certificate-sidebar-tab="recipients" data-selected><i class="fa-solid fa-users" aria-hidden="true"></i> الطلاب</button>
                        <button class="certificate-rail-tab" type="button" data-certificate-sidebar-tab="templates"><i class="fa-solid fa-grip" aria-hidden="true"></i> القوالب</button>
                        <button class="certificate-rail-tab" id="addCertificateTextBtn" type="button" data-certificate-sidebar-tab="properties"><i class="fa-regular fa-square-plus" aria-hidden="true"></i> إضافة نص</button>
                        <button class="certificate-rail-tab" type="button" data-certificate-sidebar-tab="layers"><i class="fa-solid fa-layer-group" aria-hidden="true"></i> الطبقات</button>
                    </nav>
                </div>
        </section>

        <x-public.certificate-batch-dialogs :config="$certificateConfig" />

        <dialog class="fixed inset-0 m-auto rounded-3xl border-0 p-0 text-right shadow-[0_30px_100px_rgba(17,24,39,0.3)] backdrop:bg-slate-950/45 backdrop:backdrop-blur-[4px]" id="saveCertificateDialog" aria-labelledby="saveCertificateDialogTitle">
            <form class="w-[min(460px,calc(100vw_-_32px))] p-5 sm:p-6" id="saveCertificateForm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-black text-[#111a35]" id="saveCertificateDialogTitle">حفظ الشهادة</h2>
                        <p class="mt-1 text-sm font-bold leading-6 text-slate-500">اختر اسماً واضحاً لتجد التصميم بسهولة داخل حسابك.</p>
                    </div>
                    <button class="grid size-9 shrink-0 place-items-center rounded-full border border-slate-200 text-slate-500 hover:bg-slate-50" type="button" data-close-certificate-save aria-label="إغلاق"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>
                <label class="mt-5 grid gap-2 text-sm font-black text-slate-700" for="certificateSaveTitle">اسم التصميم
                    <input class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" id="certificateSaveTitle" maxlength="120" placeholder="مثال: شهادة تفوق الفصل الأول" autocomplete="off">
                </label>
                <p class="mt-2 min-h-5 text-xs font-bold text-slate-500" id="certificateSaveStatus" role="status" aria-live="polite"></p>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button class="min-h-11 rounded-xl border border-slate-200 font-black text-slate-600 hover:bg-slate-50" type="button" data-close-certificate-save>إلغاء</button>
                    <button class="min-h-11 rounded-xl bg-violet-700 font-black text-white hover:bg-violet-800 disabled:cursor-wait disabled:opacity-60" id="confirmSaveCertificateBtn" type="submit">حفظ في حسابي</button>
                </div>
            </form>
        </dialog>

        <dialog class="fixed inset-0 m-auto rounded-3xl border-0 p-0 text-right shadow-[0_30px_100px_rgba(17,24,39,0.3)] backdrop:bg-slate-950/45 backdrop:backdrop-blur-[4px]" id="guestCertificateDialog" aria-labelledby="guestCertificateDialogTitle">
            <div class="w-[min(480px,calc(100vw_-_32px))] p-5 sm:p-6">
                <span class="grid size-12 place-items-center rounded-2xl bg-violet-100 text-xl text-violet-700"><i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i></span>
                <h2 class="mt-4 text-2xl font-black text-[#111a35]" id="guestCertificateDialogTitle">احفظ شهادتك قبل أن تضيع</h2>
                <ul class="mt-4 grid gap-2 text-sm font-bold text-slate-600">
                    <li class="flex gap-2"><i class="fa-solid fa-check mt-1 text-emerald-500" aria-hidden="true"></i> افتحها وعدّلها من أي جهاز.</li>
                    <li class="flex gap-2"><i class="fa-solid fa-check mt-1 text-emerald-500" aria-hidden="true"></i> اطبعها أو نزّلها مجدداً في أي وقت.</li>
                    <li class="flex gap-2"><i class="fa-solid fa-check mt-1 text-emerald-500" aria-hidden="true"></i> ستعود إلى نفس المسودة بعد تسجيل الدخول.</li>
                </ul>
                <div class="mt-6 grid gap-2">
                    <a class="min-h-12 rounded-xl bg-violet-700 px-4 py-3 text-center font-black text-white hover:bg-violet-800" id="certificateRegisterLink" href="{{ route('tools.certificates.auth', 'register') }}">إنشاء حساب مجاني</a>
                    <a class="min-h-12 rounded-xl border border-violet-200 px-4 py-3 text-center font-black text-violet-800 hover:bg-violet-50" id="certificateLoginLink" href="{{ route('tools.certificates.auth', 'login') }}">لدي حساب — تسجيل الدخول</a>
                    <button class="min-h-10 text-sm font-bold text-slate-500 hover:text-slate-800" type="button" data-close-certificate-guest>المتابعة دون حفظ</button>
                </div>
            </div>
        </dialog>

        <dialog class="fixed inset-0 m-auto max-h-[calc(100vh_-_2rem)] max-w-[calc(100vw_-_2rem)] overflow-auto rounded-3xl border-0 bg-slate-950 p-0 text-right shadow-[0_30px_100px_rgba(17,24,39,0.45)] backdrop:bg-slate-950/60 backdrop:backdrop-blur-[4px]" id="certificatePreviewDialog" aria-labelledby="certificatePreviewDialogTitle">
            <div class="w-[min(1100px,calc(100vw_-_32px))] p-4 sm:p-6">
                <div class="flex items-center justify-between gap-4 text-white">
                    <div>
                        <h2 class="text-xl font-black" id="certificatePreviewDialogTitle">المعاينة النهائية</h2>
                        <p class="mt-1 text-sm font-bold text-slate-300">هذه هي النتيجة التي ستظهر عند التنزيل والطباعة.</p>
                    </div>
                    <button class="grid size-10 place-items-center rounded-full border border-white/20 text-white hover:bg-white/10" type="button" data-close-certificate-preview aria-label="إغلاق"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>
                <div class="mt-5 grid min-h-64 place-items-center rounded-2xl bg-slate-900 p-2 sm:p-5">
                    <img class="max-h-[72vh] max-w-full object-contain shadow-2xl" id="certificatePreviewImage" alt="معاينة الشهادة النهائية">
                </div>
                <div class="mt-4 grid gap-2 sm:grid-cols-3">
                    <button class="min-h-12 rounded-xl bg-violet-600 px-4 font-black text-white hover:bg-violet-500" id="downloadCertificatePngBtn" type="button"><i class="fa-solid fa-download ml-1" aria-hidden="true"></i> تنزيل PNG عالي الدقة</button>
                    <button class="min-h-12 rounded-xl bg-white px-4 font-black text-violet-800 hover:bg-violet-50" id="downloadCertificatePdfBtn" type="button">تنزيل PDF جاهز للطباعة</button>
                    <button class="min-h-12 rounded-xl border border-white/20 px-4 font-black text-white hover:bg-white/10" id="printCertificatePreviewBtn" type="button"><i class="fa-solid fa-print ml-1" aria-hidden="true"></i> طباعة / حفظ PDF</button>
                </div>
            </div>
        </dialog>
    </div>
@endsection
