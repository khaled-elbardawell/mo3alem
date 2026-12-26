@extends('layouts.app', ['fullWidth' => true, 'immersive' => true])

@section('htmlClass', 'smart-board-page')

@section('content')
    <div id="smartBoardConfig" hidden
        data-config="{{ json_encode($smartBoardConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">
    </div>

    <main class="smart-board-app" id="smartBoardApp" data-smart-board>
        <header class="smart-board-topbar" aria-label="شريط تحكم السبورة">
            <a class="smart-board-icon-button" href="{{ route('home') }}" aria-label="العودة إلى الرئيسية" title="الرئيسية">
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
            <div class="min-w-0 flex-1">
                <label class="sr-only" for="boardTitleInput">اسم السبورة</label>
                <input class="smart-board-title" id="boardTitleInput" maxlength="120" value="سبورتي الذكية"
                    autocomplete="off">
                <p class="smart-board-save-status" id="boardSaveStatus" role="status">مساحة حصتك التفاعلية</p>
            </div>
            <div class="smart-board-top-actions">
                <button class="smart-board-icon-button" id="undoBoardBtn" type="button" aria-label="تراجع" title="تراجع"
                    disabled><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></button>
                <button class="smart-board-icon-button" id="redoBoardBtn" type="button" aria-label="إعادة" title="إعادة"
                    disabled><i class="fa-solid fa-rotate-right" aria-hidden="true"></i></button>
                <button class="smart-board-secondary-button" id="importClassroomBtn" type="button" aria-label="استيراد صف" title="استيراد صف">
                    <i class="fa-solid fa-users" aria-hidden="true"></i><span>استيراد صف</span>
                </button>
                <button class="smart-board-primary-button" id="saveBoardBtn" type="button" aria-label="حفظ السبورة" title="حفظ السبورة">
                    <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                    <span>حفظ</span>
                </button>
                <button class="smart-board-secondary-button" id="presentationModeBtn" type="button" aria-label="وضع العرض" title="وضع العرض">
                    <i class="fa-solid fa-display" aria-hidden="true"></i>
                    <span>وضع العرض</span>
                </button>
                <button class="smart-board-icon-button" id="fullscreenBoardBtn" type="button" aria-label="ملء الشاشة"
                    title="ملء الشاشة"><i class="fa-solid fa-expand" aria-hidden="true"></i></button>
                <details class="smart-board-file-menu" id="boardFileMenu">
                    <summary class="smart-board-icon-button" aria-label="خيارات السبورة" title="خيارات السبورة"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary>
                    <div class="smart-board-file-options">
                        <p>مساحة العمل</p>
                        <button id="boardsLibraryBtn" type="button"><i class="fa-solid fa-folder-open" aria-hidden="true"></i> سبوراتي المحفوظة</button>
                        <button id="newBoardBtn" type="button"><i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i> سبورة جديدة</button>
                        <button id="boardHelpBtn" type="button"><i class="fa-regular fa-circle-question" aria-hidden="true"></i> دليل السبورة والاختصارات</button>
                        <button class="is-danger" id="clearBoardBtn" type="button" aria-label="تنظيف كل محتوى السبورة"><i class="fa-solid fa-broom" aria-hidden="true"></i> تنظيف السبورة</button>
                    </div>
                </details>
            </div>
        </header>

        <section class="smart-board-workspace" aria-label="مساحة العمل">
            <div class="smart-board-workspace-bar">
                <p id="boardModeHint"><span class="smart-board-status-dot"></span> حرّك الأدوات ورتّب حصتك</p>
                <div class="smart-board-zoom-controls" role="group" aria-label="تكبير مساحة السبورة">
                    <button id="boardZoomOutBtn" type="button" aria-label="تصغير السبورة" title="تصغير"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                    <button id="boardFitBtn" type="button" title="إظهار السبورة كاملة" aria-label="ملاءمة السبورة للشاشة"><i class="fa-solid fa-compress" aria-hidden="true"></i><span id="boardZoomValue">ملاءمة</span></button>
                    <button id="boardZoomInBtn" type="button" aria-label="تكبير السبورة" title="تكبير"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="smart-board-stage-shell" id="boardStageShell">
                <div class="smart-board-viewport" id="boardViewport">
                    <div class="smart-board-stage" id="smartBoardStage" tabindex="0" aria-label="مساحة السبورة الذكية">
                        <div class="smart-board-grid" aria-hidden="true"></div>
                        <div id="smartBoardWidgets"></div>
                        <canvas class="smart-board-drawing-layer" id="smartBoardDrawingCanvas"
                            aria-label="طبقة الرسم على كامل السبورة"></canvas>
                        <div class="smart-board-selection-toolbar" id="selectionToolbar" hidden>
                            <button type="button" data-selection-action="edit" aria-label="تعديل الأداة"><i
                                    class="fa-solid fa-sliders" aria-hidden="true"></i></button>
                            <button type="button" data-selection-action="duplicate" aria-label="نسخ الأداة"><i
                                    class="fa-regular fa-copy" aria-hidden="true"></i></button>
                            <button type="button" data-selection-action="lock" aria-label="قفل الأداة"><i
                                    class="fa-solid fa-lock-open" aria-hidden="true"></i></button>
                            <button type="button" data-selection-action="front" aria-label="نقل إلى الأمام"><i
                                    class="fa-solid fa-layer-group" aria-hidden="true"></i></button>
                            <button class="danger" type="button" data-selection-action="delete" aria-label="حذف الأداة"><i
                                    class="fa-solid fa-trash" aria-hidden="true"></i></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="smart-board-empty" id="boardEmptyState" hidden>
                <span class="smart-board-empty-icon"><i class="fa-solid fa-chalkboard" aria-hidden="true"></i></span>
                <p class="smart-board-eyebrow">كل حصة تبدأ بفكرة</p>
                <h1>مساحة لأفكارك، وتفاعل طلابك</h1>
                <p>اكتب، ارسم، أو ابدأ نشاطًا. الأدوات جاهزة بين يديك.</p>
                <div class="flex flex-wrap justify-center gap-2">
                    <button class="smart-board-primary-button" type="button" data-quick-widget="text"><i class="fa-solid fa-font" aria-hidden="true"></i> اكتب فكرة</button>
                    <button class="smart-board-secondary-button" type="button" data-quick-widget="timer"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i> مؤقت نشاط</button>
                    <button class="smart-board-secondary-button" type="button" data-import-classroom><i class="fa-solid fa-users" aria-hidden="true"></i> استيراد صف</button>
                </div>
            </div>
        </section>

        <button class="smart-board-exit-presentation smart-board-secondary-button" id="exitPresentationBtn" type="button" hidden><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> عودة للتحرير <kbd>Esc</kbd></button>

        <div class="smart-board-drawing-toolbar" id="smartBoardDrawingToolbar" aria-label="أدوات الرسم" hidden>
            <button type="button" data-drawing-tool="pen" aria-label="قلم" title="قلم">
                <i class="fa-solid fa-pen" aria-hidden="true"></i>
            </button>
            <button type="button" data-drawing-tool="highlight" aria-label="قلم تظليل" title="قلم تظليل">
                <i class="fa-solid fa-highlighter" aria-hidden="true"></i>
            </button>
            <button type="button" data-drawing-tool="eraser" aria-label="ممحاة" title="ممحاة">
                <i class="fa-solid fa-eraser" aria-hidden="true"></i>
            </button>
            <label class="smart-board-drawing-color" title="لون القلم">
                <span class="sr-only">لون القلم</span>
                <input id="smartBoardDrawingColor" type="color" value="#6d28d9">
            </label>
            <label class="smart-board-drawing-width">
                <i class="fa-solid fa-circle" aria-hidden="true"></i>
                <span class="sr-only">سماكة الخط</span>
                <input id="smartBoardDrawingWidth" type="range" min="1" max="24" value="4">
                <output id="smartBoardDrawingWidthValue">4</output>
            </label>
            <button class="danger" id="clearBoardDrawingBtn" type="button" aria-label="مسح كل الرسومات"
                title="مسح كل الرسومات">
                <i class="fa-solid fa-trash" aria-hidden="true"></i>
            </button>
        </div>

        <nav class="smart-board-dock" id="smartBoardDock" aria-label="أدوات السبورة">
            <button class="smart-board-tool-button" id="boardAppearanceBtn" type="button"
                aria-label="مظهر السبورة">
                <i class="fa-solid fa-palette" aria-hidden="true"></i>
                <span>المظهر</span>
            </button>
            <div class="smart-board-mode-switch" role="group" aria-label="وضع التفاعل">
                <button class="smart-board-tool-button is-active" type="button" data-board-mode="move"
                    aria-pressed="true" aria-label="وضع التحريك">
                    <i class="fa-solid fa-arrow-pointer" aria-hidden="true"></i>
                    <span>تحريك</span>
                </button>
                <button class="smart-board-tool-button" type="button" data-board-mode="draw"
                    aria-pressed="false" aria-label="وضع الرسم">
                    <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                    <span>رسم</span>
                </button>
            </div>
            <span class="smart-board-dock-divider" aria-hidden="true"></span>
            <div class="smart-board-dock-tools" id="smartBoardDockTools">
                @foreach([
                    ['text', 'fa-font', 'نص'],
                    ['clock', 'fa-clock', 'ساعة'],
                    ['timer', 'fa-hourglass-half', 'مؤقت'],
                    ['stopwatch', 'fa-stopwatch', 'إيقاف'],
                    ['traffic-light', 'fa-traffic-light', 'إشارة'],
                    ['scoreboard', 'fa-ranking-star', 'نتائج'],
                    ['dice', 'fa-dice', 'نرد'],
                    ['randomizer', 'fa-shuffle', 'اختيار'],
                    ['image', 'fa-image', 'صورة'],
                    ['calendar', 'fa-calendar-days', 'تقويم'],
                ] as [$type, $icon, $label])
                    <button class="smart-board-tool-button" type="button" data-add-widget data-widget-type="{{ $type }}"
                        data-dock-priority="{{ $loop->iteration }}" aria-label="إضافة {{ $label }}">
                        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                        <span>{{ $label }}</span>
                    </button>
                @endforeach
                <button class="smart-board-tool-button smart-board-more-toggle" id="smartBoardMoreBtn" type="button"
                    aria-controls="smartBoardMoreMenu" aria-expanded="false" aria-haspopup="true"
                    aria-label="عرض المزيد من الأدوات">
                    <i class="fa-solid fa-grip" aria-hidden="true"></i>
                    <span>المزيد</span>
                </button>
            </div>
            <button class="smart-board-dock-toggle" id="toggleBoardDockBtn" type="button"
                aria-controls="smartBoardDockTools" aria-expanded="true" aria-label="تصغير شريط الأدوات"
                title="تصغير شريط الأدوات">
                <i class="fa-solid fa-angles-down" aria-hidden="true"></i>
            </button>

            <section class="smart-board-more-menu" id="smartBoardMoreMenu" aria-label="أدوات السبورة غير الظاهرة" hidden>
                <div class="smart-board-more-heading">
                    <div>
                        <strong>أدوات إضافية</strong>
                        <span>تظهر هنا الأدوات غير الموجودة في الشريط حاليًا</span>
                    </div>
                    <button type="button" data-close-more aria-label="إغلاق قائمة الأدوات"><i
                            class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>
                <div class="smart-board-more-grid">
                    @foreach([
                        ['text', 'fa-font', 'نص'],
                        ['clock', 'fa-clock', 'ساعة'],
                        ['calendar', 'fa-calendar-days', 'تقويم'],
                        ['timer', 'fa-hourglass-half', 'مؤقت'],
                        ['stopwatch', 'fa-stopwatch', 'إيقاف'],
                        ['traffic-light', 'fa-traffic-light', 'إشارة'],
                        ['scoreboard', 'fa-ranking-star', 'نتائج'],
                        ['dice', 'fa-dice', 'نرد'],
                        ['randomizer', 'fa-shuffle', 'اختيار'],
                        ['groups', 'fa-users-rectangle', 'مجموعات'],
                        ['image', 'fa-image', 'صورة'],
                        ['embed', 'fa-circle-play', 'فيديو'],
                        ['qr', 'fa-qrcode', 'QR'],
                        ['poll', 'fa-square-poll-vertical', 'استطلاع'],
                    ] as [$type, $icon, $label])
                        <button class="smart-board-more-tool" type="button" data-add-widget data-widget-type="{{ $type }}"
                            aria-label="إضافة {{ $label }}">
                            <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                            <span>{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
            </section>
        </nav>

        <input id="boardImageInput" type="file" accept="image/jpeg,image/png,image/webp" hidden>

        <dialog class="smart-board-dialog smart-board-classroom-dialog" id="boardClassroomDialog" aria-labelledby="boardClassroomTitle">
            <div class="smart-board-dialog-heading">
                <div><p class="smart-board-eyebrow">طلابك، في قلب النشاط</p><h2 id="boardClassroomTitle">استيراد صف</h2></div>
                <button class="smart-board-icon-button" type="button" data-classroom-close aria-label="إغلاق"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            @if($smartBoardConfig['routes']['classrooms'])
                <p class="mt-2 text-sm text-slate-500">اختر صفك، عاين أسماء الطلاب، ثم ابدأ النشاط.</p>
                <label class="smart-board-field mt-4">ابحث عن صف<input type="search" data-classroom-search placeholder="اسم الصف…" maxlength="120" autocomplete="off"></label>
                <p class="smart-board-classroom-status" data-classroom-status role="status" aria-live="polite"></p>
                <div class="smart-board-classroom-list" data-classroom-list aria-label="صفوفي"></div>
                <button class="smart-board-inline-action" type="button" data-classroom-more hidden>عرض المزيد من الصفوف</button>
                <button class="smart-board-inline-action" type="button" data-classroom-retry hidden>إعادة المحاولة</button>
                <section class="smart-board-classroom-preview" data-classroom-preview hidden aria-label="معاينة طلاب الصف">
                    <strong data-classroom-preview-title></strong>
                    <div class="smart-board-student-chips" data-classroom-students></div>
                </section>
                <fieldset class="smart-board-classroom-destination" data-classroom-destination>
                    <legend>كيف تحب تشارك طلابك؟</legend>
                    <label><input type="radio" name="classroom_activity" value="randomizer" checked><i class="fa-solid fa-shuffle" aria-hidden="true"></i><span>اختيار طالب<small>مشاركة عشوائية في الحصة</small></span></label>
                    <label><input type="radio" name="classroom_activity" value="groups"><i class="fa-solid fa-users-rectangle" aria-hidden="true"></i><span>مجموعات<small>وزّع الطلاب لنشاط جماعي</small></span></label>
                </fieldset>
                <p class="my-3 text-xs leading-6 text-slate-500">تُنسخ الأسماء لهذا النشاط فقط. يبقى الصف الأصلي كما هو.</p>
                <div class="smart-board-dialog-actions">
                    <button class="smart-board-primary-button" type="button" data-classroom-confirm disabled>استخدام الصف</button>
                    <a class="smart-board-secondary-button" href="{{ route('teacher.classrooms.index') }}" target="_blank" rel="noopener">إدارة صفوفي <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
                </div>
            @else
                <div class="smart-board-auth-prompt">
                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                    <h3>{{ $smartBoardConfig['authenticated'] ? 'الصفوف متاحة لحسابات المعلمين' : 'صفوفك جاهزة بعد تسجيل الدخول' }}</h3>
                    <p>يمكنك أيضًا كتابة الأسماء يدويًا داخل أداة الاختيار أو المجموعات.</p>
                    @guest
                        <a href="{{ $smartBoardConfig['routes']['login'] }}">تسجيل الدخول</a>
                    @endguest
                </div>
            @endif
        </dialog>

        <dialog class="smart-board-dialog" id="widgetSettingsDialog">
            <form method="dialog">
                <div class="smart-board-dialog-heading">
                    <div>
                        <p class="smart-board-eyebrow">تخصيص سريع</p>
                        <h2 id="widgetSettingsTitle">إعدادات الأداة</h2>
                    </div>
                    <button class="smart-board-icon-button" value="cancel" aria-label="إغلاق"><i
                            class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>
                <div class="smart-board-settings-content" id="widgetSettingsContent"></div>
                <div class="smart-board-dialog-actions">
                    <button class="smart-board-primary-button" id="applyWidgetSettingsBtn" value="default">تطبيق</button>
                    <button class="smart-board-secondary-button" value="cancel">إلغاء</button>
                </div>
            </form>
        </dialog>

        <dialog class="smart-board-dialog" id="appearanceDialog">
            <form method="dialog">
                <div class="smart-board-dialog-heading">
                    <div>
                        <p class="smart-board-eyebrow">شكل يناسب حصتك</p>
                        <h2>مظهر السبورة</h2>
                    </div>
                    <button class="smart-board-icon-button" value="cancel" aria-label="إغلاق"><i
                            class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>
                <fieldset class="smart-board-appearance-section">
                    <legend>الخلفية</legend>
                    <div class="smart-board-background-grid">
                        @foreach([
                            ['plain', 'أبيض', 'fa-square'],
                            ['color', 'لون مخصص', 'fa-palette'],
                            ['aurora', 'بنفسجي هادئ', 'fa-wand-magic-sparkles'],
                            ['sky', 'سماء صافية', 'fa-cloud-sun'],
                            ['paper', 'ورق مربعات', 'fa-border-all'],
                            ['night', 'ليلي', 'fa-moon'],
                        ] as [$value, $label, $icon])
                            @if($value === 'color')
                                <div class="smart-board-background-choice smart-board-custom-color-choice"
                                    data-background-choice="color">
                                    <input type="radio" name="board_background" value="color">
                                    <label for="boardBackgroundColor">
                                        <span class="smart-board-background-swatch" data-background-preview="color">
                                            <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                                            <input id="boardBackgroundColor" type="color" value="#ffffff"
                                                aria-label="اختيار لون مخصص">
                                        </span>
                                        <strong>{{ $label }}</strong>
                                    </label>
                                </div>
                            @else
                                <label class="smart-board-background-choice" data-background-choice="{{ $value }}">
                                    <input type="radio" name="board_background" value="{{ $value }}">
                                    <span class="smart-board-background-swatch" data-background-preview="{{ $value }}">
                                        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                                    </span>
                                    <strong>{{ $label }}</strong>
                                </label>
                            @endif
                        @endforeach
                    </div>
                    <p class="smart-board-appearance-subheading">خلفيات صور جاهزة</p>
                    <div class="smart-board-image-background-grid">
                        @foreach([
                            ['image-school-supplies', 'أدوات مدرسية', 'board-bg-img1.png'],
                            ['image-learning-journey', 'رحلة تعليمية', 'board-bg-img2.png'],
                            ['image-creativity', 'تعلّم وإبداع', 'board-bg-img3.png'],
                            ['image-science', 'علوم', 'board-bg-img4.png'],
                        ] as [$value, $label, $image])
                            <label class="smart-board-image-background-choice">
                                <input type="radio" name="board_background" value="{{ $value }}">
                                <span data-background-image="{{ asset("images/smart-board/backgrounds/{$image}") }}"
                                    style="background-image: url('{{ asset("images/smart-board/backgrounds/{$image}") }}')"></span>
                                <strong>{{ $label }}</strong>
                            </label>
                        @endforeach
                        <div class="smart-board-image-background-choice smart-board-image-upload-choice"
                            id="boardBackgroundImageChoice">
                            <input type="radio" name="board_background" value="custom-image">
                            <label class="smart-board-image-upload-trigger" for="boardBackgroundImageInput">
                                <span class="smart-board-background-upload-preview">
                                    <img id="boardBackgroundImagePreview" alt="معاينة صورة الخلفية" hidden>
                                    <span id="boardBackgroundImageEmpty">
                                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                        <span>من جهازك</span>
                                    </span>
                                </span>
                                <strong id="boardBackgroundImageName">رفع صورة</strong>
                            </label>
                            <input class="sr-only" id="boardBackgroundImageInput" type="file"
                                accept="image/jpeg,image/png,image/webp">
                            <button id="removeBoardBackgroundImageBtn" type="button" hidden
                                aria-label="إزالة صورة الخلفية">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                            <small class="sr-only">JPG أو PNG أو WebP، بحد أقصى 5MB.</small>
                        </div>
                    </div>
                </fieldset>

                <details class="smart-board-appearance-advanced" id="boardAppearanceAdvanced">
                    <summary>
                        <span>خيارات متقدمة</span>
                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <div class="smart-board-general-settings">
                        <label class="smart-board-field">نسبة العرض
                            <select id="boardAspectRatio">
                                <option value="auto">تلقائية</option>
                                <option value="16/9">16:9</option>
                                <option value="4/3">4:3</option>
                            </select>
                        </label>
                        <label class="smart-board-field" id="boardImageDisplaySettings">ملاءمة الصورة
                            <select id="boardBackgroundSize">
                                <option value="contain">إظهار الصورة كاملة — بدون قص</option>
                                <option value="cover">تعبئة الشاشة — قد تقص الأطراف</option>
                            </select>
                        </label>
                        <label class="smart-board-range-setting">
                            <span>تهدئة الخلفية</span>
                            <input id="boardBackgroundOverlay" type="range" min="0" max="70" step="5" value="18">
                            <output id="boardBackgroundOverlayValue">18%</output>
                        </label>
                    </div>
                </details>
                <div class="smart-board-dialog-actions smart-board-appearance-actions">
                    <button class="smart-board-primary-button" id="applyAppearanceBtn" value="default">تطبيق</button>
                    <button class="smart-board-secondary-button" value="cancel">إلغاء</button>
                </div>
            </form>
        </dialog>

        <dialog class="smart-board-dialog smart-board-library-dialog" id="boardsLibraryDialog">
            <form method="dialog">
                <div class="smart-board-dialog-heading">
                    <div>
                        <p class="smart-board-eyebrow">كل حصصك في مكان واحد</p>
                        <h2>سبوراتي</h2>
                    </div>
                    <button class="smart-board-icon-button" value="cancel" aria-label="إغلاق"><i
                            class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>
                <div class="smart-board-library" id="boardsLibraryContent"></div>
            </form>
        </dialog>

        <dialog class="smart-board-dialog" id="sessionDialog">
            <form method="dialog">
                <div class="smart-board-dialog-heading">
                    <div>
                        <p class="smart-board-eyebrow">شارك طلابك فورًا</p>
                        <h2>جلسة الاستطلاع</h2>
                    </div>
                    <button class="smart-board-icon-button" value="cancel" aria-label="إغلاق"><i
                            class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>
                <div id="sessionDialogContent"></div>
            </form>
        </dialog>

        <dialog class="smart-board-dialog smart-board-onboarding" id="onboardingDialog" aria-label="دليل السبورة والاختصارات">
            <form method="dialog">
                <div class="smart-board-onboarding-icon"><i class="fa-solid fa-wand-magic-sparkles"
                        aria-hidden="true"></i></div>
                <h2>سبورتك جاهزة خلال لحظات</h2>
                <ol>
                    <li><strong>أضف أداة</strong><span>اخترها من الشريط السفلي.</span></li>
                    <li><strong>رتّبها بحرية</strong><span>اسحبها وكبّرها كما يناسب الحصة.</span></li>
                    <li><strong>اعرضها للطلاب</strong><span>اضغط وضع العرض لشاشة نظيفة.</span></li>
                    <li><strong>استورد صفك</strong><span>استخدم طلاب الصف في الاختيار العشوائي أو المجموعات.</span></li>
                    <li><strong>قرّب ما يهمك</strong><span>كبّر السبورة، ومرّر مساحة العمل للوصول إلى الأدوات. اضغط النسبة لإظهارها كاملة.</span></li>
                </ol>
                <p class="mb-4 text-sm leading-7 text-slate-500"><kbd>P</kbd> رسم · <kbd>V</kbd> تحريك · <kbd>Ctrl Z</kbd> تراجع · <kbd>Ctrl D</kbd> نسخ الأداة · <kbd>Esc</kbd> عودة للتحرير</p>
                <button class="smart-board-primary-button w-full justify-center" value="default">ابدأ الآن</button>
            </form>
        </dialog>

        <div class="smart-board-toast" id="smartBoardToast" role="status" aria-live="polite"></div>
    </main>
@endsection
