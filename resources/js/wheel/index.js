import { cleanName, nameKey, uniqueNames, createNamesParsingState, parseNamesChunk, finishNamesParsing, parseNamesText } from "./names.js";
import { uniformIndex } from "./selection.js";

const canvas = document.getElementById("wheelCanvas");
if (canvas) {
const ctx = canvas.getContext("2d");

const dataTabLabel = document.getElementById("dataTabLabel");
const participantCount = document.getElementById("participantCount");
const namesSearch = document.getElementById("namesSearch");
const quickNameInput = document.getElementById("quickNameInput");
const quickAddNameBtn = document.getElementById("quickAddNameBtn");
const autoExclude = document.getElementById("autoExclude");
const soundEnabled = document.getElementById("soundEnabled");
const spinDuration = document.getElementById("spinDuration");
const selectAllNames = document.getElementById("selectAllNames");
const selectedCountEl = document.getElementById("selectedCount");
const virtualList = document.getElementById("virtualList");
const virtualSpacer = document.getElementById("virtualSpacer");
const virtualItems = document.getElementById("virtualItems");
const spinBtn = document.getElementById("spinBtn");
const emptyStageNamesBtn = document.getElementById("emptyStageNamesBtn");
const centerSpinBtn = document.getElementById("centerSpinBtn");
const resultCard = document.getElementById("resultCard");
const resultName = document.getElementById("resultName");
const addNameBtn = document.getElementById("addNameBtn");
const nameDialog = document.getElementById("nameDialog");
const nameInput = document.getElementById("nameInput");
const confirmAddName = document.getElementById("confirmAddName");
const pasteNamesBtn = document.getElementById("pasteNamesBtn");
const pasteNamesDialog = document.getElementById("pasteNamesDialog");
const pasteNamesInput = document.getElementById("pasteNamesInput");
const pasteNamesPreview = document.getElementById("pasteNamesPreview");
const confirmPasteNames = document.getElementById("confirmPasteNames");
const namesPasteStatus = document.getElementById("namesPasteStatus");
const wheelActionStatus = document.getElementById("wheelActionStatus");
const importInput = document.getElementById("importInput");
const importTrigger = document.getElementById("importTrigger");
const importLoader = document.getElementById("importLoader");
const importLoaderTitle = document.getElementById("importLoaderTitle");
const importLoaderProgress = document.getElementById("importLoaderProgress");
const importProgressTrack = document.getElementById("importProgressTrack");
const importProgressBar = document.getElementById("importProgressBar");
const clearBtn = document.getElementById("clearBtn");
const clearSelectedBtn = document.getElementById("clearSelectedBtn");
const shuffleBtn = document.getElementById("shuffleBtn");
const newWheelBtn = document.getElementById("newWheelBtn");
const toolbarFullscreenBtn = document.getElementById("toolbarFullscreenBtn");
const toolbarSoundBtn = document.getElementById("toolbarSoundBtn");
const autoSpin = document.getElementById("autoSpin");
const autoSpinDelay = document.getElementById("autoSpinDelay");
const wheelWrap = document.getElementById("wheelWrap");
const wheelStage = document.querySelector(".wheel-stage");
const recallClassroomBtn = document.getElementById("recallClassroomBtn");
const guestClassroomDialog = document.getElementById("guestClassroomDialog");
const namesPanel = document.getElementById("namesPanel");
const mobileViewButtons = document.querySelectorAll("[data-wheel-view]");
const sideTabButtons = document.querySelectorAll("[data-side-tab]");
const spinSettingsPage = document.getElementById("spinSettingsPage");
const compactWheelLayout = window.matchMedia("(max-width: 1023px)");
const showResultsBtn = document.getElementById("showResultsBtn");
const saveCurrentSessionBtn = document.getElementById("saveCurrentSessionBtn");
const mobileMenuBtn = document.getElementById("mobileMenuBtn");
const mobileDrawer = document.getElementById("mobileDrawer");
const panelTabs = document.querySelectorAll(".panel-tabs button");
const dataPage = document.getElementById("dataPage");
const resultsPage = document.getElementById("resultsPage");
const winnersList = document.getElementById("winnersList");
const winnersTitle = document.getElementById("winnersTitle");
const resultsTabLabel = document.getElementById("resultsTabLabel");
const emptyResults = document.getElementById("emptyResults");
const emptyNames = document.getElementById("emptyNames");
const clearResultsBtn = document.getElementById("clearResultsBtn");
const exportResultsBtn = document.getElementById("exportResultsBtn");
const restoreAllResultsBtn = document.getElementById("restoreAllResultsBtn");
const celebration = document.getElementById("celebration");
const celebrationName = document.getElementById("celebrationName");
const celebrationCloseBtn = document.getElementById("celebrationCloseBtn");
const removeCelebrationWinnerBtn = document.getElementById("removeCelebrationWinnerBtn");
const keepCelebrationWinnerBtn = document.getElementById("keepCelebrationWinnerBtn");
const celebrationAudio = new Audio("/assets/voice.m4a");
const siteHeader = document.querySelector(".site-header");
const navSectionLinks = document.querySelectorAll(
  '.nav-links a[href^="#"], .mobile-drawer a[href^="#"]'
);
const smoothScrollLinks = document.querySelectorAll(
  '.brand[href^="#"], .nav-links a[href^="#"], .mobile-drawer a[href^="#"]'
);
const spinBtnText = spinBtn.querySelector(".spin-btn__text");
const faqSummaries = document.querySelectorAll(".faq-list summary");
const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
const configElement = document.getElementById("wheelAppConfig");
const wheelConfig = JSON.parse(configElement?.dataset.config || "{}");
const wheelEditor = document.getElementById("wheelEditor");
const savedWheelEditorHeader = document.getElementById("savedWheelEditorHeader");
const teacherWorkspace = document.querySelector("[data-teacher-workspace]");
const teacherWorkspaceDialog = document.getElementById("teacherWorkspaceDialog");
const saveWorkspaceTabs = document.querySelectorAll("[data-save-workspace]");
const competitionsBrowser = document.getElementById("competitionsBrowser");
const worksContainer = document.querySelector("[data-workspace-works]");
if (competitionsBrowser && worksContainer) {
  worksContainer.append(competitionsBrowser);
  competitionsBrowser.classList.remove("hidden");
}
const createCompetitionBtn = document.getElementById("createCompetitionBtn");
const competitionsSearch = document.getElementById("competitionsSearch");
const competitionsCards = document.getElementById("competitionsCards");
const competitionsStatus = document.getElementById("competitionsStatus");
const competitionsEmpty = document.getElementById("competitionsEmpty");
const competitionsLoader = document.getElementById("competitionsLoader");
const createCompetitionDialog = document.getElementById("createCompetitionDialog");
const createCompetitionForm = document.getElementById("createCompetitionForm");
const competitionTitle = document.getElementById("competitionTitle");
const competitionExistingListPanel = document.getElementById("competitionExistingListPanel");
const competitionNewListPanel = document.getElementById("competitionNewListPanel");
const competitionListSearch = document.getElementById("competitionListSearch");
const competitionListChoices = document.getElementById("competitionListChoices");
const competitionListsStatus = document.getElementById("competitionListsStatus");
const competitionNewListTitle = document.getElementById("competitionNewListTitle");
const loadMoreCompetitionListsBtn = document.getElementById("loadMoreCompetitionListsBtn");
const createCompetitionStatus = document.getElementById("createCompetitionStatus");
const confirmCreateCompetitionBtn = document.getElementById("confirmCreateCompetitionBtn");
const savedWheelsBrowser = document.getElementById("savedWheelsBrowser");
const createSavedWheelBtn = document.getElementById("createSavedWheelBtn");
const createSavedWheelDialog = document.getElementById("createSavedWheelDialog");
const createSavedWheelForm = document.getElementById("createSavedWheelForm");
const confirmCreateSavedWheelBtn = document.getElementById("confirmCreateSavedWheelBtn");
const createSavedWheelStatus = document.getElementById("createSavedWheelStatus");
const savedWheelsSearch = document.getElementById("savedWheelsSearch");
const savedWheelsCards = document.getElementById("savedWheelsCards");
const savedWheelsStatus = document.getElementById("savedWheelsStatus");
const savedWheelsEmpty = document.getElementById("savedWheelsEmpty");
const savedWheelsLoader = document.getElementById("savedWheelsLoader");
const backToSavedWheelsBtn = document.getElementById("backToSavedWheelsBtn");
const backToWorkspaceLabel = document.getElementById("backToWorkspaceLabel");
const savedWheelActiveState = document.getElementById("savedWheelActiveState");
const activeSavedWheelTitle = document.getElementById("activeSavedWheelTitle");
const activeWorkspaceHint = document.getElementById("activeWorkspaceHint");
const savedWheelTitle = document.getElementById("savedWheelTitle");
const saveStatus = document.getElementById("saveStatus");
const saveConflict = document.getElementById("saveConflict");
const reloadConflictBtn = document.getElementById("reloadConflictBtn");
const copyConflictBtn = document.getElementById("copyConflictBtn");
const localDraftKey = "nard-wheel-draft-v1";

const colors = [
  "#862bc5", "#3b82f6", "#65dba6", "#ffa544", "#e75a96", "#1ca6a4"
];

let names = [];
let winners = [];
let selectedIds = new Set();
let rotation = 0;
let spinning = false;
let muted = false;
let autoTimer = null;
let confettiTimers = [];
let pendingWinnerDecision = null;
let draggedNameIndex = null;
let idleSpinFrame = null;
let lastIdleSpinTime = null;
let currentSavedWheel = null;
let currentCompetition = null;
let serverConflictWheel = null;
let autosaveTimer = null;
let retryTimer = null;
let retryDelay = 2000;
let saveInFlightPromise = null;
let saveQueued = false;
let lastSavedSnapshot = null;
let savedWheelsCursor = null;
let savedWheelsHasMore = true;
let savedWheelsLoading = false;
let savedWheelsSearchTimer = null;
let savedWheelsAbortController = null;
let savedWheelsGeneration = 0;
let competitionsCursor = null;
let competitionsHasMore = true;
let competitionsLoading = false;
let competitionsSearchTimer = null;
let competitionsAbortController = null;
let competitionsGeneration = 0;
let competitionListsCursor = null;
let competitionListsHasMore = true;
let competitionListsLoading = false;
let competitionListsSearchTimer = null;
let competitionListsAbortController = null;
let selectedCompetitionListId = null;
let selectedClassroomId = null;
let selectedClassroomName = null;
let isHydrating = true;
let importingNames = false;
let savedWheelsCount = Number(wheelConfig.usage?.savedWheels) || 0;
let namesPasteStatusTimer = null;

const rowHeight = 46;
const overscan = 8;
const maximumSavedWheels = Number(wheelConfig.limits?.savedWheels) || 5;
const maximumNames = Number(wheelConfig.limits?.namesPerSavedWheel) || 2000;
const maximumImportFileSize = 20 * 1024 * 1024;
const idleSpinSpeedDegPerSecond = 8;
const wheelSpinEasing = "cubic-bezier(0.11, 0.75, 0.13, 1)";

celebrationAudio.preload = "auto";

function normalizeNames(inputNames, limit = maximumNames) {
  return uniqueNames(inputNames, limit);
}

function readLocalDraft() {
  try {
    const draft = JSON.parse(localStorage.getItem(localDraftKey) || "null");
    return draft && Array.isArray(draft.names) ? draft : null;
  } catch {
    return null;
  }
}

function serializeResults() {
  return winners.map((winner, index) => ({
    round: Number.isFinite(winner.round) ? winner.round : winners.length - index,
    name: winner.name,
    date: winner.time instanceof Date ? winner.time.toISOString() : winner.date || new Date().toISOString(),
    position: Number.isFinite(winner.nameNumber) ? winner.nameNumber : null
  }));
}

function deserializeResults(results) {
  if (!Array.isArray(results)) return [];

  return results
    .filter((result) => result && typeof result.name === "string")
    .map((result, index) => ({
      name: result.name,
      nameNumber: Number.isFinite(Number(result.position)) ? Number(result.position) : index + 1,
      round: Number.isFinite(Number(result.round)) ? Number(result.round) : results.length - index,
      time: result.date ? new Date(result.date) : new Date()
    }));
}

function persistLocalDraft(pending = false) {
  const draft = {
    names,
    excludedNames: names.filter((_, index) => !selectedIds.has(index)),
    results: serializeResults(),
    title: currentCompetition?.title || currentSavedWheel?.title || savedWheelTitle?.value?.trim() || "",
    savedWheelId: currentSavedWheel?.id || null,
    competitionId: currentCompetition?.id || null,
    version: currentCompetition?.version || currentSavedWheel?.version || null,
    pending,
    updatedAt: new Date().toISOString()
  };

  try {
    localStorage.setItem(localDraftKey, JSON.stringify(draft));
  } catch {
    setSaveStatus("تعذر حفظ المسودة محليًا في هذا المتصفح.", "error");
  }
}

function hydrateState(state) {
  isHydrating = true;
  names = normalizeNames(state?.names);
  winners = deserializeResults(state?.results);
  const excludedNames = new Set((Array.isArray(state?.excludedNames) ? state.excludedNames : []).map(nameKey));
  selectedIds = new Set(names.flatMap((name, index) => excludedNames.has(nameKey(name)) ? [] : [index]));
  rotation = 0;
  setWheelRotation(0);
  resultName.textContent = winners[0]?.name || "—";
  resultCard.hidden = false;
  drawWheel();
  renderVirtualList();
  renderWinners();
  isHydrating = false;
  persistLocalDraft(false);
}

function hydrateInitialState() {
  const serverCompetition = wheelConfig.competition;
  const serverWheel = wheelConfig.savedWheel;
  const localDraft = readLocalDraft();

  if (serverCompetition) {
    currentCompetition = serverCompetition;
    hydrateState({ names: serverCompetition.names, results: serverCompetition.results, excludedNames: localDraft?.competitionId === serverCompetition.id ? localDraft.excludedNames : [] });
    lastSavedSnapshot = getSavedListSnapshot();
    setSaveWorkspace("active");
    return;
  }

  if (serverWheel) {
    currentSavedWheel = serverWheel;
    hydrateState({ names: serverWheel.names, results: [], excludedNames: localDraft?.savedWheelId === serverWheel.id ? localDraft.excludedNames : [] });
    lastSavedSnapshot = getSavedListSnapshot();
    setSaveWorkspace("active");
    return;
  }

  if (localDraft) {
    hydrateState(localDraft);
    setSaveWorkspace(null);
    return;
  }

  if (wheelConfig.authenticated) {
    hydrateState({ names: [], results: [] });
    setSaveWorkspace(null);
    return;
  }

  hydrateState({ names, results: [] });
}

function setSaveStatus(message, tone = "neutral") {
  const statusElements = [
    saveStatus,
    createSavedWheelDialog?.open ? createSavedWheelStatus : null
  ].filter(Boolean);

  statusElements.forEach((statusElement) => {
    statusElement.textContent = message;
    statusElement.className = "m-0 min-h-5 text-xs font-bold";
    statusElement.classList.add(
      tone === "success" ? "text-emerald-700" :
        tone === "error" ? "text-red-700" :
          tone === "warning" ? "text-amber-700" : "text-slate-500"
    );
  });
}

function setSaveWorkspace(view = null) {
  const activeWorkspace = currentCompetition || currentSavedWheel;
  const showActiveState = view === "active" && Boolean(activeWorkspace);
  const selectedLabel = document.querySelector("[data-selected-classroom]");
  if (selectedLabel) {
    if (showActiveState) selectedLabel.textContent = `${currentCompetition ? "مسابقة" : "قائمة"}: ${activeWorkspace.title}`;
    else if (!selectedClassroomId) selectedLabel.textContent = names.length
      ? "قائمة مؤقتة جاهزة للاستخدام"
      : "أضف أسماء أو استدعِ صفًا للبدء";
  }
  const selectedWorkspace = view === "lists" || (showActiveState && currentSavedWheel)
    ? "lists"
    : "competitions";

  if (wheelConfig.authenticated) {
    wheelEditor?.classList.remove("hidden");
    savedWheelEditorHeader?.classList.toggle("hidden", !showActiveState);
    competitionsBrowser?.classList.remove("hidden");
    savedWheelsBrowser?.classList.toggle("hidden", view !== "lists");
    saveWorkspaceTabs.forEach((button) => {
      const isSelected = button.dataset.saveWorkspace === selectedWorkspace;
      button.classList.toggle("active", isSelected);
      button.setAttribute("aria-pressed", String(isSelected));
    });
  }

  if (showActiveState && activeSavedWheelTitle) {
    const isSavedList = Boolean(currentSavedWheel);

    activeSavedWheelTitle.textContent = activeWorkspace.title;
    ["row-span-2", "self-center", "text-center"].forEach((className) => {
      activeSavedWheelTitle.classList.toggle(className, isSavedList);
    });
    backToWorkspaceLabel.textContent = currentCompetition
      ? "العودة إلى مسابقاتي"
      : "العودة إلى قوائمي";
    activeWorkspaceHint.hidden = isSavedList;
    activeWorkspaceHint.textContent = isSavedList
      ? ""
      : "يتم حفظ الأسماء ونتائج اللفات تلقائيًا";
    if (copyConflictBtn) copyConflictBtn.hidden = Boolean(currentCompetition);
    if (currentSavedWheel) switchTab("data");
  }

  updateControlStates();
}

function getSavedListSnapshot() {
  if (!currentCompetition && !currentSavedWheel) return null;

  return JSON.stringify({
    title: (currentCompetition || currentSavedWheel).title,
    names,
    ...(currentCompetition ? { results: serializeResults() } : {})
  });
}

function markChanged(saveList = true) {
  if (isHydrating) return;
  if (selectedClassroomId) {
    const selectedLabel = document.querySelector("[data-selected-classroom]");
    if (selectedLabel) selectedLabel.textContent = "قائمة مخصصة جاهزة للاستخدام";
  }
  selectedClassroomId = null;
  selectedClassroomName = null;
  const activeWorkspace = currentCompetition || currentSavedWheel;
  persistLocalDraft(saveList && Boolean(activeWorkspace));

  if (!saveList || !wheelConfig.verified || !activeWorkspace || serverConflictWheel) return;

  clearTimeout(autosaveTimer);
  setSaveStatus("لديك تغييرات قيد الحفظ…");
  autosaveTimer = window.setTimeout(() => saveCurrentWheel(), 2000);
}

function setSaving(disabled) {
  if (confirmCreateSavedWheelBtn) confirmCreateSavedWheelBtn.disabled = disabled;
  if (confirmCreateCompetitionBtn) confirmCreateCompetitionBtn.disabled = disabled;
  if (backToSavedWheelsBtn) backToSavedWheelsBtn.disabled = disabled;
  saveWorkspaceTabs.forEach((button) => {
    button.disabled = disabled;
  });
}

async function requestJson(url, options) {
  const response = await fetch(url, {
    ...options,
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      "X-CSRF-TOKEN": wheelConfig.csrfToken,
      ...(options.headers || {})
    }
  });
  const body = await response.json().catch(() => ({}));
  return { response, body };
}

