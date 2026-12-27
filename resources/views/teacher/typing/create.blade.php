@extends('general.layouts.app', ['fullWidth'=>true,'immersive'=>true])
@section('htmlClass','typing-page')
@section('title','إنشاء تحدّي طباعة')
@section('content')
<main class="typing-studio">
<header class="typing-topbar"><x-site.tool-brand title="تحدّيات الطباعة" /><a class="typing-button" href="{{ route('teacher.typing.index') }}">تحدّياتي</a></header>
<div class="typing-workspace"><div class="typing-content">
<div class="mb-6"><p class="typing-eyebrow">مسار كامل · رابط واحد</p><h1 class="typing-title">تحدٍّ جديد لطلابك</h1><p class="typing-muted">اختر الصف واللغة وطريقة الدخول، ثم شارك الرابط. جميع طلاب الصف مشمولون.</p></div>
@if($errors->any())<div class="typing-message error" role="alert">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('teacher.typing.store') }}" data-typing-create class="grid items-start gap-5 lg:grid-cols-[1.2fr_1fr]">
@csrf
<div class="typing-card grid gap-5">
<label class="typing-field">اسم التحدّي<input name="title" maxlength="120" value="{{ old('title','تحدّي الطباعة') }}" required></label>
<label class="typing-field">الصف<select name="classroom_id" required><option value="">اختر الصف</option>@foreach($classrooms as $classroom)<option value="{{ $classroom->id }}" @selected(old('classroom_id',request('classroom'))==$classroom->id)>{{ $classroom->name }} — {{ $classroom->students_count }} طالبًا من أصل 60</option>@endforeach</select></label>
<label class="typing-field">لغة المسار<select name="language" data-course-language><option value="ar" @selected(old('language','ar')==='ar')>العربية — {{ count($courses['ar']) }} فقرة</option><option value="en" @selected(old('language')==='en')>الإنجليزية — {{ count($courses['en']) }} فقرة</option></select></label>
<fieldset class="grid gap-3"><legend class="mb-3 font-bold">كيف يدخل الطالب؟</legend>
<label class="typing-mode-option"><input type="radio" name="access_mode" value="name" @checked(old('access_mode','name')==='name')><span><strong>بالاسم فقط</strong><span class="typing-muted block">يفتح الرابط، يختار اسمه ويبدأ مباشرة.</span></span></label>
<label class="typing-mode-option"><input type="radio" name="access_mode" value="password" @checked(old('access_mode')==='password')><span><strong>بالاسم وكلمة مرور قصيرة</strong><span class="typing-muted block">كلمة خاصة لكل طالب، مع تصدير الأسماء والكلمات إلى Excel.</span></span></label>
</fieldset>
<fieldset class="grid gap-4"><legend class="mb-3 font-bold">موعد التحدّي <small class="typing-muted">اختياري</small></legend>
<p class="typing-muted">اترك البداية فارغة ليبدأ فورًا، والنهاية فارغة ليبقى مفتوحًا.</p>
<div class="grid gap-4 sm:grid-cols-2">
@foreach(['opens_at'=>'يبدأ في','closes_at'=>'ينتهي في'] as $field=>$label)
<label class="typing-field">{{ $label }}<input type="datetime-local" data-local-date="{{ $field }}" data-value="{{ old($field) }}"><input type="hidden" name="{{ $field }}" value="{{ old($field) }}"></label>
@endforeach
</div><p class="typing-muted" data-timezone></p>
</fieldset>
<button class="typing-button primary" type="submit">إنشاء التحدّي ومشاركة الرابط</button>
</div>
<aside class="typing-card"><span class="typing-badge">محتوى المسار كاملًا</span><h2 class="mt-4 text-xl font-black">من أول فقرة إلى آخر فقرة</h2><p class="typing-muted mt-3">ينتقل الطالب بالترتيب، وتُحفظ نتيجة كل فقرة بعد إكمالها. يستطيع العودة لاحقًا لإكمال مساره.</p>
@foreach($courses as $language=>$passages)<ol class="mt-5 grid gap-2" data-course-preview="{{ $language }}" @if(old('language','ar')!==$language) hidden @endif>
@forelse($passages as $passage)<li class="rounded-xl bg-slate-50 p-3 text-sm"><b class="text-violet-700">{{ $loop->iteration }}.</b> {{ $passage['title'] }}</li>@empty<li class="typing-message">لا توجد فقرات منشورة لهذه اللغة.</li>@endforelse
</ol>@endforeach
</aside>
</form></div></div></main>
@endsection
