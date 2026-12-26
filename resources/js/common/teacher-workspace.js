const root = document.querySelector("[data-teacher-workspace]");

if (root) {
  const routes = JSON.parse(root.dataset.config || "{}");
  const dialog = root.querySelector("[data-workspace-dialog]");
  const opener = root.querySelector("[data-workspace-open]");
  const status = root.querySelector("[data-workspace-status]");
  const classrooms = root.querySelector("[data-workspace-classrooms]");
  const detail = root.querySelector("[data-workspace-classroom-detail]");
  const students = root.querySelector("[data-workspace-students]");
  const more = root.querySelector("[data-workspace-more]");
  let selected = null;
  let roster = [];
  let nextPage = null;

  const routeFor = (template, classroomId, studentId) => template
    .replace("__CLASSROOM__", String(classroomId))
    .replace("__STUDENT__", String(studentId || ""));

  async function request(url, options = {}) {
    const response = await fetch(url, {
      credentials: "same-origin",
      ...options,
      headers: {
        Accept: "application/json",
        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || "",
        ...options.headers
      }
    });
    const body = await response.json().catch(() => ({}));
    if (!response.ok) {
      throw new Error(Object.values(body.errors || {}).flat()[0] || body.message || "تعذر إكمال الطلب.");
    }
    return body;
  }

  function setStatus(message, error = false) {
    status.textContent = message;
    status.classList.toggle("text-red-700", error);
    status.classList.toggle("text-slate-600", !error);
  }

  function showTab(tab) {
    root.querySelectorAll("[data-workspace-tab]").forEach((button) => {
      const active = button.dataset.workspaceTab === tab;
      button.setAttribute("aria-selected", String(active));
      button.classList.toggle("bg-violet-700", active);
      button.classList.toggle("text-white", active);
      button.classList.toggle("border", !active);
      button.classList.toggle("border-violet-200", !active);
      button.classList.toggle("text-violet-700", !active);
    });
    root.querySelectorAll("[data-workspace-panel]").forEach((panel) => {
      panel.classList.toggle("hidden", panel.dataset.workspacePanel !== tab);
    });
    if (tab === "works") root.dispatchEvent(new CustomEvent("workspace:works-opened"));
  }

  function renderStudents() {
    students.replaceChildren();
    root.querySelector("[data-workspace-students-count]").textContent = `${new Intl.NumberFormat("ar").format(roster.length)} طالب`;
    roster.forEach((student) => {
      const row = document.createElement("div");
      row.className = "flex items-center gap-1 rounded-lg border border-slate-100 p-1";
      const input = document.createElement("input");
      input.className = "min-w-0 flex-1 rounded-lg px-2 py-1 text-sm";
      input.value = student.name;
      input.setAttribute("aria-label", `اسم الطالب ${student.name}`);
      input.maxLength = 120;
      const save = document.createElement("button");
      save.type = "button";
      save.className = "min-h-9 rounded-lg px-2 text-xs font-black text-violet-700";
      save.textContent = "حفظ";
      save.addEventListener("click", async () => {
        try {
          const body = await request(routeFor(routes.updateStudent, selected.id, student.id), {
            method: "PUT", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ name: input.value.trim() })
          });
          student.name = body.data.name;
          setStatus("حُدّث اسم الطالب.");
        } catch (error) { setStatus(error.message, true); }
      });
      const remove = document.createElement("button");
      remove.type = "button";
      remove.className = "min-h-9 rounded-lg px-2 text-xs font-black text-red-700";
      remove.textContent = "إزالة";
      remove.addEventListener("click", async () => {
        if (!confirm(`إزالة ${student.name} من هذا الصف؟`)) return;
        try {
          await request(routeFor(routes.removeStudent, selected.id, student.id), { method: "DELETE" });
          roster = roster.filter((item) => item.id !== student.id);
          renderStudents();
          setStatus("أُزيل الطالب من الصف.");
        } catch (error) { setStatus(error.message, true); }
      });
      row.append(input, save, remove);
      students.append(row);
    });
  }

  async function openClassroom(classroom) {
    try {
      setStatus("جارٍ تحميل طلاب الصف…");
      const body = await request(routeFor(routes.roster, classroom.id));
      selected = { id: body.data.id, name: body.data.name };
      roster = body.data.students;
      root.querySelector("[data-workspace-classroom-title]").textContent = selected.name;
      root.querySelector("[data-workspace-rename-classroom] [name=name]").value = selected.name;
      detail.classList.remove("hidden");
      renderStudents();
      setStatus("الصف جاهز للاستخدام.");
    } catch (error) { setStatus(error.message, true); }
  }

  function addClassroomCard(classroom) {
    if (classroom.deleted) return;
    const button = document.createElement("button");
    button.type = "button";
    button.className = "flex min-h-12 items-center justify-between rounded-xl border border-slate-200 px-3 text-right hover:border-violet-300 hover:bg-violet-50";
    const name = document.createElement("strong");
    name.className = "truncate text-sm text-[#111a35]";
    name.textContent = classroom.name;
    const count = document.createElement("span");
    count.className = "shrink-0 text-xs font-bold text-slate-500";
    count.textContent = `${classroom.students_count} طالب`;
    button.append(name, count);
    button.addEventListener("click", () => openClassroom(classroom));
    classrooms.append(button);
  }

  async function loadClassrooms(reset = false) {
    if (reset) { classrooms.replaceChildren(); nextPage = routes.classrooms; }
    if (!nextPage) return;
    try {
      setStatus("جارٍ تحميل الصفوف…");
      const body = await request(nextPage);
      body.data.forEach(addClassroomCard);
      nextPage = body.next_page_url;
      more.classList.toggle("hidden", !nextPage);
      setStatus(classrooms.children.length ? "اختر صفًا أو أضف صفًا جديدًا." : "لا توجد صفوف بعد. أضف صفك الأول.");
    } catch (error) { setStatus(error.message, true); }
  }

  opener.addEventListener("click", () => {
    dialog.showModal();
    showTab("classes");
    if (!classrooms.children.length) loadClassrooms(true);
  });
  dialog.addEventListener("close", () => opener.focus());
  dialog.addEventListener("click", (event) => {
    if (event.target === dialog) dialog.close();
  });
  root.querySelector("[data-workspace-close]").addEventListener("click", () => dialog.close());
  root.querySelectorAll("[data-workspace-tab]").forEach((button) => button.addEventListener("click", () => showTab(button.dataset.workspaceTab)));
  more.addEventListener("click", () => loadClassrooms());

  root.querySelector("[data-workspace-create-classroom]").addEventListener("submit", async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    try {
      const body = await request(routes.createClassroom, {
        method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ name: form.elements.name.value.trim() })
      });
      form.reset();
      await loadClassrooms(true);
      await openClassroom(body.data);
    } catch (error) { setStatus(error.message, true); }
  });

  root.querySelector("[data-workspace-rename-classroom]").addEventListener("submit", async (event) => {
    event.preventDefault();
    try {
      const body = await request(routeFor(routes.updateClassroom, selected.id), {
        method: "PUT", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ name: event.currentTarget.elements.name.value.trim() })
      });
      selected.name = body.data.name;
      root.querySelector("[data-workspace-classroom-title]").textContent = selected.name;
      await loadClassrooms(true);
      setStatus("حُدّث اسم الصف.");
    } catch (error) { setStatus(error.message, true); }
  });

  root.querySelector("[data-workspace-add-student]").addEventListener("submit", async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    try {
      await request(routeFor(routes.addStudent, selected.id), {
        method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ name: form.elements.name.value.trim() })
      });
      form.reset();
      await openClassroom(selected);
    } catch (error) { setStatus(error.message, true); }
  });

  root.querySelector("[data-workspace-import-students]").addEventListener("submit", async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    try {
      const body = await request(routeFor(routes.importStudents, selected.id), {
        method: "POST", body: new FormData(form)
      });
      form.reset();
      await openClassroom(selected);
      setStatus(body.message);
    } catch (error) { setStatus(error.message, true); }
  });

  root.querySelector("[data-workspace-use-classroom]").addEventListener("click", () => {
    root.dispatchEvent(new CustomEvent("workspace:classroom-selected", {
      detail: { id: selected.id, name: selected.name, names: roster.map((student) => student.name) }
    }));
  });
}