function setCompetitionsStatus(message, tone = "neutral") {
  if (!competitionsStatus) return;

  competitionsStatus.textContent = message;
  competitionsStatus.className = "m-0 min-h-5 text-xs font-bold";
  competitionsStatus.classList.add(
    tone === "error" ? "text-red-700" :
      tone === "success" ? "text-emerald-700" : "text-slate-500"
  );
}

function setCompetitionsLoading(loading) {
  competitionsLoading = loading;
  competitionsLoader?.classList.toggle("hidden", !loading);
  competitionsLoader?.classList.toggle("flex", loading);
}

function createCompetitionCard(competition) {
  const card = document.createElement("article");
  const information = document.createElement("div");
  const title = document.createElement("strong");
  const details = document.createElement("span");
  const actions = document.createElement("div");
  const openButton = document.createElement("button");
  const deleteButton = document.createElement("button");

  card.className = "grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-violet-200 hover:shadow-md";
  card.dataset.competitionId = String(competition.id);
  information.className = "grid min-w-0 gap-1";
  title.className = "truncate text-sm font-black text-slate-900";
  details.className = "text-xs font-bold text-slate-500";
  actions.className = "flex shrink-0 gap-2";
  openButton.className = "inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-violet-700 px-3 text-xs font-black text-white hover:bg-violet-800 disabled:cursor-wait disabled:opacity-60";
  deleteButton.className = "grid h-9 w-9 place-items-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50 disabled:cursor-wait disabled:opacity-60";

  title.textContent = competition.title;
  details.textContent = `${formatNumber(competition.names_count)} مشارك · ${formatNumber(competition.results_count)} لفة`;
  openButton.type = "button";
  openButton.innerHTML = '<i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>فتح</span>';
  openButton.addEventListener("click", () => loadCompetition(competition.id, openButton));
  deleteButton.type = "button";
  deleteButton.title = "حذف المسابقة";
  deleteButton.setAttribute("aria-label", `حذف مسابقة ${competition.title}`);
  deleteButton.innerHTML = '<i class="fa-solid fa-trash" aria-hidden="true"></i>';
  deleteButton.addEventListener("click", () => deleteCompetition(competition, card, deleteButton));

  information.append(title, details);
  actions.append(openButton, deleteButton);
  card.append(information, actions);

  return card;
}

async function loadCompetitions({ reset = false } = {}) {
  const route = wheelConfig.routes.competitions?.index;
  if (!route || (!reset && (competitionsLoading || !competitionsHasMore))) return;

  if (reset) {
    competitionsAbortController?.abort();
    competitionsLoading = false;
    competitionsGeneration += 1;
    competitionsCursor = null;
    competitionsHasMore = true;
    competitionsCards?.replaceChildren();
  }

  const generation = competitionsGeneration;
  const controller = new AbortController();
  competitionsAbortController = controller;
  setCompetitionsLoading(true);
  setCompetitionsStatus("جارٍ تحميل مسابقاتك…");

  const url = new URL(route, window.location.origin);
  const search = competitionsSearch?.value.trim() || "";
  if (search) url.searchParams.set("search", search);
  if (competitionsCursor) url.searchParams.set("cursor", competitionsCursor);

  try {
    const { response, body } = await requestJson(url.toString(), {
      method: "GET",
      signal: controller.signal
    });
    if (!response.ok) throw new Error(body.message || "تعذر تحميل المسابقات.");
    if (generation !== competitionsGeneration) return;

    const competitions = Array.isArray(body.data) ? body.data : [];
    const fragment = document.createDocumentFragment();
    competitions.forEach((competition) => fragment.append(createCompetitionCard(competition)));
    competitionsCards?.append(fragment);
    competitionsCursor = body.next_cursor || null;
    competitionsHasMore = Boolean(body.has_more && competitionsCursor);

    const hasCards = Boolean(competitionsCards?.children.length);
    competitionsEmpty?.classList.toggle("hidden", hasCards);
    competitionsEmpty?.classList.toggle("grid", !hasCards);
    setCompetitionsStatus(
      hasCards
        ? `${formatNumber(competitionsCards.children.length)} مسابقة معروضة`
        : (search ? "لا توجد مسابقات مطابقة للبحث." : "لا توجد مسابقات بعد. ابدأ أول مسابقة الآن."),
      hasCards ? "success" : "neutral"
    );
  } catch (error) {
    if (error.name !== "AbortError") {
      setCompetitionsStatus(error.message || "تعذر تحميل المسابقات. حاول مجددًا.", "error");
    }
  } finally {
    if (generation === competitionsGeneration) setCompetitionsLoading(false);
  }
}

async function loadCompetition(competitionId, trigger = null) {
  const base = wheelConfig.routes.competitions?.showBase;
  if (!base) return;

  if (trigger) trigger.disabled = true;
  setCompetitionsStatus("جارٍ فتح المسابقة…");

  try {
    const { response, body } = await requestJson(`${base}/${competitionId}`, { method: "GET" });
    if (!response.ok || !body.data) throw new Error(body.message || "تعذر فتح المسابقة.");

    currentCompetition = body.data;
    currentSavedWheel = null;
    selectedClassroomId = null;
    selectedClassroomName = null;
    serverConflictWheel = null;
    saveConflict?.classList.add("hidden");
    hydrateState({ names: currentCompetition.names, results: currentCompetition.results });
    lastSavedSnapshot = getSavedListSnapshot();
    setSaveWorkspace("active");
    setSaveStatus(`تم فتح «${currentCompetition.title}». كل تعديل ونتيجة لفة سيُحفظ تلقائيًا.`, "success");
    history.replaceState(null, "", `${location.pathname}?competition=${currentCompetition.id}`);
    teacherWorkspaceDialog?.close();
  } catch (error) {
    setCompetitionsStatus(error.message || "تعذر فتح المسابقة. حاول مجددًا.", "error");
  } finally {
    if (trigger) trigger.disabled = false;
  }
}

async function deleteCompetition(competition, card, trigger) {
  if (!confirm(`هل تريد حذف مسابقة «${competition.title}» وسجل نتائجها؟ لا يمكن التراجع عن هذا الإجراء.`)) return;

  trigger.disabled = true;
  try {
    const { response, body } = await requestJson(
      `${wheelConfig.routes.competitions.updateBase}/${competition.id}`,
      { method: "DELETE" }
    );
    if (!response.ok) throw new Error(body.message || "تعذر حذف المسابقة.");

    card.remove();
    const hasCards = Boolean(competitionsCards?.children.length);
    competitionsEmpty?.classList.toggle("hidden", hasCards);
    competitionsEmpty?.classList.toggle("grid", !hasCards);
    setCompetitionsStatus("تم حذف المسابقة.", "success");
    if (!hasCards && competitionsHasMore) loadCompetitions();
  } catch (error) {
    trigger.disabled = false;
    setCompetitionsStatus(error.message || "تعذر حذف المسابقة.", "error");
  }
}

function setCompetitionListMode(mode) {
  const usesExistingList = mode === "existing";
  competitionExistingListPanel?.classList.toggle("hidden", !usesExistingList);
  competitionExistingListPanel?.classList.toggle("grid", usesExistingList);
  competitionNewListPanel?.classList.toggle("hidden", usesExistingList);
  competitionNewListPanel?.classList.toggle("grid", !usesExistingList);
}

function createCompetitionListChoice(savedWheel) {
  const button = document.createElement("button");
  button.type = "button";
  button.className = "grid min-h-12 grid-cols-[auto_minmax(0,1fr)] items-center gap-x-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-right transition hover:border-violet-300 aria-checked:border-violet-500 aria-checked:bg-violet-50";
  button.dataset.savedWheelId = String(savedWheel.id);
  button.setAttribute("role", "radio");
  button.setAttribute("aria-checked", String(selectedCompetitionListId === savedWheel.id));
  button.innerHTML = `
    <span class="row-span-2 grid h-8 w-8 place-items-center rounded-lg bg-violet-100 text-violet-700">
      <i class="fa-solid fa-list" aria-hidden="true"></i>
    </span>
    <strong class="truncate text-sm font-black text-slate-900">${escapeHtml(savedWheel.title)}</strong>
    <span class="text-xs font-bold text-slate-500">${formatNumber(savedWheel.names_count)} اسم</span>
  `;
  button.addEventListener("click", () => {
    selectedCompetitionListId = savedWheel.id;
    competitionListChoices?.querySelectorAll('[role="radio"]').forEach((choice) => {
      choice.setAttribute("aria-checked", String(choice === button));
    });
    if (competitionListsStatus) competitionListsStatus.textContent = `تم اختيار «${savedWheel.title}».`;
  });
  return button;
}

