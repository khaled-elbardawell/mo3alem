import { formatMarkdownSelection } from "./markdown-formatting.js";

document.querySelectorAll("[data-markdown-editor]").forEach((form) => {
  const textarea = form.querySelector('[name="content"]');
  const toolbar = form.querySelector("[data-editor-toolbar]");
  const previewButton = form.querySelector("[data-editor-preview-button]");
  const previewPanel = form.querySelector("[data-editor-preview-panel]");
  const preview = form.querySelector("[data-editor-preview]");
  const status = form.querySelector("[data-editor-status]");
  let previewRequest = null;

  toolbar.hidden = false;
  previewButton.hidden = false;

  const invalidatePreview = () => {
    previewRequest?.abort();
    previewRequest = null;
    previewButton.disabled = false;
    previewButton.setAttribute("aria-expanded", "false");
    previewPanel.hidden = true;
    preview.replaceChildren();
    status.textContent = "";
  };

  const format = (action) => {
    const edit = formatMarkdownSelection(textarea.value, textarea.selectionStart, textarea.selectionEnd, action);
    if (!edit) return;
    const length = textarea.value.length - (edit.replaceEnd - edit.replaceStart) + edit.text.length;
    if (length > textarea.maxLength) {
      status.textContent = "وصل المحتوى إلى الحد الأقصى المسموح به.";
      return;
    }
    textarea.setRangeText(edit.text, edit.replaceStart, edit.replaceEnd, "select");
    textarea.focus();
    textarea.setSelectionRange(edit.selectionStart, edit.selectionEnd);
    textarea.dispatchEvent(new Event("input", { bubbles: true }));
  };

  toolbar.addEventListener("click", (event) => {
    const button = event.target.closest("[data-editor-action]");
    if (button) format(button.dataset.editorAction);
  });
  textarea.addEventListener("input", invalidatePreview);
  textarea.addEventListener("keydown", (event) => {
    if (!(event.ctrlKey || event.metaKey) || event.altKey) return;
    const action = { b: "bold", i: "italic" }[event.key.toLowerCase()];
    if (action) {
      event.preventDefault();
      format(action);
    }
  });

  previewButton.addEventListener("click", async () => {
    if (!textarea.reportValidity()) return;
    invalidatePreview();
    const request = new AbortController();
    previewRequest = request;
    previewButton.disabled = true;
    status.textContent = "جارٍ تجهيز المعاينة…";

    try {
      const response = await fetch(form.dataset.previewUrl, {
        method: "POST",
        credentials: "same-origin",
        signal: request.signal,
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          "X-CSRF-TOKEN": form.querySelector('[name="_token"]').value,
        },
        body: JSON.stringify({ content: textarea.value }),
      });
      const data = await response.json();
      if (request.signal.aborted) return;
      if (!response.ok) {
        status.textContent = response.status === 422
          ? data.errors?.content?.[0] || "تحقق من محتوى السياسة."
          : "تعذرت المعاينة. أعد المحاولة أو حدّث الصفحة.";
        return;
      }
      // The preview endpoint uses the same safe Markdown renderer as the public page.
      preview.innerHTML = data.html;
      previewPanel.hidden = false;
      previewButton.setAttribute("aria-expanded", "true");
      status.textContent = "هذه معاينة فقط؛ اضغط حفظ لنشر التغييرات.";
    } catch (error) {
      if (error.name !== "AbortError") status.textContent = "تعذرت المعاينة. تحقق من الاتصال وأعد المحاولة.";
    } finally {
      if (previewRequest === request) {
        previewRequest = null;
        previewButton.disabled = false;
      }
    }
  });
});
