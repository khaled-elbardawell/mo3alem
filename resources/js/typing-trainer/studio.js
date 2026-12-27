import { setupBoardIcons } from "../smart-board/icons.js";

export function setupTypingStudio(root) {
  if (!root || root.dataset.studioReady) return;
  root.dataset.studioReady = "true";
  setupBoardIcons(root, {
    "volume-high": "M11 4 6 8H3v8h3l5 4V4m4 4a6 6 0 0 1 0 8m3-11a10 10 0 0 1 0 14",
    "volume-xmark": "M11 4 6 8H3v8h3l5 4V4m5 5 6 6m0-6-6 6",
    keyboard: "M3 5h18v14H3V5m3 4h1m3 0h1m3 0h1m3 0h0M6 12h1m3 0h1m3 0h1m3 0h0M7 16h10",
    route: "M7 4a2 2 0 1 0 0 4 2 2 0 0 0 0-4m10 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4M9 6h7a4 4 0 0 1 0 8H8a2 2 0 0 0 0 4h7",
    hand: "M8 12V5a2 2 0 0 1 4 0v7-9a2 2 0 0 1 4 0v9-6a2 2 0 0 1 4 0v9c0 4-3 7-7 7-3 0-5-2-7-5l-3-4a2 2 0 0 1 3-2l2 2",
    trophy: "M7 3h10v7a5 5 0 0 1-10 0V3m0 2H3v3a4 4 0 0 0 4 4m10-7h4v3a4 4 0 0 1-4 4M12 15v5m-5 1h10",
    star: "m12 2 3 6 7 1-5 5 1 8-6-4-6 4 1-8-5-5 7-1 3-6",
  });
  const fullscreen = root.querySelector("[data-studio-fullscreen], [data-typing-focus]");
  fullscreen?.addEventListener("click", async () => {
    try {
      if (document.fullscreenElement) await document.exitFullscreen();
      else await root.requestFullscreen?.();
    } catch {
      fullscreen.title = "ملء الشاشة غير متاح في هذا المتصفح";
    }
  });
  const updateFullscreen = () => {
    if (!fullscreen) return;
    const label = document.fullscreenElement ? "إنهاء ملء الشاشة" : "ملء الشاشة";
    fullscreen.setAttribute("aria-label", label);
    fullscreen.title = label;
    const icon = fullscreen.querySelector("i");
    if (icon) icon.className = document.fullscreenElement ? "fa-solid fa-compress" : "fa-solid fa-expand";
    const text = fullscreen.querySelector("span");
    if (text) text.textContent = label;
  };
  document.addEventListener("fullscreenchange", updateFullscreen);
  updateFullscreen();
  const toggle = root.querySelector("[data-typing-lessons-toggle]");
  const grid = root.querySelector(".typing-training-grid");
  toggle?.addEventListener("click", () => {
    const opened = grid.classList.toggle("lessons-open");
    toggle.setAttribute("aria-expanded", String(opened));
    toggle.querySelector("span").textContent = opened ? "العودة للتدريب" : "الدروس";
  });
  root.querySelector("[data-typing-lessons]")?.addEventListener("click", (event) => {
    if (!event.target.closest("button")) return;
    grid.classList.remove("lessons-open");
    toggle?.setAttribute("aria-expanded", "false");
    if (toggle) toggle.querySelector("span").textContent = "الدروس";
  });
}

document.querySelectorAll(".typing-studio").forEach(setupTypingStudio);
