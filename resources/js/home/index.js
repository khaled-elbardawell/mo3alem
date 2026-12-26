const directory = document.querySelector("[data-tool-directory]");

if (directory) {
  const search = directory.querySelector("[data-tool-search]");
  const filters = [...directory.querySelectorAll("[data-tool-filter]")];
  const cards = [...directory.querySelectorAll("[data-tool-card]")];
  const classroomCard = directory.querySelector("[data-classroom-card]");
  const count = directory.querySelector("[data-tool-count]");
  const empty = directory.querySelector("[data-tool-empty]");
  let category = "all";

  const normalize = (value) => value.toLocaleLowerCase("ar")
    .normalize("NFKD")
    .replace(/[\u064B-\u065F\u0670]/g, "")
    .replace(/[أإآ]/g, "ا")
    .replace(/ى/g, "ي")
    .trim();

  const render = () => {
    const query = normalize(search.value);
    let visible = 0;

    cards.forEach((card) => {
      const matchesCategory = category === "all" || card.dataset.category === category;
      const matchesSearch = normalize(card.dataset.search || "").includes(query);
      const matches = matchesCategory && matchesSearch;
      card.style.display = matches ? "" : "none";
      if (matches) visible += 1;
    });

    if (classroomCard) classroomCard.style.display = category === "all" && !query ? "" : "none";
    count.textContent = visible === 1
      ? "أداة واحدة متاحة"
      : visible === 2
        ? "أداتان متاحتان"
        : `${new Intl.NumberFormat("ar").format(visible)} أدوات متاحة`;
    empty.classList.toggle("hidden", visible > 0);
  };

  search.addEventListener("input", render);
  filters.forEach((filter) => filter.addEventListener("click", () => {
    category = filter.dataset.toolFilter;
    filters.forEach((item) => {
      const active = item === filter;
      item.setAttribute("aria-pressed", String(active));
      item.classList.toggle("border-violet-700", active);
      item.classList.toggle("bg-violet-700", active);
      item.classList.toggle("text-white", active);
      item.classList.toggle("border-violet-200", !active);
      item.classList.toggle("bg-white", !active);
      item.classList.toggle("text-slate-700", !active);
    });
    render();
  }));
}
