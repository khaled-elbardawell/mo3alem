@extends('teacher.layouts.teacher')

@section('title', 'تعديل الطالب')

@section('content')
    <h1 class="text-3xl font-black">تعديل الطالب</h1>
    <p class="mt-2 text-slate-500">{{ $classroom->name }}</p>

    <form class="mt-6 grid max-w-xl gap-4 rounded-2xl bg-white p-6 shadow-sm" method="POST" action="{{ route('teacher.classrooms.students.update', [$classroom, $student]) }}">
        @csrf @method('PUT')
        <label class="grid gap-2 font-bold" for="student-name">الاسم
            <input id="student-name" class="rounded-xl border border-slate-200 px-4 py-3" name="name" value="{{ old('name', $student->name) }}" maxlength="120" required>
        </label>
        @error('name') <p class="text-sm font-bold text-red-700">{{ $message }}</p> @enderror
        <div class="flex gap-3">
            <button class="rounded-xl bg-violet-700 px-6 py-3 font-black text-white" type="submit">حفظ</button>
            <a class="rounded-xl border border-slate-200 px-6 py-3" href="{{ route('teacher.classrooms.show', $classroom) }}">إلغاء</a>
        </div>
    </form>
@endsection
