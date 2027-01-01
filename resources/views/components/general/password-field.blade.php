@props([
    'label',
    'id' => null,
    'fieldClass' => 'grid gap-2 font-bold',
])

@php
    $inputId = $id ?? 'password-'.Illuminate\Support\Str::uuid();
@endphp

<div class="{{ $fieldClass }}" data-password-field>
    <label for="{{ $inputId }}">{{ $label }}</label>
    <div class="relative min-w-0" @if($attributes->has('dir')) dir="{{ $attributes->get('dir') }}" @endif>
        <input id="{{ $inputId }}" type="password" data-password-input {{ $attributes->except('type')->class(['w-full min-w-0 pe-12!']) }}>
        <button type="button"
            class="absolute end-0.5 top-1/2 size-11 -translate-y-1/2 cursor-pointer rounded-lg text-slate-500 hover:bg-violet-50 hover:text-violet-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600"
            data-password-toggle
            data-show-label="إظهار كلمة المرور: {{ $label }}"
            data-hide-label="إخفاء كلمة المرور: {{ $label }}"
            aria-label="إظهار كلمة المرور: {{ $label }}"
            aria-controls="{{ $inputId }}"
            title="إظهار كلمة المرور"
            hidden>
            <svg class="m-auto size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                <circle cx="12" cy="12" r="3" />
                <path class="hidden" data-password-slash d="m3 3 18 18" />
            </svg>
        </button>
    </div>
</div>
