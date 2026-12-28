import "./campaigns/tracking.js";
if (document.querySelector(".teacher-panel")) import("./teacher-panel.js");
if (document.querySelector("[data-markdown-editor]")) import("./common/markdown-editor.js");
if (document.getElementById("qrForm")) import("./qr-tool.js");
if (document.getElementById("certificateAppConfig")) import("./certificate-tool.js");
if (document.querySelector("#shortLinkStudio, [data-short-link-create], [data-short-link-tools]")) import("./short-links.js");
if (document.querySelector("[data-tool-directory]")) import("./home/index.js");
if (document.querySelector("[data-teacher-workspace]")) import("./common/teacher-workspace.js");

if (document.querySelector("[data-classroom-index]")) {
  import("./teacher-classrooms.js");
}

if (document.querySelector("[data-typing-trainer]")) {
  import("./typing-trainer/index.js");
}
if (document.querySelector(".typing-studio")) import("./typing-trainer/studio.js");
if (document.querySelector("[data-typing-create], [data-typing-entry], .typing-panel")) import("./typing-trainer/teacher.js");
if (document.querySelector("[data-typing-play]")) import("./typing-trainer/challenge.js");

if (document.querySelector("[data-smart-board], [data-smart-board-join]")) {
  import("./smart-board/index.js");
}

if (document.querySelector("[data-screen-recorder]")) {
  import("./screen-recorder/index.js");
}

function setupPublicScrollSpy() {
  const navigationLinks = [...document.querySelectorAll("[data-scrollspy-target]")];
  const siteHeader = document.querySelector(".site-header");

  if (!navigationLinks.length || !siteHeader) return;

  const targetIds = [...new Set(
    navigationLinks.map((link) => link.dataset.scrollspyTarget).filter(Boolean)
  )];
  const sections = targetIds
    .map((id) => document.getElementById(id))
    .filter(Boolean);

  if (!sections.length) return;

  let activeTarget = null;
  let updateFrame = null;

  const setActiveTarget = (targetId) => {
    if (targetId === activeTarget) return;

    activeTarget = targetId;
    navigationLinks.forEach((link) => {
      const isActive = link.dataset.scrollspyTarget === targetId;
      link.toggleAttribute("data-active", isActive);

      if (isActive) link.setAttribute("aria-current", "location");
      else link.removeAttribute("aria-current");
    });
  };

  const updateActiveTarget = () => {
    const activationLine = window.scrollY + siteHeader.offsetHeight + 24;
    let currentSection = sections[0];

    sections.forEach((section) => {
      const sectionTop = section.getBoundingClientRect().top + window.scrollY;

      if (sectionTop <= activationLine) currentSection = section;
    });

    const reachedPageEnd = window.scrollY + window.innerHeight
      >= document.documentElement.scrollHeight - 2;

    setActiveTarget(reachedPageEnd ? sections.at(-1).id : currentSection.id);
  };

  const requestActiveTargetUpdate = () => {
    if (updateFrame) return;

    updateFrame = window.requestAnimationFrame(() => {
      updateActiveTarget();
      updateFrame = null;
    });
  };

  navigationLinks.forEach((link) => {
    link.addEventListener("click", () => {
      setActiveTarget(link.dataset.scrollspyTarget);
    });
  });

  window.addEventListener("scroll", requestActiveTargetUpdate, { passive: true });
  window.addEventListener("resize", requestActiveTargetUpdate);
  window.addEventListener("hashchange", requestActiveTargetUpdate);
  window.requestAnimationFrame(updateActiveTarget);
}

function setupPageRevealAnimations() {
  const revealElements = [...document.querySelectorAll("[data-reveal]")];

  if (!revealElements.length) return;

  const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  if (prefersReducedMotion || !("IntersectionObserver" in window)) {
    revealElements.forEach((element) => element.classList.add("is-visible"));
    return;
  }

  document.querySelectorAll("[data-reveal-group]").forEach((group) => {
    [...group.children]
      .filter((element) => element.matches("[data-reveal]"))
      .forEach((element, index) => {
        element.style.setProperty("--reveal-delay", `${Math.min(index * 90, 270)}ms`);
      });
  });

  document.documentElement.classList.add("reveal-ready");

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;

      entry.target.classList.add("is-visible");
      observer.unobserve(entry.target);
    });
  }, {
    rootMargin: "0px 0px -8% 0px",
    threshold: 0.12
  });

  revealElements.forEach((element) => observer.observe(element));
}

