@extends('general.layouts.auth')

@section('title', 'تعيين كلمة مرور المعلم')

@section('content')
    <h1 class="text-2xl font-black">تعيين كلمة المرور</h1>
    <p class="mt-2 text-sm text-slate-500">أكمل دعوة المعلم باختيار كلمة مرور لحسابك.</p>
    <form class="mt-6 grid gap-4" method="POST" action="{{ route('teacher-invitations.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">
        <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700">{{ $email }}</p>
        <label class="grid gap-2 font-bold">
            كلمة المرور الجديدة
            <input class="rounded-xl border border-slate-200 px-4 py-3 outline-none focus:border-violet-500 focus:ring-4 focus:ring-violet-100" type="password" name="password" required autocomplete="new-password">
        </label>
        <label class="grid gap-2 font-bold">
            تأكيد كلمة المرور
            <input class="rounded-xl border border-slate-200 px-4 py-3 outline-none focus:border-violet-500 focus:ring-4 focus:ring-violet-100" type="password" name="password_confirmation" required autocomplete="new-password">
        </label>
        <button class="rounded-xl bg-violet-700 px-5 py-3 font-black text-white hover:bg-violet-800" type="submit">حفظ كلمة المرور</button>
    </form>
@endsection
