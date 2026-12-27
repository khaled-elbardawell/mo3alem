@extends('general.layouts.app', ['fullWidth' => true, 'immersive' => true])
@section('htmlClass', 'typing-page')
@section('title', $challenge->title)
@section('content')
<main class="typing-studio" data-typing-play data-room="{{ $challenge->public_code }}" data-join-url="{{ route('typing.play.join', $challenge->public_code) }}" data-start-url="{{ route('typing.play.start', $challenge->public_code) }}">
    <script type="application/json" data-play-initial>@json($state)</script>
    <header class="typing-topbar">
        <x-site.tool-brand title="مدرب الطباعة" />
        <div class="typing-top-actions">
            <span class="typing-badge" data-play-name>تحدّي الطباعة</span>
            <button class="typing-button" type="button" data-play-help aria-haspopup="dialog"><i class="fa-solid fa-hand" aria-hidden="true"></i> مساعدة</button>
            <button class="typing-button" type="button" data-play-sound aria-label="كتم الصوت" aria-pressed="false"><i class="fa-solid fa-volume-high" aria-hidden="true"></i></button>
            <button class="typing-button" type="button" data-studio-fullscreen aria-label="ملء الشاشة"><i class="fa-solid fa-expand" aria-hidden="true"></i></button>
        </div>
    </header>
    <div class="typing-workspace">
        <div class="typing-content">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="typing-eyebrow">{{ $challenge->language === 'ar' ? 'المسار العربي' : 'المسار الإنجليزي' }} · {{ count($challenge->passages) }} فقرة</p>
                    <h1 class="typing-title">{{ $challenge->title }}</h1>
                </div>
                <button class="typing-button" type="button" data-play-show-index><i class="fa-solid fa-route" aria-hidden="true"></i> فهرس المسار</button>
            </div>
            <p class="typing-muted" data-play-dates></p>
            <p class="typing-message error" role="alert" data-play-error hidden></p>
            <div class="typing-course-layout mt-5">
                <div class="min-w-0">
                    <section class="typing-card" data-play-join @if($state['participant']) hidden @endif>
                        <form class="grid gap-4" data-play-join-form>
                            <h2 class="text-lg font-black">جاهز؟ اختر اسمك وابدأ التعلم</h2>
                            <label class="typing-field">اسم الطالب<select name="participant_id" required><option value="">اختر اسمك</option>@foreach($roster as $participant)<option value="{{ $participant->id }}">{{ $participant->name_snapshot }} — #{{ $participant->id }}</option>@endforeach</select></label>
                            @if($challenge->access_mode === 'password')
                                <label class="typing-field">كلمة المرور<input name="password" type="password" required maxlength="20" autocomplete="off" dir="ltr" placeholder="كلمتك من الأستاذ"></label>
                            @endif
                            <p class="typing-muted">يبدأ وقت الفقرة عند الدخول. خذ وقتك في قراءة التعليمات أولًا.</p>
                            <button class="typing-button primary justify-self-start" type="submit">ابدأ التعلم</button>
                        </form>
                        <div class="mt-6 border-t border-slate-100 pt-5">
                            <span class="typing-badge">قبل أن تبدأ</span>
                            <h2 class="my-4 text-2xl font-black">دقيقة للاستعداد، وخطوة نحو الإتقان</h2>
                            <x-site.typing-hand-guide :language="$challenge->language" />
                        </div>
                    </section>
                    <section class="typing-card typing-completion" data-play-summary aria-labelledby="courseSummaryTitle" hidden>
                        <div class="typing-completion-hero">
                            <div class="typing-completion-emblem" aria-hidden="true"><i class="fa-solid fa-trophy"></i></div>
                            <span class="typing-badge" data-summary-badge>خطوة جديدة في مسارك</span>
                            <h2 id="courseSummaryTitle" class="typing-title" data-summary-title tabindex="-1"></h2>
                            <p class="typing-muted" data-summary-text></p>
                            <p class="mt-2 text-sm font-bold text-violet-700" data-summary-encouragement></p>
                        </div>
                        <div class="typing-score-grid" data-summary-stats>
                            <div><small>الدقة</small><strong dir="ltr" data-summary-accuracy>—</strong></div>
                            <div><small>كلمة / دقيقة</small><strong data-summary-speed>—</strong></div>
                            <div><small>وقت الكتابة</small><strong dir="ltr" data-summary-time>—</strong></div>
                            <div><small data-summary-fourth-label>الفقرات المكتملة</small><strong dir="ltr" data-summary-fourth>—</strong></div>
                        </div>
                        <p class="typing-muted text-center" data-summary-note></p>
                        <div class="mt-5 flex flex-wrap justify-center gap-3">
                            <button class="typing-button primary" data-play-next type="button">متابعة المسار</button>
                            <button class="typing-button" type="button" data-play-show-index>عرض فهرس المسار</button>
                            <a class="typing-button" href="{{ route('tools.typing-trainer') }}">التدريب الفردي</a>
                        </div>
                    </section>
                    <section data-play-practice hidden>
                        <div class="typing-score-grid mt-0"><div><small>الفقرات المكتملة</small><strong dir="ltr" data-play-course-progress></strong></div><div><small>وقت الفقرة</small><strong data-play-time>00:00</strong></div><div><small>الدقة</small><strong data-play-accuracy>100%</strong></div><div><small>تقدّم الفقرة</small><strong data-play-progress>0%</strong></div></div>
                        <div class="typing-card">
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h2 class="font-bold" data-passage-title></h2><button class="typing-button" type="button" data-play-help aria-haspopup="dialog">مساعدة الدرس</button></div>
                            <div class="typing-race-text" data-play-text dir="{{ $challenge->language === 'ar' ? 'rtl' : 'ltr' }}" tabindex="0" aria-label="نص الفقرة"></div>
                            <label class="sr-only" for="typingCourseCapture">اكتب الحرف المظلل</label>
                            <textarea id="typingCourseCapture" class="typing-race-capture" data-play-capture autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" rows="1" dir="{{ $challenge->language === 'ar' ? 'rtl' : 'ltr' }}" placeholder="اكتب الحرف المظلل هنا"></textarea>
                            <div class="mt-3 flex flex-wrap justify-between gap-2"><p class="typing-muted">تُحفظ النتيجة بعد إكمال الفقرة. صحّح الحرف الخطأ لتكمل.</p><span class="typing-muted">الأخطاء: <b data-play-errors>0</b></span></div>
                            <button class="typing-button primary mt-4" type="button" data-play-save hidden>حفظ النتيجة مجددًا</button>
                        </div>
                    </section>
                </div>
                <aside class="min-w-0" aria-label="تقدّم المسار">
                    <details class="typing-card typing-course-index" data-play-index open>
                        <summary class="cursor-pointer font-black" data-play-index-heading>فهرس المسار <span class="typing-badge" data-index-count>0 / {{ count($challenge->passages) }}</span></summary>
                        <label class="mt-4 block text-xs text-slate-500" for="courseProgress">تقدّمك في المسار</label>
                        <progress id="courseProgress" class="typing-course-progress" data-index-progress max="{{ count($challenge->passages) }}" value="0"></progress>
                        <p class="typing-muted mt-2" data-index-description>تعرّف على الفقرات، ثم ابدأ بالترتيب.</p>
                        <ol class="typing-course-list mt-4">
                            @foreach($challenge->passages as $index => $passage)
                                <li class="typing-course-step" data-course-step="{{ $index }}">
                                    <span class="typing-step-number" data-step-number aria-hidden="true">{{ $index + 1 }}</span>
                                    <div class="min-w-0"><h3 class="text-sm font-bold leading-6">{{ $passage['title'] }}</h3><span class="text-xs" data-step-status>لم تبدأ بعد</span></div>
                                </li>
                            @endforeach
                        </ol>
                    </details>
                </aside>
            </div>
            <noscript><p class="typing-message error">فعّل JavaScript للمشاركة.</p></noscript>
        </div>
    </div>
    <dialog class="typing-help-dialog" data-play-help-dialog aria-labelledby="typingHelpTitle">
        <div class="mb-5 flex items-start justify-between gap-3"><div><p class="typing-eyebrow" data-help-context>دليل البداية</p><h2 class="mt-2 text-xl font-black" id="typingHelpTitle">وضعية اليدين وطريقة الكتابة</h2></div><button class="typing-button" type="button" data-play-help-close aria-label="إغلاق المساعدة" autofocus>إغلاق</button></div>
        <x-site.typing-hand-guide :language="$challenge->language" />
        <p class="typing-message" data-help-timer hidden>وقت الفقرة يستمر أثناء عرض المساعدة. أغلقها لتعود إلى كتابتك.</p>
    </dialog>
</main>
@endsection