function setupActivityCountAnimations() {
  const counters = [...document.querySelectorAll("[data-count-up]")];

  if (!counters.length) return;

  const formatter = new Intl.NumberFormat("en-US");
  const renderValue = (counter, value) => {
    counter.textContent = `${counter.dataset.countPrefix || ""}${formatter.format(value)}`;
  };
  const finish = (counter) => renderValue(counter, Number(counter.dataset.countValue || 0));
  const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  if (prefersReducedMotion || !("IntersectionObserver" in window)) {
    counters.forEach(finish);
    return;
  }

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;

      const counter = entry.target;
      const target = Number(counter.dataset.countValue || 0);
      const startedAt = performance.now();
      const duration = 1400;

      const update = (timestamp) => {
        const progress = Math.min((timestamp - startedAt) / duration, 1);
        const easedProgress = 1 - Math.pow(1 - progress, 3);
        renderValue(counter, Math.round(target * easedProgress));

        if (progress < 1) window.requestAnimationFrame(update);
      };

      renderValue(counter, 0);
      window.requestAnimationFrame(update);
      observer.unobserve(counter);
    });
  }, { threshold: 0.5 });

  counters.forEach((counter) => observer.observe(counter));
}

function setupBackToTopButton() {
  const backToTopButton = document.getElementById("backToTopBtn");

  if (!backToTopButton) return;

  const updateVisibility = () => {
    backToTopButton.classList.toggle("is-visible", window.scrollY > 360);
  };

  backToTopButton.addEventListener("click", () => {
    const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    window.scrollTo({
      top: 0,
      behavior: prefersReducedMotion ? "auto" : "smooth"
    });
  });

  window.addEventListener("scroll", updateVisibility, { passive: true });
  updateVisibility();
}

setupPublicScrollSpy();
setupPageRevealAnimations();
setupActivityCountAnimations();
setupBackToTopButton();

if (document.getElementById("wheelCanvas")) import("./wheel/index.js");

if (!document.getElementById("wheelCanvas")) {
  const mobileMenuBtn = document.getElementById("mobileMenuBtn");
  const mobileDrawer = document.getElementById("mobileDrawer");

  if (mobileMenuBtn && mobileDrawer) {
    const closeMobileDrawer = () => {
      mobileDrawer.classList.remove("is-open");
      mobileMenuBtn.setAttribute("aria-expanded", "false");
      mobileMenuBtn.innerHTML = '<i class="fa-solid fa-bars"></i>';
    };

    mobileMenuBtn.addEventListener("click", () => {
      const isOpen = mobileDrawer.classList.toggle("is-open");
      mobileMenuBtn.setAttribute("aria-expanded", String(isOpen));
      mobileMenuBtn.innerHTML = isOpen
        ? '<i class="fa-solid fa-xmark"></i>'
        : '<i class="fa-solid fa-bars"></i>';
    });

    mobileDrawer.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", closeMobileDrawer);
    });
  }
}

document.querySelectorAll('input[type="file"][accept*=".webp"]').forEach((input) => {
  input.addEventListener("change", () => {
    const file = input.files?.[0];
    const preview = document.getElementById(input.dataset.previewTarget || "");
    if (!file || !preview) return;
    preview.src = URL.createObjectURL(file);
    preview.classList.remove("hidden");
  });
});

document.querySelectorAll("[data-ad-placement-select]").forEach((select) => {
  const dimensions = select.closest("label")?.querySelector("[data-ad-placement-dimensions]");
  if (!dimensions) return;

  const updateDimensions = () => {
    dimensions.textContent = select.selectedOptions[0]?.dataset.imageDimensions || "";
  };

  select.addEventListener("change", updateDimensions);
  updateDimensions();
});

document.querySelectorAll("[data-confirm]").forEach((form) => {
  form.addEventListener("submit", (event) => {
    if (!confirm(form.dataset.confirm)) event.preventDefault();
  });
});

document.querySelectorAll("[data-rename-wheel]").forEach((button) => {
  button.addEventListener("click", async () => {
    const title = prompt("الاسم الجديد للقائمة", button.dataset.currentTitle);
    if (!title?.trim() || title.trim() === button.dataset.currentTitle) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const response = await fetch(button.dataset.renameWheel, {
      method: "PATCH",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        "X-CSRF-TOKEN": csrfToken
      },
      body: JSON.stringify({
        title: title.trim(),
        version: Number(button.dataset.version)
      })
    });
    const body = await response.json().catch(() => ({}));

    if (!response.ok) {
      alert(Object.values(body.errors || {}).flat()[0] || body.message || "تعذر تغيير الاسم.");
      return;
    }

    location.reload();
  });
});

