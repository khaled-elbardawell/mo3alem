@extends('admin.layouts.admin')

@section('title', 'تعديل حساب')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-black text-violet-600">إدارة الحسابات</p>
            <h1 class="mt-1 text-3xl font-black tracking-tight sm:text-4xl">تعديل {{ $user->isAdmin() ? 'مدير' : 'معلم' }}</h1>
            <p class="mt-2 text-slate-500">{{ $user->email }}</p>
        </div>
        <a class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-violet-200 bg-white px-4 font-bold text-violet-700 hover:bg-violet-50" href="{{ route('admin.users.index', ['tab' => $user->isAdmin() ? 'admins' : 'teachers']) }}">
            <i class="fa-solid fa-arrow-right"></i>
            {{ $user->isAdmin() ? 'المديرون' : 'المعلمون' }}
        </a>
    </div>

    <form class="mt-7 grid max-w-3xl gap-5 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-7" method="POST" action="{{ route('admin.users.update', $user) }}">
        @csrf @method('PUT')
        <div class="grid gap-5 sm:grid-cols-2">
            <label class="grid gap-2 text-sm font-bold text-slate-700">الاسم<input class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="name" value="{{ old('name', $user->name) }}" required></label>
            <label class="grid gap-2 text-sm font-bold text-slate-700">البريد<input class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
            <label class="grid gap-2 text-sm font-bold text-slate-700">الصلاحية<select class="min-h-12 rounded-xl border border-slate-200 bg-white px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="role">@if($user->role->value === 'user')<option value="user" @selected(old('role', $user->role->value) === 'user')>حساب طالب قديم</option>@endif<option value="teacher" @selected(old('role', $user->role->value) === 'teacher')>معلم</option><option value="admin" @selected(old('role', $user->role->value) === 'admin')>مدير</option></select></label>
            <label class="grid gap-2 text-sm font-bold text-slate-700">الحالة<select class="min-h-12 rounded-xl border border-slate-200 bg-white px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="status"><option value="active" @selected(old('status', $user->status->value) === 'active')>نشط</option><option value="suspended" @selected(old('status', $user->status->value) === 'suspended')>معلق</option></select></label>
        </div>
        <fieldset class="grid gap-5 sm:grid-cols-2">
            <legend class="mb-3 text-sm font-bold text-slate-700">تعيين كلمة مرور جديدة (اختياري)</legend>
            <x-general.password-field label="كلمة المرور الجديدة" field-class="grid gap-2 text-sm font-bold text-slate-700" class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="password" autocomplete="new-password" minlength="8" />
            <x-general.password-field label="تأكيد كلمة المرور" field-class="grid gap-2 text-sm font-bold text-slate-700" class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="password_confirmation" autocomplete="new-password" minlength="8" />
            <p class="text-sm leading-7 text-slate-500 sm:col-span-2">اترك الحقلين فارغين للإبقاء على كلمة المرور الحالية. عند تغييرها، شارك كلمة المرور الجديدة مع صاحب الحساب مباشرة.</p>
        </fieldset>
        <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900">
            <i class="fa-solid fa-triangle-exclamation mt-1"></i>
            <p>لا يُطلب تأكيد البريد الإلكتروني. تغيير كلمة المرور أو تعليق الحساب ينهي جلساته الحالية.</p>
        </div>
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a class="min-h-12 rounded-xl border border-slate-200 px-6 py-3 text-center font-bold text-slate-600 hover:bg-slate-50" href="{{ route('admin.users.index', ['tab' => $user->isAdmin() ? 'admins' : 'teachers']) }}">إلغاء</a>
            <button class="min-h-12 rounded-xl bg-violet-700 px-7 font-black text-white hover:bg-violet-800" type="submit">حفظ التغييرات</button>
        </div>
    </form>
@endsection
