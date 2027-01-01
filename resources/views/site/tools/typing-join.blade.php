@extends('general.layouts.app', ['fullWidth' => true, 'immersive' => true])
@section('htmlClass', 'typing-page')
@section('title', 'دخول تحدي الطباعة')
@section('content')
<main class="typing-studio" data-typing-entry data-play-template="{{ route('typing.play.show', ['typingChallenge'=>'ROOMCODE']) }}">
    <header class="typing-topbar"><x-site.tool-brand title="مدرب الطباعة" /><div class="typing-top-actions"><a class="typing-button" href="{{ route('tools.typing-trainer') }}">تدريب فردي</a></div></header>
    <div class="typing-workspace"><div class="typing-join-shell typing-card text-center">
        <span class="typing-badge">التحدي أقرب مما تتخيل</span><h1 class="typing-title mt-4">جاهز للتحدي؟</h1><p class="typing-muted">اكتب رمز التحدي اللي شاركه أستاذك، أو افتح رابط الدعوة مباشرة.</p>
        <form class="mt-7 grid gap-4" data-entry-form><label class="typing-field">رمز التحدي<input dir="ltr" name="room" maxlength="8" minlength="8" pattern="[A-Za-z0-9]{8}" autocomplete="off" autocapitalize="characters" class="text-center font-mono text-2xl tracking-widest" placeholder="ABCD2345" required></label><button class="typing-button primary" type="submit">دخول التحدي ←</button></form>
        <p class="typing-muted mt-6">افتح الرابط الذي أرسله أستاذك، اختر اسمك، وأدخل كلمة المرور إذا طُلبت.</p>
    </div></div>
</main>
@endsection