async function loadCompetitionListChoices({ reset = false } = {}) {
  if (!wheelConfig.routes.index || (!reset && (competitionListsLoading || !competitionListsHasMore))) return;

  if (reset) {
    competitionListsAbortController?.abort();
    competitionListsCursor = null;
    competitionListsHasMore = true;
    selectedCompetitionListId = null;
    competitionListChoices?.replaceChildren();
  }

  const controller = new AbortController();
  competitionListsAbortController = controller;
  competitionListsLoading = true;
  if (competitionListsStatus) competitionListsStatus.textContent = "جارٍ تحميل القوائم…";
  loadMoreCompetitionListsBtn?.classList.add("hidden");

  const url = new URL(wheelConfig.routes.index, window.location.origin);
  const search = competitionListSearch?.value.trim() || "";
  if (search) url.searchParams.set("search", search);
  if (competitionListsCursor) url.searchParams.set("cursor", competitionListsCursor);

  try {
    const { response, body } = await requestJson(url.toString(), {
      method: "GET",
      signal: controller.signal
    });
    if (!response.ok) throw new Error(body.message || "تعذر تحميل القوائم.");

    const savedWheels = Array.isArray(body.data) ? body.data : [];
    const fragment = document.createDocumentFragment();
    savedWheels.forEach((savedWheel) => fragment.append(createCompetitionListChoice(savedWheel)));
    competitionListChoices?.append(fragment);
    competitionListsCursor = body.next_cursor || null;
    competitionListsHasMore = Boolean(body.has_more && competitionListsCursor);
    loadMoreCompetitionListsBtn?.classList.toggle("hidden", !competitionListsHasMore);
    if (competitionListsStatus) {
      competitionListsStatus.textContent = competitionListChoices?.children.length
        ? "اختر قائمة المشاركين."
        : "لا توجد قوائم مطابقة. يمكنك إنشاء قائمة جديدة.";
    }
  } catch (error) {
    if (error.name !== "AbortError" && competitionListsStatus) {
      competitionListsStatus.textContent = error.message || "تعذر تحميل القوائم.";
    }
  } finally {
    competitionListsLoading = false;
  }
}

function beginNewCompetition() {
  if (!wheelConfig.verified || !createCompetitionDialog) return;

  if (competitionTitle) competitionTitle.value = "";
  if (createCompetitionStatus) createCompetitionStatus.textContent = "";
  const sourceSummary = document.getElementById("competitionSourceSummary");
  if (sourceSummary) sourceSummary.textContent = selectedClassroomId
    ? `سيتم استخدام طلاب صف «${selectedClassroomName}» (${names.length} طالب).`
    : `سيتم حفظ ${names.length} اسم من الأسماء الحالية في هذه المسابقة.`;
  teacherWorkspaceDialog?.close();
  if (!createCompetitionDialog.open) createCompetitionDialog.showModal();
  window.setTimeout(() => competitionTitle?.focus(), 50);
}

async function createCompetition() {
  const title = competitionTitle?.value.trim() || "";

  if (!title) {
    createCompetitionStatus.textContent = "اكتب اسم المسابقة أولًا.";
    competitionTitle?.focus();
    return false;
  }
  if (!names.length) {
    createCompetitionStatus.textContent = "استدعِ صفًا أو أضف اسمًا واحدًا على الأقل.";
    return false;
  }

  setSaving(true);
  createCompetitionStatus.textContent = "جارٍ تجهيز المسابقة…";

  try {
    const payload = {
      title,
      ...(selectedClassroomId ? { classroom_id: selectedClassroomId } : { names })
    };
    const { response, body } = await requestJson(wheelConfig.routes.competitions.store, {
      method: "POST",
      body: JSON.stringify(payload)
    });
    if (!response.ok) {
      const message = response.status === 429
        ? "وصلت إلى حد إنشاء المسابقات مؤقتًا. حاول لاحقًا."
        : Object.values(body.errors || {}).flat()[0] || body.message || "تعذر إنشاء المسابقة.";
      throw new Error(message);
    }

    currentCompetition = body.data;
    selectedClassroomId = null;
    selectedClassroomName = null;
    currentSavedWheel = null;
    serverConflictWheel = null;
    hydrateState({ names: currentCompetition.names, results: currentCompetition.results });
    lastSavedSnapshot = getSavedListSnapshot();
    setSaveWorkspace("active");
    setSaveStatus(`تم إنشاء «${currentCompetition.title}». أضف المشاركين ثم ابدأ اللفات.`, "success");
    history.replaceState(null, "", `${location.pathname}?competition=${currentCompetition.id}`);
    createCompetitionDialog.close();
    teacherWorkspaceDialog?.close();
    return true;
  } catch (error) {
    createCompetitionStatus.textContent = error.message || "تعذر إنشاء المسابقة.";
    return false;
  } finally {
    setSaving(false);
  }
}

function setSavedWheelsStatus(message, tone = "neutral") {
  if (!savedWheelsStatus) return;

  savedWheelsStatus.textContent = message;
  savedWheelsStatus.className = "m-0 min-h-5 text-xs font-bold";
  savedWheelsStatus.classList.add(
    tone === "error" ? "text-red-700" :
      tone === "success" ? "text-emerald-700" : "text-slate-500"
  );
}

function savedWheelLimitMessage() {
  return `وصلت إلى الحد الأقصى وهو ${formatNumber(maximumSavedWheels)} قوائم محفوظة. احذف قائمة قبل إنشاء قائمة جديدة.`;
}

function savedWheelLimitReached() {
  return savedWheelsCount >= maximumSavedWheels;
}

function setSavedWheelsLoading(loading) {
  savedWheelsLoading = loading;
  savedWheelsLoader?.classList.toggle("hidden", !loading);
  savedWheelsLoader?.classList.toggle("flex", loading);
}

function createSavedWheelCard(savedWheel) {
  const card = document.createElement("article");
  const information = document.createElement("div");
  const title = document.createElement("strong");
  const details = document.createElement("span");
  const actions = document.createElement("div");
  const loadButton = document.createElement("button");
  const deleteButton = document.createElement("button");

  card.className = "grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm transition hover:border-violet-200 hover:shadow-md";
  card.dataset.savedWheelId = String(savedWheel.id);
  information.className = "grid min-w-0 gap-1";
  title.className = "truncate text-sm font-black text-slate-900";
  details.className = "text-xs font-bold text-slate-500";
  actions.className = "flex shrink-0 gap-2";
  loadButton.className = "inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-violet-700 px-3 text-xs font-black text-white hover:bg-violet-800 disabled:cursor-wait disabled:opacity-60";
  deleteButton.className = "grid h-9 w-9 place-items-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50 disabled:cursor-wait disabled:opacity-60";

  title.textContent = savedWheel.title;
  details.textContent = `${formatNumber(savedWheel.names_count)} اسم`;
  loadButton.type = "button";
  loadButton.innerHTML = '<i class="fa-solid fa-folder-open" aria-hidden="true"></i><span>تحميل</span>';
  loadButton.addEventListener("click", () => loadSavedWheel(savedWheel.id, loadButton));
  deleteButton.type = "button";
  deleteButton.title = "حذف القائمة";
  deleteButton.setAttribute("aria-label", `حذف قائمة ${savedWheel.title}`);
  deleteButton.innerHTML = '<i class="fa-solid fa-trash" aria-hidden="true"></i>';
  deleteButton.addEventListener("click", () => deleteSavedWheel(savedWheel, card, deleteButton));

  information.append(title, details);
  actions.append(loadButton, deleteButton);
  card.append(information, actions);

  return card;
}

function beginNewSavedWheel() {
  if (!wheelConfig.verified || !createSavedWheelDialog) return;

  if (savedWheelLimitReached()) {
    setSavedWheelsStatus(savedWheelLimitMessage(), "error");
    return;
  }

  if (createSavedWheelStatus) createSavedWheelStatus.textContent = "";
  if (savedWheelTitle) savedWheelTitle.value = "";

  if (!createSavedWheelDialog.open) createSavedWheelDialog.showModal();
  window.setTimeout(() => savedWheelTitle?.focus(), 50);
}

async function loadSavedWheels({ reset = false } = {}) {
  if (!wheelConfig.routes.index || (!reset && (savedWheelsLoading || !savedWheelsHasMore))) return;

  if (reset) {
    savedWheelsAbortController?.abort();
    savedWheelsLoading = false;
    savedWheelsGeneration += 1;
    savedWheelsCursor = null;
    savedWheelsHasMore = true;
    savedWheelsCards?.replaceChildren();
  }

  const generation = savedWheelsGeneration;
  const controller = new AbortController();
  savedWheelsAbortController = controller;
  setSavedWheelsLoading(true);
  setSavedWheelsStatus("جارٍ تحميل قوائمك…");

  const url = new URL(wheelConfig.routes.index, window.location.origin);
  const search = savedWheelsSearch?.value.trim() || "";
  if (search) url.searchParams.set("search", search);
  if (savedWheelsCursor) url.searchParams.set("cursor", savedWheelsCursor);

  try {
    const { response, body } = await requestJson(url.toString(), {
      method: "GET",
      signal: controller.signal
    });

    if (!response.ok) throw new Error(body.message || "تعذر تحميل القوائم.");
    if (generation !== savedWheelsGeneration) return;

    const savedWheels = Array.isArray(body.data) ? body.data : [];
    const fragment = document.createDocumentFragment();
    savedWheels.forEach((savedWheel) => fragment.append(createSavedWheelCard(savedWheel)));
    savedWheelsCards?.append(fragment);
    savedWheelsCursor = body.next_cursor || null;
    savedWheelsHasMore = Boolean(body.has_more && savedWheelsCursor);

    const hasCards = Boolean(savedWheelsCards?.children.length);
    savedWheelsEmpty?.classList.toggle("hidden", hasCards);
    savedWheelsEmpty?.classList.toggle("grid", !hasCards);
    setSavedWheelsStatus(
      hasCards
        ? `${formatNumber(savedWheelsCards.children.length)} قائمة معروضة`
        : (search ? "لا توجد قوائم مطابقة للبحث." : "لا توجد قوائم محفوظة بعد."),
      hasCards ? "success" : "neutral"
    );
  } catch (error) {
    if (error.name !== "AbortError") {
      setSavedWheelsStatus(error.message || "تعذر تحميل القوائم. حاول مجددًا.", "error");
    }
  } finally {
    if (generation === savedWheelsGeneration) setSavedWheelsLoading(false);
  }
}

async function loadSavedWheel(savedWheelId, trigger = null) {
  if (!wheelConfig.routes.showBase) return;

  if (trigger) trigger.disabled = true;
  setSavedWheelsStatus("جارٍ فتح القائمة…");

  try {
    const { response, body } = await requestJson(
      `${wheelConfig.routes.showBase}/${savedWheelId}`,
      { method: "GET" }
    );

    if (!response.ok || !body.data) {
      throw new Error(body.message || "تعذر فتح القائمة.");
    }

    currentSavedWheel = body.data;
    currentCompetition = null;
    serverConflictWheel = null;
    saveConflict?.classList.add("hidden");
    hydrateState({ names: currentSavedWheel.names, results: [] });
    lastSavedSnapshot = getSavedListSnapshot();
    setSaveWorkspace("active");
    setSaveStatus(`تم تحميل «${currentSavedWheel.title}». يمكنك إضافة أسماء أو تعديلها.`, "success");
    history.replaceState(null, "", `${location.pathname}?wheel=${currentSavedWheel.id}`);
  } catch (error) {
    setSavedWheelsStatus(error.message || "تعذر فتح القائمة. حاول مجددًا.", "error");
  } finally {
    if (trigger) trigger.disabled = false;
  }
}

async function createSavedWheel(title, initialNames = []) {
  if (!wheelConfig.verified || !wheelConfig.routes.store) return false;
  if (savedWheelLimitReached()) {
    setSaveStatus(savedWheelLimitMessage(), "error");
    return false;
  }
  if (!title) {
    setSaveStatus("اكتب اسمًا للقائمة أولًا.", "error");
    savedWheelTitle?.focus();
    return false;
  }

  setSaving(true);
  setSaveStatus("جارٍ إنشاء القائمة…");

  try {
    const { response, body } = await requestJson(wheelConfig.routes.store, {
      method: "POST",
      body: JSON.stringify({ title, names: normalizeNames(initialNames) })
    });

    if (!response.ok) {
      const message = response.status === 429
        ? body.message || "وصلت إلى الحد اليومي لإنشاء القوائم. حاول لاحقًا."
        : Object.values(body.errors || {}).flat()[0] || body.message || "تعذر إنشاء القائمة.";
      throw new Error(message);
    }

    currentSavedWheel = body.data;
    savedWheelsCount += 1;
    currentCompetition = null;
    serverConflictWheel = null;
    hydrateState({ names: currentSavedWheel.names, results: [] });
    lastSavedSnapshot = getSavedListSnapshot();
    saveConflict?.classList.add("hidden");
    retryDelay = 2000;
    persistLocalDraft(false);
    setSaveWorkspace("active");
    setSaveStatus(`تم إنشاء «${currentSavedWheel.title}». أضف الأسماء للبدء.`, "success");
    history.replaceState(null, "", `${location.pathname}?wheel=${currentSavedWheel.id}`);

    return true;
  } catch (error) {
    setSaveStatus(error.message || "تعذر إنشاء القائمة.", "error");
    return false;
  } finally {
    setSaving(false);
  }
}

