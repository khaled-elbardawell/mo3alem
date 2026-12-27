@extends('admin.layouts.admin')

@section('title', 'دروس الطباعة')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-black text-violet-600">محتوى مدرب الطباعة</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight sm:text-4xl">دروس الطباعة</h1>
            <p class="mt-2 leading-7 text-slate-500">أنشئ الدروس، أضف فقرات التدريب، وتحكّم بترتيب ظهورها للمتدربين.</p>
        </div>
        <a class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-violet-700 px-5 font-black text-white shadow-[0_10px_24px_rgba(109,40,217,0.2)] hover:bg-violet-800" href="{{ route('admin.typing-lessons.create') }}">
            <i class="fa-solid fa-plus"></i> درس جديد
        </a>
    </div>

    <nav class="mt-6 flex flex-wrap gap-2" aria-label="تصفية الدروس حسب اللغة">
        @foreach (['' => 'كل اللغات', 'ar' => 'العربية', 'en' => 'الإنجليزية'] as $value => $label)
            <a @class([
                'rounded-xl px-4 py-2.5 text-sm font-black transition',
                'bg-violet-700 text-white' => $language === $value,
                'border border-violet-200 bg-white text-violet-700 hover:bg-violet-50' => $language !== $value,
            ]) href="{{ route('admin.typing-lessons.index', array_filter(['language' => $value])) }}">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        @forelse($lessons as $lesson)
            <article @class([
                'rounded-3xl border p-5 shadow-sm',
                'border-red-200 bg-red-50/30' => $lesson->trashed(),
                'border-slate-200/80 bg-white' => ! $lesson->trashed(),
            ])>
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-violet-100 px-2.5 py-1 text-xs font-black text-violet-700">{{ $lesson->language === 'ar' ? 'العربية' : 'English' }}</span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ $lesson->level }}</span>
                            @if($lesson->trashed())
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-bold text-red-700">محذوف</span>
                            @elseif($lesson->is_active)
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700">منشور</span>
                            @else
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-700">مخفي</span>
                            @endif
                        </div>
                        <h2 class="mt-3 truncate text-xl font-black">{{ $lesson->title }}</h2>
                        <p class="mt-1 line-clamp-2 text-sm font-medium leading-6 text-slate-500">{{ $lesson->subtitle }}</p>
                    </div>
                    <div class="shrink-0 rounded-2xl bg-violet-50 px-3 py-2 text-center">
                        <b class="block text-lg text-violet-700">{{ $lesson->passages_count }}</b>
                        <span class="text-[11px] font-bold text-slate-500">فقرات</span>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 border-t border-slate-100 pt-4 text-xs font-bold text-slate-500">
                    <span><i class="fa-solid fa-gauge-high ms-1 text-violet-500"></i>{{ $lesson->goal_wpm }} WPM</span>
                    <span><i class="fa-solid fa-arrow-down-1-9 ms-1 text-violet-500"></i>الترتيب {{ $lesson->sort_order }}</span>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2">
                    @if($lesson->trashed())
                        <form class="col-span-2" method="POST" action="{{ route('admin.typing-lessons.restore', $lesson) }}">
                            @csrf @method('PATCH')
                            <button class="min-h-11 w-full rounded-xl bg-emerald-600 px-4 font-bold text-white hover:bg-emerald-700">استعادة الدرس</button>
                        </form>
                    @else
                        <a class="inline-flex min-h-11 items-center justify-center rounded-xl bg-violet-50 px-4 font-bold text-violet-700 hover:bg-violet-100" href="{{ route('admin.typing-lessons.edit', $lesson) }}">تعديل وإدارة الفقرات</a>
                        <form method="POST" action="{{ route('admin.typing-lessons.destroy', $lesson) }}" data-confirm="حذف هذا الدرس من مدرب الطباعة؟">
                            @csrf @method('DELETE')
                            <button class="min-h-11 w-full rounded-xl bg-red-50 px-4 font-bold text-red-700 hover:bg-red-100">حذف</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-3xl border border-dashed border-violet-200 bg-white p-10 text-center text-slate-500 lg:col-span-2">
                <i class="fa-solid fa-keyboard text-4xl text-violet-300"></i>
                <p class="mt-3 font-bold">لا توجد دروس ضمن هذا التصنيف.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $lessons->links() }}</div>
@endsection
