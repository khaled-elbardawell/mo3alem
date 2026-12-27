@extends('teacher.layouts.teacher')
@section('title','كلمات مرور الطلاب')
@section('content')
<div class="typing-panel">
<div class="typing-no-print mb-6 flex flex-wrap items-center justify-between gap-3"><div><h1 class="typing-title">كلمات مرور الطلاب</h1><p class="typing-muted">{{ $challenge->title }} · أعطِ كل طالب كلمته الخاصة.</p></div><div class="flex flex-wrap gap-2"><a class="typing-button" href="{{ route('teacher.typing.show',$challenge) }}">العودة للتحدّي</a><a class="typing-button primary" href="{{ route('teacher.typing.export',$challenge) }}">تنزيل Excel</a><button class="typing-button" data-print-cards>طباعة البطاقات</button></div></div>
<div class="typing-print-grid">
@foreach($challenge->participants as $participant)<article class="typing-print-card"><p class="typing-eyebrow">{{ $challenge->title }}</p><h2 class="my-3 text-xl font-black">{{ $participant->name_snapshot }} <small class="text-slate-400">#{{ $participant->id }}</small></h2><p class="typing-muted">كلمة المرور الخاصة بك</p><p class="typing-room-code my-3" data-student-code>{{ $participant->access_code }}</p><p dir="ltr" class="break-all text-xs">{{ route('typing.play.show',$challenge->public_code) }}</p><p class="typing-muted mt-3">افتح الرابط، اختر اسمك وأدخل كلمة المرور.</p><form class="typing-no-print mt-4" method="POST" action="{{ route('teacher.typing.rotate',[$challenge,$participant]) }}" data-confirm="إصدار كلمة مرور جديدة وإبطال القديمة؟">@csrf<button class="typing-button">إصدار كلمة جديدة</button></form></article>@endforeach
</div></div>
@endsection
