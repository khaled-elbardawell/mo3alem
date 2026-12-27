@extends('admin.layouts.admin')

@section('title', 'إضافة معلم')

@section('content')
    <h1 class="text-3xl font-black">إضافة معلم</h1>
    <p class="mt-2 text-slate-500">سيصل المعلم رابط لتعيين كلمة المرور ثم تفعيل بريده الإلكتروني.</p>
    <form class="mt-6 grid max-w-2xl gap-4 rounded-2xl bg-white p-6 shadow-sm" method="POST" action="{{ route('admin.teachers.store') }}">
        @csrf
        <label class="grid gap-2 font-bold">الاسم<input class="rounded-xl border border-slate-200 px-4 py-3" name="name" value="{{ old('name') }}" required></label>
        <label class="grid gap-2 font-bold">البريد الإلكتروني<input class="rounded-xl border border-slate-200 px-4 py-3" type="email" name="email" value="{{ old('email') }}" required></label>
        <div class="flex gap-3"><button class="rounded-xl bg-violet-700 px-6 py-3 font-black text-white" type="submit">إنشاء وإرسال دعوة</button><a class="rounded-xl border border-slate-200 px-6 py-3" href="{{ route('admin.users.index', ['tab' => 'teachers']) }}">إلغاء</a></div>
    </form>
@endsection
