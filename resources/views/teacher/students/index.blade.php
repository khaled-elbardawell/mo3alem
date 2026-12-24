@extends('layouts.app')

@section('title', 'سجل الطلاب')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-3xl font-black">سجل الطلاب</h1><a class="font-bold text-violet-700" href="{{ route('teacher.classrooms.index') }}">صفوفي</a></div>
    <form class="mt-6 flex flex-wrap gap-3 rounded-2xl bg-white p-5 shadow-sm" method="POST" action="{{ route('teacher.students.store') }}">@csrf<label class="grid min-w-60 flex-1 gap-2 font-bold">اسم الطالب<input class="rounded-xl border border-slate-200 px-4 py-3" name="name" value="{{ old('name') }}" maxlength="120" required></label><button class="self-end rounded-xl bg-violet-700 px-6 py-3 font-black text-white" type="submit">إضافة طالب</button></form>
    <div class="mt-6 divide-y divide-slate-100 rounded-2xl bg-white px-5 shadow-sm">
        @forelse($students as $student)
            <div class="flex flex-wrap items-center justify-between gap-3 py-4"><div><strong>{{ $student->name }}</strong><p class="text-sm text-slate-500">{{ $student->classrooms_count }} صف</p></div>
                @if($student->trashed())
                    <form method="POST" action="{{ route('teacher.students.restore', $student) }}">@csrf @method('PATCH')<button class="font-bold text-emerald-700">استعادة</button></form>
                @else
                    <div class="flex gap-4"><a class="font-bold text-violet-700" href="{{ route('teacher.students.edit', $student) }}">تعديل</a><form method="POST" action="{{ route('teacher.students.destroy', $student) }}" data-confirm="حذف الطالب من سجلك وجميع صفوفه؟">@csrf @method('DELETE')<button class="font-bold text-red-700">حذف</button></form></div>
                @endif
            </div>
        @empty <p class="py-7 text-slate-500">لا يوجد طلاب بعد.</p> @endforelse
    </div>
    <div class="mt-6">{{ $students->links() }}</div>
@endsection
