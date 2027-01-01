@extends('site.layouts.public', ['activeNavigation' => 'about'])

@section('content')
    <article class="mx-auto w-[min(calc(100%_-_2rem),1040px)] py-10 sm:py-14">
        <p class="text-sm font-black text-violet-700">معلم</p>
        <h1 class="mt-2 text-3xl font-black text-[#111a35] sm:text-4xl">من نحن</h1>
        <p class="mt-5 max-w-3xl text-lg leading-9 text-slate-600">معلم منصة أدوات تعليمية عربية تساعد المعلم على إعداد الأنشطة وإدارة الصفوف وإنشاء الموارد التعليمية بسهولة، من مكان واحد.</p>
        <div class="mt-8 grid gap-5 md:grid-cols-3">
            @foreach([
                ['إدارة الصفوف', 'أضف صفوفك وطلابك، واستخدم قوائمهم في الأدوات التعليمية.'],
                ['أنشطة تفاعلية', 'استخدم عجلة الأسماء والسبورة الذكية ومدرب الطباعة لدعم أنشطة الحصة.'],
                ['موارد تعليمية', 'أنشئ الشهادات ورموز QR والروابط القصيرة، وسجل شروحاتك من المتصفح.'],
            ] as [$title, $description])
                <section class="rounded-2xl border border-violet-100 bg-white p-6">
                    <h2 class="text-lg font-black text-[#111a35]">{{ $title }}</h2>
                    <p class="mt-3 text-sm leading-7 text-slate-600">{{ $description }}</p>
                </section>
            @endforeach
        </div>
        <div class="mt-8 flex flex-wrap gap-3">
            <a class="inline-flex min-h-12 items-center rounded-xl bg-violet-700 px-5 font-bold text-white hover:bg-violet-800" href="{{ route('home') }}#tools">استكشف الأدوات</a>
            <a class="inline-flex min-h-12 items-center rounded-xl border border-violet-200 bg-white px-5 font-bold text-violet-700 hover:bg-violet-50" href="{{ route('faqs.index') }}">الأسئلة الشائعة</a>
        </div>
    </article>
@endsection
