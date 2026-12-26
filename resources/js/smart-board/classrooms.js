export function classroomNames(students) {
  return Array.isArray(students)
    ? students.map((student) => typeof student?.name === "string" ? student.name.trim() : "").filter(Boolean)
    : [];
}

export function setupClassroomPicker({ dialog, routes, onImport }) {
  const search = dialog.querySelector("[data-classroom-search]");
  const list = dialog.querySelector("[data-classroom-list]");
  const status = dialog.querySelector("[data-classroom-status]");
  const preview = dialog.querySelector("[data-classroom-preview]");
  const confirm = dialog.querySelector("[data-classroom-confirm]");
  const more = dialog.querySelector("[data-classroom-more]");
  const retry = dialog.querySelector("[data-classroom-retry]");
  let listRequest;
  let rosterRequest;
  let searchTimer;
  let nextPage;
  let selected;
  let target;
  let opener;
  let retryAction;

  dialog.querySelector("[data-classroom-close]").addEventListener("click", () => dialog.close());
  dialog.addEventListener("close", () => {
    clearTimeout(searchTimer);
    listRequest?.abort();
    rosterRequest?.abort();
    opener?.focus();
  });

  async function request(url, controller) {
    const response = await fetch(url, { credentials: "same-origin", headers: { Accept: "application/json" }, signal: controller.signal });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(response.status === 401 ? "انتهت جلسة الدخول. سجّل الدخول ثم حاول مجددًا." : Object.values(payload.errors || {}).flat()[0] || payload.message || "تعذر تحميل الصفوف. حاول مجددًا.");
    return payload;
  }

  function clearSelection() {
    rosterRequest?.abort();
    selected = null;
    confirm.disabled = true;
    preview.hidden = true;
    list.querySelectorAll("button").forEach((button) => button.setAttribute("aria-pressed", "false"));
  }

  async function loadClassrooms(append = false) {
    listRequest?.abort();
    const controller = new AbortController();
    listRequest = controller;
    if (!append) {
      clearSelection();
      list.replaceChildren();
    }
    more.hidden = true;
    retry.hidden = true;
    list.setAttribute("aria-busy", "true");
    status.textContent = "جارٍ تحميل صفوفك…";
    const url = new URL(append ? nextPage : routes.classrooms, window.location.href);
    if (!append && search.value.trim()) url.searchParams.set("search", search.value.trim());
    try {
      const payload = await request(url, controller);
      if (controller.signal.aborted || !dialog.open) return;
      for (const classroom of payload.data || []) {
        if (classroom.deleted) continue;
        const button = document.createElement("button");
        button.type = "button";
        button.setAttribute("aria-pressed", "false");
        const name = document.createElement("strong");
        name.textContent = classroom.name;
        const count = document.createElement("span");
        count.textContent = `${classroom.students_count} طالب`;
        button.append(name, count);
        button.addEventListener("click", () => selectClassroom(classroom, button));
        list.append(button);
      }
      nextPage = payload.next_page_url || null;
      more.hidden = !nextPage;
      status.textContent = list.children.length ? "اختر صفًا لمعاينة طلابه." : search.value.trim() ? "لا توجد صفوف بهذا الاسم. جرّب بحثًا آخر." : "لا توجد صفوف بعد. أنشئ صفك من «إدارة صفوفي»، ثم أعد المحاولة.";
      if (!list.children.length && !search.value.trim()) {
        retryAction = () => loadClassrooms();
        retry.hidden = false;
      }
    } catch (error) {
      if (controller.signal.aborted) return;
      status.textContent = error.message;
      retryAction = () => loadClassrooms(append);
      retry.hidden = false;
    } finally {
      if (!controller.signal.aborted) list.setAttribute("aria-busy", "false");
    }
  }

  async function selectClassroom(classroom, button) {
    clearSelection();
    const controller = new AbortController();
    rosterRequest = controller;
    button.setAttribute("aria-pressed", "true");
    retry.hidden = true;
    status.textContent = `جارٍ تحميل طلاب «${classroom.name}»…`;
    try {
      const payload = await request(routes.classroomRoster.replace("__CLASSROOM__", encodeURIComponent(classroom.id)), controller);
      if (controller.signal.aborted || !dialog.open) return;
      const names = classroomNames(payload.data?.students);
      if (!names.length) {
        status.textContent = "هذا الصف لا يحتوي طلابًا بعد. أضف طلابًا من إدارة صفوفي أو اختر صفًا آخر.";
        return;
      }
      if (names.length > 2000) throw new Error("هذا الصف يتجاوز حد النشاط (2000 طالب). اختر صفًا أصغر.");
      selected = { name: payload.data.name, names };
      dialog.querySelector("[data-classroom-preview-title]").textContent = `${selected.name} · ${names.length} طالب`;
      const chips = dialog.querySelector("[data-classroom-students]");
      chips.replaceChildren();
      names.slice(0, 40).forEach((name) => {
        const chip = document.createElement("span");
        chip.textContent = name;
        chips.append(chip);
      });
      if (names.length > 40) {
        const remainder = document.createElement("span");
        remainder.textContent = `و${names.length - 40} طالبًا آخر`;
        chips.append(remainder);
      }
      preview.hidden = false;
      confirm.disabled = false;
      status.textContent = "الصف جاهز. اضغط «استخدام الصف» لتأكيد الاستيراد.";
    } catch (error) {
      if (controller.signal.aborted) return;
      status.textContent = error.message;
      retryAction = () => selectClassroom(classroom, button);
      retry.hidden = false;
    }
  }

  search?.addEventListener("input", () => {
    clearTimeout(searchTimer);
    listRequest?.abort();
    clearSelection();
    list.replaceChildren();
    more.hidden = true;
    retry.hidden = true;
    status.textContent = "جارٍ البحث…";
    searchTimer = window.setTimeout(() => loadClassrooms(), 250);
  });
  more?.addEventListener("click", () => loadClassrooms(true));
  retry?.addEventListener("click", () => retryAction?.());
  confirm?.addEventListener("click", () => {
    if (!selected) return;
    const activity = dialog.querySelector('[name="classroom_activity"]:checked')?.value || "randomizer";
    if (onImport({ ...selected, target, activity }) !== false) dialog.close();
  });

  return {
    open(widgetId = null) {
      target = widgetId;
      opener = document.activeElement;
      dialog.showModal();
      if (!search || !routes.classrooms) return;
      search.value = "";
      dialog.querySelector("[data-classroom-destination]").hidden = Boolean(target);
      loadClassrooms();
      search.focus();
    }
  };
}
