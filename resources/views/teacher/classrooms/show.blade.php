@extends('teacher.layouts.teacher')
@section('title', $classroom->name)
@section('content')
    @php
        $maximumStudents = (int) config('teacher.resource_limits.students_per_classroom');
        $classroomIsFull = $classroom->students_count >= $maximumStudents;
    @endphp
    <a class="mb-4 inline-flex min-h-10 items-center gap-2 text-sm font-bold text-slate-500 hover:text-violet-700" href="{{ route('teacher.classrooms.index') }}"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i>كل الصفوف</a>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div><h1 class="text-2xl font-extrabold sm:text-3xl">{{ $classroom->name }}</h1><p class="mt-2 text-sm text-slate-500">{{ $classroom->students_count }} طالبًا من أصل {{ $maximumStudents }}</p></div>
        <a class="teacher-button" href="{{ route('teacher.typing.create', ['classroom' => $classroom->id]) }}"><i class="fa-solid fa-keyboard" aria-hidden="true"></i>تحدّي طباعة</a>
    </div>

    @if($classroomIsFull)
        <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-7 text-amber-900" role="status">وصل الصف إلى الحد الأقصى ({{ $maximumStudents }} طالبًا). أزل طالبًا من الصف لتتمكن من إضافة طالب جديد.</p>
    @endif

    <details class="mt-6 rounded-xl border border-slate-200 bg-white" @if($errors->has('name') || $errors->has('file') || $classroom->students_count === 0) open @endif>
        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-5 font-bold text-violet-700 [&::-webkit-details-marker]:hidden"><span><i class="fa-solid fa-plus ms-2" aria-hidden="true"></i>إضافة طلاب</span><i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i></summary>
        <div class="grid gap-6 border-t border-slate-100 p-5 md:grid-cols-2">
            <form class="grid content-start gap-3" method="POST" action="{{ route('teacher.classrooms.students.store', $classroom) }}">
                @csrf
                <h2 class="font-bold">إضافة طالب يدويًا</h2>
                <label class="grid gap-2 text-sm text-slate-600" for="student-name">اسم الطالب<input id="student-name" class="teacher-input" name="name" value="{{ old('name') }}" placeholder="اسم الطالب" maxlength="120" required @disabled($classroomIsFull)></label>
                @error('name')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                <button class="teacher-button teacher-button-primary justify-self-start disabled:opacity-50" type="submit" @disabled($classroomIsFull)>إضافة الطالب</button>
            </form>
            <form class="grid min-w-0 content-start gap-3" method="POST" action="{{ route('teacher.classrooms.import', $classroom) }}" enctype="multipart/form-data">
                @csrf
                <h2 class="font-bold">استيراد طلاب من ملف</h2>
                <p class="text-xs leading-5 text-slate-500">CSV أو Excel (XLSX)، حتى 2 MB. ضع الأسماء في العمود الأول، بحد {{ $maximumStudents }} طالبًا للصف كاملًا.</p>
                <label class="sr-only" for="students-file">ملف الطلاب</label>
                <input id="students-file" class="teacher-input" type="file" name="file" accept=".csv,.xlsx" required @disabled($classroomIsFull)>
                @error('file')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                <button class="teacher-button justify-self-start disabled:opacity-50" type="submit" @disabled($classroomIsFull)>استيراد إلى الصف</button>
            </form>
        </div>
    </details>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white" aria-labelledby="students-title">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
            <h2 id="students-title" class="font-extrabold">طلاب الصف <span class="text-sm font-medium text-slate-400">({{ $students->total() }})</span></h2>
            <form class="flex w-full flex-wrap gap-2 sm:w-auto" method="GET" action="{{ route('teacher.classrooms.show', $classroom) }}">
                <label class="min-w-0 flex-1"><span class="sr-only">ابحث عن طالب</span><input class="teacher-input" type="search" name="search" value="{{ $search }}" placeholder="ابحث عن طالب…" maxlength="120"></label>
                <button class="teacher-button" type="submit">بحث</button>
                @if($search !== '')<a class="teacher-button" href="{{ route('teacher.classrooms.show', $classroom) }}">مسح</a>@endif
            </form>
        </div>
        <table class="teacher-table">
            <thead><tr><th scope="col">اسم الطالب</th><th scope="col"><span class="sr-only">الإجراءات</span></th></tr></thead>
            <tbody>
                @forelse($students as $student)
                    <tr><td><span class="me-3 text-xs text-slate-400">{{ $students->firstItem() + $loop->index }}</span><span class="font-bold">{{ $student->name }}</span></td>
                        <td><div class="flex items-start justify-end gap-2">
                            <a class="teacher-row-action" href="{{ route('teacher.classrooms.students.edit', [$classroom, $student]) }}" aria-label="تعديل {{ $student->name }}">تعديل</a>
                            <details class="teacher-row-menu"><summary aria-label="خيارات {{ $student->name }}" class="grid size-10 cursor-pointer list-none place-items-center rounded-lg text-slate-500 hover:bg-slate-100 [&::-webkit-details-marker]:hidden"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary><div class="teacher-row-menu-content">
                                <form method="POST" action="{{ route('teacher.classrooms.students.destroy', [$classroom, $student]) }}" data-confirm="إزالة «{{ $student->name }}» من هذا الصف؟">@csrf @method('DELETE')<button class="text-red-700" type="submit">إزالة من الصف</button></form>
                            </div></details>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="py-10 text-center text-slate-500">{{ $search !== '' ? 'لا يوجد طلاب مطابقون للبحث.' : 'لا يوجد طلاب بعد. أضف أول طالب يدويًا أو استورد ملفًا.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($students->hasPages())<div class="border-t border-slate-100 p-4">{{ $students->links() }}</div>@endif
    </section>
@endsection