const footerLinksEditor = document.querySelector("[data-footer-links-editor]");

if (footerLinksEditor) {
  const rowsContainer = footerLinksEditor.querySelector("[data-footer-links-rows]");
  const rowTemplate = footerLinksEditor.querySelector("[data-footer-link-template]");
  const addButton = footerLinksEditor.querySelector('[data-footer-link-action="add"]');
  const emptyState = footerLinksEditor.querySelector("[data-footer-links-empty]");
  const countLabel = footerLinksEditor.querySelector("[data-footer-links-count]");
  const preview = footerLinksEditor.querySelector("[data-footer-links-preview]");
  const previewEmpty = footerLinksEditor.querySelector("[data-footer-links-preview-empty]");
  const visibleCount = footerLinksEditor.querySelector("[data-footer-links-visible-count]");
  const maximumLinks = Number(footerLinksEditor.dataset.maxItems || 12);

  const rows = () => [...rowsContainer.querySelectorAll("[data-footer-link-row]")];

  const updatePreview = () => {
    preview.replaceChildren();
    let activeLinks = 0;

    rows().forEach((row) => {
      const activeInput = row.querySelector('[data-footer-link-field="is_active"]');
      if (!activeInput?.checked) return;

      const platformInput = row.querySelector('[data-footer-link-field="platform"]');
      const labelInput = row.querySelector('[data-footer-link-field="label"]');
      const previewItem = document.createElement("span");
      const icon = document.createElement("i");

      previewItem.className = "grid size-10 place-items-center rounded-xl border border-white/10 bg-white/5 text-slate-200";
      previewItem.setAttribute("aria-label", labelInput?.value.trim() || "رابط الفوتر");
      icon.className = platformInput?.selectedOptions[0]?.dataset.icon || "fa-solid fa-link";
      icon.setAttribute("aria-hidden", "true");
      previewItem.append(icon);
      preview.append(previewItem);
      activeLinks += 1;
    });

    visibleCount.textContent = String(activeLinks);
    previewEmpty.classList.toggle("hidden", activeLinks > 0);
  };

  const synchronizeRows = () => {
    const currentRows = rows();

    currentRows.forEach((row, index) => {
      row.querySelector("[data-footer-link-number]").textContent = String(index + 1);
      row.querySelector('[data-footer-link-action="up"]').disabled = index === 0;
      row.querySelector('[data-footer-link-action="down"]').disabled = index === currentRows.length - 1;

      row.querySelectorAll("[data-footer-link-field]").forEach((field) => {
        field.name = `footer_links[${index}][${field.dataset.footerLinkField}]`;
      });
      row.querySelectorAll("[data-footer-link-field-name]").forEach((field) => {
        field.name = `footer_links[${index}][${field.dataset.footerLinkFieldName}]`;
      });

      const platformInput = row.querySelector('[data-footer-link-field="platform"]');
      const icon = row.querySelector("[data-footer-link-icon]");
      const labelInput = row.querySelector('[data-footer-link-field="label"]');
      const title = row.querySelector("[data-footer-link-title]");

      icon.className = platformInput?.selectedOptions[0]?.dataset.icon || "fa-solid fa-link";
      title.textContent = labelInput?.value.trim() || "رابط جديد";
    });

    emptyState.classList.toggle("hidden", currentRows.length > 0);
    countLabel.textContent = String(currentRows.length);
    addButton.disabled = currentRows.length >= maximumLinks;
    updatePreview();
  };

  footerLinksEditor.addEventListener("click", (event) => {
    const actionButton = event.target.closest("[data-footer-link-action]");
    if (!actionButton) return;

    const action = actionButton.dataset.footerLinkAction;
    const row = actionButton.closest("[data-footer-link-row]");

    if (action === "add" && rows().length < maximumLinks) {
      const newRow = rowTemplate.content.firstElementChild.cloneNode(true);
      rowsContainer.append(newRow);
      newRow.querySelector('[data-footer-link-field="label"]')?.focus();
    } else if (action === "remove" && row) {
      row.remove();
    } else if (action === "up" && row?.previousElementSibling) {
      rowsContainer.insertBefore(row, row.previousElementSibling);
    } else if (action === "down" && row?.nextElementSibling) {
      rowsContainer.insertBefore(row.nextElementSibling, row);
    }

    synchronizeRows();
  });

  footerLinksEditor.addEventListener("input", synchronizeRows);
  footerLinksEditor.addEventListener("change", synchronizeRows);
  synchronizeRows();
}