async function saveCurrentWheel() {
  clearTimeout(autosaveTimer);
  autosaveTimer = null;

  const activeWorkspace = currentCompetition || currentSavedWheel;
  if (!wheelConfig.verified || !activeWorkspace || serverConflictWheel) return false;

  if (saveInFlightPromise) {
    saveQueued = true;
    await saveInFlightPromise;
    return getSavedListSnapshot() === lastSavedSnapshot || saveCurrentWheel();
  }

  const snapshot = getSavedListSnapshot();
  if (snapshot === lastSavedSnapshot) {
    persistLocalDraft(false);
    return true;
  }

  clearTimeout(retryTimer);
  const workspaceId = activeWorkspace.id;
  const isCompetition = Boolean(currentCompetition);
  const updateBase = isCompetition
    ? wheelConfig.routes.competitions?.updateBase
    : wheelConfig.routes.updateBase;
  const payload = {
    title: activeWorkspace.title,
    names: normalizeNames(names),
    ...(isCompetition ? { results: serializeResults() } : {}),
    version: activeWorkspace.version
  };

  setSaving(true);
  setSaveStatus("جارٍ الحفظ التلقائي…");

  const cyclePromise = (async () => {
    try {
      const { response, body } = await requestJson(
        `${updateBase}/${workspaceId}`,
        {
          method: "PATCH",
          body: JSON.stringify(payload)
        }
      );

      if (response.status === 409) {
        serverConflictWheel = body.data;
        saveConflict?.classList.remove("hidden");
        setSaveStatus(
          `توجد نسخة أحدث من ${isCompetition ? "هذه المسابقة" : "هذه القائمة"} على الخادم.`,
          "warning"
        );
        persistLocalDraft(true);
        return false;
      }

      if (!response.ok) {
        const message = Object.values(body.errors || {}).flat()[0] || body.message || "تعذر الحفظ.";
        throw new Error(message);
      }

      const currentWorkspace = isCompetition ? currentCompetition : currentSavedWheel;
      if (currentWorkspace?.id !== workspaceId) return false;

      if (isCompetition) currentCompetition = body.data;
      else currentSavedWheel = body.data;
      lastSavedSnapshot = snapshot;
      activeSavedWheelTitle.textContent = (currentCompetition || currentSavedWheel).title;
      serverConflictWheel = null;
      saveConflict?.classList.add("hidden");
      retryDelay = 2000;
      persistLocalDraft(getSavedListSnapshot() !== lastSavedSnapshot);
      setSaveStatus("تم حفظ جميع التغييرات.", "success");

      return true;
    } catch (error) {
      persistLocalDraft(true);
      setSaveStatus(error.message || "تعذر الحفظ. سنحاول مجددًا عند عودة الاتصال.", "error");
      retryTimer = window.setTimeout(() => {
        retryDelay = Math.min(retryDelay * 2, 60000);
        saveCurrentWheel();
      }, retryDelay);

      return false;
    } finally {
      setSaving(false);
    }
  })();

  saveInFlightPromise = cyclePromise;
  const saved = await cyclePromise;
  if (saveInFlightPromise === cyclePromise) saveInFlightPromise = null;

  const needsLatestState = saved
    && (isCompetition ? currentCompetition?.id : currentSavedWheel?.id) === workspaceId
    && (saveQueued || getSavedListSnapshot() !== lastSavedSnapshot);
  saveQueued = false;

  return needsLatestState && getSavedListSnapshot() !== lastSavedSnapshot
    ? saveCurrentWheel()
    : saved;
}

async function flushAutosave() {
  clearTimeout(autosaveTimer);
  autosaveTimer = null;

  if (saveInFlightPromise) {
    saveQueued = true;
    await saveInFlightPromise;
  }

  return getSavedListSnapshot() === lastSavedSnapshot || saveCurrentWheel();
}

async function deleteSavedWheel(savedWheel, card, trigger) {
  if (!confirm(`هل تريد حذف قائمة «${savedWheel.title}»؟ لا يمكن التراجع عن هذا الإجراء.`)) return;

  trigger.disabled = true;

  try {
    const { response, body } = await requestJson(
      `${wheelConfig.routes.updateBase}/${savedWheel.id}`,
      { method: "DELETE" }
    );

    if (!response.ok) throw new Error(body.message || "تعذر حذف القائمة.");

    card.remove();
    savedWheelsCount = Math.max(0, savedWheelsCount - 1);
    const hasCards = Boolean(savedWheelsCards?.children.length);
    savedWheelsEmpty?.classList.toggle("hidden", hasCards);
    savedWheelsEmpty?.classList.toggle("grid", !hasCards);
    setSavedWheelsStatus("تم حذف القائمة.", "success");

    if (!hasCards && savedWheelsHasMore) loadSavedWheels();
  } catch (error) {
    trigger.disabled = false;
    setSavedWheelsStatus(error.message || "تعذر حذف القائمة.", "error");
  }
}

async function openSaveWorkspace(workspace = currentCompetition ? "competitions" : "lists") {
  if (currentCompetition || currentSavedWheel) {
    setSaving(true);
    const saved = await flushAutosave();
    setSaving(false);

    if (!saved && getSavedListSnapshot() !== lastSavedSnapshot) {
      setSaveStatus("تعذر حفظ آخر تعديل. ابقَ في القائمة وحاول مجددًا.", "error");
      return;
    }

    currentSavedWheel = null;
    currentCompetition = null;
    serverConflictWheel = null;
    lastSavedSnapshot = null;
    winners = [];
    hydrateState({ names: [], results: [] });
    history.replaceState(null, "", location.pathname);
  }

  setSaveWorkspace(workspace);
  if (workspace === "competitions") loadCompetitions({ reset: true });
  else loadSavedWheels({ reset: true });
}

function recordActivity(event) {
  fetch(wheelConfig.routes.metrics, {
    method: "POST",
    keepalive: true,
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      "X-CSRF-TOKEN": wheelConfig.csrfToken
    },
    body: JSON.stringify({ event })
  }).catch(() => {});
}

function formatNumber(number) {
  return new Intl.NumberFormat("en-GB").format(number);
}

function updateCounts() {
  dataTabLabel.textContent = `الأسماء (${formatNumber(names.length)})`;
  participantCount.textContent = formatNumber(selectedIds.size);
  document.getElementById("mobileParticipantCount").textContent = formatNumber(names.length);
  if (!currentCompetition && !currentSavedWheel && !selectedClassroomId) {
    const selectedLabel = document.querySelector("[data-selected-classroom]");
    if (selectedLabel) selectedLabel.textContent = names.length
      ? `${formatNumber(names.length)} أسماء · ${formatNumber(selectedIds.size)} مشارك في السحب`
      : "أضف أسماء أو استدعِ صفًا للبدء";
  }
  selectedCountEl.textContent = `نشط: ${formatNumber(selectedIds.size)} من ${formatNumber(names.length)}`;
  clearSelectedBtn.disabled = spinning || selectedIds.size === 0;
  selectAllNames.disabled = spinning || names.length === 0;
  selectAllNames.checked = names.length > 0 && selectedIds.size === names.length;
  selectAllNames.indeterminate = selectedIds.size > 0 && selectedIds.size < names.length;

  updateControlStates();
}

function setDisabled(elements, disabled) {
  elements.forEach((element) => {
    if (element) element.disabled = disabled;
  });
}

function updateControlStates() {
  const hasEditableWorkspace = true;
  const hasNames = hasEditableWorkspace && selectedIds.size > 0;
  const canRunCompetition = true;
  const controlsLocked = spinning || importingNames || celebration.classList.contains("is-show");
  const spinDisabled = controlsLocked || !hasNames || !canRunCompetition;

  if (!hasNames || controlsLocked) stopIdleSpin();
  else startIdleSpin();

  setDisabled([spinBtn, centerSpinBtn], spinDisabled);
  if (emptyStageNamesBtn) {
    emptyStageNamesBtn.hidden = selectedIds.size > 0;
    emptyStageNamesBtn.textContent = names.length ? "اختر أسماء للمشاركة في السحب" : "أضف أسماء للبدء";
  }
  setDisabled(
    [addNameBtn, pasteNamesBtn, importTrigger, importInput, quickNameInput, quickAddNameBtn, selectAllNames, clearSelectedBtn],
    !hasEditableWorkspace || controlsLocked
  );
  selectAllNames.disabled = controlsLocked || names.length === 0;
  clearSelectedBtn.disabled = controlsLocked || selectedIds.size === 0;
  setDisabled([recallClassroomBtn, document.getElementById("classroomSelect"), saveCurrentSessionBtn], controlsLocked);
  if (saveCurrentSessionBtn) saveCurrentSessionBtn.disabled = controlsLocked || !wheelConfig.verified;
  setDisabled([clearBtn, shuffleBtn, document.getElementById("stageShuffleBtn")], names.length === 0 || controlsLocked);
  setDisabled([newWheelBtn], controlsLocked);
  setDisabled([autoSpin, autoSpinDelay], !canRunCompetition || controlsLocked);
  setDisabled([clearResultsBtn], winners.length === 0 || controlsLocked);
  setDisabled([exportResultsBtn], winners.length === 0 || controlsLocked);
  setDisabled([restoreAllResultsBtn], winners.length === 0 || controlsLocked);
  setDisabled(Array.from(winnersList.querySelectorAll("button")), controlsLocked);
  syncNameRowControls(controlsLocked);

  spinBtn.classList.toggle("is-loading", spinning);
  centerSpinBtn.classList.toggle("is-loading", spinning);
  wheelStage?.setAttribute("aria-busy", String(spinning));
  importTrigger?.setAttribute("aria-disabled", String(!hasEditableWorkspace || controlsLocked));
  importTrigger?.classList.toggle("pointer-events-none", !hasEditableWorkspace || controlsLocked);
  importTrigger?.classList.toggle("opacity-60", !hasEditableWorkspace || controlsLocked);

  if (spinBtnText) {
    spinBtnText.textContent = spinning ? "جاري تحريك العجلة..." : "حرك العجلة";
  }

  spinBtn.setAttribute(
    "aria-label",
    spinning ? "العجلة تدور الآن" : "حرك العجلة واختيار اسم"
  );
  centerSpinBtn.setAttribute(
    "aria-label",
    spinning ? "العجلة تدور الآن" : "حرك العجلة"
  );
}

function syncNameRowControls(controlsLocked) {
  virtualItems.querySelectorAll("input, button").forEach((control) => {
    control.disabled = controlsLocked;
  });

  virtualItems.querySelectorAll(".name-row").forEach((row) => {
    row.draggable = !controlsLocked;
  });
}

function updateWheelDensityClass() {
  wheelWrap.classList.toggle("is-few", selectedIds.size > 0 && selectedIds.size <= 24);
  wheelWrap.classList.toggle("is-many", selectedIds.size >= 500);
  const densityNote = document.getElementById("wheelDensityNote");
  if (densityNote) densityNote.textContent = selectedIds.size > 60
    ? `${formatNumber(selectedIds.size)} مشاركًا في السحب؛ لكل اسم فرصة متساوية.`
    : "";
}

function setWheelRotation(degrees, transition = "none") {
  canvas.style.transition = transition;
  canvas.style.transform = `rotate(${degrees}deg)`;
}

function normalizeDegrees(degrees) {
  return ((degrees % 360) + 360) % 360;
}

function startIdleSpin() {
  if (prefersReducedMotion || idleSpinFrame || spinning || selectedIds.size === 0) return;

  lastIdleSpinTime = null;

  const tick = (timestamp) => {
    if (spinning || selectedIds.size === 0) {
      idleSpinFrame = null;
      lastIdleSpinTime = null;
      return;
    }

    if (lastIdleSpinTime !== null) {
      const elapsedSeconds = (timestamp - lastIdleSpinTime) / 1000;
      rotation += idleSpinSpeedDegPerSecond * elapsedSeconds;
      setWheelRotation(rotation);
    }

    lastIdleSpinTime = timestamp;
    idleSpinFrame = requestAnimationFrame(tick);
  };

  idleSpinFrame = requestAnimationFrame(tick);
}

function stopIdleSpin() {
  if (idleSpinFrame) {
    cancelAnimationFrame(idleSpinFrame);
    idleSpinFrame = null;
  }

  lastIdleSpinTime = null;
}

function drawWheel() {
  updateWheelDensityClass();
  const displayNames = names.filter((_, index) => selectedIds.has(index));

  const dpr = window.devicePixelRatio || 1;
  const rect = canvas.getBoundingClientRect();
  if (rect.width < 1 || rect.height < 1) return;
  const cssWidth = Math.max(1, rect.width);
  const cssHeight = Math.max(1, rect.height);

  canvas.width = Math.floor(cssWidth * dpr);
  canvas.height = Math.floor(cssHeight * dpr);
  ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

  const size = Math.min(cssWidth, cssHeight);
  const center = size / 2;
  const count = Math.max(displayNames.length, 1);

  const zoom = getWheelZoom(count);
  const radius = (center - 10) * zoom.radiusScale;
  const innerRadius = Math.max(32, radius * zoom.innerScale);
  const slice = (Math.PI * 2) / count;
  const fullCircle = Math.PI * 2;

  ctx.clearRect(0, 0, cssWidth, cssHeight);

  if (displayNames.length === 0) {
    drawEmptyWheel(center, radius, innerRadius);
    return;
  }

  const maxDrawnSegments = count > 180 ? 180 : count;

  if (count > maxDrawnSegments) {
    const groupSlice = fullCircle / maxDrawnSegments;
    for (let i = 0; i < maxDrawnSegments; i++) {
      drawSlice(center, radius, innerRadius, i * groupSlice, (i + 1) * groupSlice, colors[i % colors.length], groupSlice);
    }
  } else {
    for (let i = 0; i < count; i++) {
      drawSlice(center, radius, innerRadius, i * slice, (i + 1) * slice, colors[i % colors.length], slice);
    }
  }

  drawOuterRings(center, radius);

  drawLabels({
    center,
    radius,
    count,
    slice,
    zoom,
    displayNames
  });
}

function getWheelZoom(count) {
  // العدد القليل: نكبر القطاعات والخط.
  // العدد الكبير: نصغر الخط والـinner gap ونرسم القطاعات بكثافة أعلى.
  if (count <= 12) return { radiusScale: 1, innerScale: 0.13, maxLabels: count, font: 20 };
  if (count <= 18) return { radiusScale: 1, innerScale: 0.14, maxLabels: count, font: 15 };
  if (count <= 60) return { radiusScale: 0.99, innerScale: 0.15, maxLabels: 12, font: 13 };
  return { radiusScale: 0.97, innerScale: 0.12, maxLabels: 0, font: 10 };
}

function drawEmptyWheel(center, radius, innerRadius) {
  ctx.beginPath();
  ctx.arc(center, center, radius, 0, Math.PI * 2);
  ctx.arc(center, center, innerRadius, Math.PI * 2, 0, true);
  ctx.fillStyle = "#f3f0ff";
  ctx.fill();

  ctx.save();
  ctx.textAlign = "center";
  ctx.textBaseline = "middle";
  ctx.fillStyle = "#6d28d9";
  ctx.font = "900 18px Tajawal, RB, sans-serif";
  ctx.fillText("أضف أسماء للبدء", center, center - radius * .38);
  ctx.restore();

  drawOuterRings(center, radius);
}

function drawSlice(cx, radius, innerRadius, start, end, color, sliceSize) {
  ctx.beginPath();
  ctx.arc(cx, cx, radius, start, end);
  ctx.arc(cx, cx, innerRadius, end, start, true);
  ctx.closePath();
  ctx.fillStyle = color;
  ctx.fill();

  if (sliceSize > 0.008) {
    ctx.strokeStyle = "rgba(255,255,255,.44)";
    ctx.lineWidth = sliceSize > 0.04 ? 1.3 : 0.5;
    ctx.stroke();
  }
}

