@extends('layouts.app')

@section('title', 'صفوفي')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-3xl font-black">صفوفي</h1><p class="mt-2 text-slate-500">أنشئ صفوفك ونظّم قوائم طلابها.</p></div>
        <a class="rounded-xl border border-violet-200 px-4 py-3 font-bold text-violet-700" href="{{ route('teacher.students.index') }}">سجل الطلاب</a>
    </div>

    <form class="mt-7 flex flex-wrap gap-3 rounded-2xl bg-white p-5 shadow-sm" method="POST" action="{{ route('teacher.classrooms.store') }}">
        @csrf
        <label class="grid min-w-60 flex-1 gap-2 font-bold">اسم الصف<input class="rounded-xl border border-slate-200 px-4 py-3" name="name" value="{{ old('name') }}" maxlength="120" required></label>
        <button class="self-end rounded-xl bg-violet-700 px-6 py-3 font-black text-white" type="submit">إضافة صف</button>
    </form>

    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($classrooms as $classroom)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-xl font-black">{{ $classroom->name }}</h2>
                <p class="mt-2 text-sm text-slate-500">{{ $classroom->students_count }} طالب</p>
                @if($classroom->trashed())
                    <form class="mt-4" method="POST" action="{{ route('teacher.classrooms.restore', $classroom) }}">@csrf @method('PATCH')<button class="font-bold text-emerald-700">استعادة الصف</button></form>
                @else
                    <div class="mt-4 flex gap-4 font-bold"><a class="text-violet-700" href="{{ route('teacher.classrooms.show', $classroom) }}">إدارة الطلاب</a><a class="text-slate-600" href="{{ route('teacher.classrooms.edit', $classroom) }}">تعديل</a></div>
                    <form class="mt-3" method="POST" action="{{ route('teacher.classrooms.destroy', $classroom) }}" data-confirm="حذف هذا الصف؟ سيبقى الطلاب في سجلك.">@csrf @method('DELETE')<button class="font-bold text-red-700">حذف الصف</button></form>
                @endif
            </article>
        @empty
            <p class="rounded-2xl bg-white p-7 text-slate-500">لا توجد صفوف بعد.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $classrooms->links() }}</div>
@endsection
