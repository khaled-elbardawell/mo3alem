@extends('layouts.app',['fullWidth'=>true,'immersive'=>true])
@section('htmlClass','typing-page')
@section('title',$challenge->title)
@section('content')
<main class="typing-studio" data-typing-play data-room="{{ $challenge->public_code }}" data-join-url="{{ route('typing.play.join',$challenge->public_code) }}" data-start-url="{{ route('typing.play.start',$challenge->public_code) }}">
<script type="application/json" data-play-initial>@json($state)</script>
<header class="typing-topbar"><x-public.tool-brand title="مدرب الطباعة" /><div class="typing-top-actions"><span class="typing-badge" data-play-name>تحدّي الطباعة</span><button class="typing-button" type="button" data-play-sound aria-label="كتم الصوت" aria-pressed="false"><i class="fa-solid fa-volume-high" aria-hidden="true"></i></button><button class="typing-button" type="button" data-studio-fullscreen aria-label="ملء الشاشة"><i class="fa-solid fa-expand" aria-hidden="true"></i></button></div></header>
<div class="typing-workspace"><div class="typing-content">
<p class="typing-eyebrow">{{ $challenge->language==='ar'?'المسار العربي':'المسار الإنجليزي' }} · {{ count($challenge->passages) }} فقرة</p><h1 class="typing-title">{{ $challenge->title }}</h1>
<p class="typing-muted" data-play-dates></p><p class="typing-message error" role="alert" data-play-error hidden></p>
<section class="typing-card mt-5" data-play-join @if($state['participant']) hidden @endif><h2 class="text-xl font-black">اختر اسمك وابدأ التعلم</h2>
<form class="mt-5 grid gap-4" data-play-join-form>
<label class="typing-field">اسم الطالب<select name="participant_id" required><option value="">اختر اسمك</option>@foreach($roster as $participant)<option value="{{ $participant->id }}">{{ $participant->name_snapshot }} — #{{ $participant->id }}</option>@endforeach</select></label>
@if($challenge->access_mode==='password')<label class="typing-field">كلمة المرور<input name="password" type="password" required maxlength="20" autocomplete="off" dir="ltr" placeholder="كلمتك من الأستاذ"></label>@endif
<button class="typing-button primary justify-self-start" type="submit">ابدأ التعلم</button>
</form></section>
<section class="typing-card mt-5" data-play-summary hidden><h2 class="text-xl font-black" data-summary-title></h2><p class="typing-muted mt-3" data-summary-text></p><button class="typing-button primary mt-4" data-play-next type="button">متابعة المسار</button><a class="typing-button mt-4" href="{{ route('tools.typing-trainer') }}">التدريب الفردي</a></section>
<section data-play-practice hidden>
<div class="typing-score-grid"><div><small>الفقرات المكتملة</small><strong dir="ltr" data-play-course-progress></strong></div><div><small>وقت الفقرة</small><strong data-play-time>00:00</strong></div><div><small>الدقة</small><strong data-play-accuracy>100%</strong></div><div><small>تقدّم الفقرة</small><strong data-play-progress>0%</strong></div></div>
<div class="typing-card"><div class="mb-4 flex justify-between gap-3"><h2 class="font-bold" data-passage-title></h2><span class="typing-muted">الأخطاء: <b data-play-errors>0</b></span></div><div class="typing-race-text" data-play-text dir="{{ $challenge->language==='ar'?'rtl':'ltr' }}" tabindex="0" aria-label="نص الفقرة"></div>
<label class="sr-only" for="typingCourseCapture">اكتب الحرف المظلل</label><textarea id="typingCourseCapture" class="typing-race-capture" data-play-capture autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" rows="1" dir="{{ $challenge->language==='ar'?'rtl':'ltr' }}" placeholder="اكتب الحرف المظلل هنا"></textarea>
<p class="typing-muted mt-3">تُحفظ النتيجة بعد إكمال الفقرة. صحّح الحرف الخطأ لتكمل.</p><button class="typing-button primary mt-4" type="button" data-play-save hidden>حفظ النتيجة مجددًا</button></div>
</section>
<noscript><p class="typing-message error">فعّل JavaScript للمشاركة.</p></noscript>
</div></div></main>
@endsection
