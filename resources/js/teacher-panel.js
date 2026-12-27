import { setupBoardIcons } from "./smart-board/icons.js";

setupBoardIcons(document.body, {
    house: "m3 10 9-7 9 7v11H3V10m6 11v-8h6v8",
    "chalkboard-user": "M9 3h12v13h-5M5 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6M1 21v-3a4 4 0 0 1 8 0v3m6-5v5m-3 0h6",
    keyboard: "M2 5h20v14H2V5m3 4h.01M9 9h.01M13 9h.01M17 9h.01M5 13h.01M9 13h.01M13 13h.01M17 13h.01M8 16h8",
    trophy: "M7 3h10v6a5 5 0 0 1-10 0V3m10 2h4v3a4 4 0 0 1-4 4M7 5H3v3a4 4 0 0 0 4 4m5 2v7m-5 0h10",
    award: "M17 8A5 5 0 1 1 7 8a5 5 0 0 1 10 0M8 12 6 22l6-3 6 3-2-10",
    "user-gear": "M15 6a4 4 0 1 1-8 0 4 4 0 0 1 8 0M3 22v-3a7 7 0 0 1 11-6m3 1v8m-4-4h8m-7-3 6 6m0-6-6 6",
    user: "M16 6a4 4 0 1 1-8 0 4 4 0 0 1 8 0M4 22v-3a8 8 0 0 1 16 0v3",
    bars: "M3 6h18M3 12h18M3 18h18",
    "magnifying-glass": "M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0m-2 5 6 6",
    "trash-can": "M3 6h18M9 6V2h6v4M5 6l1 16h12l1-16M10 10v8m4-8v8",
    "chart-column": "M3 3v18h18M7 17v-6m5 6V6m5 11v-9",
    "chart-line": "M3 3v18h18M6 15l5-5 4 3 6-8",
    "chart-pie": "M12 2v10h10A10 10 0 0 0 12 2M8 3a10 10 0 1 0 13 13H8V3",
    "rectangle-ad": "M2 4h20v16H2V4m4 11 3-7 3 7M7 12h4m6-4v7m0-4h-2v4h2",
    "clock-rotate-left": "M3 10a9 9 0 1 1 1 7M3 3v7h7m2-4v6l4 3",
    "magnifying-glass-chart": "M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0m-2 5 6 6M7 12v-2m3 2V6m3 6V8",
    "circle-check": "m7 12 3 3 7-7M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0",
    "user-check": "M13 6a4 4 0 1 1-8 0 4 4 0 0 1 8 0M2 22v-3a7 7 0 0 1 12-5m2 4 2 2 5-5",
    dharmachakra: "M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0M12 3v18M3 12h18M6 6l12 12M6 18 18 6",
});

const menus = [...document.querySelectorAll(".teacher-row-menu")];
menus.forEach(menu => menu.addEventListener("toggle", () => {
    if (menu.open) menus.forEach(other => { if (other !== menu) other.open = false; });
}));
document.addEventListener("click", event => menus.forEach(menu => {
    if (!menu.contains(event.target)) menu.open = false;
}));
document.addEventListener("keydown", event => {
    if (event.key !== "Escape") return;
    menus.filter(menu => menu.open).forEach(menu => {
        menu.open = false;
        menu.querySelector("summary")?.focus();
    });
});
