const paths = {
  "arrow-right": "M5 12h14m-6-6 6 6-6 6",
  "arrow-left": "M19 12H5m6-6-6 6 6 6",
  "chevron-left": "m15 5-7 7 7 7",
  "chevron-right": "m9 5 7 7-7 7",
  "chevron-down": "m5 9 7 7 7-7",
  "angles-down": "m6 5 6 6 6-6M6 12l6 6 6-6",
  "angles-up": "m6 12 6-6 6 6m-12 7 6-6 6 6",
  "plus": "M12 5v14M5 12h14",
  "minus": "M5 12h14",
  "xmark": "m6 6 12 12M6 18 18 6",
  "rotate-left": "M3 4v6h6M3 10a9 9 0 1 1 1 9",
  "rotate-right": "M21 4v6h-6m6 0a9 9 0 1 0-1 9",
  "rotate": "M21 4v6h-6m6 0a9 9 0 1 0-1 9",
  "folder-open": "M3 9V5h7l2 3h9v3M3 9l2 11h15l2-9H8l-3 9",
  "file-circle-plus": "M14 2H4v20h10M14 2l5 5h-5V2m5 12v8m-4-4h8",
  "cloud-arrow-up": "M6 18a5 5 0 0 1-1-10 7 7 0 0 1 13-2 6 6 0 0 1 0 12m-6 3V11m-4 4 4-4 4 4",
  "cloud": "M6 18a5 5 0 0 1-1-10 7 7 0 0 1 13-2 6 6 0 0 1 0 12H6",
  "display": "M3 3h18v14H3V3m9 14v4m-5 0h10",
  "expand": "M3 9V3h6m6 0h6v6M3 15v6h6m6 0h6v-6",
  "compress": "M9 3v6H3m12-6v6h6M3 15h6v6m6 0v-6h6",
  "ellipsis": "M5 12h.01M12 12h.01M19 12h.01",
  "circle-question": "M9 8a3 3 0 1 1 5 2c-2 1-2 1-2 3m0 4h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0",
  "broom": "m14 10 7-8M4 12l6-4 8 8-4 6-10-10m0 0-2 6 6 4 6 0m-6-6-3 3",
  "pen": "m3 17 12-12 4 4L7 21H3v-4m12-12 2-2a2 2 0 0 1 3 3l-1 3",
  "highlighter": "m5 15 9-12 7 5-9 12-7-5m1 1-3 5h6l2-3",
  "eraser": "m3 14 10-11a2 2 0 0 1 3 0l5 5a2 2 0 0 1 0 3l-8 10H8l-5-4a2 2 0 0 1 0-3m4-4 10 9m-4 2h9",
  "arrow-pointer": "m4 2 16 10-8 2-4 8L4 2",
  "font": "m3 20 7-16h4l7 16M6 14h12M1 20h5m12 0h5",
  "clock": "M12 6v6l4 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0",
  "hourglass-half": "M5 3h14M5 21h14M7 3v5l10 8v5M17 3v5L7 16v5m0-14h10M7 18h10",
  "stopwatch": "M9 2h6m-3 0v3m6 1 2-2m-8 5v5l3 2m5-2a8 8 0 1 1-16 0 8 8 0 0 1 16 0",
  "traffic-light": "M8 2h8v20H8V2m4 4h.01M12 12h.01M12 18h.01M4 5l4 3m12-3-4 3M4 12l4 3m12-3-4 3",
  "ranking-star": "M3 21V11h6v10m0 0V6h6v15m0 0v-7h6v7M1 21h22M12 1v2",
  "dice": "M4 3h16a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1m3 4h.01M17 7h.01M12 12h.01M7 17h.01M17 17h.01",
  "shuffle": "M3 5h3c5 0 7 14 12 14h3m-4-4 4 4-4 3M3 19h3c5 0 7-14 12-14h3m-4-3 4 3-4 4",
  "image": "M3 3h18v18H3V3m0 13 5-5 5 5 3-3 5 5M16 7h.01",
  "calendar-days": "M4 5h16v16H4V5m4-3v6m8-6v6M4 10h16M8 14h1m6 0h1m-8 4h1m6 0h1",
  "users": "M15 21v-3a6 6 0 0 0-12 0v3m17 0v-3a5 5 0 0 0-3-5M13 6a4 4 0 1 1-8 0 4 4 0 0 1 8 0m4-3a4 4 0 0 1 0 7",
  "users-rectangle": "M2 3h20v18H2V3m3 13c0-5 5-5 5 0m4 0c0-5 5-5 5 0M7 8h.01M17 8h.01",
  "play": "m8 4 12 8-12 8V4",
  "pause": "M7 4v16M17 4v16",
  "circle-play": "m10 8 6 4-6 4V8m12 4a10 10 0 1 1-20 0 10 10 0 0 1 20 0",
  "qrcode": "M2 2h7v7H2V2m13 0h7v7h-7V2M2 15h7v7H2v-7m11-2h4v4h5v5h-9v-5m4 5v-1",
  "square-poll-vertical": "M3 3h18v18H3V3m5 12v3m4-9v9m4-12v12",
  "palette": "M12 22a10 10 0 1 1 10-10c0 3-2 4-5 3s-5 1-3 3 0 4-2 4M7 7h.01M12 5h.01M17 8h.01M5 12h.01",
  "sliders": "M4 3v7m0 4v7m8-18v12m0 4v2m8-18v3m0 4v11M1 10h6m2 5h6m2-9h6",
  "copy": "M9 9h12v12H9V9M5 15H3V3h12v2",
  "lock": "M5 10h14v12H5V10m3 0V6a4 4 0 0 1 8 0v4m-4 5v3",
  "lock-open": "M5 10h14v12H5V10m3 0V6a4 4 0 0 1 8 0m-4 9v3",
  "layer-group": "m2 7 10-5 10 5-10 5L2 7m0 5 10 5 10-5M2 17l10 5 10-5",
  "trash": "M3 6h18M9 6V2h6v4M5 6l1 16h12l1-16M10 10v8m4-8v8",
  "grip": "M6 5h.01M12 5h.01M18 5h.01M6 12h.01M12 12h.01M18 12h.01M6 19h.01M12 19h.01M18 19h.01",
  "bold": "M6 3h7a4 4 0 0 1 0 8H6V3m0 8h8a5 5 0 0 1 0 10H6V11",
  "italic": "M10 3h10M4 21h10m2-18L8 21",
  "underline": "M6 3v8a6 6 0 0 0 12 0V3M3 21h18",
  "align-center": "M3 4h18M7 9h10M3 14h18M7 19h10",
  "align-left": "M3 4h18M3 9h10M3 14h18M3 19h10",
  "align-right": "M3 4h18M11 9h10M3 14h18M11 19h10",
  "link": "m10 14 4-4m-6 7-2 2a4 4 0 0 1-5-5l5-5a4 4 0 0 1 5 0m2-2 2-2a4 4 0 0 1 6 6l-5 5a4 4 0 0 1-5 0",
  "moon": "M21 14A10 10 0 1 1 10 3a8 8 0 0 0 11 11",
  "border-all": "M3 3h18v18H3V3m9 0v18M3 12h18",
  "arrow-up-right-from-square": "M14 3h7v7m0-7L11 13M9 3H3v18h18v-6",
  "shield-halved": "m12 2 9 4v7c0 5-9 9-9 9s-9-4-9-9V6l9-4v20",
  "wand-magic-sparkles": "m3 19 12-12 4 4L7 23l-4-4M5 2v6M2 5h6m10-3v4m-2-2h4",
  "square": "M3 3h18v18H3V3",
  "circle": "M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0",
  "spinner": "M22 12a10 10 0 1 1-10-10"
};
Object.assign(paths, {
  pencil: paths.pen, "pen-to-square": paths.pen, chalkboard: paths.display,
  "cloud-sun": paths.cloud, shapes: paths["border-all"], "circle-pause": paths.pause
});

