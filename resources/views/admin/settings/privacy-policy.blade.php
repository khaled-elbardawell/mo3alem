@extends('admin.layouts.admin')

@section('title', 'سياسة الخصوصية')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-black text-violet-600">محتوى الموقع</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight sm:text-4xl">سياسة الخصوصية</h1>
            <p class="mt-2 leading-7 text-slate-500">عدّل السياسة ونسّق نصها، ثم احفظ لنشر التغييرات في الصفحة المرتبطة بالفوتر.</p>
        </div>
        <a class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-violet-200 bg-white px-4 font-bold text-violet-700 hover:bg-violet-50" href="{{ route('privacy-policy') }}" target="_blank" rel="noopener noreferrer">
            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> عرض الصفحة
        </a>
    </div>

    <form class="mt-7 grid min-w-0 gap-5 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-7" method="POST" action="{{ route('admin.privacy-policy.update') }}" data-markdown-editor data-preview-url="{{ route('admin.privacy-policy.preview') }}">
        @csrf
        @method('PUT')

        <div class="grid min-w-0 gap-3">
            <label class="font-black text-slate-800" for="privacyPolicyContent">محتوى سياسة الخصوصية</label>
            <p class="text-sm leading-6 text-slate-500" id="privacyPolicyEditorHelp">حدّد النص واضغط زر التنسيق، أو اكتب مباشرة. استخدم «معاينة» لرؤية الشكل الذي سيظهر للزوار قبل الحفظ.</p>
            <div class="flex flex-wrap gap-2 rounded-xl bg-slate-50 p-2 [&[hidden]]:hidden" role="group" aria-label="تنسيق محتوى السياسة" data-editor-toolbar hidden>
                @foreach([
                    ['heading', 'عنوان', 'fa-heading'],
                    ['bold', 'عريض', 'fa-bold'],
                    ['italic', 'مائل', 'fa-italic'],
                    ['bullet', 'قائمة نقطية', 'fa-list-ul'],
                    ['numbered', 'قائمة مرقمة', 'fa-list-ol'],
                    ['link', 'رابط', 'fa-link'],
                ] as [$action, $label, $icon])
                    <button class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-bold text-slate-700 hover:border-violet-300 hover:text-violet-700" type="button" data-editor-action="{{ $action }}">
                        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i> {{ $label }}
                    </button>
                @endforeach
            </div>
            <textarea class="min-h-96 w-full min-w-0 rounded-xl border border-slate-200 p-4 text-base leading-8 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" id="privacyPolicyContent" name="content" rows="18" maxlength="50000" aria-describedby="privacyPolicyEditorHelp" required>{{ old('content', $setting->privacy_policy) }}</textarea>
        </div>

        <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-5">
            <button class="min-h-12 rounded-xl bg-violet-700 px-7 font-black text-white hover:bg-violet-800" type="submit">حفظ سياسة الخصوصية</button>
            <button class="min-h-12 rounded-xl border border-violet-200 bg-white px-5 font-bold text-violet-700 hover:bg-violet-50 disabled:opacity-50" type="button" data-editor-preview-button aria-controls="privacyPolicyPreview" aria-expanded="false" hidden>معاينة</button>
            @if($setting->privacy_policy_updated_at)
                <p class="text-sm text-slate-500">آخر تحديث: {{ $setting->privacy_policy_updated_at->format('Y-m-d') }}</p>
            @endif
        </div>

        <p class="text-sm font-bold text-slate-600" data-editor-status role="status" aria-live="polite"></p>
        <section class="min-w-0 rounded-2xl border border-violet-100 bg-violet-50/30 p-4 sm:p-6" id="privacyPolicyPreview" data-editor-preview-panel hidden>
            <h2 class="border-b border-violet-100 pb-3 text-lg font-black text-violet-800">معاينة المحتوى قبل الحفظ</h2>
            <x-general.formatted-content data-editor-preview />
        </section>
    </form>
@endsection
