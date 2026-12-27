@extends('general.layouts.app', ['fullWidth' => true, 'immersive' => true])

@section('htmlClass', 'screen-recorder-page')

@section('content')
    <div id="screenRecorderConfig" hidden
        data-config="{{ json_encode($screenRecorderConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">
    </div>

    <main class="screen-recorder-app is-inspector-collapsed" id="screenRecorderApp" data-screen-recorder data-workspace-state="empty" data-mobile-panel="preview">
        <header class="screen-recorder-topbar" aria-label="شريط تحكم أداة التسجيل">
            <x-site.tool-brand title="استوديو التسجيل" />
            <div class="screen-recorder-top-actions">
                <button class="screen-recorder-icon-button" id="screenRecorderUndoBtn" type="button" title="تراجع (Ctrl+Z)"
                    aria-label="تراجع" disabled><i class="fa-solid fa-rotate-left"></i></button>
                <button class="screen-recorder-icon-button" id="screenRecorderRedoBtn" type="button" title="إعادة (Ctrl+Shift+Z)"
                    aria-label="إعادة" disabled><i class="fa-solid fa-rotate-right"></i></button>
                <button class="screen-recorder-secondary-button" id="screenRecorderProjectsBtn" type="button" aria-label="مشاريعي المحلية" title="مشاريعي المحلية">
                    <i class="fa-solid fa-folder-open"></i><span>مشاريعي</span>
                </button>
                <button class="screen-recorder-secondary-button" id="screenRecorderSaveBtn" type="button" title="حفظ المشروع (Ctrl+S)" aria-label="حفظ المشروع"><i class="fa-regular fa-floppy-disk"></i><span>حفظ</span></button>
                <button class="screen-recorder-primary-button" id="screenRecorderNewBtn" type="button" aria-label="تسجيل جديد" title="إضافة تسجيل للمشروع">
                    <i class="fa-solid fa-circle-dot"></i><span>تسجيل جديد</span>
                </button>
                <button class="screen-recorder-export-button" id="screenRecorderExportBtn" type="button" aria-label="تصدير الفيديو" disabled>
                    <i class="fa-solid fa-file-export"></i><span>تصدير</span>
                </button>
                <details class="screen-recorder-file-menu" id="screenRecorderFileMenu">
                    <summary class="screen-recorder-icon-button" aria-label="خيارات الاستوديو" title="خيارات الاستوديو"><i class="fa-solid fa-ellipsis"></i></summary>
                    <nav aria-label="خيارات الاستوديو">
                        <button type="button" id="screenRecorderBlankBtn"><i class="fa-regular fa-file"></i> مشروع فارغ جديد</button>
                        <button type="button" id="screenRecorderFullscreenBtn"><i class="fa-solid fa-expand"></i> <span>ملء الشاشة</span></button>
                        <button type="button" id="screenRecorderHelpBtn"><i class="fa-regular fa-circle-question"></i> دليل الاستوديو والاختصارات</button>
                    </nav>
                </details>
            </div>
        </header>

        <div class="screen-recorder-document-bar">
            <div class="screen-recorder-project-heading">
                <label class="sr-only" for="screenRecorderProjectTitle">اسم المشروع</label>
                <i class="fa-regular fa-file-video" aria-hidden="true"></i>
                <input id="screenRecorderProjectTitle" maxlength="120" value="مشروع تسجيل جديد" autocomplete="off">
                <i class="fa-solid fa-pen" aria-hidden="true"></i>
            </div>
            <p id="screenRecorderSaveStatus" role="status"><i class="fa-solid fa-shield-halved"></i> محفوظ محليًا فقط</p>
            <span class="screen-recorder-workflow">سجّل <b> / </b> حرّر <b> / </b> صدّر</span>
        </div>

        <section class="screen-recorder-editor-shell">
            <aside class="screen-recorder-tool-rail" aria-label="أدوات المونتاج">
                @foreach([
                    ['media', 'fa-photo-film', 'الوسائط'],
                    ['text', 'fa-font', 'النصوص'],
                    ['shapes', 'fa-shapes', 'الأشكال'],
                    ['blur', 'fa-eye-slash', 'التمويه'],
                    ['captions', 'fa-closed-captioning', 'الترجمة'],
                    ['background', 'fa-fill-drip', 'الخلفية'],
                    ['audio', 'fa-sliders', 'الصوت'],
                ] as [$tool, $icon, $label])
                    <button class="screen-recorder-tool-button{{ $loop->first ? ' is-active' : '' }}" type="button"
                        data-editor-tool="{{ $tool }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span>
                    </button>
                @endforeach
                <button class="screen-recorder-tool-button screen-recorder-mobile-tab" type="button" data-mobile-panel="preview" aria-pressed="true"><i class="fa-solid fa-play"></i><span>المعاينة</span></button>
                <button class="screen-recorder-tool-button screen-recorder-mobile-tab" type="button" data-mobile-panel="inspector" aria-pressed="false"><i class="fa-solid fa-sliders"></i><span>الخصائص</span></button>
            </aside>

            <aside class="screen-recorder-library-panel" aria-label="مكتبة عناصر المشروع">
                <div class="screen-recorder-panel-heading">
                    <div><small>إضافة للمشروع</small><h2 id="screenRecorderLibraryTitle">الوسائط</h2></div>
                    <button class="screen-recorder-panel-close" type="button" data-collapse-panel aria-label="إخفاء اللوحة">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
                <div class="screen-recorder-tool-pane is-active" data-tool-pane="media">
                    <button class="screen-recorder-library-action is-primary" id="screenRecorderAddRecordingBtn" type="button">
                        <span class="screen-recorder-action-icon"><i class="fa-solid fa-display"></i></span><span class="screen-recorder-action-copy"><strong>تسجيل جديد</strong><small>شاشة، كاميرا وصوت</small></span>
                    </button>
                    <label class="screen-recorder-library-action" for="screenRecorderMediaInput">
                        <span class="screen-recorder-action-icon"><i class="fa-solid fa-file-import"></i></span><span class="screen-recorder-action-copy"><strong>استيراد وسائط</strong><small>فيديو، صوت أو صورة</small></span>
                    </label>
                    <input id="screenRecorderMediaInput" type="file" accept="video/*,audio/*,image/jpeg,image/png,image/webp" multiple hidden>
                    <div class="screen-recorder-source-list" id="screenRecorderSourceList">
                        <div class="screen-recorder-empty-list"><i class="fa-regular fa-folder-open"></i><p>ستظهر تسجيلاتك وملفاتك هنا.</p></div>
                    </div>
                </div>
                <div class="screen-recorder-tool-pane" data-tool-pane="text" hidden>
                    <button class="screen-recorder-text-preset" type="button" data-add-overlay="title"><strong>عنوان رئيسي</strong><span>عنوان واضح في وسط الفيديو</span></button>
                    <button class="screen-recorder-text-preset" type="button" data-add-overlay="text"><b>نص عادي</b><span>ملاحظة أو شرح قصير</span></button>
                    <button class="screen-recorder-text-preset is-callout" type="button" data-add-overlay="callout"><b>معلومة مهمة</b><span>صندوق توضيحي بارز</span></button>
                </div>
                <div class="screen-recorder-tool-pane" data-tool-pane="shapes" hidden>
                    <div class="screen-recorder-shape-grid">
                        @foreach([['rectangle', 'fa-square'], ['circle', 'fa-circle'], ['arrow', 'fa-arrow-left-long']] as [$shape, $icon])
                            <button type="button" data-add-overlay="{{ $shape }}" aria-label="إضافة {{ $shape }}"><i class="fa-solid {{ $icon }}"></i></button>
                        @endforeach
                    </div>
                </div>
                <div class="screen-recorder-tool-pane" data-tool-pane="blur" hidden>
                    <button class="screen-recorder-library-action" type="button" data-add-overlay="blur">
                        <span class="screen-recorder-action-icon"><i class="fa-solid fa-eye-slash"></i></span><span class="screen-recorder-action-copy"><strong>منطقة تمويه</strong><small>غطِّ بيانات أو معلومات حساسة</small></span>
                    </button>
                </div>
                <div class="screen-recorder-tool-pane" data-tool-pane="captions" hidden>
                    <button class="screen-recorder-library-action" type="button" data-add-caption>
                        <span class="screen-recorder-action-icon"><i class="fa-solid fa-plus"></i></span><span class="screen-recorder-action-copy"><strong>إضافة كابتشن</strong><small>عند موضع المؤشر الحالي</small></span>
                    </button>
                    <label class="screen-recorder-library-action" for="screenRecorderSrtInput">
                        <span class="screen-recorder-action-icon"><i class="fa-solid fa-file-arrow-up"></i></span><span class="screen-recorder-action-copy"><strong>استيراد SRT</strong><small>يُحفظ محليًا في المشروع</small></span>
                    </label>
                    <input id="screenRecorderSrtInput" type="file" accept=".srt,text/plain" hidden>
                    <button class="screen-recorder-library-action" id="screenRecorderExportSrtBtn" type="button">
                        <span class="screen-recorder-action-icon"><i class="fa-solid fa-file-arrow-down"></i></span><span class="screen-recorder-action-copy"><strong>تنزيل SRT</strong><small>تصدير النصوص الحالية</small></span>
                    </button>
                </div>
                <div class="screen-recorder-tool-pane" data-tool-pane="background" hidden>
                    <div class="screen-recorder-color-presets">
                        <button class="screen-recorder-no-background" type="button" data-background-color="transparent" aria-label="بدون خلفية" aria-pressed="true"><span><i class="fa-solid fa-ban"></i></span></button>
                        @foreach(['#0f172a', '#312e81', '#0f766e', '#7c2d12', '#f8fafc', '#111827'] as $color)
                            <button type="button" data-background-color="{{ $color }}" aria-label="اختيار لون الخلفية" aria-pressed="false"><span></span></button>
                        @endforeach
                    </div>
                    <label class="screen-recorder-field"><span>لون مخصص</span><input id="screenRecorderBackgroundColor" type="color" value="#111827"></label>
                </div>
                <div class="screen-recorder-tool-pane" data-tool-pane="audio" hidden>
                    <div id="screenRecorderAudioMixer" class="screen-recorder-audio-mixer"></div>
                </div>
            </aside>

            <section class="screen-recorder-preview-panel" aria-label="معاينة الفيديو">
                <div class="screen-recorder-preview-toolbar">
                    <label class="screen-recorder-aspect-label"><span class="sr-only">نسبة أبعاد المشروع</span><select id="screenRecorderAspectSelect" aria-label="نسبة أبعاد المشروع"><option>16:9</option><option>9:16</option><option>1:1</option><option>4:3</option></select></label>
                    <button type="button" id="screenRecorderFitBtn"><i class="fa-solid fa-expand"></i> ملاءمة</button>
                    <button type="button" id="screenRecorderPreviewFocusBtn" aria-pressed="false"><i class="fa-solid fa-expand"></i> معاينة كبيرة</button>
                    <label><span class="sr-only">تكبير المعاينة</span><i class="fa-solid fa-magnifying-glass-minus"></i><input id="screenRecorderPreviewZoom" type="range" min="35" max="100" value="100"><i class="fa-solid fa-magnifying-glass-plus"></i></label>
                    <span id="screenRecorderCanvasSize">1920 × 1080</span>
                </div>
                <div class="screen-recorder-preview-viewport" id="screenRecorderPreviewViewport">
                    <div class="screen-recorder-canvas-shell" id="screenRecorderCanvasShell" data-aspect-ratio="16:9">
                        <canvas id="screenRecorderPreviewCanvas" width="1920" height="1080" aria-label="معاينة مشروع الفيديو"></canvas>
                        <div class="screen-recorder-empty-preview" id="screenRecorderEmptyPreview">
                            <span><i class="fa-solid fa-clapperboard"></i></span>
                            <small class="screen-recorder-eyebrow">مساحتك لصناعة درس مميّز</small>
                            <h1>من أول فكرة… إلى فيديو جاهز</h1>
                            <p>سجّل شاشتك، أضف لمستك، وشارك شرحك.<br>كل العمل على جهازك، دون رفع ملفاتك.</p>
                            <div class="screen-recorder-welcome-actions">
                                <button class="screen-recorder-primary-button" type="button" data-open-recorder><i class="fa-solid fa-circle-dot"></i> ابدأ التسجيل</button>
                                <button class="screen-recorder-secondary-button" type="button" data-import-media><i class="fa-solid fa-file-import"></i> استيراد فيديو</button>
                            </div>
                        </div>
                        <div class="screen-recorder-live-preview" id="screenRecorderLivePreview" hidden>
                            <video id="screenRecorderLiveScreen" autoplay muted playsinline></video>
                            <video id="screenRecorderLiveCamera" autoplay muted playsinline hidden></video>
                            <span id="screenRecorderLiveStatus" role="status">جارٍ التسجيل</span>
                        </div>
                    </div>
                </div>
                <div class="screen-recorder-playback-controls">
                    <button type="button" id="screenRecorderJumpStartBtn" aria-label="البداية"><i class="fa-solid fa-backward-step"></i></button>
                    <button class="is-main" type="button" id="screenRecorderPlayBtn" aria-label="تشغيل" disabled><i class="fa-solid fa-play"></i></button>
                    <button type="button" id="screenRecorderJumpEndBtn" aria-label="النهاية"><i class="fa-solid fa-forward-step"></i></button>
                    <output id="screenRecorderPlaybackTime">00:00:00 / 00:00:00</output>
                </div>
            </section>

            <aside class="screen-recorder-inspector" aria-label="خصائص العنصر">
                <div class="screen-recorder-panel-heading"><div><small>الخصائص</small><h2>تخصيص</h2></div><button type="button" class="screen-recorder-panel-close" id="screenRecorderCloseInspectorBtn" aria-label="إغلاق الخصائص"><span aria-hidden="true">×</span></button></div>
                <div id="screenRecorderInspectorContent" class="screen-recorder-inspector-content">
                    <div class="screen-recorder-inspector-empty"><i class="fa-solid fa-arrow-pointer"></i><p>اختر مقطعًا أو عنصرًا لتعديل خصائصه.</p></div>
                </div>
            </aside>
        </section>

        <section class="screen-recorder-timeline" aria-label="الخط الزمني">
            <header>
                <div class="screen-recorder-timeline-actions">
                    <button class="is-active" type="button" data-timeline-mode="select" title="تحديد"><i class="fa-solid fa-arrow-pointer"></i></button>
                    <button class="screen-recorder-split-button" type="button" id="screenRecorderSplitBtn" title="تقسيم المقطع عند المؤشر" disabled><i class="fa-solid fa-scissors"></i><span>تقسيم هنا</span><kbd>S</kbd></button>
                    <button type="button" id="screenRecorderDeleteBtn" aria-label="حذف مع إغلاق الفراغ" title="حذف مع إغلاق الفراغ" disabled><i class="fa-solid fa-trash"></i></button>
                    <button type="button" id="screenRecorderAddMarkerBtn" title="إضافة علامة" disabled><i class="fa-solid fa-bookmark"></i></button>
                    <button class="is-active" type="button" id="screenRecorderSnappingBtn" title="المحاذاة الذكية" aria-pressed="true"><i class="fa-solid fa-magnet"></i></button>
                    <p class="screen-recorder-split-hint" id="screenRecorderSplitHint"><i class="fa-regular fa-hand-pointer"></i><span>انقر داخل المقطع في مكان التقسيم</span></p>
                </div>
                <div class="screen-recorder-timeline-zoom"><button type="button" id="screenRecorderFitTimelineBtn" title="إظهار المشروع كاملًا">ملاءمة</button><i class="fa-solid fa-magnifying-glass-minus"></i><input id="screenRecorderTimelineZoom" aria-label="تكبير الخط الزمني" type="range" min="1" max="240" value="100"><i class="fa-solid fa-magnifying-glass-plus"></i></div>
            </header>
            <div class="screen-recorder-timeline-body">
                <div class="screen-recorder-track-labels" id="screenRecorderTrackLabels"></div>
                <div class="screen-recorder-track-scroll" id="screenRecorderTimelineScroll" dir="ltr">
                    <div class="screen-recorder-ruler" id="screenRecorderTimelineRuler"></div>
                    <div class="screen-recorder-tracks" id="screenRecorderTracks"></div>
                    <button class="screen-recorder-playhead" id="screenRecorderPlayhead" type="button" aria-label="موضع التشغيل"><span></span></button>
                </div>
            </div>
        </section>

        <dialog class="screen-recorder-dialog screen-recorder-setup-dialog" id="screenRecorderSetupDialog">
            <form method="dialog">
                <header class="screen-recorder-dialog-heading">
                    <div><p>تسجيل محلي وآمن</p><h2>ماذا تريد أن تسجّل؟</h2></div>
                    <button class="screen-recorder-dialog-close" value="cancel" aria-label="إغلاق"><span aria-hidden="true">&times;</span></button>
                </header>
                <div class="screen-recorder-mode-grid" role="radiogroup" aria-label="نوع التسجيل">
                    @foreach([
                        ['screen', 'screen', 'الشاشة فقط', 'شرح سريع مع صوتك'],
                        ['screen-camera', 'screen-camera', 'الشاشة والكاميرا', 'درس شخصي أكثر'],
                        ['camera', 'camera', 'الكاميرا فقط', 'رسالة أو مقدمة'],
                    ] as [$mode, $icon, $title, $description])
                        <label class="screen-recorder-mode-card{{ $loop->first ? ' is-selected' : '' }}">
                            <input type="radio" name="recording_mode" value="{{ $mode }}" {{ $loop->first ? 'checked' : '' }}>
                            <span class="screen-recorder-mode-icon{{ $icon === 'screen-camera' ? ' is-combined' : '' }}" aria-hidden="true">
                                @if ($icon === 'screen')
                                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="13" rx="2"></rect><path d="M8 21h8M12 17v4"></path></svg>
                                @elseif ($icon === 'screen-camera')
                                    <svg class="screen-recorder-mode-icon-primary" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="13" rx="2"></rect><path d="M8 21h8M12 17v4"></path></svg>
                                    <svg class="screen-recorder-mode-icon-badge" viewBox="0 0 24 24"><rect x="3" y="6" width="12" height="12" rx="2"></rect><path d="m15 10 5-3v10l-5-3z"></path></svg>
                                @else
                                    <svg viewBox="0 0 24 24"><rect x="3" y="6" width="12" height="12" rx="2"></rect><path d="m15 10 5-3v10l-5-3z"></path></svg>
                                @endif
                            </span>
                            <strong>{{ $title }}</strong><span class="screen-recorder-mode-description">{{ $description }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="screen-recorder-setup-grid">
                    <label class="screen-recorder-field"><span><i class="fa-solid fa-microphone"></i> الميكروفون</span><select id="screenRecorderMicrophoneSelect"><option value="">الافتراضي</option></select><i class="screen-recorder-level"><b id="screenRecorderMicLevel"></b></i></label>
                    <label class="screen-recorder-field"><span><i class="fa-solid fa-camera"></i> الكاميرا</span><select id="screenRecorderCameraSelect"><option value="">الافتراضية</option></select></label>
                    <label class="screen-recorder-field"><span><i class="fa-solid fa-gauge-high"></i> الجودة</span><select id="screenRecorderQualitySelect"><option value="1080p">1080p · 30fps</option><option value="720p">720p · 30fps</option></select></label>
                    <label class="screen-recorder-field"><span><i class="fa-solid fa-stopwatch"></i> العد التنازلي</span><select id="screenRecorderCountdownSelect"><option value="3">3 ثوانٍ</option><option value="5">5 ثوانٍ</option><option value="0">بدون عد</option></select></label>
                </div>
                <div class="screen-recorder-setup-toggles">
                    <label><input id="screenRecorderMicrophoneEnabled" type="checkbox" checked><span><i class="fa-solid fa-microphone"></i> تسجيل الميكروفون</span></label>
                    <label><input id="screenRecorderSystemAudioEnabled" type="checkbox" checked><span><i class="fa-solid fa-volume-high"></i> طلب صوت النظام</span></label>
                    <label><input id="screenRecorderLocalFolderEnabled" type="checkbox"><span><i class="fa-solid fa-folder-tree"></i> نسخة في مجلد أختاره</span></label>
                </div>
                <div class="screen-recorder-storage-status" id="screenRecorderStorageStatus" role="status"><i class="fa-solid fa-hard-drive"></i><span>جارٍ فحص المساحة المحلية…</span></div>
                <p class="screen-recorder-setup-help" id="screenRecorderDeviceStatus" role="status">صوت النظام يعتمد على المتصفح والمصدر المختار. فعّل «مشاركة الصوت» في نافذة المشاركة عند توفرها.</p>
                <footer class="screen-recorder-dialog-actions">
                    <button class="screen-recorder-record-button" id="screenRecorderStartBtn" value="default"><i class="fa-solid fa-display"></i> اختيار الشاشة والمتابعة</button>
                    <p><i class="fa-solid fa-lock"></i> ستظهر نافذة Chrome الآمنة لاختيار الشاشة. لن يُرفع أي تسجيل إلى السيرفر</p>
                </footer>
            </form>
        </dialog>

        <div class="screen-recorder-countdown" id="screenRecorderCountdown" hidden aria-live="assertive"><strong>3</strong><span>استعد للتسجيل</span></div>

        <section class="screen-recorder-floating-controls" id="screenRecorderFloatingControls" hidden aria-label="التحكم بالتسجيل">
            <span class="is-recording"><i></i><output id="screenRecorderRecordingTime">00:00:00</output></span>
            <output class="screen-recorder-recording-storage" id="screenRecorderRecordingStorage" title="المساحة المحلية المتبقية">جارٍ الفحص…</output>
            <button type="button" id="screenRecorderPauseBtn" aria-label="إيقاف مؤقت"><i class="fa-solid fa-pause"></i></button>
            <button type="button" id="screenRecorderMuteBtn" aria-label="كتم الميكروفون"><i class="fa-solid fa-microphone"></i></button>
            <button type="button" id="screenRecorderRecordingMarkerBtn" aria-label="إضافة علامة"><i class="fa-solid fa-bookmark"></i></button>
            <button class="is-stop" type="button" id="screenRecorderStopBtn" aria-label="إيقاف التسجيل"><i class="fa-solid fa-stop"></i></button>
        </section>

        <dialog class="screen-recorder-dialog" id="screenRecorderProjectsDialog">
            <form method="dialog">
                <header class="screen-recorder-dialog-heading"><div><p>محفوظة على هذا الجهاز</p><h2>مشاريعي المحلية</h2></div><button class="screen-recorder-dialog-close" value="cancel" aria-label="إغلاق"><span aria-hidden="true">&times;</span></button></header>
                <p class="screen-recorder-setup-help">الحفظ هنا خاص بهذا المتصفح والجهاز. تنزيل الفيديو يحفظ نسخة مستقلة؛ مسح بيانات الموقع يحذف المشاريع المحلية.</p>
                <div class="screen-recorder-projects-list" id="screenRecorderProjectsList"></div>
            </form>
        </dialog>

        <dialog class="screen-recorder-dialog screen-recorder-export-dialog" id="screenRecorderExportDialog">
            <form method="dialog">
                <header class="screen-recorder-dialog-heading"><div><p>من جهازك إلى ملفك</p><h2>تصدير الفيديو</h2></div><button class="screen-recorder-dialog-close" value="cancel" aria-label="إغلاق"><span aria-hidden="true">&times;</span></button></header>
                <div class="screen-recorder-export-layout">
                    <div class="screen-recorder-export-settings">
                        <label class="screen-recorder-field"><span>الصيغة</span><select id="screenRecorderExportFormat"><option value="mp4">MP4 · H.264</option><option value="webm">WebM · VP9</option></select></label>
                        <label class="screen-recorder-field"><span>الجودة</span><select id="screenRecorderExportQuality"><option value="1080p">1080p · 8 Mbps</option><option value="720p">720p · 4 Mbps</option></select></label>
                        <label class="screen-recorder-field"><span>نسبة العرض</span><select id="screenRecorderExportAspect"><option>16:9</option><option>9:16</option><option>1:1</option><option>4:3</option></select></label>
                        <div class="screen-recorder-export-estimate"><i class="fa-solid fa-hard-drive"></i><span>الحجم المتوقع</span><strong id="screenRecorderExportEstimate">—</strong></div>
                    </div>
                    <div class="screen-recorder-export-summary"><i class="fa-solid fa-file-video"></i><h3 id="screenRecorderExportSummaryTitle">مشروع تسجيل جديد</h3><p id="screenRecorderExportSummaryMeta">1080p · 30fps · MP4</p><div class="screen-recorder-export-progress" id="screenRecorderExportProgress" hidden><span><b id="screenRecorderExportProgressBar"></b></span><output id="screenRecorderExportProgressText">0%</output></div></div>
                </div>
                <p class="screen-recorder-setup-help">التصدير يشمل المونتاج والصوت والترجمة. اترك هذه النافذة ظاهرة؛ إنشاء الفيديو يستغرق تقريبًا مدة المشروع، ثم ترميز MP4 عند اختياره.</p>
                <footer class="screen-recorder-dialog-actions"><button class="screen-recorder-export-button" id="screenRecorderConfirmExportBtn" value="default"><i class="fa-solid fa-file-export"></i> اختيار المكان والتصدير</button><button class="screen-recorder-secondary-button" id="screenRecorderCancelExportBtn" value="cancel">إلغاء</button></footer>
            </form>
        </dialog>

        <dialog class="screen-recorder-dialog" id="screenRecorderHelpDialog" aria-labelledby="screenRecorderHelpTitle">
            <form method="dialog">
                <header class="screen-recorder-dialog-heading"><div><p>خطوات بسيطة، نتيجة أجمل</p><h2 id="screenRecorderHelpTitle">دليل الاستوديو</h2></div><button class="screen-recorder-dialog-close" aria-label="إغلاق">×</button></header>
                <ol class="screen-recorder-guide">
                    <li><b>١. سجّل أو استورد</b><p>اختر الشاشة والكاميرا والميكروفون. يمكنك الإيقاف المؤقت وإضافة علامات أثناء الشرح.</p></li>
                    <li><b>٢. رتّب قصتك</b><p>حدد مقطعًا، حرّك المؤشر واضغط «تقسيم هنا». اسحب حواف المقطع لقصّه، وأضف النصوص والترجمة من الشريط الجانبي.</p></li>
                    <li><b>٣. احفظ وصدّر</b><p>التعديلات تُحفظ تلقائيًا على هذا الجهاز. افتح «مشاريعي» لاستكمالها، أو صدّر الفيديو بصيغة WebM أو MP4 بحسب دعم الجهاز.</p></li>
                </ol>
                <div class="screen-recorder-shortcuts"><span><kbd>Space</kbd> تشغيل / إيقاف</span><span><kbd>S</kbd> تقسيم</span><span><kbd>Delete</kbd> حذف</span><span><kbd>Ctrl + Z</kbd> تراجع</span><span><kbd>Ctrl + S</kbd> حفظ</span><span><kbd>← / →</kbd> إطار واحد</span></div>
            </form>
        </dialog>

        <div class="screen-recorder-toast" id="screenRecorderToast" role="status" aria-live="polite"></div>
    </main>
@endsection
