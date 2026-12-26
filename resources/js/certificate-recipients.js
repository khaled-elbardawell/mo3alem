import { setupClassroomPicker } from "./smart-board/classrooms.js";
import { STUDENT_VARIABLE, MAX_EXPORT_RECIPIENTS, parseRecipients, certificateFilename } from "./certificate-data.js";
import { CertificateZip, certificatePdf, encodeCertificateCanvas } from "./certificate-downloads.js";

export function setupCertificateRecipients({ config, getDesign, refresh, changed, insertVariable, renderCanvas, download, track }) {
  const byId = (id) => document.getElementById(id);
  const namesDialog = byId("certificateNamesDialog");
  const exportDialog = byId("certificateExportDialog");
  const exportStatus = byId("certificateExportStatus");
  const progress = byId("certificateExportProgress");
  const previewSelect = byId("certificatePreviewStudent");
  const search = byId("certificateRecipientSearch");
  const singleName = byId("certificateStudentName");
  let mode = "single";
  let roster = [];
  let classroomName = "";
  let activeIndex = 0;
  let exporting = false;
  let cancelled = false;
  let exportMode = "single";

  const activeName = () => mode === "batch" ? roster[activeIndex]?.name || "" : singleName.value.trim();
  const selected = () => roster.filter((student) => student.selected);
  const hasVariable = () => getDesign().elements.some((element) => element.text.includes(STUDENT_VARIABLE));

  function syncVariableWarning() {
    byId("certificateVariableWarning").hidden = hasVariable();
  }

  function renderList() {
    const list = byId("certificateRecipientList");
    list.replaceChildren();
    const query = search.value.trim().toLocaleLowerCase("ar");
    roster.forEach((student, index) => {
      if (query && !student.name.toLocaleLowerCase("ar").includes(query)) return;
      const row = document.createElement("div");
      row.className = "flex min-w-0 items-center gap-2 rounded-lg bg-slate-50 px-3 py-1";
      const checkbox = document.createElement("input");
      checkbox.type = "checkbox";
      checkbox.checked = student.selected;
      checkbox.className = "size-5 shrink-0 accent-violet-600";
      checkbox.setAttribute("aria-label", `تصدير شهادة ${student.name} (${index + 1})`);
      checkbox.addEventListener("change", () => {
        student.selected = checkbox.checked;
        syncCounts();
        changed();
      });
      const button = document.createElement("button");
      button.type = "button";
      button.className = "min-h-10 min-w-0 flex-1 truncate text-start text-sm font-bold text-slate-700";
      button.textContent = `${index + 1}. ${student.name}`;
      button.title = `معاينة شهادة ${student.name}`;
      button.addEventListener("click", () => setActive(index));
      row.append(checkbox, button);
      list.append(row);
    });
    if (!list.children.length) {
      const empty = document.createElement("p");
      empty.className = "p-3 text-sm text-slate-500";
      empty.textContent = "لا توجد أسماء تطابق البحث.";
      list.append(empty);
    }
  }

  function syncCounts() {
    byId("certificateSelectedCount").textContent = `(${selected().length} من ${roster.length})`;
    byId("certificateRosterSummary").textContent = roster.length ? `${classroomName || "قائمة الطلاب"} · ${roster.length} طالب` : "لم تُضف طلابًا بعد";
    byId("certificateBatchExportBtn").textContent = `تصدير ${selected().length} شهادة`;
    byId("certificateBatchExportBtn").disabled = !selected().length;
  }

  function setActive(index) {
    activeIndex = Math.max(0, Math.min(index, roster.length - 1));
    previewSelect.value = String(activeIndex);
    byId("certificatePreviousStudentBtn").disabled = activeIndex <= 0;
    byId("certificateNextStudentBtn").disabled = activeIndex >= roster.length - 1;
    refresh();
    changed();
  }

  function render() {
    document.querySelectorAll("[data-certificate-mode]").forEach((button) => button.setAttribute("aria-pressed", String(button.dataset.certificateMode === mode)));
    byId("certificateSingleFields").hidden = mode !== "single";
    byId("certificateBatchFields").hidden = mode !== "batch";
    byId("certificateRecipientPreview").hidden = mode !== "batch" || !roster.length;
    byId("certificateRosterDetails").hidden = !roster.length;
    previewSelect.replaceChildren();
    roster.forEach((student, index) => previewSelect.add(new Option(`${index + 1}. ${student.name}`, String(index))));
    previewSelect.value = String(activeIndex);
    byId("certificatePreviousStudentBtn").disabled = activeIndex <= 0;
    byId("certificateNextStudentBtn").disabled = activeIndex >= roster.length - 1;
    syncCounts();
    renderList();
    syncVariableWarning();
  }

  function useNames(names, title = "") {
    roster = names.map((name) => ({ name, selected: true }));
    classroomName = title;
    activeIndex = 0;
    mode = "batch";
    search.value = "";
    render();
    refresh();
    changed();
  }

  const picker = setupClassroomPicker({
    dialog: byId("certificateClassroomDialog"),
    routes: config.routes,
    onImport({ names, name }) {
      try { useNames(parseRecipients(names.join("\n")), name); }
      catch (error) {
        byId("certificateClassroomDialog").querySelector("[data-classroom-status]").textContent = error.message;
        return false;
      }
    }
  });
  byId("certificateImportClassroomBtn").addEventListener("click", () => picker.open("certificates"));
  byId("certificateClassroomLoginLink")?.addEventListener("click", () => changed(true));
  byId("certificatePasteNamesBtn").addEventListener("click", () => {
    byId("certificateNamesInput").value = roster.map((student) => student.name).join("\n");
    byId("certificateNamesError").textContent = "";
    namesDialog.showModal();
    byId("certificateNamesInput").focus();
  });
  byId("certificateApplyNamesBtn").addEventListener("click", () => {
    try {
      const names = parseRecipients(byId("certificateNamesInput").value);
      if (!names.length) throw new Error("أضف اسم طالب واحدًا على الأقل.");
      useNames(names);
      namesDialog.close();
    } catch (error) { byId("certificateNamesError").textContent = error.message; }
  });
  document.querySelectorAll("[data-certificate-mode]").forEach((button) => button.addEventListener("click", () => {
    mode = button.dataset.certificateMode;
    render();
    refresh();
    changed();
  }));
  document.querySelectorAll("[data-insert-student-variable]").forEach((button) => button.addEventListener("click", () => insertVariable(false)));
  byId("certificateBindStudentBtn").addEventListener("click", () => insertVariable(true));
  singleName.addEventListener("input", () => { refresh(); changed(); });
  search.addEventListener("input", renderList);
  byId("certificateSelectAllBtn").addEventListener("click", () => { roster.forEach((student) => student.selected = true); renderList(); syncCounts(); changed(); });
  byId("certificateSelectNoneBtn").addEventListener("click", () => { roster.forEach((student) => student.selected = false); renderList(); syncCounts(); changed(); });
  previewSelect.addEventListener("change", () => setActive(Number(previewSelect.value)));
  byId("certificatePreviousStudentBtn").addEventListener("click", () => setActive(activeIndex - 1));
  byId("certificateNextStudentBtn").addEventListener("click", () => setActive(activeIndex + 1));

  function openExport(single = false) {
    exportMode = single ? "single" : mode;
    const count = exportMode === "batch" ? selected().length : 1;
    byId("certificateExportSummary").textContent = exportMode === "batch" ? `${count} شهادة · ملف مستقل لكل طالب داخل ZIP` : `شهادة ${activeName() || "فردية"} · ملف جاهز للتنزيل`;
    byId("certificateStartExportBtn").textContent = exportMode === "batch" ? "تنزيل ملف ZIP" : "تنزيل الشهادة";
    exportStatus.textContent = "";
    progress.hidden = true;
    exportDialog.showModal();
  }

  function exportError(names) {
    if (!names.length) return "حدد طالبًا واحدًا على الأقل للتصدير.";
    if (names.length > MAX_EXPORT_RECIPIENTS) return `حدد حتى ${MAX_EXPORT_RECIPIENTS} طالب في كل دفعة، ثم صدّر بقية الطلاب في دفعة أخرى.`;
    if (exportMode === "batch" && !hasVariable()) return "أضف متغيّر اسم الطالب إلى التصميم قبل التصدير الجماعي.";
    if (hasVariable() && names.some((name) => !name.trim())) return "اكتب اسم الطالب قبل تنزيل الشهادة.";
    return null;
  }

  async function startExport() {
    if (exporting) return;
    const names = exportMode === "batch" ? selected().map((student) => student.name) : [activeName()];
    const validation = exportError(names);
    if (validation) { exportStatus.textContent = validation; return; }
    exporting = true;
    cancelled = false;
    byId("certificateStartExportBtn").disabled = true;
    byId("certificateExportOptions").disabled = true;
    byId("certificateCloseExportBtn").disabled = true;
    byId("certificateCancelExportBtn").hidden = false;
    progress.hidden = false;
    progress.max = names.length;
    progress.value = 0;
    const format = document.querySelector('[name="certificate_export_format"]:checked').value;
    let archive = exportMode === "batch" ? new CertificateZip() : null;
    let singleBlob;
    try {
      for (let index = 0; index < names.length; index++) {
        if (cancelled) break;
        exportStatus.textContent = `جارٍ تجهيز ${index + 1} من ${names.length} · ${names[index] || "الشهادة"}`;
        await new Promise((resolve) => setTimeout(resolve, 0));
        const canvas = await renderCanvas(names[index]);
        let blob;
        try {
          const encoded = await encodeCertificateCanvas(canvas, format === "pdf" ? "image/jpeg" : "image/png");
          blob = format === "pdf" ? certificatePdf(encoded, canvas.width, canvas.height) : encoded;
        } finally { canvas.width = canvas.height = 1; }
        if (cancelled) break;
        if (archive) await archive.add(certificateFilename(names[index], index, format), blob);
        else singleBlob = blob;
        progress.value = index + 1;
      }
      if (cancelled) {
        exportStatus.textContent = "تم إلغاء التصدير. لم يتم تنزيل ملفات؛ يمكنك المحاولة مجددًا.";
        return;
      }
      download(archive ? archive.finish() : singleBlob, archive ? "شهادات-الطلاب.zip" : certificateFilename(names[0], 0, format));
      track();
      exportStatus.textContent = `اكتمل تجهيز ${names.length} شهادة. تم إرسال الملف للتنزيل.`;
    } catch (error) { exportStatus.textContent = error.message || "تعذر التصدير. حاول مع عدد أقل من الطلاب."; }
    finally {
      archive = null;
      singleBlob = null;
      exporting = false;
      byId("certificateStartExportBtn").disabled = false;
      byId("certificateExportOptions").disabled = false;
      byId("certificateCloseExportBtn").disabled = false;
      byId("certificateCancelExportBtn").hidden = true;
    }
  }
  byId("certificateBatchExportBtn").addEventListener("click", () => openExport());
  byId("certificateStartExportBtn").addEventListener("click", startExport);
  byId("certificateCancelExportBtn").addEventListener("click", () => { cancelled = true; exportStatus.textContent = "جارٍ إلغاء التصدير…"; });
  byId("certificateCloseExportBtn").addEventListener("click", () => exportDialog.close());
  exportDialog.addEventListener("cancel", (event) => { if (exporting) { event.preventDefault(); cancelled = true; } });
  window.addEventListener("beforeunload", (event) => { if (exporting) { event.preventDefault(); event.returnValue = ""; } });

  return {
    activeName, openExport, syncVariableWarning,
    getState: () => ({ mode, singleName: singleName.value, roster, classroomName, activeIndex }),
    restore(state) {
      if (state) {
        mode = state.mode === "batch" ? "batch" : "single";
        singleName.value = String(state.singleName || "").slice(0, 150);
        roster = Array.isArray(state.roster) ? state.roster.slice(0, 2000).filter((student) => typeof student?.name === "string" && student.name.trim()).map((student) => ({ name: student.name.slice(0, 150), selected: student.selected !== false })) : [];
        classroomName = String(state.classroomName || "");
        activeIndex = Math.max(0, Math.min(Number(state.activeIndex) || 0, roster.length - 1));
      }
      render();
    }
  };
}
