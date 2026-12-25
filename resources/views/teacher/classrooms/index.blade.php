@extends('layouts.teacher')

@section('title', 'صفوفي')

@section('content')
    <section data-classroom-index data-create-url="{{ route('teacher.classrooms.store') }}" data-reopen="{{ $errors->has('name') ? old('form_context') : '' }}" data-reopen-id="{{ old('classroom_id') }}">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-black tracking-tight">صفوفي</h1>
                <p class="mt-2 text-slate-500">أنشئ صفًا، ثم افتحه لإضافة طلابه يدويًا أو استيرادهم من ملف.</p>
            </div>
            <button class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-violet-700 px-5 font-black text-white shadow-sm hover:bg-violet-800" type="button" data-classroom-create>
                <i class="fa-solid fa-plus" aria-hidden="true"></i> إضافة صف
            </button>
        </div>

        <form class="mt-7 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" method="GET" action="{{ route('teacher.classrooms.index') }}">
            <label class="grid min-w-56 flex-1 gap-2 text-sm font-bold text-slate-700" for="classroom-search">
                ابحث عن صف
                <input id="classroom-search" class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" type="search" name="search" value="{{ $search }}" placeholder="اسم الصف">
            </label>
            <button class="min-h-12 rounded-xl bg-slate-900 px-6 font-bold text-white hover:bg-slate-800" type="submit">بحث</button>
            @if($search !== '')
                <a class="inline-flex min-h-12 items-center rounded-xl border border-slate-200 px-4 font-bold text-slate-600 hover:bg-slate-50" href="{{ route('teacher.classrooms.index') }}">مسح البحث</a>
            @endif
        </form>

        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-right text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="p-4 font-black" scope="col">اسم الصف</th>
                            <th class="p-4 font-black" scope="col">عدد الطلاب</th>
                            <th class="p-4 font-black" scope="col">الحالة</th>
                            <th class="p-4 font-black" scope="col">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($classrooms as $classroom)
                            <tr class="{{ $classroom->trashed() ? 'bg-red-50/40' : 'hover:bg-violet-50/40' }}">
                                <td class="p-4 font-black">
                                    @if($classroom->trashed())
                                        {{ $classroom->name }}
                                    @else
                                        <a class="text-violet-700 hover:underline" href="{{ route('teacher.classrooms.show', $classroom) }}">{{ $classroom->name }}</a>
                                    @endif
                                </td>
                                <td class="p-4 text-slate-600">{{ number_format($classroom->students_count) }}</td>
                                <td class="p-4">
                                    <span @class([
                                        'rounded-full px-3 py-1 font-bold',
                                        'bg-red-100 text-red-700' => $classroom->trashed(),
                                        'bg-emerald-100 text-emerald-700' => ! $classroom->trashed(),
                                    ])>{{ $classroom->trashed() ? 'محذوف' : 'نشط' }}</span>
                                </td>
                                <td class="p-4">
                                    @if($classroom->trashed())
                                        <form method="POST" action="{{ route('teacher.classrooms.restore', $classroom) }}">
                                            @csrf @method('PATCH')
                                            <button class="rounded-lg bg-emerald-50 px-3 py-2 font-bold text-emerald-700 hover:bg-emerald-100" type="submit">استعادة</button>
                                        </form>
                                    @else
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a class="rounded-lg bg-violet-50 px-3 py-2 font-bold text-violet-700 hover:bg-violet-100" href="{{ route('teacher.classrooms.show', $classroom) }}">الطلاب</a>
                                            <button class="rounded-lg bg-slate-100 px-3 py-2 font-bold text-slate-700 hover:bg-slate-200" type="button" data-classroom-edit data-classroom-id="{{ $classroom->id }}" data-action="{{ route('teacher.classrooms.update', $classroom) }}" data-name="{{ $classroom->name }}">تعديل</button>
                                            <form method="POST" action="{{ route('teacher.classrooms.destroy', $classroom) }}" data-confirm="حذف هذا الصف؟ يمكنك استعادته لاحقًا مع طلابه.">
                                                @csrf @method('DELETE')
                                                <button class="rounded-lg bg-red-50 px-3 py-2 font-bold text-red-700 hover:bg-red-100" type="submit">حذف</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="p-10 text-center text-slate-500" colspan="4">{{ $search !== '' ? 'لا توجد صفوف مطابقة للبحث.' : 'لا توجد صفوف بعد. اضغط «إضافة صف» للبدء.' }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-6">{{ $classrooms->links() }}</div>

        <dialog class="fixed inset-0 m-auto w-[min(calc(100%_-_2rem),480px)] rounded-3xl border-0 bg-white p-0 text-right shadow-[0_30px_100px_rgba(15,23,42,0.3)] backdrop:bg-slate-950/50" data-classroom-dialog aria-labelledby="classroom-dialog-title">
            <form class="grid gap-5 p-6" method="POST" action="{{ route('teacher.classrooms.store') }}" data-classroom-form>
                @csrf
                <input type="hidden" name="_method" value="PUT" disabled data-classroom-method>
                <input type="hidden" name="form_context" value="create" data-classroom-context>
                <input type="hidden" name="classroom_id" value="" data-classroom-id>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="classroom-dialog-title" class="text-xl font-black" data-classroom-title>إضافة صف</h2>
                        <p class="mt-1 text-sm text-slate-500">أدخل اسمًا واضحًا للصف.</p>
                    </div>
                    <button class="grid size-9 shrink-0 place-items-center rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200" type="button" data-classroom-close aria-label="إغلاق النافذة"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>
                <label class="grid gap-2 font-bold" for="classroom-name">
                    اسم الصف
                    <input id="classroom-name" class="min-h-12 rounded-xl border border-slate-200 px-4 outline-none focus:border-violet-400 focus:ring-4 focus:ring-violet-100" name="name" value="{{ old('name') }}" maxlength="120" required data-classroom-name>
                </label>
                @error('name') <p class="text-sm font-bold text-red-700">{{ $message }}</p> @enderror
                <div class="flex gap-3">
                    <button class="min-h-12 rounded-xl bg-violet-700 px-6 font-black text-white hover:bg-violet-800" type="submit" data-classroom-submit>إضافة الصف</button>
                    <button class="min-h-12 rounded-xl border border-slate-200 px-5 font-bold text-slate-600 hover:bg-slate-50" type="button" data-classroom-close>إلغاء</button>
                </div>
            </form>
        </dialog>
    </section>
@endsection