function drawOuterRings(center, radius) {
  ctx.save();

  ctx.beginPath();
  ctx.arc(center, center, radius + 2, 0, Math.PI * 2);
  ctx.lineWidth = 8;
  ctx.strokeStyle = "#ffffff";
  ctx.stroke();

  ctx.beginPath();
  ctx.arc(center, center, radius + 7, 0, Math.PI * 2);
  ctx.lineWidth = 2;
  ctx.strokeStyle = "rgba(109,40,217,.15)";
  ctx.stroke();

  ctx.restore();
}

function drawLabels({ center, radius, count, slice, zoom, displayNames }) {
  if (zoom.maxLabels === 0) return;
  const maxLabels = Math.min(count, zoom.maxLabels);
  const labelEvery = Math.max(1, Math.ceil(count / maxLabels));
  const showNames = count <= 18;

  ctx.save();
  ctx.font = `800 ${zoom.font}px Tajawal, RB, sans-serif`;
  ctx.textAlign = "center";
  ctx.textBaseline = "middle";
  ctx.fillStyle = "#fff";

  for (let i = 0; i < count; i += labelEvery) {
    const angle = i * slice + slice / 2;
    const x = center + Math.cos(angle) * radius * 0.72;
    const y = center + Math.sin(angle) * radius * 0.72;
    const label = showNames ? displayNames[i].slice(0, 22) : `${i + 1}`;
    const words = count <= 18 ? label.split(/\s+/) : [label];
    if (words.length === 2) {
      ctx.fillText(words[0], x, y - zoom.font * 0.48, radius * 0.48);
      ctx.fillText(words[1], x, y + zoom.font * 0.52, radius * 0.48);
    } else {
      ctx.fillText(label, x, y, radius * 0.5);
    }
  }

  ctx.restore();
}

function renderVirtualList() {
  updateCounts();
  const controlsLocked = spinning || importingNames || celebration.classList.contains("is-show");
  const query = namesSearch?.value.trim().toLocaleLowerCase() || "";
  const filteredIndices = names.flatMap((name, index) => name.toLocaleLowerCase().includes(query) ? [index] : []);
  const isEmpty = filteredIndices.length === 0;

  const firstVisible = Math.max(0, Math.floor(virtualList.scrollTop / rowHeight) - overscan);
  const visibleCount = Math.ceil(virtualList.clientHeight / rowHeight) + overscan * 2;
  virtualSpacer.classList.toggle("hidden", isEmpty);
  virtualSpacer.style.height = `${filteredIndices.length * rowHeight}px`;
  virtualItems.style.position = "absolute";
  virtualItems.style.insetInline = "0";
  virtualItems.style.top = "0";
  virtualItems.style.transform = `translateY(${firstVisible * rowHeight}px)`;
  virtualItems.replaceChildren();
  virtualList.classList.toggle("is-empty", isEmpty);
  emptyNames.hidden = !isEmpty;

  if (isEmpty) {
    return;
  }

  const fragment = document.createDocumentFragment();

  for (const i of filteredIndices.slice(firstVisible, firstVisible + visibleCount)) {
    const row = document.createElement("div");
    row.className = "name-row";
    row.setAttribute("role", "option");
    row.draggable = !controlsLocked;
    row.addEventListener("dragstart", (event) => {
      draggedNameIndex = i;
      row.classList.add("is-dragging");
      event.dataTransfer.effectAllowed = "move";
      event.dataTransfer.setData("text/plain", String(i));
    });
    row.addEventListener("dragover", (event) => {
      event.preventDefault();
      row.classList.add("is-drop-target");
    });
    row.addEventListener("dragleave", () => row.classList.remove("is-drop-target"));
    row.addEventListener("drop", (event) => {
      event.preventDefault();
      row.classList.remove("is-drop-target");
      const droppedIndex = event.dataTransfer.getData("text/plain");
      const fromIndex = droppedIndex === "" ? draggedNameIndex : Number(droppedIndex);
      if (fromIndex === null || Number.isNaN(fromIndex)) return;
      moveNameToIndex(fromIndex, i);
      draggedNameIndex = null;
    });
    row.addEventListener("dragend", () => {
      draggedNameIndex = null;
      row.classList.remove("is-dragging", "is-drop-target");
    });

    const order = document.createElement("span");
    order.className = "name-row__order";
    order.textContent = formatNumber(i + 1);

    const checkbox = document.createElement("input");
    checkbox.type = "checkbox";
    checkbox.checked = selectedIds.has(i);
    checkbox.disabled = controlsLocked;
    checkbox.setAttribute("aria-label", `إشراك ${names[i]} في العجلة`);
    checkbox.addEventListener("change", () => {
      if (checkbox.checked) selectedIds.add(i);
      else selectedIds.delete(i);
      updateCounts();
      drawWheel();
      persistLocalDraft(false);
    });

    const text = document.createElement("span");
    text.className = "name-row__name min-w-0 flex-1 overflow-hidden text-ellipsis whitespace-nowrap font-bold text-[#344054]";
    text.textContent = names[i];

    const actions = document.createElement("div");
    actions.className = "name-row__actions inline-flex shrink-0 items-center gap-[5px] max-[620px]:gap-[3px]";

    const deleteBtn = createRowButton("حذف الاسم", () => deleteName(i));
    deleteBtn.disabled = controlsLocked;

    actions.append(deleteBtn);
    row.append(order, checkbox, text, actions);
    fragment.appendChild(row);
  }

  virtualItems.appendChild(fragment);
}

function createRowButton(label, onClick) {
  const button = document.createElement("button");
  button.type = "button";
  button.className = "name-row__btn grid h-[30px] w-[30px] cursor-pointer place-items-center rounded-[9px] border border-[#e7e2f0] bg-white text-[13px] text-[#ef4444] transition-[background,border-color,color,transform] duration-200 enabled:hover:-translate-y-px enabled:hover:border-[rgba(239,68,68,0.25)] enabled:hover:bg-[#fff1f2] disabled:cursor-not-allowed disabled:opacity-[0.38] max-[620px]:h-7 max-[620px]:w-7 max-[620px]:rounded-lg max-[620px]:text-xs";
  button.setAttribute("aria-label", label);
  button.title = label;
  button.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/></svg>';
  button.addEventListener("click", onClick);
  return button;
}

function setData(newNames) {
  const previouslyExcluded = new Set(names.filter((_, index) => !selectedIds.has(index)).map(nameKey));
  names = normalizeNames(newNames);
  selectedIds = new Set(names.flatMap((name, index) => previouslyExcluded.has(nameKey(name)) ? [] : [index]));
  virtualList.scrollTop = 0;
  resultName.textContent = "—";
  resultCard.hidden = false;
  drawWheel();
  renderVirtualList();
  markChanged();
}

function spinWheel() {
  const eligibleIndices = [...selectedIds].filter((index) => index >= 0 && index < names.length).sort((a, b) => a - b);
  if (spinning || importingNames || eligibleIndices.length === 0 || celebration.classList.contains("is-show") || document.querySelector("dialog[open]")) return;

  recordActivity("spin");
  stopIdleSpin();
  spinning = true;
  updateControlStates();

  const selectedPosition = uniformIndex(eligibleIndices.length);
  const selectedIndex = eligibleIndices[selectedPosition];
  const selectedName = names[selectedIndex];
  const sliceDeg = 360 / eligibleIndices.length;
  const pointerDeg = 270;
  const selectedMiddleDeg = selectedPosition * sliceDeg + sliceDeg / 2;
  const extraSpins = 6 + uniformIndex(3);
  const targetDeg = normalizeDegrees(pointerDeg - selectedMiddleDeg);
  const currentDeg = normalizeDegrees(rotation);
  const targetRotation = (extraSpins * 360) + normalizeDegrees(targetDeg - currentDeg);

  setWheelRotation(rotation);
  void canvas.offsetWidth;
  rotation += targetRotation;
  const durationMs = Math.min(12000, Math.max(3000, Number(spinDuration?.value || 5) * 1000));
  setWheelRotation(rotation, `transform ${durationMs}ms ${wheelSpinEasing}`);

  if (!muted) spinTickSound();

  window.setTimeout(() => {
    const winner = selectedName;
    spinning = false;
    resultName.textContent = winner;
    resultCard.hidden = false;

    if (autoExclude?.checked) {
      addWinner(winner, selectedIndex + 1);
      removeWinnerFromNames(selectedIndex, winner);
      celebrationSound();
    } else if (autoSpin.checked) {
      addWinner(winner, selectedIndex + 1);
    } else {
      showCelebration(winner, selectedIndex);
    }
    updateControlStates();
  }, durationMs);
}

function addWinner(name, nameNumber) {
  const nextRound = winners.reduce(
    (highestRound, winner) => Math.max(highestRound, Number(winner.round) || 0),
    0
  ) + 1;

  winners.unshift({
    name,
    nameNumber,
    round: nextRound,
    time: new Date()
  });

  renderWinners();
  markChanged(Boolean(currentCompetition));
}

function removeWinnerFromNames(index, winnerName) {
  const winnerIndex = names[index] === winnerName ? index : names.indexOf(winnerName);

  if (winnerIndex !== -1) {
    names.splice(winnerIndex, 1);
    updateSelectionAfterDelete(winnerIndex);
  }

  clampVirtualScroll();
  drawWheel();
  renderVirtualList();
  markChanged();
}

function deleteName(index) {
  if (index < 0 || index >= names.length) return;
  names.splice(index, 1);
  updateSelectionAfterDelete(index);
  clampVirtualScroll();
  drawWheel();
  renderVirtualList();
  markChanged();
}

function deleteSelectedNames() {
  if (!selectedIds.size) return;
  if (!confirm("هل تريد حذف كل الأسماء المحددة؟")) return;

  names = names.filter((_, index) => !selectedIds.has(index));
  selectedIds = new Set(names.map((_, index) => index));
  clampVirtualScroll();
  drawWheel();
  renderVirtualList();
  markChanged();
}

function moveNameToIndex(index, targetIndex) {
  if (index === targetIndex || index < 0 || targetIndex < 0 || index >= names.length || targetIndex >= names.length) return;

  const [movedName] = names.splice(index, 1);
  names.splice(targetIndex, 0, movedName);
  selectedIds = new Set([...selectedIds].map((selectedIndex) => {
    if (selectedIndex === index) return targetIndex;
    if (index < targetIndex && selectedIndex > index && selectedIndex <= targetIndex) return selectedIndex - 1;
    if (index > targetIndex && selectedIndex >= targetIndex && selectedIndex < index) return selectedIndex + 1;
    return selectedIndex;
  }));

  virtualList.scrollTop = Math.max(0, targetIndex * rowHeight - virtualList.clientHeight / 2);
  drawWheel();
  renderVirtualList();
  markChanged();
}

function updateSelectionAfterDelete(deletedIndex) {
  selectedIds = new Set([...selectedIds]
    .filter((index) => index !== deletedIndex)
    .map((index) => index > deletedIndex ? index - 1 : index));
}

function updateSelectionAfterInsert(insertIndex) {
  selectedIds = new Set([...selectedIds]
    .map((index) => index >= insertIndex ? index + 1 : index));
}

function clampVirtualScroll() {
  virtualList.scrollTop = Math.min(
    virtualList.scrollTop,
    Math.max(0, names.length * rowHeight - virtualList.clientHeight)
  );
}

function getRestoreIndex(winner) {
  const originalIndex = Number.isFinite(winner?.nameNumber) ? winner.nameNumber - 1 : names.length;
  return Math.min(Math.max(originalIndex, 0), names.length);
}

function restoreWinnerToNames(winner) {
  if (!winner?.name) return;
  if (names.some((name) => nameKey(name) === nameKey(winner.name))) return;
  if (names.length >= maximumNames) return;

  const restoreIndex = getRestoreIndex(winner);
  names.splice(restoreIndex, 0, winner.name);
  updateSelectionAfterInsert(restoreIndex);
  selectedIds.add(restoreIndex);
}

function refreshWheelAndNames() {
  clampVirtualScroll();
  drawWheel();
  renderVirtualList();
}

function restoreWinner(index) {
  if (spinning || index < 0 || index >= winners.length) return;

  const [winner] = winners.splice(index, 1);
  restoreWinnerToNames(winner);
  refreshWheelAndNames();
  renderWinners();
  markChanged();
}

function restoreAllWinners() {
  if (spinning || winners.length === 0) return;

  winners
    .slice()
    .sort((a, b) => {
      const aNumber = Number.isFinite(a.nameNumber) ? a.nameNumber : Number.MAX_SAFE_INTEGER;
      const bNumber = Number.isFinite(b.nameNumber) ? b.nameNumber : Number.MAX_SAFE_INTEGER;
      return aNumber - bNumber || a.time - b.time;
    })
    .forEach(restoreWinnerToNames);

  winners = [];
  refreshWheelAndNames();
  renderWinners();
  markChanged();
}

function renderWinners() {
  winnersList.replaceChildren();
  const isEmpty = winners.length === 0;
  const winnersCount = formatNumber(winners.length);

  winnersTitle.textContent = `سجل اللفات (${winnersCount})`;
  resultsTabLabel.textContent = `النتائج (${winnersCount})`;
  document.getElementById("sideResultsCount").textContent = winnersCount;
  emptyResults.hidden = !isEmpty;
  winnersList.hidden = isEmpty;
  winnersList.classList.toggle("is-empty", isEmpty);
  updateControlStates();

  winners.forEach((winner, index) => {
    const li = document.createElement("li");
    const nameNumber = Number.isFinite(winner.nameNumber) ? winner.nameNumber : index + 1;

    const entry = document.createElement("div");
    entry.className = "winner-entry";
    entry.innerHTML = `
      <strong>اللفة ${formatNumber(winner.round || winners.length - index)} · ${escapeHtml(winner.name)}</strong>
      <span class="winner-time">ترتيب الاسم ${formatNumber(nameNumber)} · ${formatTime(winner.time)}</span>
    `;

    const restoreBtn = document.createElement("button");
    restoreBtn.type = "button";
    restoreBtn.className = "winner-restore-btn";
    restoreBtn.disabled = spinning;
    restoreBtn.title = "إرجاع للقائمة";
    restoreBtn.setAttribute("aria-label", `إرجاع ${winner.name} للقائمة`);
    restoreBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4v6h6M3 10a9 9 0 1 1 1 8"/></svg>';
    restoreBtn.addEventListener("click", () => restoreWinner(index));

    li.append(entry, restoreBtn);
    winnersList.appendChild(li);
  });
}

