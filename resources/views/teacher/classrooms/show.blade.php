@extends('layouts.teacher')

@section('title', $classroom->name)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-black">{{ $classroom->name }}</h1>
            <p class="mt-2 text-slate-500">أضف طلاب الصف بالطريقة الأنسب لك.</p>
        </div>
        <a class="font-bold text-violet-700" href="{{ route('teacher.classrooms.index') }}">كل الصفوف</a>
    </div>

    <div class="mt-7 grid gap-5 lg:grid-cols-2">
        <form class="grid content-start gap-4 rounded-2xl bg-white p-5 shadow-sm" method="POST" action="{{ route('teacher.classrooms.students.store', $classroom) }}">
            @csrf
            <div>
                <h2 class="text-lg font-black">إضافة طالب يدويًا</h2>
                <p class="mt-1 text-sm text-slate-500">اكتب اسم الطالب وأضفه مباشرة إلى هذا الصف.</p>
            </div>
            <label class="grid gap-2 font-bold" for="student-name">اسم الطالب</label>
            <input id="student-name" class="rounded-xl border border-slate-200 px-4 py-3" name="name" value="{{ old('name') }}" placeholder="اسم الطالب" maxlength="120" required>
            @error('name') <p class="text-sm font-bold text-red-700">{{ $message }}</p> @enderror
            <button class="rounded-xl bg-violet-700 px-5 py-3 font-bold text-white hover:bg-violet-800" type="submit">إضافة الطالب</button>
        </form>

        <form class="grid content-start gap-4 rounded-2xl bg-white p-5 shadow-sm" method="POST" action="{{ route('teacher.classrooms.import', $classroom) }}" enctype="multipart/form-data">
            @csrf
            <div>
                <h2 class="text-lg font-black">استيراد طلاب من ملف</h2>
                <p class="mt-1 text-sm text-slate-500">CSV أو Excel (XLSX). ضع الأسماء في العمود الأول. الحد 2000 طالب و2 MB.</p>
            </div>
            <label class="grid gap-2 font-bold" for="students-file">ملف الطلاب</label>
            <input id="students-file" class="min-w-0 rounded-xl border border-slate-200 p-3" type="file" name="file" accept=".csv,.xlsx" required>
            @error('file') <p class="text-sm font-bold text-red-700">{{ $message }}</p> @enderror
            <button class="rounded-xl bg-slate-900 px-5 py-3 font-bold text-white hover:bg-slate-800" type="submit">استيراد إلى الصف</button>
        </form>
    </div>

    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm">
        <h2 class="text-xl font-black">طلاب الصف <span class="text-base font-bold text-slate-500">({{ $students->total() }})</span></h2>
        <div class="mt-4 divide-y divide-slate-100">
            @forelse($students as $student)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <span class="font-bold">{{ $student->name }}</span>
                    <div class="flex items-center gap-4">
                        <a class="text-sm font-bold text-violet-700" href="{{ route('teacher.classrooms.students.edit', [$classroom, $student]) }}">تعديل</a>
                        <form method="POST" action="{{ route('teacher.classrooms.students.destroy', [$classroom, $student]) }}" data-confirm="إزالة الطالب من هذا الصف؟">
                            @csrf @method('DELETE')
                            <button class="text-sm font-bold text-red-700" type="submit">إزالة من الصف</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="py-4 text-slate-500">لا يوجد طلاب بعد. أضف أول طالب يدويًا أو استورد ملفًا.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $students->links() }}</div>
    </section>
@endsection
