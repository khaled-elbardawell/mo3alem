import { STUDENT_VARIABLE, certificateTextLayout } from "./certificate-data.js";
import { setupCertificateRecipients } from "./certificate-recipients.js";
import { encodeCertificateCanvas } from "./certificate-downloads.js";
import { setupBoardIcons } from "./smart-board/icons.js";

const certificateConfigElement = document.getElementById("certificateAppConfig");

if (certificateConfigElement) {
  setupBoardIcons(document.getElementById("certificateStudio"), {
    award: "M16 13l3 9-7-3-7 3 3-9m10-6A6 6 0 1 1 6 7a6 6 0 0 1 12 0",
    file: "M14 2H4v20h16V8l-6-6v6h6",
    "floppy-disk": "M3 3h15l3 3v15H3V3m4 0v6h10V3M7 21v-8h10v8",
    eye: "M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7m13 0a3 3 0 1 1-6 0 3 3 0 0 1 6 0",
    print: "M6 8V2h12v6M6 17H2V8h20v9h-4M6 14h12v8H6v-8M18 11h.01",
    download: "M12 2v13m-5-5 5 5 5-5M3 16v6h18v-6",
    "square-plus": "M3 3h18v18H3V3m9 4v10M7 12h10",
    "trash-can": "M3 6h18M9 6V2h6v4M5 6l1 16h12l1-16M10 10v8m4-8v8",
    "hand-pointer": "M8 13V4a2 2 0 0 1 4 0v7m0-3 6 2c2 1 3 2 2 5l-2 7H9l-6-8a2 2 0 0 1 3-2l2 2",
    "up-right-and-down-left-from-center": "M14 3h7v7m0-7-7 7M10 21H3v-7m0 7 7-7",
    check: "m4 12 5 5L20 6"
  });
  const config = JSON.parse(certificateConfigElement.dataset.config || "{}");
  const templates = new Map((config.templates || []).map((template) => [template.key, template]));
  const canvas = document.getElementById("certificateCanvas");
  const canvasSizer = document.getElementById("certificateCanvasSizer");
  const studioRoot = document.getElementById("certificateStudio");
  const viewport = document.getElementById("certificateViewport");
  const backgroundImage = document.getElementById("certificateBackground");
  const guideX = document.getElementById("certificateGuideX");
  const guideY = document.getElementById("certificateGuideY");
  const layersList = document.getElementById("certificateLayersList");
  const layersCount = document.getElementById("certificateLayersCount");
  const propertiesEmpty = document.getElementById("certificatePropertiesEmpty");
  const propertiesForm = document.getElementById("certificatePropertiesForm");
  const sidebarPanels = document.querySelectorAll("[data-certificate-sidebar-panel]");
  const sidebarTabs = document.querySelectorAll("[data-certificate-sidebar-tab]");
  const textContentInput = document.getElementById("certificateTextContent");
  const fontFamilyInput = document.getElementById("certificateFontFamily");
  const fontSizeInput = document.getElementById("certificateFontSize");
  const fontWeightInput = document.getElementById("certificateFontWeight");
  const textColorInput = document.getElementById("certificateTextColor");
  const textColorValue = document.getElementById("certificateTextColorValue");
  const rotationInput = document.getElementById("certificateRotation");
  const rotationValue = document.getElementById("certificateRotationValue");
  const opacityInput = document.getElementById("certificateOpacity");
  const opacityValue = document.getElementById("certificateOpacityValue");
  const lockedInput = document.getElementById("certificateElementLocked");
  const zoomRange = document.getElementById("certificateZoomRange");
  const zoomValue = document.getElementById("certificateZoomValue");
  const saveIndicator = document.getElementById("certificateSaveIndicator");
  const workingTitle = document.getElementById("certificateWorkingTitle");
  const renameButton = document.getElementById("renameCertificateTitleBtn");
  const saveButton = document.getElementById("saveCertificateBtn");
  const saveButtonLabel = document.getElementById("saveCertificateButtonLabel");
  const backgroundInput = document.getElementById("certificateBackgroundInput");
  const backgroundHint = document.getElementById("certificateBackgroundHint");
  const saveDialog = document.getElementById("saveCertificateDialog");
  const saveForm = document.getElementById("saveCertificateForm");
  const saveTitleInput = document.getElementById("certificateSaveTitle");
  const saveStatus = document.getElementById("certificateSaveStatus");
  const saveDialogTitle = document.getElementById("saveCertificateDialogTitle");
  const confirmSaveButton = document.getElementById("confirmSaveCertificateBtn");
  const guestDialog = document.getElementById("guestCertificateDialog");
  const previewDialog = document.getElementById("certificatePreviewDialog");
  const previewImage = document.getElementById("certificatePreviewImage");
  const undoButton = document.getElementById("certificateUndoBtn");
  const redoButton = document.getElementById("certificateRedoBtn");
  const fullscreenButton = document.getElementById("certificateFullscreenBtn");
  const baseDraftKey = "muallem-certificate-draft-v1";
  const allowedImageTypes = ["image/jpeg", "image/png", "image/webp"];
  const maximumBackgroundSize = 4 * 1024 * 1024;
  const minimumElementWidth = 60;
  const minimumElementHeight = 28;
  const historyLimit = 80;
  const maximumSavedCertificates = Number(config.limits?.savedCertificates) || 5;
  const defaultTemplateKey = templates.has("b6") ? "b6" : (templates.keys().next().value || "custom");

  let currentCertificate = config.savedCertificate || null;
  let savedCertificatesCount = Number(config.usage?.savedCertificates) || 0;
  let templateKey = defaultTemplateKey;
  let design = defaultDesign();
  let selectedElementId = null;
  let zoom = 0.7;
  let pointerOperation = null;
  let backgroundDataUrl = null;
  let currentBackgroundFile = null;
  let previewObjectUrl = null;
  let draftTimer = null;
  let historyTimer = null;
  let history = [];
  let historyIndex = -1;
  let isRestoringHistory = false;
  let recipients;
  let startingNew = false;
  const textMeasureContext = document.createElement("canvas").getContext("2d");

  function uniqueId() {
    return globalThis.crypto?.randomUUID?.() || `text-${Date.now()}-${Math.random().toString(16).slice(2)}`;
  }

  function defaultText(overrides = {}) {
    return {
      id: uniqueId(),
      type: "text",
      text: "نص جديد",
      x: 260,
      y: 330,
      width: 600,
      height: 70,
      font_size: 42,
      font_family: "RB",
      font_weight: 700,
      color: "#172b52",
      text_align: "center",
      direction: "rtl",
      rotation: 0,
      opacity: 1,
      locked: false,
      ...overrides
    };
  }

  function defaultDesign() {
    return {
      width: 1123,
      height: 794,
      elements: [
        defaultText({ text: "تُمنح هذه الشهادة إلى", x: 260, y: 270, width: 600, height: 55, font_size: 28, font_weight: 500 }),
        defaultText({ text: STUDENT_VARIABLE, x: 170, y: 330, width: 780, height: 90, font_size: 54, font_weight: 900, color: "#6d28d9" }),
        defaultText({ text: "تقديرًا للتميّز والاجتهاد والعطاء، مع أطيب الأمنيات بمزيد من النجاح.", x: 190, y: 450, width: 740, height: 105, font_size: 27, font_weight: 500 }),
        defaultText({ text: "المعلم / المعلمة", x: 760, y: 625, width: 250, height: 55, font_size: 23, font_weight: 700 }),
        defaultText({ text: new Intl.DateTimeFormat("ar", { dateStyle: "long" }).format(new Date()), x: 110, y: 625, width: 310, height: 55, font_size: 21, font_weight: 500 })
      ]
    };
  }

  function numeric(value, fallback) {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : fallback;
  }

  function normalizeElement(element, index) {
    return defaultText({
      ...element,
      id: typeof element?.id === "string" ? element.id : `${uniqueId()}-${index}`,
      type: "text",
      text: typeof element?.text === "string" && element.text.trim() ? element.text : "نص جديد",
      x: numeric(element?.x, 100),
      y: numeric(element?.y, 100),
      width: numeric(element?.width, 500),
      height: numeric(element?.height, 70),
      font_size: numeric(element?.font_size, 36),
      font_weight: numeric(element?.font_weight, 700),
      rotation: numeric(element?.rotation, 0),
      opacity: numeric(element?.opacity, 1),
      locked: Boolean(element?.locked)
    });
  }

  function normalizeDesign(value) {
    const fallback = defaultDesign();

    return {
      width: Math.round(numeric(value?.width, fallback.width)),
      height: Math.round(numeric(value?.height, fallback.height)),
      elements: Array.isArray(value?.elements)
        ? value.elements.slice(0, 50).map(normalizeElement)
        : fallback.elements
    };
  }

  function clone(value) {
    return JSON.parse(JSON.stringify(value));
  }

  function draftKey(certificate = currentCertificate) {
    return `${baseDraftKey}:${config.draftScope || "guest"}:${certificate?.id || "new"}`;
  }

  function readDraft(key = draftKey()) {
    try {
      const draft = JSON.parse(localStorage.getItem(key) || "null");

      return draft && Date.now() - Number(draft.updatedAt || 0) < 7 * 24 * 60 * 60 * 1000
        ? draft
        : null;
    } catch (_) {
      return null;
    }
  }

  function persistDraft(pendingSave = false, pendingHandoff = false) {
    if (startingNew) return;
    const previous = readDraft();
    const draft = {
      templateKey,
      design,
      recipients: recipients?.getState(),
      backgroundDataUrl,
      title: saveTitleInput.value.trim() || currentCertificate?.title || "شهادة جديدة",
      pendingSave: pendingSave || previous?.pendingSave || false,
      pendingHandoff: pendingHandoff || previous?.pendingHandoff || false,
      updatedAt: Date.now()
    };

    try {
      localStorage.setItem(draftKey(), JSON.stringify(draft));
      setSaveIndicator("تم حفظ المسودة على هذا الجهاز", "muted");
    } catch (_) {
      setSaveIndicator("تعذر حفظ صورة القالب محلياً؛ أكمل التصميم ثم نزّله قبل إغلاق الصفحة", "error");
    }
  }

  function scheduleDraft() {
    window.clearTimeout(draftTimer);
    draftTimer = window.setTimeout(() => persistDraft(), 280);
  }

  function setSaveIndicator(message, tone = "muted") {
    saveIndicator.textContent = message;
    saveIndicator.dataset.tone = tone;
  }

  function setSaveStatus(message = "", tone = "muted") {
    saveStatus.textContent = message;
    saveStatus.className = "mt-2 min-h-5 text-xs font-bold";
    saveStatus.classList.add(tone === "error" ? "text-red-700" : tone === "success" ? "text-emerald-700" : "text-slate-500");
  }

  function syncCertificateTitleUi() {
    const isSavedCertificate = Boolean(currentCertificate);
    const title = saveTitleInput.value.trim() || currentCertificate?.title || "شهادة جديدة";

    workingTitle.textContent = title;
    workingTitle.title = title;
    renameButton.classList.toggle("hidden", !isSavedCertificate);
    renameButton.classList.toggle("grid", isSavedCertificate);
    saveButtonLabel.textContent = isSavedCertificate ? "تعديل" : "حفظ";
    saveDialogTitle.textContent = isSavedCertificate ? "تعديل عنوان الشهادة" : "حفظ الشهادة";
    confirmSaveButton.textContent = isSavedCertificate ? "حفظ التعديلات" : "حفظ في حسابي";
  }

  function certificateLimitMessage() {
    return `وصلت إلى الحد الأقصى وهو ${maximumSavedCertificates} شهادات محفوظة. احذف شهادة قبل حفظ شهادة جديدة.`;
  }

  function certificateLimitReached() {
    return !currentCertificate && savedCertificatesCount >= maximumSavedCertificates;
  }

  function snapshot() {
    return JSON.stringify({ templateKey, design });
  }

  function pushHistory() {
    if (isRestoringHistory) return;

    const value = snapshot();
    if (history[historyIndex] === value) return;

    history = history.slice(0, historyIndex + 1);
    history.push(value);
    if (history.length > historyLimit) history.shift();
    historyIndex = history.length - 1;
    updateHistoryButtons();
  }

  function scheduleHistory() {
    window.clearTimeout(historyTimer);
    historyTimer = window.setTimeout(pushHistory, 320);
  }

  function markChanged({ immediateHistory = false } = {}) {
    recipients?.syncVariableWarning();
    setSaveIndicator("لديك تغييرات غير محفوظة");
    scheduleDraft();
    if (immediateHistory) pushHistory();
    else scheduleHistory();
  }

  function updateHistoryButtons() {
    undoButton.disabled = historyIndex <= 0;
    redoButton.disabled = historyIndex >= history.length - 1;
  }

  function restoreHistory(index) {
    const value = history[index];
    if (!value) return;

    isRestoringHistory = true;
    const state = JSON.parse(value);
    templateKey = state.templateKey;
    design = normalizeDesign(state.design);
    historyIndex = index;
    selectedElementId = null;
    renderEditor();
    updateHistoryButtons();
    scheduleDraft();
    setSaveIndicator("تم استرجاع التعديل");
    isRestoringHistory = false;
  }

  function selectedElement() {
    return design.elements.find((element) => element.id === selectedElementId) || null;
  }

  function backgroundSource() {
    if (templateKey === "custom") {
      return backgroundDataUrl || currentCertificate?.background_url || "";
    }

    return templates.get(templateKey)?.url || templates.get(defaultTemplateKey)?.url || "";
  }

  function applyCanvasGeometry() {
    canvas.style.width = `${design.width}px`;
    canvas.style.height = `${design.height}px`;
    canvas.style.transform = `scale(${zoom})`;
    canvasSizer.style.width = `${design.width * zoom}px`;
    canvasSizer.style.height = `${design.height * zoom}px`;
    zoomRange.value = String(Math.round(zoom * 100));
    zoomValue.textContent = `${Math.round(zoom * 100)}%`;
    design.elements.forEach((element) => {
      const actions = elementActions(element.id);
      if (actions) applyElementActionsStyle(actions, element);
    });
  }

  function applyElementStyle(node, element, index = design.elements.indexOf(element)) {
    node.style.left = `${element.x}px`;
    node.style.top = `${element.y}px`;
    node.style.width = `${element.width}px`;
    node.style.height = `${element.height}px`;
    const layout = certificateTextLayout(textMeasureContext, element, recipients?.activeName());
    node.style.fontSize = `${layout.size}px`;
    node.style.fontFamily = `"${element.font_family}", sans-serif`;
    node.style.fontWeight = String(element.font_weight);
    node.style.color = element.color;
    node.style.textAlign = element.text_align;
    node.style.direction = element.direction;
    node.style.transform = `rotate(${element.rotation}deg)`;
    node.style.opacity = String(element.opacity);
    node.style.zIndex = String(index + 2);
    node.classList.toggle("is-selected", element.id === selectedElementId);
    node.classList.toggle("is-locked", element.locked);
    node.querySelector(".certificate-text-content").textContent = layout.text;

    const actions = elementActions(element.id);
    if (actions) applyElementActionsStyle(actions, element);
  }

  function applyElementActionsStyle(actions, element) {
    const toolbarGap = 10 / zoom;
    const toolbarHeight = 56 / zoom;
    const toolbarWidth = 156 / zoom;
    const shouldPlaceBelow = element.y < toolbarHeight + toolbarGap;
    const shouldAlignRight = element.x + toolbarWidth > design.width;
    actions.style.setProperty("--certificate-actions-scale", String(1 / zoom));
    actions.style.top = `${shouldPlaceBelow ? element.y + element.height + toolbarGap : element.y - toolbarGap - toolbarHeight}px`;
    actions.style.left = shouldAlignRight ? "auto" : `${element.x}px`;
    actions.style.right = shouldAlignRight ? `${Math.max(0, design.width - element.x - element.width)}px` : "auto";
    actions.classList.toggle("is-visible", element.id === selectedElementId);
    actions.classList.toggle("actions-below", shouldPlaceBelow);
    actions.classList.toggle("actions-align-right", shouldAlignRight);

    const lockButton = actions.querySelector('[data-certificate-element-action="lock"]');
    lockButton.classList.toggle("is-active", element.locked);
    lockButton.setAttribute("aria-pressed", String(element.locked));
    lockButton.setAttribute("aria-label", element.locked ? "فتح قفل العنصر" : "قفل العنصر");
    lockButton.title = element.locked ? "فتح القفل" : "قفل";
    lockButton.querySelector("i").className = `fa-solid ${element.locked ? "fa-lock" : "fa-lock-open"}`;
  }

  function elementNode(elementId) {
    return canvas.querySelector(`[data-certificate-element="${CSS.escape(elementId)}"]`);
  }

  function elementActions(elementId) {
    return canvas.querySelector(`[data-certificate-actions-for="${CSS.escape(elementId)}"]`);
  }

  function renderElements() {
    canvas.querySelectorAll("[data-certificate-element], [data-certificate-actions-for]").forEach((node) => node.remove());

    design.elements.forEach((element, index) => {
      const node = document.createElement("div");
      const content = document.createElement("span");
      const actions = document.createElement("div");
      node.className = "certificate-text-element";
      node.dataset.certificateElement = element.id;
      node.setAttribute("role", "group");
      node.setAttribute("aria-label", `عنصر نص: ${element.text.slice(0, 40)}`);
      content.className = "certificate-text-content w-full";
      actions.className = "certificate-element-actions";
      actions.dataset.certificateActionsFor = element.id;
      actions.setAttribute("role", "toolbar");
      actions.setAttribute("aria-label", "إجراءات العنصر النصي");

      [
        ["lock", "fa-solid fa-lock-open", "قفل العنصر"],
        ["copy", "fa-regular fa-copy", "نسخ العنصر"],
        ["delete", "fa-regular fa-trash-can", "حذف العنصر"]
      ].forEach(([action, icon, label]) => {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "certificate-element-action";
        button.dataset.certificateElementAction = action;
        button.setAttribute("aria-label", label);
        button.title = label.replace(" العنصر", "");
        button.innerHTML = `<i class="${icon}" aria-hidden="true"></i>`;
        if (action === "delete") button.classList.add("is-danger");
        actions.appendChild(button);
      });

      actions.addEventListener("pointerdown", (event) => event.stopPropagation());
      actions.addEventListener("dblclick", (event) => event.stopPropagation());
      actions.querySelector('[data-certificate-element-action="lock"]').addEventListener("click", (event) => {
        event.stopPropagation();
        toggleElementLock(element.id);
      });
      actions.querySelector('[data-certificate-element-action="copy"]').addEventListener("click", (event) => {
        event.stopPropagation();
        selectElement(element.id);
        duplicateSelectedElement();
      });
      actions.querySelector('[data-certificate-element-action="delete"]').addEventListener("click", (event) => {
        event.stopPropagation();
        selectElement(element.id);
        deleteSelectedElement();
      });

      node.appendChild(content);

      ["nw", "ne", "se", "sw"].forEach((handleName) => {
        const handle = document.createElement("span");
        handle.className = "certificate-resize-handle";
        handle.dataset.handle = handleName;
        handle.setAttribute("aria-hidden", "true");
        node.appendChild(handle);
      });

      node.addEventListener("pointerdown", startElementPointerOperation);
      node.addEventListener("dblclick", startInlineEditing);
      canvas.append(node, actions);
      applyElementStyle(node, element, index);
    });
  }

  function renderLayers() {
    layersList.replaceChildren();
    layersCount.textContent = String(design.elements.length);

    [...design.elements].reverse().forEach((element) => {
      const button = document.createElement("button");
      const icon = document.createElement("i");
      const label = document.createElement("span");
      button.type = "button";
      button.className = "flex min-h-10 min-w-0 w-full items-center gap-2 rounded-xl border border-slate-200 px-3 text-right text-sm font-bold text-slate-600 hover:border-violet-200 hover:bg-violet-50 data-selected:border-violet-400 data-selected:bg-violet-50 data-selected:text-violet-800";
      button.toggleAttribute("data-selected", element.id === selectedElementId);
      icon.className = `fa-solid ${element.locked ? "fa-lock" : "fa-font"} w-4 shrink-0 text-center text-xs`;
      label.className = "min-w-0 flex-1 truncate";
      label.textContent = element.text.replace(/\s+/g, " ");
      button.append(icon, label);
      button.addEventListener("click", () => selectElement(element.id));
      layersList.appendChild(button);
    });

    if (!design.elements.length) {
      const empty = document.createElement("p");
      empty.className = "rounded-xl border border-dashed border-slate-200 p-3 text-center text-xs font-bold leading-5 text-slate-500";
      empty.textContent = "لا توجد عناصر نصية بعد.";
      layersList.appendChild(empty);
    }
  }

  function renderProperties() {
    const element = selectedElement();
    propertiesEmpty.classList.toggle("hidden", Boolean(element));
    propertiesEmpty.classList.toggle("grid", !element);
    propertiesForm.classList.toggle("hidden", !element);
    propertiesForm.classList.toggle("grid", Boolean(element));
    if (!element) return;

    textContentInput.value = element.text;
    fontFamilyInput.value = element.font_family;
    fontSizeInput.value = String(element.font_size);
    fontWeightInput.value = String(element.font_weight);
    textColorInput.value = element.color;
    textColorValue.textContent = element.color;
    rotationInput.value = String(element.rotation);
    rotationValue.textContent = `${Math.round(element.rotation)}°`;
    opacityInput.value = String(Math.round(element.opacity * 100));
    opacityValue.textContent = `${Math.round(element.opacity * 100)}%`;
    lockedInput.checked = element.locked;
    propertiesForm.querySelectorAll('[name="certificate_text_align"]').forEach((input) => {
      input.checked = input.value === element.text_align;
    });
  }

  function showSidebarPanel(panelName, { scrollOnMobile = false } = {}) {
    let activePanel = null;

    sidebarPanels.forEach((panel) => {
      const isActive = panel.dataset.certificateSidebarPanel === panelName;
      panel.classList.toggle("hidden", !isActive);
      if (isActive) activePanel = panel;
    });
    sidebarTabs.forEach((tab) => {
      const isActive = tab.dataset.certificateSidebarTab === panelName;
      tab.toggleAttribute("data-selected", isActive);
      tab.setAttribute("aria-pressed", String(isActive));
    });

    const workspace = document.getElementById("certificateBuilder");
    if (scrollOnMobile && activePanel && workspace.scrollHeight > workspace.clientHeight + 1) {
      workspace.scrollTo({
        top: workspace.scrollTop + activePanel.getBoundingClientRect().top - workspace.getBoundingClientRect().top - 12,
        behavior: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? "instant" : "smooth",
      });
    }
  }

  function renderTemplateSelection() {
    document.querySelectorAll("[data-certificate-template]").forEach((button) => {
      button.toggleAttribute("data-selected", button.dataset.certificateTemplate === templateKey);
    });
  }

  function renderEditor() {
    backgroundImage.src = backgroundSource();
    backgroundImage.classList.toggle("hidden", !backgroundImage.src);
    applyCanvasGeometry();
    renderElements();
    renderLayers();
    renderProperties();
    renderTemplateSelection();
    recipients?.syncVariableWarning();
  }

  function selectElement(elementId, { scrollOnMobile = true } = {}) {
    selectedElementId = design.elements.some((element) => element.id === elementId) ? elementId : null;
    canvas.querySelectorAll("[data-certificate-element]").forEach((node) => {
      node.classList.toggle("is-selected", node.dataset.certificateElement === selectedElementId);
    });
    canvas.querySelectorAll("[data-certificate-actions-for]").forEach((actions) => {
      actions.classList.toggle("is-visible", actions.dataset.certificateActionsFor === selectedElementId);
    });
    renderLayers();
    renderProperties();
    if (selectedElementId) showSidebarPanel("properties", { scrollOnMobile });
  }

  function startElementPointerOperation(event) {
    const node = event.currentTarget;
    const element = design.elements.find((item) => item.id === node.dataset.certificateElement);
    if (!element) return;

    selectElement(element.id, { scrollOnMobile: false });
    if (element.locked || node.classList.contains("is-editing")) return;

    event.preventDefault();
    event.stopPropagation();
    const handle = event.target.closest("[data-handle]")?.dataset.handle || null;
    pointerOperation = {
      mode: handle ? "resize" : "drag",
      handle,
      element,
      node,
      startX: event.clientX,
      startY: event.clientY,
      original: clone(element)
    };
    try {
      node.setPointerCapture?.(event.pointerId);
    } catch (_) {
      // Synthetic pointer events and interrupted gestures may not own an active pointer.
    }
  }

  function startInlineEditing(event) {
    const node = event.currentTarget;
    const element = design.elements.find((item) => item.id === node.dataset.certificateElement);
    if (!element || element.locked) return;

    event.preventDefault();
    event.stopPropagation();
    selectElement(element.id, { scrollOnMobile: false });
    const content = node.querySelector(".certificate-text-content");
    content.textContent = element.text;
    node.style.fontSize = `${element.font_size}px`;
    node.classList.add("is-editing");
    content.contentEditable = "true";
    content.focus();

    const selection = window.getSelection();
    const range = document.createRange();
    range.selectNodeContents(content);
    selection.removeAllRanges();
    selection.addRange(range);

    const sync = () => {
      element.text = content.textContent.trim() || "نص جديد";
      textContentInput.value = element.text;
      markChanged();
    };
    const finish = () => {
      sync();
      content.contentEditable = "false";
      node.classList.remove("is-editing");
      renderLayers();
      content.removeEventListener("input", sync);
      applyElementStyle(node, element);
    };
    content.addEventListener("input", sync);
    content.addEventListener("blur", finish, { once: true });
  }

  function clamp(value, minimum, maximum) {
    return Math.min(Math.max(value, minimum), Math.max(minimum, maximum));
  }

  function moveElement(operation, dx, dy) {
    const { element, original, node } = operation;
    let x = clamp(original.x + dx, 0, design.width - element.width);
    let y = clamp(original.y + dy, 0, design.height - element.height);
    const centeredX = Math.abs(x + element.width / 2 - design.width / 2) <= 8;
    const centeredY = Math.abs(y + element.height / 2 - design.height / 2) <= 8;

    if (centeredX) x = (design.width - element.width) / 2;
    if (centeredY) y = (design.height - element.height) / 2;
    guideX.classList.toggle("is-visible", centeredX);
    guideY.classList.toggle("is-visible", centeredY);
    element.x = Math.round(x * 10) / 10;
    element.y = Math.round(y * 10) / 10;
    node.style.left = `${element.x}px`;
    node.style.top = `${element.y}px`;
    const actions = elementActions(element.id);
    if (actions) applyElementActionsStyle(actions, element);
  }

  function resizeElement(operation, dx, dy) {
    const { element, original, node, handle } = operation;
    let x = original.x;
    let y = original.y;
    let width = original.width;
    let height = original.height;

    if (handle.includes("e")) width = original.width + dx;
    if (handle.includes("s")) height = original.height + dy;
    if (handle.includes("w")) {
      x = original.x + dx;
      width = original.width - dx;
    }
    if (handle.includes("n")) {
      y = original.y + dy;
      height = original.height - dy;
    }

    if (width < minimumElementWidth) {
      if (handle.includes("w")) x -= minimumElementWidth - width;
      width = minimumElementWidth;
    }
    if (height < minimumElementHeight) {
      if (handle.includes("n")) y -= minimumElementHeight - height;
      height = minimumElementHeight;
    }

    x = clamp(x, 0, design.width - minimumElementWidth);
    y = clamp(y, 0, design.height - minimumElementHeight);
    width = clamp(width, minimumElementWidth, design.width - x);
    height = clamp(height, minimumElementHeight, design.height - y);
    Object.assign(element, { x, y, width, height });
    applyElementStyle(node, element);
  }

  document.addEventListener("pointermove", (event) => {
    if (!pointerOperation) return;

    const dx = (event.clientX - pointerOperation.startX) / zoom;
    const dy = (event.clientY - pointerOperation.startY) / zoom;
    if (pointerOperation.mode === "drag") moveElement(pointerOperation, dx, dy);
    else resizeElement(pointerOperation, dx, dy);
  });

  document.addEventListener("pointerup", () => {
    if (!pointerOperation) return;

    pointerOperation = null;
    guideX.classList.remove("is-visible");
    guideY.classList.remove("is-visible");
    renderLayers();
    markChanged({ immediateHistory: true });
  });

  function scaleDesign(width, height) {
    const scaleX = width / design.width;
    const scaleY = height / design.height;
    const fontScale = Math.min(scaleX, scaleY);
    design.elements.forEach((element) => {
      element.x *= scaleX;
      element.y *= scaleY;
      element.width *= scaleX;
      element.height *= scaleY;
      element.font_size = clamp(element.font_size * fontScale, 8, 240);
    });
    design.width = Math.round(width);
    design.height = Math.round(height);
  }

  function selectTemplate(key) {
    const template = templates.get(key);
    if (!template || key === templateKey) return;

    scaleDesign(template.width, template.height);
    templateKey = key;
    selectedElementId = null;
    renderEditor();
    fitCanvas();
    markChanged({ immediateHistory: true });
  }

  function fileToDataUrl(file) {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(reader.result);
      reader.onerror = () => reject(new Error("تعذر قراءة الصورة."));
      reader.readAsDataURL(file);
    });
  }

  function imageDimensions(source) {
    return new Promise((resolve, reject) => {
      const image = new Image();
      image.onload = () => resolve({ width: image.naturalWidth, height: image.naturalHeight });
      image.onerror = () => reject(new Error("تعذر فتح الصورة."));
      image.src = source;
    });
  }

  async function useUploadedBackground(file) {
    if (!allowedImageTypes.includes(file.type)) {
      backgroundHint.textContent = "اختر صورة PNG أو JPG أو WebP فقط.";
      backgroundHint.className = "mt-2 text-xs font-bold leading-5 text-red-700";
      return;
    }
    if (file.size > maximumBackgroundSize) {
      backgroundHint.textContent = "حجم الصورة أكبر من 4 ميجابايت.";
      backgroundHint.className = "mt-2 text-xs font-bold leading-5 text-red-700";
      return;
    }

    try {
      const dataUrl = await fileToDataUrl(file);
      const dimensions = await imageDimensions(dataUrl);
      if (dimensions.width < 600 || dimensions.height < 400 || dimensions.width > 4000 || dimensions.height > 4000) {
        throw new Error("أبعاد الصورة يجب أن تكون بين 600×400 و4000×4000 بكسل.");
      }

      scaleDesign(dimensions.width, dimensions.height);
      templateKey = "custom";
      backgroundDataUrl = dataUrl;
      currentBackgroundFile = file;
      selectedElementId = null;
      backgroundHint.textContent = `${file.name} — ${dimensions.width}×${dimensions.height}`;
      backgroundHint.className = "mt-2 text-xs font-bold leading-5 text-emerald-700";
      renderEditor();
      fitCanvas();
      markChanged({ immediateHistory: true });
    } catch (error) {
      backgroundHint.textContent = error.message;
      backgroundHint.className = "mt-2 text-xs font-bold leading-5 text-red-700";
    }
  }

  function addText(element = null) {
    if (design.elements.length >= 50) {
      setSaveIndicator("يمكن إضافة 50 عنصرًا كحد أقصى. احذف عنصرًا قبل إضافة نص جديد.", "error");
      return;
    }
    const created = element || defaultText({
      x: Math.max(0, (design.width - 600) / 2),
      y: Math.max(0, (design.height - 70) / 2)
    });
    design.elements.push(created);
    selectedElementId = created.id;
    renderElements();
    renderLayers();
    renderProperties();
    showSidebarPanel("properties", { scrollOnMobile: true });
    markChanged({ immediateHistory: true });
    window.setTimeout(() => textContentInput.select(), 40);
  }

  function deleteSelectedElement() {
    if (!selectedElementId) return;

    design.elements = design.elements.filter((element) => element.id !== selectedElementId);
    selectedElementId = null;
    renderElements();
    renderLayers();
    renderProperties();
    markChanged({ immediateHistory: true });
  }

  function duplicateSelectedElement() {
    const element = selectedElement();
    if (!element || design.elements.length >= 50) return;

    addText({
      ...clone(element),
      id: uniqueId(),
      x: clamp(element.x + 22, 0, design.width - element.width),
      y: clamp(element.y + 22, 0, design.height - element.height),
      locked: false
    });
  }

  function toggleElementLock(elementId = selectedElementId) {
    const element = design.elements.find((item) => item.id === elementId);
    if (!element) return;

    selectedElementId = element.id;
    element.locked = !element.locked;
    const node = elementNode(element.id);
    if (node) applyElementStyle(node, element);
    renderLayers();
    renderProperties();
    markChanged({ immediateHistory: true });
  }

  function updateSelectedElement(event) {
    const element = selectedElement();
    if (!element) return;

    if (event.target === textContentInput) element.text = textContentInput.value.trimStart() || "نص جديد";
    if (event.target === fontFamilyInput) element.font_family = fontFamilyInput.value;
    if (event.target === fontSizeInput) element.font_size = clamp(numeric(fontSizeInput.value, element.font_size), 8, 240);
    if (event.target === fontWeightInput) element.font_weight = numeric(fontWeightInput.value, 700);
    if (event.target === textColorInput) element.color = textColorInput.value;
    if (event.target === rotationInput) element.rotation = numeric(rotationInput.value, 0);
    if (event.target === opacityInput) element.opacity = numeric(opacityInput.value, 100) / 100;
    if (event.target === lockedInput) element.locked = lockedInput.checked;
    if (event.target.name === "certificate_text_align") element.text_align = event.target.value;

    const node = elementNode(element.id);
    if (node) applyElementStyle(node, element);
    textColorValue.textContent = element.color;
    rotationValue.textContent = `${Math.round(element.rotation)}°`;
    opacityValue.textContent = `${Math.round(element.opacity * 100)}%`;
    renderLayers();
    markChanged();
  }

  function setZoom(nextZoom) {
    zoom = clamp(nextZoom, 0.05, 1.25);
    applyCanvasGeometry();
  }

  function fitCanvas() {
    const availableWidth = Math.max(80, viewport.clientWidth - 36);
    const availableHeight = Math.max(80, viewport.clientHeight - 36);
    setZoom(Math.min(1, availableWidth / design.width, availableHeight / design.height));
  }

  async function toggleFullscreen() {
    if (document.fullscreenElement) {
      await document.exitFullscreen();
      return;
    }

    await studioRoot.requestFullscreen();
  }

  function validateDesign() {
    if (!backgroundSource()) return "اختر قالباً أو ارفع صورة للقالب.";
    if (templateKey === "custom" && !backgroundDataUrl && !currentBackgroundFile && !currentCertificate?.background_url) {
      return "ارفع صورة القالب المخصص.";
    }
    if (!design.elements.length) return "أضف مربع نص واحداً على الأقل.";

    return null;
  }

  function appendNested(formData, prefix, value) {
    if (Array.isArray(value)) {
      value.forEach((item, index) => appendNested(formData, `${prefix}[${index}]`, item));
      return;
    }
    if (value && typeof value === "object") {
      Object.entries(value).forEach(([key, item]) => appendNested(formData, `${prefix}[${key}]`, item));
      return;
    }

    formData.append(prefix, typeof value === "boolean" ? (value ? "1" : "0") : String(value ?? ""));
  }

  function dataUrlToBlob(dataUrl) {
    const [metadata, encoded] = dataUrl.split(",");
    const mimeType = metadata.match(/data:([^;]+)/)?.[1] || "image/png";
    const bytes = atob(encoded);
    const output = new Uint8Array(bytes.length);
    for (let index = 0; index < bytes.length; index += 1) output[index] = bytes.charCodeAt(index);

    return new Blob([output], { type: mimeType });
  }

  async function saveCertificate() {
    if (certificateLimitReached()) {
      setSaveStatus(certificateLimitMessage(), "error");
      return;
    }

    const title = saveTitleInput.value.trim();
    if (!title) {
      setSaveStatus("اكتب اسماً للتصميم.", "error");
      saveTitleInput.focus();
      return;
    }

    const validationMessage = validateDesign();
    if (validationMessage) {
      setSaveStatus(validationMessage, "error");
      return;
    }

    confirmSaveButton.disabled = true;
    setSaveStatus("جارٍ حفظ الشهادة…");
    const oldDraftKey = draftKey();
    const formData = new FormData();
    formData.append("title", title);
    formData.append("template_key", templateKey);
    appendNested(formData, "design", {
      ...design,
      student_name: recipients.getState().mode === "single" ? recipients.activeName() : ""
    });

    if (templateKey === "custom" && currentBackgroundFile) {
      formData.append("background", currentBackgroundFile);
    } else if (templateKey === "custom" && backgroundDataUrl && !currentCertificate?.background_url) {
      const blob = dataUrlToBlob(backgroundDataUrl);
      formData.append("background", blob, `certificate-background.${blob.type.split("/")[1] || "png"}`);
    }

    let url = config.routes.store;
    if (currentCertificate) {
      url = `${config.routes.updateBase}/${currentCertificate.id}`;
      formData.append("_method", "PATCH");
      formData.append("version", currentCertificate.version);
    }

    const isCreatingCertificate = !currentCertificate;

    try {
      const response = await fetch(url, {
        method: "POST",
        credentials: "same-origin",
        headers: { Accept: "application/json", "X-CSRF-TOKEN": config.csrfToken },
        body: formData
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(Object.values(body.errors || {}).flat()[0] || body.message || "تعذر حفظ الشهادة.");

      currentCertificate = body.data;
      if (isCreatingCertificate) savedCertificatesCount += 1;
      currentBackgroundFile = null;
      backgroundDataUrl = null;
      if (templateKey === "custom" && currentCertificate.background_url) backgroundImage.src = currentCertificate.background_url;
      localStorage.removeItem(oldDraftKey);
      localStorage.removeItem(draftKey());
      saveTitleInput.value = currentCertificate.title;
      syncCertificateTitleUi();
      setSaveStatus("تم الحفظ في حسابك.", "success");
      setSaveIndicator("تم حفظ جميع التغييرات", "success");
      window.setTimeout(() => saveDialog.close(), 700);
    } catch (error) {
      setSaveStatus(error.message, "error");
    } finally {
      confirmSaveButton.disabled = false;
    }
  }

  async function openSaveFlow() {
    const validationMessage = validateDesign();
    if (validationMessage) {
      setSaveIndicator(validationMessage, "error");
      return;
    }

    if (!config.authenticated) {
      persistDraft(true);
      guestDialog.showModal();
      return;
    }
    if (!config.canSave) {
      persistDraft();
      setSaveIndicator("الحفظ متاح لحساب معلم أو مدير نشط.", "error");
      return;
    }

    if (certificateLimitReached()) {
      setSaveIndicator(certificateLimitMessage(), "error");
      return;
    }

    saveTitleInput.value = currentCertificate?.title || saveTitleInput.value || "شهادة جديدة";
    syncCertificateTitleUi();
    setSaveStatus();
    saveDialog.showModal();
    window.setTimeout(() => saveTitleInput.select(), 40);
  }

  function loadImage(source) {
    return new Promise((resolve, reject) => {
      const image = new Image();
      image.onload = () => resolve(image);
      image.onerror = () => reject(new Error("تعذر تحميل قالب الشهادة."));
      image.src = source;
    });
  }

  async function ensureDesignFontsLoaded() {
    if (!document.fonts) return;

    const fontRequests = new Map();
    design.elements.forEach((element) => {
      const key = `${element.font_family}:${element.font_weight}`;
      if (fontRequests.has(key)) return;

      fontRequests.set(key, {
        family: element.font_family,
        descriptor: `${element.font_weight} 16px "${element.font_family}"`,
        sample: element.text || "شهادة"
      });
    });

    await Promise.all([...fontRequests.values()].map(async (fontRequest) => {
      const loadedFaces = await document.fonts.load(fontRequest.descriptor, fontRequest.sample);
      if (!loadedFaces.length) {
        throw new Error(`تعذر تحميل الخط "${fontRequest.family}". أعد المحاولة أو اختر خط RB المتاح على جهازك داخل الأداة.`);
      }
    }));
    await document.fonts.ready;
  }

  async function renderOutputCanvas(studentName = recipients?.activeName(), dpi = 300) {
    const validationMessage = validateDesign();
    if (validationMessage) throw new Error(validationMessage);
    await ensureDesignFontsLoaded();
    const output = document.createElement("canvas");
    const scale = dpi === 300 ? Math.min((design.width >= design.height ? 3508 : 2480) / design.width, (design.width >= design.height ? 2480 : 3508) / design.height) : 1;
    output.width = Math.round(design.width * scale);
    output.height = Math.round(design.height * scale);
    const context = output.getContext("2d");
    context.fillStyle = "#ffffff";
    context.fillRect(0, 0, output.width, output.height);
    context.scale(scale, scale);
    if (backgroundSource()) {
      const image = await loadImage(backgroundSource());
      context.drawImage(image, 0, 0, design.width, design.height);
    }

    design.elements.forEach((element) => {
      context.save();
      context.translate(element.x + element.width / 2, element.y + element.height / 2);
      context.rotate(element.rotation * Math.PI / 180);
      context.globalAlpha = element.opacity;
      context.beginPath();
      context.rect(-element.width / 2, -element.height / 2, element.width, element.height);
      context.clip();
      const layout = certificateTextLayout(context, element, studentName);
      if (element.text.includes(STUDENT_VARIABLE) && !layout.fits) throw new Error(`مساحة اسم «${studentName || "الطالب"}» صغيرة. وسّع مربع الاسم قبل التصدير.`);
      context.fillStyle = element.color;
      context.textAlign = element.text_align;
      context.textBaseline = "top";
      context.direction = element.direction;
      const lineHeight = layout.size * 1.25;
      const lines = layout.lines;
      const startY = -element.height / 2 + Math.max(4, (element.height - lines.length * lineHeight) / 2);
      const x = element.text_align === "right"
        ? element.width / 2 - 8
        : element.text_align === "left"
          ? -element.width / 2 + 8
          : 0;
      lines.forEach((line, index) => context.fillText(line, x, startY + index * lineHeight));
      context.restore();
    });

    return output;
  }

  function canvasBlob(output) {
    return encodeCertificateCanvas(output);
  }

  async function outputBlob() {
    const output = await renderOutputCanvas();
    try { return await canvasBlob(output); }
    finally { output.width = output.height = 1; }
  }

  function downloadBlob(blob, filename) {
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  function trackGeneration() {
    fetch(config.routes.metrics, {
      method: "POST",
      credentials: "same-origin",
      keepalive: true,
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": config.csrfToken
      },
      body: JSON.stringify({ event: "certificate_generate" })
    }).catch(() => {});
  }

  async function openPreview() {
    try {
      setSaveIndicator("نجهّز المعاينة النهائية…");
      const previewCanvas = await renderOutputCanvas(recipients.activeName(), 96);
      const blob = await canvasBlob(previewCanvas);
      previewCanvas.width = previewCanvas.height = 1;
      if (!blob) throw new Error("تعذر إنشاء صورة الشهادة.");
      if (previewObjectUrl) URL.revokeObjectURL(previewObjectUrl);
      previewObjectUrl = URL.createObjectURL(blob);
      previewImage.src = previewObjectUrl;
      previewDialog.showModal();
      setSaveIndicator("المعاينة جاهزة");
    } catch (error) {
      setSaveIndicator(error.message, "error");
    }
  }

  async function downloadPng() {
    try {
      if (design.elements.some((element) => element.text.includes(STUDENT_VARIABLE)) && !recipients.activeName()) throw new Error("اكتب اسم الطالب قبل تنزيل الشهادة.");
      const blob = await outputBlob();
      if (!blob) throw new Error("تعذر إنشاء صورة الشهادة.");
      downloadBlob(blob, "muallem-certificate.png");
      trackGeneration();
      setSaveIndicator("تم تنزيل الشهادة", "success");
    } catch (error) {
      setSaveIndicator(error.message, "error");
    }
  }

  async function printCertificate() {
    if (design.elements.some((element) => element.text.includes(STUDENT_VARIABLE)) && !recipients.activeName()) {
      setSaveIndicator("اكتب اسم الطالب قبل طباعة الشهادة.", "error");
      return;
    }
    const printWindow = window.open("", "_blank");
    if (!printWindow) {
      setSaveIndicator("اسمح بالنوافذ المنبثقة حتى تتمكن من الطباعة.", "error");
      return;
    }

    try {
      printWindow.opener = null;
      const output = await renderOutputCanvas();
      const dataUrl = output.toDataURL("image/png", 1);
      printWindow.document.open();
      printWindow.document.write(`<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>طباعة الشهادة</title><style>@page{size:A4 ${design.width >= design.height ? "landscape" : "portrait"};margin:0}html,body{margin:0;width:100%;height:100%;display:grid;place-items:center;background:#fff}img{display:block;max-width:100%;max-height:100%;object-fit:contain}@media print{img{width:100%;height:100%}}</style></head><body><img src="${dataUrl}" alt="الشهادة"></body></html>`);
      printWindow.document.close();
      printWindow.addEventListener("load", () => {
        printWindow.focus();
        printWindow.print();
      }, { once: true });
      trackGeneration();
    } catch (error) {
      printWindow.close();
      setSaveIndicator(error.message, "error");
    }
  }

  function isTypingTarget(target) {
    return target.matches("input, textarea, select, [contenteditable='true']");
  }

  function nudgeSelectedElement(event) {
    const element = selectedElement();
    if (!element || element.locked) return false;
    const amount = event.shiftKey ? 10 : 1;
    if (event.key === "ArrowRight") element.x = clamp(element.x + amount, 0, design.width - element.width);
    else if (event.key === "ArrowLeft") element.x = clamp(element.x - amount, 0, design.width - element.width);
    else if (event.key === "ArrowDown") element.y = clamp(element.y + amount, 0, design.height - element.height);
    else if (event.key === "ArrowUp") element.y = clamp(element.y - amount, 0, design.height - element.height);
    else return false;

    const node = elementNode(element.id);
    if (node) applyElementStyle(node, element);
    markChanged();

    return true;
  }

  document.querySelectorAll("[data-certificate-template]").forEach((button) => {
    button.addEventListener("click", () => selectTemplate(button.dataset.certificateTemplate));
  });
  sidebarTabs.forEach((tab) => {
    if (tab.dataset.certificateSidebarTab === "properties") return;
    tab.addEventListener("click", () => showSidebarPanel(tab.dataset.certificateSidebarTab, { scrollOnMobile: true }));
  });
  backgroundInput.addEventListener("change", () => {
    const file = backgroundInput.files?.[0];
    if (file) useUploadedBackground(file);
  });
  document.getElementById("addCertificateTextBtn").addEventListener("click", () => addText());
  propertiesForm.addEventListener("input", updateSelectedElement);
  propertiesForm.addEventListener("change", updateSelectedElement);
  document.getElementById("deleteCertificateElementBtn").addEventListener("click", deleteSelectedElement);
  document.getElementById("duplicateCertificateElementBtn").addEventListener("click", duplicateSelectedElement);
  document.getElementById("certificateZoomOutBtn").addEventListener("click", () => setZoom(zoom - 0.1));
  document.getElementById("certificateZoomInBtn").addEventListener("click", () => setZoom(zoom + 0.1));
  document.getElementById("certificateFitBtn").addEventListener("click", fitCanvas);
  fullscreenButton.addEventListener("click", toggleFullscreen);
  document.addEventListener("fullscreenchange", () => {
    const isFullscreen = document.fullscreenElement === studioRoot;
    fullscreenButton.setAttribute("aria-label", isFullscreen ? "إنهاء ملء الشاشة" : "ملء الشاشة");
    fullscreenButton.querySelector("i").className = `fa-solid ${isFullscreen ? "fa-compress" : "fa-expand"}`;
    window.requestAnimationFrame(fitCanvas);
  });
  zoomRange.addEventListener("input", () => setZoom(Number(zoomRange.value) / 100));
  undoButton.addEventListener("click", () => restoreHistory(historyIndex - 1));
  redoButton.addEventListener("click", () => restoreHistory(historyIndex + 1));
  saveButton.addEventListener("click", openSaveFlow);
  renameButton.addEventListener("click", openSaveFlow);
  document.getElementById("guestCertificateSavePromptBtn")?.addEventListener("click", openSaveFlow);
  document.getElementById("certificatePreviewBtn").addEventListener("click", openPreview);
  document.getElementById("printCertificateBtn").addEventListener("click", () => recipients.openExport());
  document.getElementById("downloadCertificatePdfBtn").addEventListener("click", () => {
    previewDialog.close();
    document.querySelector('[name="certificate_export_format"][value="pdf"]').checked = true;
    recipients.openExport(true);
  });
  document.getElementById("downloadCertificatePngBtn").addEventListener("click", downloadPng);
  document.getElementById("printCertificatePreviewBtn").addEventListener("click", printCertificate);
  saveForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    await saveCertificate();
  });
  document.querySelectorAll("[data-close-certificate-save]").forEach((button) => button.addEventListener("click", () => saveDialog.close()));
  document.querySelectorAll("[data-close-certificate-guest]").forEach((button) => button.addEventListener("click", () => guestDialog.close()));
  document.querySelectorAll("[data-close-certificate-preview]").forEach((button) => button.addEventListener("click", () => previewDialog.close()));
  document.getElementById("certificateRegisterLink")?.addEventListener("click", () => persistDraft(true));
  document.getElementById("certificateLoginLink")?.addEventListener("click", () => persistDraft(true));
  document.getElementById("createNewCertificateLink")?.addEventListener("click", () => {
    startingNew = true;
    clearTimeout(draftTimer);
    localStorage.removeItem(draftKey());
    localStorage.removeItem(draftKey(null));
    localStorage.removeItem(`${baseDraftKey}:new`);
  });
  canvas.addEventListener("pointerdown", (event) => {
    if (event.target === canvas || event.target === backgroundImage) selectElement(null);
  });

  document.addEventListener("keydown", (event) => {
    if (document.querySelector("dialog[open]")) return;
    if (isTypingTarget(event.target)) return;
    const usesCommandKey = event.ctrlKey || event.metaKey;
    if (usesCommandKey && event.key.toLowerCase() === "z") {
      event.preventDefault();
      restoreHistory(historyIndex + (event.shiftKey ? 1 : -1));
      return;
    }
    if (usesCommandKey && event.key.toLowerCase() === "y") {
      event.preventDefault();
      restoreHistory(historyIndex + 1);
      return;
    }
    if (usesCommandKey && event.key.toLowerCase() === "d") {
      event.preventDefault();
      duplicateSelectedElement();
      return;
    }
    if (event.key === "Delete" || event.key === "Backspace") {
      if (selectedElementId) {
        event.preventDefault();
        deleteSelectedElement();
      }
      return;
    }
    if (event.key === "Escape") {
      selectElement(null);
      return;
    }
    if (nudgeSelectedElement(event)) event.preventDefault();
  });

  async function initialize() {
    const guestDraft = config.authenticated && !currentCertificate ? readDraft(`${baseDraftKey}:guest:new`) : null;
    const legacyKey = `${baseDraftKey}:${currentCertificate?.id || "new"}`;
    const certificateDraft = (guestDraft?.pendingSave || guestDraft?.pendingHandoff ? guestDraft : null) || readDraft() || readDraft(legacyKey);
    const serverUpdatedAt = currentCertificate ? Date.parse(currentCertificate.updated_at) : 0;
    const useDraft = certificateDraft && (!currentCertificate || certificateDraft.updatedAt > serverUpdatedAt);
    const initial = useDraft ? certificateDraft : currentCertificate;

    if (initial) {
      templateKey = initial.templateKey || initial.template_key || defaultTemplateKey;
      design = normalizeDesign(initial.design);
      backgroundDataUrl = initial.backgroundDataUrl || null;
      saveTitleInput.value = initial.title || "شهادة جديدة";
    }

    recipients.restore(useDraft ? certificateDraft.recipients : { singleName: initial?.design?.student_name || "" });
    if (useDraft) {
      persistDraft();
      localStorage.removeItem(legacyKey);
      if (guestDraft && initial === guestDraft) localStorage.removeItem(`${baseDraftKey}:guest:new`);
    }

    syncCertificateTitleUi();

    renderEditor();
    showSidebarPanel("recipients");
    window.requestAnimationFrame(fitCanvas);
    pushHistory();
    document.fonts?.ready.then(renderElements);
    if (currentCertificate && !useDraft) setSaveIndicator("تم تحميل النسخة المحفوظة", "success");
    else if (useDraft) setSaveIndicator("تم استرجاع مسودتك الأخيرة", "success");

    if (certificateDraft?.pendingSave && config.authenticated && config.canSave && !currentCertificate) {
      if (certificateLimitReached()) {
        setSaveIndicator(certificateLimitMessage(), "error");
      } else {
        saveTitleInput.value = certificateDraft.title || "شهادة جديدة";
        saveDialog.showModal();
      }
    }
  }

  recipients = setupCertificateRecipients({
    config,
    getDesign: () => design,
    refresh: renderElements,
    changed: (pending = false) => pending ? persistDraft(false, true) : scheduleDraft(),
    insertVariable(bindSelected) {
      const element = bindSelected ? selectedElement() : design.elements.find((item) => item.text.includes(STUDENT_VARIABLE)) || design.elements.find((item) => item.text === "اسم الطالب/ـة");
      if (element) {
        if (bindSelected || !element.text.includes(STUDENT_VARIABLE)) element.text = STUDENT_VARIABLE;
        renderEditor();
        selectElement(element.id);
      } else {
        addText(defaultText({ text: STUDENT_VARIABLE, x: design.width * .15, y: design.height * .42, width: design.width * .7, height: design.height * .12, font_size: 54, font_weight: 900, color: "#6d28d9" }));
      }
      markChanged({ immediateHistory: true });
    },
    renderCanvas: renderOutputCanvas,
    download: downloadBlob,
    track: trackGeneration
  });
  new ResizeObserver(() => { if (!pointerOperation) fitCanvas(); }).observe(viewport);
  window.addEventListener("pagehide", () => persistDraft());
  initialize();
}