function exportResults() {
  if (!winners.length) return;
  const csvCell = (value) => `"${String(value).replace(/^[=+\-@]/, "'$&").replaceAll('"', '""')}"`;
  const rows = [["اللفة", "الاسم", "الوقت"], ...winners.slice().reverse().map((winner) => [
    winner.round,
    winner.name,
    winner.time.toLocaleString("ar")
  ])];
  const blob = new Blob(["\ufeff", rows.map((row) => row.map(csvCell).join(",")).join("\r\n")], { type: "text/csv;charset=utf-8" });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = "wheel-results.csv";
  link.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function formatTime(date) {
  return new Intl.DateTimeFormat("ar", {
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit"
  }).format(date);
}

function escapeHtml(text) {
  return String(text).replace(/[&<>"']/g, (char) => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#039;"
  }[char]));
}

function spinTickSound() {
  try {
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioContext.createOscillator();
    const gain = audioContext.createGain();
    oscillator.type = "triangle";
    oscillator.frequency.value = 520;
    gain.gain.value = 0.035;
    oscillator.connect(gain);
    gain.connect(audioContext.destination);
    oscillator.start();
    oscillator.frequency.exponentialRampToValueAtTime(880, audioContext.currentTime + .16);
    gain.gain.exponentialRampToValueAtTime(0.001, audioContext.currentTime + .18);
    oscillator.stop(audioContext.currentTime + .2);
  } catch (_) {}
}

function celebrationSound() {
  if (muted) return;

  try {
    celebrationAudio.pause();
    celebrationAudio.currentTime = 0;
    celebrationAudio.play().catch(() => {});
  } catch (_) {}
}

function showCelebration(name, selectedIndex) {
  stopCelebration();
  pendingWinnerDecision = {
    name,
    nameNumber: selectedIndex + 1,
    selectedIndex
  };
  celebrationName.textContent = name;
  celebration.classList.add("is-show");
  celebration.setAttribute("aria-hidden", "false");
  celebrationSound();
  keepCelebrationWinnerBtn.focus();
  launchConfetti();
  confettiTimers = [
    setTimeout(launchConfetti, 360),
    setTimeout(launchConfetti, 760),
    setTimeout(launchConfetti, 1240),
    setTimeout(launchConfetti, 1760)
  ];
}

function stopCelebration() {
  celebration.classList.remove("is-show");
  celebration.setAttribute("aria-hidden", "true");
  pendingWinnerDecision = null;

  confettiTimers.forEach((timer) => clearTimeout(timer));
  confettiTimers = [];

  try {
    celebrationAudio.pause();
    celebrationAudio.currentTime = 0;
  } catch (_) {}

  document.querySelectorAll(".confetti").forEach((piece) => piece.remove());
}

function removeCelebrationWinner() {
  const winnerDecision = pendingWinnerDecision;

  stopCelebration();
  if (winnerDecision) {
    addWinner(winnerDecision.name, winnerDecision.nameNumber);
    removeWinnerFromNames(winnerDecision.selectedIndex, winnerDecision.name);
  }
  updateControlStates();
  spinBtn.focus();
}

function keepCelebrationWinner() {
  const winnerDecision = pendingWinnerDecision;
  stopCelebration();
  if (winnerDecision) addWinner(winnerDecision.name, winnerDecision.nameNumber);
  updateControlStates();
  spinBtn.focus();
}

function launchConfetti() {
  const confettiColors = ["#7c3aed", "#f59e0b", "#22c55e", "#06b6d4", "#ef4444", "#ec4899"];
  const bursts = Array.from({ length: 7 }, () => ({
    left: 12 + Math.random() * 76,
    top: 16 + Math.random() * 58
  }));

  bursts.forEach((burst, burstIndex) => {
    const piecesCount = 42 + Math.floor(Math.random() * 20);

    for (let i = 0; i < piecesCount; i++) {
      const piece = document.createElement("span");
      const angle = (Math.PI * 2 * i) / piecesCount + (Math.random() - 0.5) * 0.55;
      const distance = 90 + Math.random() * 260;
      const xShift = Math.cos(angle) * distance;
      const yShift = Math.sin(angle) * distance;

      piece.className = "confetti pointer-events-none fixed z-[109] h-[18px] w-2.5 rounded-[3px] opacity-0 animate-confetti-burst";
      piece.style.left = `${burst.left}vw`;
      piece.style.top = `${burst.top}vh`;
      piece.style.background = confettiColors[(i + burstIndex) % confettiColors.length];
      piece.style.setProperty("--duration", `${1.15 + Math.random() * 0.9}s`);
      piece.style.setProperty("--x-shift", `${xShift}px`);
      piece.style.setProperty("--y-shift", `${yShift}px`);
      piece.style.setProperty("--spin", `${540 + Math.random() * 1260}deg`);
      piece.style.animationDelay = `${Math.random() * 0.12}s`;
      document.body.appendChild(piece);
      piece.addEventListener("animationend", () => piece.remove(), { once: true });
    }
  });
}

function addName(name) {
  const clean = cleanName(name);
  if (!clean) return;
  if (names.some((existingName) => nameKey(existingName) === nameKey(clean))) {
    announceNamesPaste(`«${clean}» موجود بالفعل في العجلة.`);
    return;
  }
  if (names.length >= maximumNames) {
    announceNamesPaste(`الحد الأقصى للقائمة هو ${maximumNames} اسم.`);
    return;
  }
  setData([clean, ...names]);
  announceNamesPaste(`أُضيف «${clean}» إلى العجلة.`);
}

function waitForNextPaint() {
  return new Promise((resolve) => window.requestAnimationFrame(resolve));
}

function showImportLoader(fileName) {
  importingNames = true;
  importLoader?.classList.remove("hidden");
  importLoader?.classList.add("flex");
  importLoader?.setAttribute("aria-hidden", "false");
  document.body.setAttribute("aria-busy", "true");
  if (importLoaderTitle) importLoaderTitle.textContent = "جارٍ قراءة الملف…";
  if (importLoaderProgress) importLoaderProgress.textContent = fileName;
  updateImportProgress(0);
  updateControlStates();
}

function updateImportProgress(progress, message = null) {
  const normalizedProgress = Math.max(0, Math.min(100, Math.round(progress)));
  if (importProgressBar) importProgressBar.style.width = `${normalizedProgress}%`;
  importProgressTrack?.setAttribute("aria-valuenow", String(normalizedProgress));
  if (message && importLoaderProgress) importLoaderProgress.textContent = message;
}

function hideImportLoader() {
  importingNames = false;
  importLoader?.classList.add("hidden");
  importLoader?.classList.remove("flex");
  importLoader?.setAttribute("aria-hidden", "true");
  document.body.removeAttribute("aria-busy");
  updateControlStates();
}

function getPasteNamesMode() {
  return pasteNamesDialog
    ?.querySelector('input[name="paste_names_mode"]:checked')
    ?.value === "replace"
    ? "replace"
    : "append";
}

function getPasteNamesSelection() {
  const mode = getPasteNamesMode();
  const existingNames = mode === "replace" ? [] : names;
  const existingNamesCount = existingNames.length;
  const availableSlots = Math.max(maximumNames - existingNamesCount, 0);
  const parsed = parseNamesText(pasteNamesInput?.value, availableSlots, existingNames);

  return {
    acceptedNames: parsed.names,
    availableSlots,
    existingNamesCount,
    mode,
    parsed
  };
}

function updatePasteNamesPreview() {
  if (!pasteNamesPreview || !confirmPasteNames) return;

  const selection = getPasteNamesSelection();
  const parsedNamesCount = selection.parsed.total;
  const acceptedNamesCount = selection.acceptedNames.length;

  confirmPasteNames.disabled = acceptedNamesCount === 0;

  if (parsedNamesCount === 0) {
    pasteNamesPreview.textContent = "الصق الأسماء لمعاينة العدد قبل الإضافة.";
    return;
  }

  const finalNamesCount = selection.existingNamesCount + acceptedNamesCount;
  pasteNamesPreview.textContent = `سيُضاف ${formatNumber(acceptedNamesCount)} اسم، وتُجاهل ${formatNumber(selection.parsed.duplicates)} مكرر و${formatNumber(selection.parsed.excess)} فوق الحد. سيصبح الإجمالي ${formatNumber(finalNamesCount)}.`;
}

function announceNamesPaste(message) {
  if (wheelActionStatus) wheelActionStatus.textContent = message;
  window.clearTimeout(namesPasteStatusTimer);
  namesPasteStatusTimer = window.setTimeout(() => {
    if (namesPasteStatus) namesPasteStatus.textContent = "";
    if (wheelActionStatus) wheelActionStatus.textContent = "";
  }, 5_000);
}

function applyPastedNames() {
  const selection = getPasteNamesSelection();

  if (selection.acceptedNames.length === 0) return;

  const updatedNames = selection.mode === "replace"
    ? selection.acceptedNames
    : selection.acceptedNames.concat(names);
  const successMessage = `أُضيف ${formatNumber(selection.acceptedNames.length)} اسم، وتُجاهل ${formatNumber(selection.parsed.duplicates)} مكرر و${formatNumber(selection.parsed.excess)} فوق الحد.`;

  setData(updatedNames);
  announceNamesPaste(successMessage);
  pasteNamesDialog?.close();
}

function openPasteNamesDialog(pastedText = "") {
  if (!pasteNamesDialog || typeof pasteNamesDialog.showModal !== "function") {
    const fallbackText = pastedText || prompt("الصق الأسماء، واجعل كل اسم في سطر مستقل");
    const parsed = parseNamesText(fallbackText, Math.max(maximumNames - names.length, 0), names);

    if (parsed.names.length > 0) {
      setData(parsed.names.concat(names));
      announceNamesPaste(`أُضيف ${formatNumber(parsed.names.length)} اسم، وتُجاهل ${formatNumber(parsed.duplicates)} مكرر.`);
    }

    return;
  }

  pasteNamesInput.value = pastedText;
  const appendMode = pasteNamesDialog.querySelector('input[name="paste_names_mode"][value="append"]');
  if (appendMode) appendMode.checked = true;
  updatePasteNamesPreview();
  pasteNamesDialog.showModal();
  window.setTimeout(() => pasteNamesInput.focus(), 50);
}

async function readNamesFromFile(file, limit) {
  const state = createNamesParsingState(limit, names);
  const decoder = new TextDecoder();
  let bytesRead = 0;

  if (typeof file.stream !== "function") {
    const text = await file.text();

    for (let offset = 0; offset < text.length; offset += 65536) {
      parseNamesChunk(text.slice(offset, offset + 65536), state);
      updateImportProgress(
        (offset / Math.max(text.length, 1)) * 100,
        `تم تجهيز ${formatNumber(state.names.length)} من ${formatNumber(limit)} اسم`
      );
      await waitForNextPaint();
    }

    finishNamesParsing(state);
    updateImportProgress(100, `تمت قراءة ${formatNumber(state.names.length)} اسم`);
    return state;
  }

  const reader = file.stream().getReader();

  while (true) {
    const { done, value } = await reader.read();
    if (done) break;

    bytesRead += value.byteLength;
    parseNamesChunk(decoder.decode(value, { stream: true }), state);

    const progress = file.size ? (bytesRead / file.size) * 100 : 0;
    updateImportProgress(
      progress,
      `تم تجهيز ${formatNumber(state.names.length)} من ${formatNumber(limit)} اسم`
    );
    await waitForNextPaint();
  }

  parseNamesChunk(decoder.decode(), state);
  finishNamesParsing(state);

  updateImportProgress(100, `تمت قراءة ${formatNumber(state.names.length)} اسم`);
  return state;
}

async function importNamesFromFile(file) {
  const availableSlots = maximumNames - names.length;
  const extension = file.name.split(".").pop()?.toLowerCase();

  if (!["txt", "csv"].includes(extension)) {
    alert("اختر ملفًا بصيغة TXT أو CSV.");
    return;
  }

  if (file.size > maximumImportFileSize) {
    alert("حجم الملف أكبر من 20 ميجابايت. قسّم الملف ثم حاول مجددًا.");
    return;
  }

  if (availableSlots <= 0) {
    alert(`القائمة تحتوي بالفعل على الحد الأقصى وهو ${maximumNames} اسم.`);
    return;
  }

  showImportLoader(file.name);
  await waitForNextPaint();

  try {
    const imported = await readNamesFromFile(file, availableSlots);

    if (!imported.total) {
      throw new Error("لم يتم العثور على أسماء صالحة داخل الملف.");
    }

    if (imported.names.length) {
      setData(imported.names.concat(names));
      recordActivity("import");
    }
    if (importLoaderTitle) importLoaderTitle.textContent = "اكتمل الاستيراد";
    const message = `أُضيف ${formatNumber(imported.names.length)} اسم، وتُجاهل ${formatNumber(imported.duplicates)} مكرر و${formatNumber(imported.excess)} فوق الحد.`;
    updateImportProgress(100, message);
    announceNamesPaste(message);
    await new Promise((resolve) => window.setTimeout(resolve, 450));
  } catch (error) {
    alert(error.message || "تعذر قراءة الملف. تأكد من صيغته وحاول مجددًا.");
  } finally {
    hideImportLoader();
  }
}

function shuffleNames() {
  const copy = names.slice();
  for (let i = copy.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [copy[i], copy[j]] = [copy[j], copy[i]];
  }
  setData(copy);
}

function clearNames() {
  if (!names.length) return;
  if (!confirm("هل تريد مسح جميع الأسماء؟")) return;
  setData([]);
}

