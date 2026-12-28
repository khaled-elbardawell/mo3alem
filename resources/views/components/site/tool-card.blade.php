@props(['tool', 'title', 'description', 'href', 'icon', 'tone', 'action' => 'استخدم الأداة'])

<a {{ $attributes->class(['group flex min-w-0 flex-col gap-4 rounded-3xl border border-violet-100 bg-white p-5 font-[Tajawal,RB,system-ui,sans-serif] shadow-[0_8px_32px_-16px_#37306b26] hover:border-violet-300 hover:shadow-[0_18px_40px_-18px_#6d28d940] focus-visible:outline-3 focus-visible:outline-offset-4 focus-visible:outline-violet-600 motion-safe:transition motion-safe:duration-300 motion-safe:hover:-translate-y-1 sm:p-6']) }}
    href="{{ $href }}" aria-labelledby="tool-{{ $tool }}-title" aria-describedby="tool-{{ $tool }}-description">
    <div class="flex min-h-12 items-center gap-3">
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl text-xl {{ $tone }}" aria-hidden="true">
            <x-site.tool-card-icon :icon="$icon" class="size-6" />
        </span>
        <h2 class="text-xl leading-8 font-black text-[#161c38]" id="tool-{{ $tool }}-title">{{ $title }}</h2>
    </div>
    <p class="min-h-14 text-[15px] leading-7 font-medium text-slate-500" id="tool-{{ $tool }}-description">{{ $description }}</p>
    <x-site.tool-card-preview :tool="$tool" />
    <span class="mt-auto flex min-h-12 items-center justify-center gap-3 rounded-xl bg-violet-700 px-4 py-3 text-base font-black text-white group-hover:bg-violet-800 group-focus-visible:bg-violet-800 motion-safe:transition-colors">
        {{ $action }}
        <svg class="size-4 motion-safe:transition-transform motion-safe:duration-300 motion-safe:group-hover:-translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" /></svg>
    </span>
</a>
