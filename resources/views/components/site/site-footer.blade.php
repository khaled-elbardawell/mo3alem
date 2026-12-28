<footer class="border-t border-slate-800 bg-[#111a35] text-slate-300" id="footer">
    <div class="mx-auto w-[min(calc(100%_-_2rem),1280px)]">
        <div class="flex flex-col items-center justify-between gap-6 py-8 md:flex-row">
            <div class="flex flex-col items-center gap-3 text-center md:shrink-0 md:items-start md:text-right">
                <img class="h-16 w-auto brightness-0 invert" src="{{ asset('assets/logo.png') }}" alt="معلم">
                <p class="text-sm font-medium leading-7">صُممت لتجعل يوم المعلم أسهل.</p>
            </div>
            @if (! empty($footerLinks))
                <nav class="flex min-w-0 max-w-xl flex-wrap items-center justify-center gap-2 md:justify-end" aria-label="روابط معلم">
                    @foreach ($footerLinks as $link)
                        <a class="grid size-11 shrink-0 place-items-center rounded-xl border border-white/15 bg-white/5 text-violet-200 transition-colors hover:border-violet-300/60 hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-violet-300"
                            href="{{ $link['url'] }}" @if ($link['open_in_new_tab']) target="_blank" rel="noopener noreferrer" @endif
                            aria-label="{{ $link['label'] }}">
                            <i class="{{ $link['icon'] }}" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>
        <div class="flex flex-col items-center justify-between gap-3 border-t border-white/10 py-4 md:flex-row md:gap-6">
            <nav class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 text-sm font-bold text-slate-200" aria-label="روابط الفوتر">
                @foreach ([[route('home').'#tools', 'الأدوات'], [route('home').'#platforms', 'منصاتنا'], [route('home').'#faq', 'الأسئلة الشائعة'], [route('privacy-policy'), 'سياسة الخصوصية']] as [$url, $label])
                    <a class="inline-flex min-h-11 items-center rounded-md px-1 transition-colors hover:text-white focus-visible:text-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-violet-300" href="{{ $url }}">{{ $label }}</a>
                @endforeach
            </nav>
            <p class="text-center text-xs font-medium leading-6 text-slate-400 md:shrink-0">© {{ now()->year }} معلم. جميع الحقوق محفوظة.</p>
        </div>
    </div>
</footer>