async function startNewWheel() {
  if (spinning) return;

  const hasCurrentData = names.length > 0 || winners.length > 0;
  if (
    hasCurrentData &&
    !confirm("هل تريد بدء عجلة جديدة؟ سيتم مسح الأسماء والنتائج الحالية.")
  ) {
    return;
  }

  if (currentCompetition || currentSavedWheel) {
    const saved = await flushAutosave();
    if (!saved && getSavedListSnapshot() !== lastSavedSnapshot) {
      alert("تعذر حفظ آخر تعديل. حاول مرة أخرى.");
      return;
    }
  }

  stopCelebration();
  selectedIds.clear();
  winners = [];
  currentSavedWheel = null;
  currentCompetition = null;
  serverConflictWheel = null;
  lastSavedSnapshot = null;
  selectedClassroomId = null;
  selectedClassroomName = null;
  const selectedLabel = document.querySelector("[data-selected-classroom]");
  if (selectedLabel) selectedLabel.textContent = "أضف أسماء أو استدعِ صفًا للبدء";
  history.replaceState(null, "", location.pathname);
  document.getElementById("wheelMoreMenu")?.removeAttribute("open");
  if (savedWheelTitle) savedWheelTitle.value = "";
  saveConflict?.classList.add("hidden");
  setSaveWorkspace(null);
  rotation = 0;
  setWheelRotation(0);
  resultName.textContent = "—";
  resultCard.hidden = false;
  autoSpin.checked = false;
  setAutoSpin(false);
  setData([]);
  renderWinners();
  switchTab("data");
}

async function toggleFullscreen() {
  try {
    if (document.fullscreenElement) await document.exitFullscreen?.();
    else if (wheelStage?.requestFullscreen) {
      selectMobileView("wheel");
      await wheelStage.requestFullscreen();
    }
    else announceNamesPaste("ملء الشاشة غير متاح في هذا المتصفح.");
  } catch {
    announceNamesPaste("تعذّر فتح ملء الشاشة. يمكنك متابعة استخدام العجلة هنا.");
  }
}

function updateSoundControls() {
  if (toolbarSoundBtn) {
    toolbarSoundBtn.querySelector("span").textContent = muted ? "تشغيل الصوت" : "الصوت";
    toolbarSoundBtn.querySelector("[data-sound-waves]").classList.toggle("hidden", muted);
    toolbarSoundBtn.querySelector("[data-sound-muted]").classList.toggle("hidden", !muted);
    toolbarSoundBtn.setAttribute("aria-pressed", String(muted));
    toolbarSoundBtn.setAttribute("aria-label", muted ? "تشغيل الصوت" : "كتم الصوت");
    toolbarSoundBtn.title = muted ? "تشغيل الصوت" : "كتم الصوت";
    toolbarSoundBtn.classList.toggle("is-active", muted);
  }
  if (soundEnabled) soundEnabled.checked = !muted;
}

function toggleSound() {
  muted = !muted;
  if (muted) celebrationAudio.pause();
  updateSoundControls();
}

function updateFullscreenControls() {
  const isFullscreen = Boolean(document.fullscreenElement);
  if (toolbarFullscreenBtn) {
    toolbarFullscreenBtn.querySelector("span").textContent = isFullscreen ? "تصغير" : "ملء الشاشة";
    toolbarFullscreenBtn.classList.toggle("is-active", isFullscreen);
    toolbarFullscreenBtn.setAttribute("aria-label", isFullscreen ? "الخروج من ملء الشاشة" : "ملء الشاشة");
  }
  (isFullscreen ? wheelStage : document.querySelector(".wheel-app")).append(celebration);
  requestAnimationFrame(drawWheel);
}

function setAutoSpin(enabled) {
  if (autoTimer) {
    clearInterval(autoTimer);
    autoTimer = null;
  }

  if (enabled) {
    autoTimer = setInterval(() => {
      if (!spinning && !celebration.classList.contains("is-show")) spinWheel();
    }, getAutoSpinDelayMilliseconds());
  }
}

function getAutoSpinDelayMilliseconds() {
  const minimumDelaySeconds = Number(autoSpinDelay.min);
  const maximumDelaySeconds = Number(autoSpinDelay.max);
  const requestedDelaySeconds = Number.parseInt(autoSpinDelay.value, 10);
  const delaySeconds = Math.min(
    maximumDelaySeconds,
    Math.max(minimumDelaySeconds, requestedDelaySeconds || minimumDelaySeconds)
  );

  autoSpinDelay.value = String(delaySeconds);

  return delaySeconds * 1000;
}

function switchTab(tab) {
  panelTabs.forEach((button) => {
    const isActive = button.dataset.tab === tab;
    button.classList.toggle("active", isActive);
    button.setAttribute("aria-selected", String(isActive));
    button.tabIndex = isActive ? 0 : -1;
  });

  dataPage.classList.add("active");
  dataPage.hidden = false;
  if (tab === "results") {
    selectSideTab("results");
    selectMobileView("results");
  } else {
    selectMobileView("names");
  }
}

function selectSideTab(tab) {
  sideTabButtons.forEach((button) => {
    const active = button.dataset.sideTab === tab;
    button.setAttribute("aria-selected", String(active));
    button.tabIndex = active ? 0 : -1;
  });
  resultsPage.hidden = tab !== "results";
  spinSettingsPage.hidden = tab !== "settings";
}

function selectMobileView(view) {
  document.getElementById("wheel").dataset.mobileView = view;
  mobileViewButtons.forEach((button) => {
    button.setAttribute("aria-pressed", String(button.dataset.wheelView === view));
  });
  requestAnimationFrame(() => {
    renderVirtualList();
    drawWheel();
  });
}

function getKeyboardStep(event) {
  const rtlStep = document.documentElement.dir === "rtl" ? -1 : 1;

  if (event.key === "ArrowRight") return rtlStep;
  if (event.key === "ArrowLeft") return -rtlStep;
  if (event.key === "ArrowDown") return 1;
  if (event.key === "ArrowUp") return -1;
  return 0;
}

function focusIndexedElement(elements, index) {
  const nextIndex = (index + elements.length) % elements.length;
  elements[nextIndex]?.focus();
  return nextIndex;
}

function setupButtonGroupKeyboard(buttons, activateButton) {
  const buttonList = Array.from(buttons);

  buttonList.forEach((button, index) => {
    button.addEventListener("keydown", (event) => {
      if (event.key === "Home" || event.key === "End") {
        event.preventDefault();
        const targetIndex = event.key === "Home" ? 0 : buttonList.length - 1;
        buttonList[targetIndex].focus();
        activateButton(buttonList[targetIndex]);
        return;
      }

      const step = getKeyboardStep(event);
      if (!step) return;

      event.preventDefault();
      const targetIndex = focusIndexedElement(buttonList, index + step);
      activateButton(buttonList[targetIndex]);
    });
  });
}

function setupFaqKeyboard() {
  const summaries = Array.from(faqSummaries);

  summaries.forEach((summary, index) => {
    summary.addEventListener("keydown", (event) => {
      if (!["ArrowUp", "ArrowDown", "Home", "End"].includes(event.key)) return;

      event.preventDefault();

      if (event.key === "Home") {
        summaries[0]?.focus();
        return;
      }

      if (event.key === "End") {
        summaries[summaries.length - 1]?.focus();
        return;
      }

      const step = event.key === "ArrowDown" ? 1 : -1;
      focusIndexedElement(summaries, index + step);
    });
  });
}

function setupFaqToggleAnimations() {
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  faqSummaries.forEach((summary) => {
    const details = summary.parentElement;
    const content = details?.querySelector("p");

    if (!details || !content) return;

    summary.addEventListener("click", (event) => {
      if (reduceMotion) return;

      event.preventDefault();

      if (content.getAnimations().some((animation) => animation.playState === "running")) {
        return;
      }

      details.classList.remove("is-closing");
      content.style.overflow = "hidden";

      if (details.open) {
        details.classList.add("is-closing");
        content.animate([
          { height: `${content.scrollHeight}px`, opacity: 1, transform: "translateY(0) scaleY(1)", clipPath: "inset(0 0 0 0)" },
          { height: "0px", opacity: 0, transform: "translateY(-8px) scaleY(0.96)", clipPath: "inset(0 0 100% 0)" }
        ], {
          duration: 260,
          easing: "cubic-bezier(0.4, 0, 0.2, 1)"
        }).finished.finally(() => {
          details.open = false;
          details.classList.remove("is-closing");
          content.style.height = "";
          content.style.overflow = "";
        });
        return;
      }

      details.open = true;
      content.animate([
        { height: "0px", opacity: 0, transform: "translateY(-8px) scaleY(0.96)", clipPath: "inset(0 0 100% 0)" },
        { height: `${content.scrollHeight}px`, opacity: 1, transform: "translateY(0) scaleY(1)", clipPath: "inset(0 0 0 0)" }
      ], {
        duration: 320,
        easing: "cubic-bezier(0.16, 1, 0.3, 1)"
      }).finished.finally(() => {
        content.style.height = "";
        content.style.overflow = "";
      });
    });
  });
}

function isInteractiveElement(element) {
  return Boolean(element?.closest?.(
    "a, button, input, select, textarea, summary, [role='tab'], [contenteditable='true']"
  ));
}

function setupScrollAnimations() {
  const animatedElements = document.querySelectorAll([
    ".media-card-link",
    ".stats-section h2",
    ".stat-card",
    ".section-heading",
    ".step-card",
    ".save-mode",
    ".use-card",
    ".faq-list details"
  ].join(", "));

  if (!animatedElements.length) return;

  document.documentElement.classList.add("animate-ready");

  animatedElements.forEach((element, index) => {
    element.classList.add("reveal-on-scroll");
    element.style.setProperty("--reveal-delay", `${Math.min(index % 6, 5) * 70}ms`);
  });

  if (!("IntersectionObserver" in window)) {
    animatedElements.forEach((element) => element.classList.add("is-visible"));
    return;
  }

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add("is-visible");
      observer.unobserve(entry.target);
    });
  }, {
    threshold: 0.16,
    rootMargin: "0px 0px -8% 0px"
  });

  animatedElements.forEach((element) => observer.observe(element));
}

function getHeaderOffset() {
  return siteHeader?.getBoundingClientRect().height || 0;
}

function getAnchorHash(link) {
  const href = link.getAttribute("href");
  return href && href.startsWith("#") && href.length > 1 ? href : null;
}

function getHashTarget(hash) {
  try {
    return document.getElementById(decodeURIComponent(hash.slice(1)));
  } catch (_) {
    return null;
  }
}

function scrollToTarget(target, behavior = "smooth") {
  const top = target.getBoundingClientRect().top + window.scrollY - getHeaderOffset();
  window.scrollTo({
    top: Math.max(0, top),
    behavior
  });
}

function closeMobileDrawer() {
  mobileDrawer?.classList.remove("is-open");
  mobileMenuBtn?.setAttribute("aria-expanded", "false");
  if (mobileMenuBtn) mobileMenuBtn.innerHTML = '<i class="fa-solid fa-bars"></i>';
}

function setActiveNav(hash) {
  navSectionLinks.forEach((link) => {
    const isActive = getAnchorHash(link) === hash;
    link.classList.toggle("active", isActive);

    if (isActive) link.setAttribute("aria-current", "page");
    else link.removeAttribute("aria-current");
  });
}

const scrollSpySections = Array.from(new Set(
  Array.from(navSectionLinks)
    .map(getAnchorHash)
    .filter(Boolean)
)).map((hash) => ({
  hash,
  target: getHashTarget(hash)
})).filter((section) => section.target);

function updateScrollState() {
  if (clickedScrollHash) {
    setActiveNav(clickedScrollHash);
    scheduleClickedScrollRelease();
    return;
  }

  const activationLine = getHeaderOffset() + 8;
  let currentSection = scrollSpySections[0];

  scrollSpySections.forEach((section) => {
    if (section.target.getBoundingClientRect().top <= activationLine) {
      currentSection = section;
    }
  });

  if (currentSection) setActiveNav(currentSection.hash);
}

let scrollStateQueued = false;
let clickedScrollHash = null;
let clickedScrollTimer = null;

function scheduleClickedScrollRelease() {
  if (clickedScrollTimer) clearTimeout(clickedScrollTimer);

  clickedScrollTimer = setTimeout(() => {
    clickedScrollHash = null;
    updateScrollState();
  }, 180);
}

function holdClickedActiveLink(hash) {
  clickedScrollHash = hash;
  setActiveNav(hash);
  scheduleClickedScrollRelease();
}

function requestScrollStateUpdate() {
  if (scrollStateQueued) return;
  scrollStateQueued = true;
  requestAnimationFrame(() => {
    updateScrollState();
    scrollStateQueued = false;
  });
}

window.addEventListener("scrollend", () => {
  clickedScrollHash = null;
  updateScrollState();
});

smoothScrollLinks.forEach((link) => {
  link.addEventListener("click", (event) => {
    const hash = getAnchorHash(link);
    const target = hash ? getHashTarget(hash) : null;

    if (!hash || !target) return;

    event.preventDefault();
    holdClickedActiveLink(hash);
    closeMobileDrawer();
    scrollToTarget(target);
    history.pushState(null, "", hash);
  });
});

spinBtn.addEventListener("click", spinWheel);
centerSpinBtn.addEventListener("click", spinWheel);
emptyStageNamesBtn?.addEventListener("click", () => {
  selectMobileView("names");
  if (names.length) selectAllNames.focus({ preventScroll: true });
  else quickNameInput?.focus({ preventScroll: true });
});
virtualList.addEventListener("scroll", renderVirtualList);
window.addEventListener("resize", () => {
  requestAnimationFrame(drawWheel);
  requestScrollStateUpdate();
});
new ResizeObserver(() => requestAnimationFrame(renderVirtualList)).observe(virtualList);
new ResizeObserver(() => requestAnimationFrame(drawWheel)).observe(wheelWrap);
window.addEventListener("scroll", requestScrollStateUpdate, { passive: true });

