const root = document.querySelector("[data-classroom-index]");

if (root) {
  const dialog = root.querySelector("[data-classroom-dialog]");
  const form = root.querySelector("[data-classroom-form]");
  const method = root.querySelector("[data-classroom-method]");
  const context = root.querySelector("[data-classroom-context]");
  const classroomId = root.querySelector("[data-classroom-id]");
  const name = root.querySelector("[data-classroom-name]");
  const title = root.querySelector("[data-classroom-title]");
  const submit = root.querySelector("[data-classroom-submit]");

  const openCreate = (preserveName = false) => {
    form.action = root.dataset.createUrl;
    method.disabled = true;
    context.value = "create";
    classroomId.value = "";
    title.textContent = "إضافة صف";
    submit.textContent = "إضافة الصف";
    if (!preserveName) name.value = "";
    dialog.showModal();
    name.focus();
  };

  const openEdit = (button, preserveName = false) => {
    form.action = button.dataset.action;
    method.disabled = false;
    context.value = "edit";
    classroomId.value = button.dataset.classroomId;
    title.textContent = "تعديل الصف";
    submit.textContent = "حفظ التعديل";
    if (!preserveName) name.value = button.dataset.name;
    dialog.showModal();
    name.focus();
  };

  root.querySelector("[data-classroom-create]").addEventListener("click", () => openCreate());
  root.querySelectorAll("[data-classroom-edit]").forEach((button) => {
    button.addEventListener("click", () => openEdit(button));
  });
  root.querySelectorAll("[data-classroom-close]").forEach((button) => {
    button.addEventListener("click", () => dialog.close());
  });
  dialog.addEventListener("click", (event) => {
    if (event.target === dialog) dialog.close();
  });

  if (root.dataset.reopen === "create") {
    openCreate(true);
  } else if (root.dataset.reopen === "edit") {
    const button = [...root.querySelectorAll("[data-classroom-edit]")]
      .find((item) => item.dataset.classroomId === root.dataset.reopenId);
    if (button) openEdit(button, true);
  }
}
