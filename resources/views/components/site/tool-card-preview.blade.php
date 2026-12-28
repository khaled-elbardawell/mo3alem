@props(['tool'])

<div {{ $attributes->class(['pointer-events-none relative isolate flex h-48 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-[#f8f9fc] select-none']) }} aria-hidden="true" data-tool-preview="{{ $tool }}">
    @switch($tool)
        @case('wheel')
        @case('qr')
        @case('certificates')
            <img
                class="h-full w-full object-contain mix-blend-multiply motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-105"
                src="{{ asset('assets/'.(['wheel' => 'wheel', 'qr' => 'qr', 'certificates' => 'certificate'][$tool]).'-small-card.png') }}"
                alt="" width="1448" height="1086" loading="lazy" decoding="async"
            >
            @break

        @case('smart-board')
            <div class="relative w-60 max-w-[85%] motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:-rotate-2">
                <div class="rounded-xl border-[5px] border-white bg-[#155e56] px-5 pt-3 pb-5 text-white shadow-[0_8px_24px_#155e5626]">
                    <div class="flex items-center justify-between border-b border-white/20 pb-2 text-[10px] font-bold"><span>درس اليوم</span><span class="flex gap-1"><span class="size-1 rounded-full bg-white/60"></span><span class="size-1 rounded-full bg-white/60"></span><span class="size-1 rounded-full bg-white/60"></span></span></div>
                    <div class="flex items-center justify-between gap-3 pt-4">
                        <div class="space-y-2"><span class="block text-lg font-bold">نتعلّم معًا</span><span class="block text-sm text-emerald-100" dir="ltr">٣ + ٢ = ٥</span></div>
                        <svg class="h-16 w-20 text-amber-200" viewBox="0 0 80 64" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7 55 26-44 26 44Z" /><circle cx="61" cy="14" r="9" stroke="#a7f3d0" /><path d="M29 55v-7h8v7M10 59h51" stroke="white" opacity=".5" /></svg>
                    </div>
                </div>
                <div class="absolute -bottom-3 left-1/2 flex -translate-x-1/2 items-center gap-2 rounded-lg border border-slate-100 bg-white px-3 py-2 shadow-sm">
                    <x-site.tool-card-icon icon="fa-pen" class="size-3 text-slate-500" /><span class="h-4 w-px bg-slate-200"></span><span class="size-3 rounded-full bg-violet-500"></span><span class="size-3 rounded-full bg-emerald-500"></span><span class="size-3 rounded-full bg-amber-400"></span><span class="size-3 rounded-full bg-rose-400"></span>
                </div>
            </div>
            @break

        @case('typing-trainer')
            <div class="w-64 max-w-[88%] rounded-xl border border-sky-100 bg-white p-3 shadow-[0_8px_24px_#0369a112] motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:-translate-y-1">
                <div class="mb-3 rounded-lg bg-sky-50 px-3 py-2 text-center text-sm font-bold"><span class="text-sky-600">العلم نور</span><span class="mx-0.5 inline-block h-4 w-0.5 bg-sky-500 align-middle"></span><span class="text-slate-300">والمعرفة قوة</span></div>
                <div class="space-y-1" dir="rtl">
                    @foreach([['ض', 'ص', 'ث', 'ق', 'ف', 'غ', 'ع', 'ه', 'خ', 'ح'], ['ش', 'س', 'ي', 'ب', 'ل', 'ا', 'ت', 'ن', 'م'], ['ئ', 'ء', 'ؤ', 'ر', 'ى', 'ة', 'و', 'ز']] as $row)
                        <div class="flex justify-center gap-1">
                            @foreach($row as $letter)
                                <span @class(['grid h-5 w-5 place-items-center rounded border text-[10px] font-bold shadow-[0_1px_0_#e2e8f0]', 'border-sky-400 bg-sky-500 text-white' => $letter === 'ل', 'border-slate-200 bg-slate-50 text-slate-500' => $letter !== 'ل'])>{{ $letter }}</span>
                            @endforeach
                        </div>
                    @endforeach
                    <div class="mx-auto h-4 w-24 rounded border border-slate-200 bg-slate-50 shadow-[0_1px_0_#e2e8f0]"></div>
                </div>
            </div>
            @break

        @case('short-url')
            <div class="flex w-64 max-w-[86%] flex-col items-center gap-2">
                <div class="flex w-full items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-3 text-slate-400 shadow-sm"><x-site.tool-card-icon icon="fa-link" class="size-3" /><span class="min-w-0 truncate font-sans text-[11px]" dir="ltr">example.com/lessons/science/unit-01</span></div>
                <svg class="size-5 text-indigo-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v16m-5-5 5 5 5-5" /></svg>
                <div class="flex w-[85%] items-center justify-between gap-3 rounded-xl border border-indigo-200 bg-white px-4 py-3 shadow-[0_6px_18px_#4f46e515] motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-105"><span class="flex items-center gap-2 text-sm font-black text-indigo-600"><x-site.tool-card-icon icon="fa-link" class="size-4" />رابطك المختصر</span><span class="grid size-6 place-items-center rounded-full bg-emerald-50 text-xs text-emerald-600"><x-site.tool-card-icon icon="fa-check" class="size-3" /></span></div>
            </div>
            @break

        @case('screen-recorder')
            <div class="w-60 max-w-[86%] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_8px_24px_#88133712] motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:-translate-y-1">
                <div class="flex items-center justify-between border-b border-slate-100 px-3 py-2"><span class="flex items-center gap-1.5 text-[9px] font-bold text-rose-600"><span class="size-1.5 rounded-full bg-rose-500"></span>تسجيل الشاشة</span><span class="font-sans text-[9px] text-slate-400" dir="ltr">02:34</span></div>
                <div class="relative m-2 flex h-20 items-center justify-center gap-4 rounded-lg bg-violet-50">
                    <div class="space-y-2"><span class="block text-xs font-black text-violet-900">شرح الدرس</span><span class="block h-1 w-16 rounded bg-violet-200"></span><span class="block h-1 w-10 rounded bg-violet-200"></span></div>
                    <span class="grid size-9 place-items-center rounded-full bg-white text-violet-600 shadow-sm"><svg class="size-4" viewBox="0 0 20 20" fill="currentColor"><path d="m7 4 9 6-9 6Z" /></svg></span>
                    <span class="absolute -right-1 -bottom-1 grid size-8 place-items-center rounded-full border-2 border-white bg-rose-100 text-xs text-rose-500"><x-site.tool-card-icon icon="fa-user" class="size-4" /></span>
                </div>
                <div class="relative mx-3 mb-3 mt-3 flex gap-1" dir="ltr"><span class="h-3 flex-1 rounded bg-violet-200"></span><span class="h-3 flex-[2] rounded bg-violet-300"></span><span class="h-3 flex-1 rounded bg-rose-200"></span><span class="absolute -top-1 left-[62%] h-5 w-0.5 rounded bg-rose-500"></span></div>
            </div>
            @break

        @case('classrooms')
            <div class="w-60 max-w-[85%] rounded-xl border border-violet-100 bg-white p-4 shadow-[0_8px_24px_#6d28d912]">
                <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2 text-xs font-black text-slate-600"><span>صفك جاهز للنشاط</span><x-site.tool-card-icon icon="fa-users" class="size-4 text-violet-400" /></div>
                <div class="flex justify-center -space-x-2 space-x-reverse">
                    @foreach(['bg-violet-100 text-violet-500', 'bg-sky-100 text-sky-500', 'bg-amber-100 text-amber-500', 'bg-emerald-100 text-emerald-500'] as $avatarTone)
                        <span class="grid size-10 place-items-center rounded-full border-[3px] border-white {{ $avatarTone }}"><x-site.tool-card-icon icon="fa-user" class="size-4" /></span>
                    @endforeach
                </div>
                <div class="mx-auto mt-3 flex w-fit items-center gap-1.5 rounded-full bg-violet-50 px-3 py-1 text-[10px] font-bold text-violet-600"><x-site.tool-card-icon icon="fa-check" class="size-3" />كل طلابك في مكان واحد</div>
            </div>
            @break
    @endswitch
</div>
