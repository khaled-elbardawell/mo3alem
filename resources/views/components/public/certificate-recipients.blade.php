<section class="certificate-recipients" aria-labelledby="certificateRecipientsTitle">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-black text-slate-900" id="certificateRecipientsTitle">لكل طالب، لحظة يستحقها</h2>
            <p class="mt-1 text-xs leading-5 text-slate-500">تصميم واحد، وأسماء تتغيّر تلقائيًا. ابدأ بالطلاب ثم أضف لمستك.</p>
        </div>
        <div class="flex rounded-xl bg-slate-100 p-1" aria-label="نوع الشهادة">
            <button class="certificate-mode" type="button" data-certificate-mode="single" aria-pressed="true">شهادة فردية</button>
            <button class="certificate-mode" type="button" data-certificate-mode="batch" aria-pressed="false">شهادات جماعية</button>
        </div>
    </div>
    <div class="mt-3 grid gap-3" id="certificateSingleFields">
        <label class="grid min-w-0 flex-1 gap-1 text-xs font-bold text-slate-600" for="certificateStudentName">اسم الطالب/ـة
            <input class="certificate-field w-full" id="certificateStudentName" type="text" maxlength="150" placeholder="اكتب الاسم ليظهر على الشهادة" autocomplete="off">
        </label>
        <button class="certificate-secondary" type="button" data-insert-student-variable>إضافة متغيّر اسم الطالب</button>
    </div>
    <div id="certificateBatchFields" hidden>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <button class="certificate-primary" id="certificateImportClassroomBtn" type="button"><i class="fa-solid fa-users" aria-hidden="true"></i> استيراد صف</button>
            <button class="certificate-secondary" id="certificatePasteNamesBtn" type="button">كتابة أو لصق أسماء</button>
            <button class="certificate-secondary" type="button" data-insert-student-variable>إضافة متغيّر اسم الطالب</button>
            <span class="text-xs font-bold text-slate-500" id="certificateRosterSummary" role="status">لم تُضف طلابًا بعد</span>
        </div>
        <details class="mt-3 rounded-xl border border-slate-200 p-3" id="certificateRosterDetails" hidden>
            <summary class="cursor-pointer text-sm font-bold text-slate-700">اختيار الطلاب للشهادات <span id="certificateSelectedCount" class="text-violet-700"></span></summary>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <label class="min-w-0 flex-1"><span class="sr-only">بحث عن طالب</span><input class="certificate-field w-full" id="certificateRecipientSearch" type="search" placeholder="ابحث عن طالب…"></label>
                <button class="certificate-secondary" id="certificateSelectAllBtn" type="button">تحديد الكل</button>
                <button class="certificate-secondary" id="certificateSelectNoneBtn" type="button">إلغاء التحديد</button>
            </div>
            <div class="mt-2 grid max-h-52 gap-1 overflow-y-auto" id="certificateRecipientList"></div>
            <p class="mt-2 text-xs text-slate-500">تُحفظ الأسماء في مسودة هذا المتصفح فقط؛ حفظ التصميم في حسابك لا يحفظ قائمة الطلاب.</p>
        </details>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3" id="certificateRecipientPreview" hidden>
        <span class="text-xs font-bold text-slate-500">تعاين الآن</span>
        <button class="certificate-icon-button" id="certificatePreviousStudentBtn" type="button" aria-label="الطالب السابق">→</button>
        <label class="min-w-0 flex-1"><span class="sr-only">الطالب في المعاينة</span><select class="certificate-field w-full" id="certificatePreviewStudent"></select></label>
        <button class="certificate-icon-button" id="certificateNextStudentBtn" type="button" aria-label="الطالب التالي">←</button>
        <button class="certificate-primary" id="certificateBatchExportBtn" type="button">تصدير الشهادات</button>
    </div>
    <p class="mt-2 text-xs font-bold text-amber-800" id="certificateVariableWarning" role="status" hidden>التصميم لا يحتوي متغيّر اسم الطالب. أضفه ليظهر اسم مختلف على كل شهادة.</p>
</section>