addNameBtn.addEventListener("click", () => {
  if (typeof nameDialog.showModal === "function") {
    nameInput.value = "";
    nameDialog.showModal();
    setTimeout(() => nameInput.focus(), 50);
  } else {
    addName(prompt("اكتب الاسم"));
  }
});
quickAddNameBtn?.addEventListener("click", () => {
  if (quickAddNameBtn.disabled) return;
  if (!quickNameInput.value.trim()) return quickNameInput.focus();
  addName(quickNameInput.value);
  quickNameInput.value = "";
  quickNameInput.focus();
});
quickNameInput?.addEventListener("keydown", (event) => {
  if (event.key === "Enter" && !event.isComposing) {
    event.preventDefault();
    quickAddNameBtn.click();
  }
});
namesSearch?.addEventListener("input", () => {
  virtualList.scrollTop = 0;
  renderVirtualList();
});
pasteNamesBtn?.addEventListener("click", () => openPasteNamesDialog());
importTrigger?.addEventListener("click", () => importInput.click());

pasteNamesInput?.addEventListener("input", updatePasteNamesPreview);
pasteNamesDialog
  ?.querySelectorAll('input[name="paste_names_mode"]')
  .forEach((input) => input.addEventListener("change", updatePasteNamesPreview));
confirmPasteNames?.addEventListener("click", (event) => {
  event.preventDefault();
  applyPastedNames();
});

virtualList.addEventListener("pointerdown", (event) => {
  if (event.target.closest("button, input")) return;

  virtualList.focus({ preventScroll: true });
});
virtualList.addEventListener("paste", (event) => {
  if (pasteNamesBtn?.disabled) return;

  const pastedText = event.clipboardData?.getData("text/plain") || "";
  if (!pastedText.trim()) return;

  event.preventDefault();
  openPasteNamesDialog(pastedText);
});

confirmAddName.addEventListener("click", (event) => {
  event.preventDefault();
  addName(nameInput.value);
  nameDialog.close();
});
nameInput.addEventListener("keydown", (event) => {
  if (event.key !== "Enter" || event.isComposing || event.keyCode === 229) return;

  event.preventDefault();
  if (!confirmAddName.disabled) confirmAddName.click();
});

importInput.addEventListener("change", async (event) => {
  const file = event.target.files?.[0];
  if (!file) return;

  try {
    await importNamesFromFile(file);
  } finally {
    event.target.value = "";
  }
});

clearBtn.addEventListener("click", clearNames);
clearSelectedBtn.addEventListener("click", deleteSelectedNames);
shuffleBtn.addEventListener("click", shuffleNames);
document.getElementById("stageShuffleBtn")?.addEventListener("click", shuffleNames);
newWheelBtn?.addEventListener("click", startNewWheel);
saveCurrentSessionBtn?.addEventListener("click", () => {
  document.getElementById("wheelMoreMenu")?.removeAttribute("open");
  if (currentCompetition) {
    flushAutosave().then((saved) => {
      if (saved) announceNamesPaste("تم حفظ آخر تغييرات المسابقة.");
    });
  } else beginNewCompetition();
});
document.getElementById("guestSaveBtn")?.addEventListener("click", () => {
  persistLocalDraft(false);
  document.getElementById("guestSaveDialog")?.showModal();
});
recallClassroomBtn?.addEventListener("click", () => {
  if (guestClassroomDialog) guestClassroomDialog.showModal();
  else if (!teacherWorkspace) alert("استدعاء الصفوف المحفوظة متاح لحساب المعلم.");
});
document.getElementById("closeGuestClassroomDialog")?.addEventListener("click", () => guestClassroomDialog?.close());
guestClassroomDialog?.addEventListener("close", () => recallClassroomBtn?.focus());

mobileViewButtons.forEach((button) => {
  button.addEventListener("click", () => selectMobileView(button.dataset.wheelView));
});
sideTabButtons.forEach((button) => {
  button.addEventListener("click", () => selectSideTab(button.dataset.sideTab));
});
setupButtonGroupKeyboard(sideTabButtons, (button) => selectSideTab(button.dataset.sideTab));
compactWheelLayout.addEventListener("change", () => {
  const focusedPanel = document.activeElement?.closest(".names-panel, .results-panel, .wheel-stage");
  if (focusedPanel) selectMobileView(focusedPanel === namesPanel ? "names" : focusedPanel === wheelStage ? "wheel" : "results");
});
showResultsBtn?.addEventListener("click", () => {
  switchTab("results");
  document.getElementById("wheelMoreMenu")?.removeAttribute("open");
});
document.addEventListener("click", (event) => {
  const menu = document.getElementById("wheelMoreMenu");
  if (!menu?.contains(event.target)) menu?.removeAttribute("open");
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") document.getElementById("wheelMoreMenu")?.removeAttribute("open");
});

selectAllNames.addEventListener("change", () => {
  selectedIds = selectAllNames.checked
    ? new Set(names.map((_, index) => index))
    : new Set();
  renderVirtualList();
  drawWheel();
  persistLocalDraft(false);
});

clearResultsBtn.addEventListener("click", () => {
  winners = [];
  resultName.textContent = "—";
  renderWinners();
  markChanged(Boolean(currentCompetition));
});
exportResultsBtn?.addEventListener("click", exportResults);

restoreAllResultsBtn.addEventListener("click", restoreAllWinners);

toolbarFullscreenBtn?.addEventListener("click", toggleFullscreen);
document.getElementById("exitStageFullscreenBtn")?.addEventListener("click", toggleFullscreen);
document.addEventListener("fullscreenchange", updateFullscreenControls);

toolbarSoundBtn?.addEventListener("click", toggleSound);
soundEnabled?.addEventListener("change", () => {
  muted = !soundEnabled.checked;
  if (muted) celebrationAudio.pause();
  updateSoundControls();
});
autoExclude?.addEventListener("change", () => {
  if (autoExclude.checked && celebration.classList.contains("is-show")) removeCelebrationWinner();
});

document.querySelector('label.wheel-tool[for="importInput"]')?.addEventListener(
  "keydown",
  (event) => {
    if (event.key !== "Enter" && event.key !== " ") return;
    event.preventDefault();
    importInput.click();
  }
);

celebrationCloseBtn.addEventListener("click", keepCelebrationWinner);
removeCelebrationWinnerBtn.addEventListener("click", removeCelebrationWinner);
keepCelebrationWinnerBtn.addEventListener("click", keepCelebrationWinner);
celebration.addEventListener("keydown", (event) => {
  if (event.key === "Escape") keepCelebrationWinner();
  if (event.key === "Tab") {
    const buttons = [celebrationCloseBtn, removeCelebrationWinnerBtn, keepCelebrationWinnerBtn];
    const index = buttons.indexOf(document.activeElement);
    event.preventDefault();
    focusIndexedElement(buttons, index + (event.shiftKey ? -1 : 1));
  }
});

autoSpin.addEventListener("change", (event) => setAutoSpin(event.target.checked));
autoSpinDelay.addEventListener("change", () => {
  getAutoSpinDelayMilliseconds();
  if (autoSpin.checked) setAutoSpin(true);
});

panelTabs.forEach((button) => {
  button.addEventListener("click", () => switchTab(button.dataset.tab));
});

createCompetitionBtn?.addEventListener("click", beginNewCompetition);
teacherWorkspace?.addEventListener("workspace:works-opened", () => loadCompetitions({ reset: true }));
document.getElementById("savedCompetitionsDetails")?.addEventListener("toggle", (event) => {
  if (event.currentTarget.open) loadCompetitions({ reset: true });
});
teacherWorkspace?.addEventListener("workspace:classroom-selected", async (event) => {
  if (spinning || importingNames) return;
  const classroom = event.detail;
  const classroomNames = normalizeNames(classroom.names, Infinity);
  if (classroomNames.length === 0 || classroomNames.length > maximumNames) {
    alert(classroomNames.length === 0 ? "أضف طلابًا إلى الصف أولًا." : "هذا الصف يتجاوز الحد الأقصى للعجلة.");
    return;
  }
  if ((names.length || winners.length) && !confirm("استدعاء هذا الصف سيستبدل الأسماء والنتائج المعروضة. هل تريد المتابعة؟")) return;
  if (currentCompetition || currentSavedWheel) {
    const saved = await flushAutosave();
    if (!saved && getSavedListSnapshot() !== lastSavedSnapshot) {
      alert("تعذر حفظ آخر تعديل في المسابقة. حاول مرة أخرى.");
      return;
    }
  }
  currentCompetition = null;
  currentSavedWheel = null;
  serverConflictWheel = null;
  lastSavedSnapshot = null;
  history.replaceState(null, "", location.pathname);
  hydrateState({ names: classroomNames, results: [] });
  selectedClassroomId = classroom.id;
  selectedClassroomName = classroom.name;
  const selectedLabel = document.querySelector("[data-selected-classroom]");
  if (selectedLabel) selectedLabel.textContent = `الصف المختار: ${classroom.name} (${classroomNames.length} اسم)`;
  announceNamesPaste(`أُضيف ${formatNumber(classroomNames.length)} اسم، وتُجاهل ${formatNumber(classroom.names.length - classroomNames.length)} مكرر.`);
  setSaveWorkspace(null);
  if (teacherWorkspaceDialog?.open) teacherWorkspaceDialog.close();
});
saveWorkspaceTabs.forEach((button) => {
  button.addEventListener("click", () => openSaveWorkspace(button.dataset.saveWorkspace));
});
createCompetitionForm?.addEventListener("submit", async (event) => {
  event.preventDefault();
  await createCompetition();
});
createCompetitionDialog?.querySelectorAll("[data-close-competition-dialog]").forEach((button) => {
  button.addEventListener("click", () => createCompetitionDialog.close());
});
createCompetitionForm?.querySelectorAll('[name="competitionListMode"]').forEach((radio) => {
  radio.addEventListener("change", () => setCompetitionListMode(radio.value));
});
competitionListSearch?.addEventListener("input", () => {
  clearTimeout(competitionListsSearchTimer);
  competitionListsSearchTimer = window.setTimeout(
    () => loadCompetitionListChoices({ reset: true }),
    300
  );
});
loadMoreCompetitionListsBtn?.addEventListener("click", () => loadCompetitionListChoices());
[competitionTitle, competitionNewListTitle].filter(Boolean).forEach((input) => {
  input.addEventListener("keydown", (event) => {
    if (event.key !== "Enter" || event.isComposing || event.keyCode === 229) return;
    event.preventDefault();
    if (!confirmCreateCompetitionBtn?.disabled) confirmCreateCompetitionBtn?.click();
  });
});
competitionsSearch?.addEventListener("input", () => {
  clearTimeout(competitionsSearchTimer);
  competitionsSearchTimer = window.setTimeout(() => loadCompetitions({ reset: true }), 300);
});
competitionsCards?.addEventListener("scroll", () => {
  const isNearEnd = competitionsCards.scrollTop + competitionsCards.clientHeight
    >= competitionsCards.scrollHeight - 120;
  if (isNearEnd) loadCompetitions();
});

createSavedWheelBtn?.addEventListener("click", beginNewSavedWheel);
createSavedWheelForm?.addEventListener("submit", async (event) => {
  event.preventDefault();
  const saved = await createSavedWheel(savedWheelTitle?.value.trim() || "", []);
  if (saved) createSavedWheelDialog?.close();
});
savedWheelTitle?.addEventListener("keydown", (event) => {
  if (event.key !== "Enter" || event.isComposing || event.keyCode === 229) return;

  event.preventDefault();
  if (!confirmCreateSavedWheelBtn?.disabled) confirmCreateSavedWheelBtn?.click();
});
createSavedWheelDialog?.querySelectorAll("[data-close-dialog]").forEach((button) => {
  button.addEventListener("click", () => createSavedWheelDialog.close());
});
backToSavedWheelsBtn?.addEventListener("click", () => openSaveWorkspace());
savedWheelsSearch?.addEventListener("input", () => {
  clearTimeout(savedWheelsSearchTimer);
  savedWheelsSearchTimer = window.setTimeout(() => loadSavedWheels({ reset: true }), 300);
});
savedWheelsCards?.addEventListener("scroll", () => {
  const isNearEnd = savedWheelsCards.scrollTop + savedWheelsCards.clientHeight
    >= savedWheelsCards.scrollHeight - 120;
  if (isNearEnd) loadSavedWheels();
});

reloadConflictBtn?.addEventListener("click", () => {
  if (!serverConflictWheel) return;
  if (currentCompetition) currentCompetition = serverConflictWheel;
  else currentSavedWheel = serverConflictWheel;
  serverConflictWheel = null;
  saveConflict.classList.add("hidden");
  const activeWorkspace = currentCompetition || currentSavedWheel;
  hydrateState({
    names: activeWorkspace.names,
    results: currentCompetition ? activeWorkspace.results : []
  });
  lastSavedSnapshot = getSavedListSnapshot();
  setSaveWorkspace("active");
  setSaveStatus("تم تحميل أحدث نسخة من الخادم.", "success");
});

copyConflictBtn?.addEventListener("click", async () => {
  if (!currentSavedWheel) return;

  const copyTitle = `${currentSavedWheel.title} - نسخة`;
  saveConflict.classList.add("hidden");
  await createSavedWheel(copyTitle, names);
});

window.addEventListener("online", () => {
  const draft = readLocalDraft();
  if (draft?.pending && (currentCompetition || currentSavedWheel)) saveCurrentWheel();
});

setupFaqKeyboard();
setupFaqToggleAnimations();

mobileMenuBtn?.addEventListener("click", () => {
  const isOpen = mobileDrawer.classList.toggle("is-open");
  mobileMenuBtn.setAttribute("aria-expanded", String(isOpen));
  mobileMenuBtn.innerHTML = isOpen
    ? '<i class="fa-solid fa-xmark"></i>'
    : '<i class="fa-solid fa-bars"></i>';
});

mobileDrawer?.querySelectorAll("a").forEach((link) => {
  link.addEventListener("click", () => {
    closeMobileDrawer();
  });
});

document.addEventListener("keydown", (event) => {
  if (document.querySelector("dialog[open]") || celebration.classList.contains("is-show")) return;
  if (compactWheelLayout.matches && document.getElementById("wheel").dataset.mobileView !== "wheel") return;
  if (event.code === "Space" && !isInteractiveElement(document.activeElement)) {
    event.preventDefault();
    spinWheel();
  }
});

hydrateInitialState();
updateSoundControls();
updateControlStates();
document.fonts?.ready.then(drawWheel);
setupScrollAnimations();
if (location.hash) {
  const target = getHashTarget(location.hash);
  if (target) requestAnimationFrame(() => scrollToTarget(target, "auto"));
}
updateScrollState();
}

