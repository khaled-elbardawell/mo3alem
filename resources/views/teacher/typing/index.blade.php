@extends('teacher.layouts.teacher')
@section('title', 'تحدّيات الطباعة')
@section('content')
<div class="typing-panel">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div><h1 class="text-2xl font-extrabold sm:text-3xl">تحدّيات الطباعة</h1><p class="mt-2 text-sm text-slate-500">مسارات طلابك ونتائجهم، من مكان واحد.</p></div>
        <div class="flex flex-wrap gap-2"><a class="teacher-button" href="{{ route('tools.typing-trainer') }}">التدريب الفردي</a><a class="teacher-button teacher-button-primary" href="{{ route('teacher.typing.create') }}">+ إنشاء تحدٍّ</a></div>
    </div>
    <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <form class="flex flex-wrap gap-2 border-b border-slate-100 p-4" method="GET" action="{{ route('teacher.typing.index') }}">
            <label class="min-w-0 flex-1"><span class="sr-only">ابحث عن تحدٍّ</span><input class="teacher-input" type="search" name="search" value="{{ request('search') }}" placeholder="ابحث عن تحدٍّ…" maxlength="120"></label>
            <button class="teacher-button" type="submit">بحث</button>
            @if(request()->filled('search'))<a class="teacher-button" href="{{ route('teacher.typing.index') }}">مسح</a>@endif
        </form>
        <table class="teacher-table">
            <thead><tr><th scope="col">التحدّي</th><th scope="col" class="hidden md:table-cell">الطلاب</th><th scope="col" class="hidden md:table-cell">الحالة</th><th scope="col"><span class="sr-only">الإجراءات</span></th></tr></thead>
            <tbody>
                @forelse($challenges as $challenge)
                    <tr>
                        <td><a class="font-bold hover:text-violet-700" href="{{ route('teacher.typing.show', $challenge) }}">{{ $challenge->title }}</a><p class="mt-1 text-xs leading-5 text-slate-500">{{ $challenge->classroom_name }} · {{ $challenge->language === 'ar' ? 'العربية' : 'الإنجليزية' }} · {{ count($challenge->passages) }} فقرة</p><span class="mt-1 block text-xs text-slate-400 md:hidden">{{ $challenge->participants_count }} طالبًا · {{ $challenge->status === 'published' ? 'منشور' : 'منتهٍ' }}</span></td>
                        <td class="hidden text-slate-500 md:table-cell">{{ $challenge->participants_count }}</td>
                        <td class="hidden md:table-cell"><span @class(['rounded-full px-2.5 py-1 text-xs font-bold', 'bg-emerald-50 text-emerald-700' => $challenge->status === 'published', 'bg-slate-100 text-slate-500' => $challenge->status !== 'published'])>{{ $challenge->status === 'published' ? 'منشور' : 'منتهٍ' }}</span><p class="mt-2 text-xs text-slate-400">{{ $challenge->access_mode === 'name' ? 'بالاسم فقط' : 'بكلمة مرور' }}</p></td>
                        <td><a class="teacher-row-action" href="{{ route('teacher.typing.show', $challenge) }}" aria-label="نتائج {{ $challenge->title }}">النتائج</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="py-8 text-center"><h2 class="font-bold">{{ request()->filled('search') ? 'لا توجد تحدّيات مطابقة' : 'أول تحدٍّ يبدأ من هنا' }}</h2><p class="mt-2 text-sm text-slate-500">اختر الصف ولغة المسار، ثم شارك الرابط مع طلابك.</p><a class="teacher-button mt-4" href="{{ request()->filled('search') ? route('teacher.typing.index') : route('teacher.typing.create') }}">{{ request()->filled('search') ? 'مسح البحث' : 'إنشاء أول تحدٍّ' }}</a></div></td></tr>
                @endforelse
            </tbody>
        </table>
        @if($challenges->hasPages())<div class="border-t border-slate-100 p-4">{{ $challenges->links() }}</div>@endif
    </div>
</div>
@endsection
