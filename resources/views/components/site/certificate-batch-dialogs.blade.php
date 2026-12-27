@props(['config'])

<dialog class="certificate-dialog" id="certificateNamesDialog" aria-labelledby="certificateNamesTitle">
    <form method="dialog" class="flex items-center justify-between gap-3"><h2 id="certificateNamesTitle" class="text-xl font-black">أسماء تستحق التقدير</h2><button class="certificate-icon-button" aria-label="إغلاق">×</button></form>
    <p class="mt-2 text-sm leading-6 text-slate-500">اكتب اسمًا في كل سطر، أو الصق عمود الأسماء من Excel. ستستبدل هذه الأسماء قائمة الطلاب الحالية، دون تغيير صفوفك.</p>
    <label class="mt-4 grid gap-2 text-sm font-bold">أسماء الطلاب<textarea class="certificate-field min-h-52" id="certificateNamesInput" maxlength="302000" placeholder="سارة أحمد&#10;محمد خالد&#10;ليان عمر"></textarea></label>
    <p class="mt-2 text-sm text-red-700" id="certificateNamesError" role="alert"></p>
    <button class="certificate-primary mt-4 w-full" id="certificateApplyNamesBtn" type="button">استخدام الأسماء</button>
</dialog>

<dialog class="certificate-dialog" id="certificateClassroomDialog" aria-labelledby="certificateClassroomTitle">
    <div class="flex items-center justify-between gap-3"><h2 id="certificateClassroomTitle" class="text-xl font-black">شهادات لصفك، بخطوة واحدة</h2><button class="certificate-icon-button" type="button" data-classroom-close aria-label="إغلاق">×</button></div>
    @if ($config['routes']['classrooms'])
        <p class="mt-2 text-sm leading-6 text-slate-500">اختر صفًا وعاين أسماءه. «استخدام الصف» يستبدل قائمة الشهادات الحالية فقط.</p>
        <label class="mt-4 grid gap-2 text-sm font-bold">ابحث عن صف<input class="certificate-field" type="search" data-classroom-search maxlength="120" placeholder="اسم الصف…"></label>
        <p class="my-3 text-sm text-slate-500" data-classroom-status role="status" aria-live="polite"></p>
        <div class="certificate-classroom-list" data-classroom-list></div>
        <button class="certificate-secondary mt-2" type="button" data-classroom-more hidden>عرض المزيد من الصفوف</button>
        <button class="certificate-secondary mt-2" type="button" data-classroom-retry hidden>إعادة المحاولة</button>
        <section class="my-3 rounded-xl bg-violet-50 p-3 text-sm" data-classroom-preview hidden><strong data-classroom-preview-title></strong><div class="certificate-student-chips mt-2" data-classroom-students></div></section>
        <div data-classroom-destination hidden></div>
        <div class="mt-4 flex flex-wrap gap-2">
            <button class="certificate-primary flex-1" type="button" data-classroom-confirm disabled>استخدام الصف</button>
            <a class="certificate-secondary" href="{{ route('teacher.classrooms.index') }}" target="_blank" rel="noopener">إدارة صفوفي</a>
        </div>
    @else
        <p class="my-5 text-sm leading-7 text-slate-600">{{ $config['authenticated'] ? 'استيراد الصفوف متاح لحسابات المعلمين.' : 'سجّل الدخول للوصول إلى صفوفك وطلابك.' }} يمكنك الآن إنشاء شهادات جماعية بكتابة الأسماء أو لصقها.</p>
        @guest
            <a class="certificate-primary" id="certificateClassroomLoginLink" href="{{ $config['routes']['login'] }}">تسجيل الدخول واستيراد صف</a>
        @endguest
    @endif
</dialog>

<dialog class="certificate-dialog" id="certificateExportDialog" aria-labelledby="certificateExportTitle">
    <div class="flex items-center justify-between gap-3"><div><p class="text-xs font-bold text-violet-600">اللمسة الأخيرة</p><h2 id="certificateExportTitle" class="mt-1 text-xl font-black">شهادات جاهزة للتسليم</h2></div><button class="certificate-icon-button" id="certificateCloseExportBtn" type="button" aria-label="إغلاق">×</button></div>
    <p class="mt-3 rounded-xl bg-violet-50 p-3 text-sm font-bold text-violet-900" id="certificateExportSummary"></p>
    <fieldset class="mt-4 grid gap-2" id="certificateExportOptions">
        <legend class="mb-2 text-sm font-bold">اختر صيغة التصدير</legend>
        <label class="certificate-export-choice"><input type="radio" name="certificate_export_format" value="pdf" checked><span><strong>PDF للطباعة</strong><small>صفحة A4 لكل طالب، بجودة 300 dpi</small></span><span class="certificate-format-badge">PDF</span></label>
        <label class="certificate-export-choice"><input type="radio" name="certificate_export_format" value="png"><span><strong>صور عالية الدقة</strong><small>صورة PNG مستقلة لكل طالب</small></span><span class="certificate-format-badge">PNG</span></label>
    </fieldset>
    <p class="mt-3 text-xs leading-6 text-slate-500" id="certificateExportHint">تُجمع الشهادات الجماعية في ملف ZIP، وتُسمّى الملفات بأسماء الطلاب. حتى 200 شهادة في الدفعة.</p>
    <progress class="mt-4 h-2 w-full accent-violet-600" id="certificateExportProgress" max="1" value="0" hidden></progress>
    <p class="mt-2 min-h-6 text-sm font-bold text-slate-600" id="certificateExportStatus" role="status" aria-live="polite"></p>
    <div class="mt-3 flex gap-2"><button class="certificate-primary flex-1" id="certificateStartExportBtn" type="button">تنزيل الشهادات</button><button class="certificate-secondary" id="certificateCancelExportBtn" type="button" hidden>إلغاء التصدير</button></div>
</dialog>