export function setupBoardIcons(root, additionalPaths = {}) {
  const iconPaths = { ...paths, ...additionalPaths };
  function render(element) {
    const name = [...element.classList].map((value) => value.replace(/^fa-/, "")).find((value) => iconPaths[value]);
    if (!name || element.dataset.boardIcon === name) return;
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttribute("viewBox", "0 0 24 24");
    svg.setAttribute("fill", "none");
    svg.setAttribute("stroke", "currentColor");
    svg.setAttribute("stroke-width", name === "ellipsis" || name === "grip" ? "3.5" : "1.8");
    svg.setAttribute("stroke-linecap", "round");
    svg.setAttribute("stroke-linejoin", "round");
    svg.setAttribute("aria-hidden", "true");
    const path = document.createElementNS("http://www.w3.org/2000/svg", "path");
    path.setAttribute("d", iconPaths[name]);
    svg.append(path);
    element.replaceChildren(svg);
    element.dataset.boardIcon = name;
  }
  function scan(node) {
    if (node.nodeType !== 1) return;
    if (node.matches("i.fa-solid, i.fa-regular")) render(node);
    node.querySelectorAll("i.fa-solid, i.fa-regular").forEach(render);
  }
  scan(root);
  new MutationObserver((mutations) => {
    for (const mutation of mutations) {
      if (mutation.type === "attributes") {
        if (mutation.target.matches("i")) render(mutation.target);
      } else mutation.addedNodes.forEach(scan);
    }
  }).observe(root, { childList: true, subtree: true, attributes: true, attributeFilter: ["class"] });
}
