@extends('layouts.app')

@section('title', 'تعديل الصف')

@section('content')
    <h1 class="text-3xl font-black">تعديل الصف</h1>
    <form class="mt-6 grid max-w-xl gap-4 rounded-2xl bg-white p-6" method="POST" action="{{ route('teacher.classrooms.update', $classroom) }}">
        @csrf @method('PUT')
        <label class="grid gap-2 font-bold">اسم الصف<input class="rounded-xl border border-slate-200 px-4 py-3" name="name" value="{{ old('name', $classroom->name) }}" maxlength="120" required></label>
        <div class="flex gap-3"><button class="rounded-xl bg-violet-700 px-6 py-3 font-black text-white" type="submit">حفظ</button><a class="rounded-xl border border-slate-200 px-6 py-3" href="{{ route('teacher.classrooms.show', $classroom) }}">إلغاء</a></div>
    </form>
@endsection
