document.querySelectorAll("[data-password-field]").forEach((field) => {
  const input = field.querySelector("[data-password-input]");
  const button = field.querySelector("[data-password-toggle]");
  const slash = button.querySelector("[data-password-slash]");

  const setVisible = (visible) => {
    input.type = visible ? "text" : "password";
    button.setAttribute("aria-label", visible ? button.dataset.hideLabel : button.dataset.showLabel);
    button.title = visible ? "إخفاء كلمة المرور" : "إظهار كلمة المرور";
    slash.classList.toggle("hidden", !visible);
  };

  button.addEventListener("click", () => {
    if (input.disabled) return;

    const { selectionStart, selectionEnd, selectionDirection } = input;
    setVisible(input.type === "password");
    input.setSelectionRange(selectionStart, selectionEnd, selectionDirection);
  });

  input.form?.addEventListener("reset", () => setVisible(false));
  button.hidden = false;
});
