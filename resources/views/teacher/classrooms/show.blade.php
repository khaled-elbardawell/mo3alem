@extends('layouts.app')

@section('title', $classroom->name)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3"><div><h1 class="text-3xl font-black">{{ $classroom->name }}</h1><p class="mt-2 text-slate-500">طلاب الصف</p></div><a class="font-bold text-violet-700" href="{{ route('teacher.classrooms.index') }}">كل الصفوف</a></div>

    <div class="mt-7 grid gap-5 lg:grid-cols-2">
        <form class="grid gap-3 rounded-2xl bg-white p-5 shadow-sm" method="POST" action="{{ route('teacher.students.store') }}">
            @csrf <input type="hidden" name="classroom_id" value="{{ $classroom->id }}">
            <h2 class="text-lg font-black">طالب جديد</h2>
            <input class="rounded-xl border border-slate-200 px-4 py-3" name="name" placeholder="اسم الطالب" maxlength="120" required>
            <button class="rounded-xl bg-violet-700 px-5 py-3 font-bold text-white" type="submit">إضافة إلى الصف</button>
        </form>
        <div class="grid gap-3 rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="text-lg font-black">إضافة طالب من سجلك</h2>
            <form class="flex gap-2" method="GET"><input class="min-w-0 flex-1 rounded-xl border border-slate-200 px-4 py-3" type="search" name="student_search" value="{{ $studentSearch }}" placeholder="ابحث باسم الطالب"><button class="rounded-xl border border-slate-200 px-4 font-bold" type="submit">بحث</button></form>
            <form class="grid gap-3" method="POST" action="{{ route('teacher.classrooms.students.store', $classroom) }}">@csrf
            <select class="rounded-xl border border-slate-200 px-4 py-3" name="student_id" required><option value="">اختر طالبًا</option>@foreach($availableStudents as $availableStudent)<option value="{{ $availableStudent->id }}">{{ $availableStudent->name }}</option>@endforeach</select>
            <button class="rounded-xl border border-violet-200 px-5 py-3 font-bold text-violet-700" type="submit">ربط بالصف</button>
            </form>
        </div>
    </div>

    <form class="mt-5 grid gap-3 rounded-2xl bg-white p-5 shadow-sm" method="POST" action="{{ route('teacher.classrooms.import', $classroom) }}" enctype="multipart/form-data">
        @csrf
        <h2 class="text-lg font-black">استيراد طلاب</h2>
        <p class="text-sm text-slate-500">CSV أو XLSX، الأسماء في العمود الأول، حتى 2000 طالب و2 MB.</p>
        <div class="flex flex-wrap gap-3"><input class="min-w-0 flex-1 rounded-xl border border-slate-200 p-3" type="file" name="file" accept=".csv,.xlsx" required><button class="rounded-xl bg-slate-900 px-5 py-3 font-bold text-white" type="submit">استيراد</button></div>
    </form>

    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm"><h2 class="text-xl font-black">الطلاب</h2>
        <div class="mt-4 divide-y divide-slate-100">
            @forelse($students as $student)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3"><a class="font-bold text-violet-700" href="{{ route('teacher.students.edit', $student) }}">{{ $student->name }}</a><form method="POST" action="{{ route('teacher.classrooms.students.destroy', [$classroom, $student]) }}">@csrf @method('DELETE')<button class="text-sm font-bold text-red-700">إزالة من الصف</button></form></div>
            @empty <p class="py-4 text-slate-500">لا يوجد طلاب في هذا الصف.</p> @endforelse
        </div>
        <div class="mt-4">{{ $students->links() }}</div>
    </section>
@endsection
