@props(['language' => 'ar'])

<div {{ $attributes->class(['typing-hand-guide']) }}>
    <figure class="min-w-0 rounded-2xl border border-violet-100 bg-violet-50 p-3">
        <img class="mx-auto aspect-3/2 w-full max-w-lg rounded-xl object-contain" src="{{ asset('images/typing-trainer/home-row-hands.png') }}" alt="وضع أصابع اليد اليسرى على A S D F واليمنى على J K L والفاصلة المنقوطة، والإبهامين فوق المسافة" width="1536" height="1024">
        <figcaption class="mt-3 text-center text-xs leading-6 text-slate-600">تحسّس العلامتين البارزتين على <b dir="ltr">F</b> و<b dir="ltr">J</b> لتجد مكان السبابتين دون النظر.</figcaption>
    </figure>
    <div class="min-w-0">
        <h3 class="text-lg font-black">أصابعك في مكانها… والبداية أسهل</h3>
        <p class="typing-muted mt-2">{{ $language === 'ar' ? 'نفس مواضع اليدين في الصورة؛ الحروف أدناه حسب لوحة المفاتيح العربية.' : 'ضع أصابعك على الصف الأوسط، وأعد كل إصبع إلى مكانه بعد كتابة الحرف.' }}</p>
        <div class="my-4 grid grid-cols-2 gap-3 text-center" dir="ltr">
            <div class="rounded-xl bg-violet-50 p-3"><span class="text-xs text-violet-700">اليد اليسرى</span><strong class="mt-1 flex justify-center gap-2">@foreach($language === 'ar' ? ['ش', 'س', 'ي', 'ب'] : ['A', 'S', 'D', 'F'] as $key)<bdi>{{ $key }}</bdi>@endforeach</strong></div>
            <div class="rounded-xl bg-sky-50 p-3"><span class="text-xs text-sky-700">اليد اليمنى</span><strong class="mt-1 flex justify-center gap-2">@foreach($language === 'ar' ? ['ت', 'ن', 'م', 'ك'] : ['J', 'K', 'L', ';'] as $key)<bdi>{{ $key }}</bdi>@endforeach</strong></div>
        </div>
        <ul class="grid gap-2 text-sm leading-7 text-slate-600">
            <li>• الإبهام للمسافة، والمعصمان مرتاحان دون ضغط.</li>
            <li>• انظر للشاشة، وركّز على الدقة قبل السرعة.</li>
            <li>• اكتب الحرف المظلّل؛ إذا أخطأت، اكتب الحرف الصحيح لتكمل.</li>
        </ul>
        <p class="mt-3 text-xs leading-6 text-slate-500">لأفضل تدريب على الأصابع، استخدم لوحة مفاتيح فعلية.</p>
    </div>
</div>
