import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { createRequire } from "node:module";
import { mkdir, readFile } from "node:fs/promises";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const baseUrl = process.env.BOARD_TEST_URL || "http://localhost:8000/tools/smart-board";
let browser;

before(async () => {
  browser = await chromium.launch({
    headless: true,
    ...(process.env.BROWSER_EXECUTABLE_PATH ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH } : { channel: "msedge" })
  });
  await mkdir("storage/framework/testing/smart-board", { recursive: true });
});
after(async () => { await browser?.close(); });

async function openBoard(viewport, teacher = false, handleClassroomRequest = null) {
  const page = await browser.newPage({ viewport, reducedMotion: "reduce" });
  page.setDefaultTimeout(8000);
  const errors = [];
  page.on("pageerror", (error) => errors.push(error.message));
  if (teacher) {
    const html = await readFile("storage/framework/testing/smart-board/teacher.html", "utf8");
    await page.route(baseUrl, (route) => route.fulfill({ contentType: "text/html", body: html }));
    await page.route("**/teacher/classrooms**", handleClassroomRequest || ((route) => {
      const url = new URL(route.request().url());
      if (url.pathname.endsWith("/roster")) return route.fulfill({ json: { data: { id: 1, name: "الصف الخامس", students: [{ name: "سارة" }, { name: "ليان" }, { name: "سارة" }] } } });
      return route.fulfill({ json: { data: [{ id: 1, name: "الصف الخامس", students_count: 3 }], next_page_url: null } });
    }));
  }
  await page.goto(baseUrl, { waitUntil: "networkidle", timeout: 30000 });
  await page.addStyleTag({ content: ".phpdebugbar { display: none !important; }" });
  await page.locator("[data-widget-id]").first().waitFor();
  return { page, errors };
}

async function fits(page, selectors) {
  for (const selector of selectors) {
    const box = await page.locator(selector).boundingBox();
    const size = page.viewportSize();
    assert.ok(box && box.x >= -1 && box.y >= -1 && box.x + box.width <= size.width + 1 && box.y + box.height <= size.height + 1, selector + " should fit the viewport: " + JSON.stringify(box));
  }
}

test("presentation settles without resizing loops or scrollbars", async () => {
  const { page, errors } = await openBoard({ width: 1913, height: 900 });
  try {
    await page.emulateMedia({ reducedMotion: "no-preference" });
    await page.locator("#boardAppearanceBtn").click();
    await page.locator("#boardAppearanceAdvanced summary").click();
    await page.locator("#boardAspectRatio").selectOption("16/9");
    await page.locator("#applyAppearanceBtn").click();
    await page.locator("#presentationModeBtn").click();
    const samples = await page.evaluate(async () => {
      const measurements = [];
      for (let frame = 0; frame < 90; frame++) {
        await new Promise(requestAnimationFrame);
        const shell = document.getElementById("boardStageShell");
        const stage = document.getElementById("smartBoardStage").getBoundingClientRect();
        const widget = document.querySelector("[data-widget-id]").getBoundingClientRect();
        if (frame > 15) measurements.push({ width: stage.width, height: stage.height, x: widget.x, y: widget.y,
          shellWidth: shell.clientWidth, shellHeight: shell.clientHeight, scrollWidth: shell.scrollWidth, scrollHeight: shell.scrollHeight });
      }
      return measurements;
    });
    assert.equal(new Set(samples.map(JSON.stringify)).size, 1, JSON.stringify(samples.slice(-8)));
    assert.ok(samples[0].scrollWidth <= samples[0].shellWidth + 1 && samples[0].scrollHeight <= samples[0].shellHeight + 1, JSON.stringify(samples[0]));
    await page.screenshot({ path: "storage/framework/testing/smart-board/presentation-stable.png" });
    await page.locator("#exitPresentationBtn").click();
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

for (const [width, height] of [[320, 568], [390, 844], [768, 1024], [844, 390], [1024, 600], [1366, 768], [1920, 1080]]) {
  test("board controls and fitted canvas remain accessible at " + width + "x" + height, async () => {
    const { page, errors } = await openBoard({ width, height });
    try {
      await fits(page, ["#importClassroomBtn", "#saveBoardBtn", "#presentationModeBtn", "#boardFitBtn", "#smartBoardDock", "#boardViewport"]);
      assert.equal(await page.locator("#boardModeHint").count(), 0);
      assert.equal(await page.locator("#boardTitleInput").isVisible(), false);
      assert.equal(await page.locator("#boardSaveStatus").isVisible(), false);
      const canvasBounds = await page.locator("#smartBoardStage").boundingBox();
      const headerBounds = await page.locator(".smart-board-topbar").boundingBox();
      assert.ok(Math.abs(canvasBounds.width - width) <= 1 && Math.abs(canvasBounds.height + headerBounds.height - height) <= 1, JSON.stringify({ canvasBounds, headerBounds }));
      const savedGeometry = await page.locator("[data-widget-id]").evaluateAll((nodes) => nodes.map((node) => [node.style.left, node.style.top, node.style.width, node.style.height]));
      assert.equal(await page.locator("#onboardingDialog").isVisible(), false);
      assert.equal(await page.locator(".smart-board-text-widget").evaluate((element) => element.scrollHeight <= element.clientHeight + 1), true);
      assert.equal(await page.locator("#importClassroomBtn i svg").count(), 1);
      await page.locator("#smartBoardMoreBtn").click();
      await fits(page, ["#smartBoardMoreMenu"]);
      await page.keyboard.press("Escape");
      await page.locator("#presentationModeBtn").click();
      await fits(page, ["#exitPresentationBtn", "#boardViewport"]);
      await page.waitForFunction(() => Math.abs(document.getElementById("smartBoardStage").getBoundingClientRect().height - innerHeight) <= 1);
      const frames = await page.evaluate(async () => {
        const sizes = [];
        for (let frame = 0; frame < 40; frame++) {
          await new Promise(requestAnimationFrame);
          const stage = document.getElementById("smartBoardStage").getBoundingClientRect();
          sizes.push([stage.width, stage.height]);
        }
        return sizes.slice(8);
      });
      assert.equal(new Set(frames.map(JSON.stringify)).size, 1);
      await page.locator("#exitPresentationBtn").click();
      assert.deepEqual(await page.locator("[data-widget-id]").evaluateAll((nodes) => nodes.map((node) => [node.style.left, node.style.top, node.style.width, node.style.height])), savedGeometry);
      await page.locator("#importClassroomBtn").click();
      assert.equal(await page.locator("#boardClassroomDialog").isVisible(), true);
      await fits(page, ["#boardClassroomDialog"]);
      await page.keyboard.press("Escape");
      await page.screenshot({ path: "storage/framework/testing/smart-board/board-" + width + ".png" });
      assert.deepEqual(errors, []);
    } finally { await page.close(); }
  });
}

test("zoom dragging drawing undo and presentation preserve the board", async () => {
  const { page, errors } = await openBoard({ width: 1366, height: 768 });
  try {
    await page.locator("#boardZoomInBtn").click();
    const widget = page.locator('[data-widget-id][data-widget-type="text"]');
    const handle = widget.locator("[data-drag-handle]");
    await handle.click({ trial: true });
    const box = await handle.boundingBox();
    const before = await widget.boundingBox();
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
    await page.mouse.down();
    await page.waitForFunction(() => document.querySelector('[data-widget-id][data-widget-type="text"]').classList.contains("is-dragging"));
    await page.mouse.move(box.x + box.width / 2 + 50, box.y + box.height / 2 + 25, { steps: 5 });
    await page.mouse.up();
    await page.waitForFunction(() => parseFloat(document.querySelector('[data-widget-id][data-widget-type="text"]').style.left) > 38);
    await page.waitForFunction((previous) => document.querySelector('[data-widget-id][data-widget-type="text"]').getBoundingClientRect().x > previous.x + 45, before);
    const moved = await widget.boundingBox();
    assert.ok(Math.abs(moved.x - before.x - 50) < 3, JSON.stringify({ before, moved }));
    await page.locator("#boardFitBtn").click();
    await page.locator('[data-board-mode="draw"]').click();
    const canvas = await page.locator("#smartBoardDrawingCanvas").boundingBox();
    await page.mouse.move(canvas.x + 20, canvas.y + 20);
    await page.mouse.down();
    await page.mouse.move(canvas.x + 100, canvas.y + 70, { steps: 8 });
    await page.mouse.up();
    assert.equal(await page.locator("#undoBoardBtn").isDisabled(), false);
    await page.locator("#undoBoardBtn").click();
    await page.locator("#redoBoardBtn").click();
    await page.locator("#presentationModeBtn").click();
    await page.keyboard.press("Control+z");
    await page.locator("#exitPresentationBtn").click();
    assert.equal(await page.locator("[data-widget-id]").count(), 3);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("clear has a useful empty state and undo restores the lesson", async () => {
  const { page, errors } = await openBoard({ width: 390, height: 844 });
  try {
    page.on("dialog", (dialog) => dialog.accept());
    await page.locator("#boardFileMenu summary").click();
    await page.locator("#clearBoardBtn").click();
    assert.equal(await page.locator("#boardEmptyState").isVisible(), true);
    await page.locator('[data-quick-widget="timer"]').click();
    await page.locator('[name="minutes"]').fill("7");
    await page.locator("#applyWidgetSettingsBtn").click();
    assert.equal(await page.locator("[data-live-timer]").textContent(), "07:00");
    await page.locator("#undoBoardBtn").click();
    await page.locator("#undoBoardBtn").click();
    await page.locator("#undoBoardBtn").click();
    assert.equal(await page.locator("[data-widget-id]").count(), 3);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

if (process.env.BOARD_TEST_TEACHERS) {
  test("import into an existing activity needs apply and cancel keeps its names", async () => {
    const { page, errors } = await openBoard({ width: 1366, height: 768 }, true);
    try {
      await page.locator('#smartBoardDockTools [data-widget-type="randomizer"]').click();
      await page.locator('[name="names"]').fill("طالب قديم");
      await page.locator("#applyWidgetSettingsBtn").click();
      const activity = page.locator('[data-widget-id][data-widget-type="randomizer"]');
      await activity.locator("[data-drag-handle]").dblclick();
      await page.locator("#importWidgetClassroomBtn").click();
      await page.locator("[data-classroom-list] button").click();
      await page.locator("[data-classroom-preview]").waitFor();
      assert.equal(await page.locator("[data-classroom-destination]").isVisible(), false);
      await page.locator("[data-classroom-confirm]").click();
      assert.equal(await page.locator('[name="names"]').inputValue(), "سارة\nليان\nسارة");
      await page.keyboard.press("Escape");
      await activity.locator("[data-drag-handle]").dblclick();
      assert.equal(await page.locator('[name="names"]').inputValue(), "طالب قديم");
      await page.locator("#importWidgetClassroomBtn").click();
      await page.locator("[data-classroom-list] button").click();
      await page.locator("[data-classroom-preview]").waitFor();
      await page.locator("[data-classroom-confirm]").click();
      await page.locator("#applyWidgetSettingsBtn").click();
      await activity.locator("[data-drag-handle]").dblclick();
      assert.equal(await page.locator('[name="names"]').inputValue(), "سارة\nليان\nسارة");
      assert.equal(await page.locator("[data-widget-id]").count(), 4);
      assert.deepEqual(errors, []);
    } finally { await page.close(); }
  });

  for (const [width, height] of [[1366, 768], [390, 844]]) {
    test("classroom preview confirmation and groups work at " + width, async () => {
      const { page, errors } = await openBoard({ width, height }, true);
      try {
        await page.locator("#importClassroomBtn").click();
        await page.locator("[data-classroom-list] button").click();
        await page.locator("[data-classroom-preview]").waitFor();
        assert.equal(await page.locator("[data-widget-id]").count(), 3);
        assert.equal(await page.locator("[data-classroom-students] span").count(), 3);
        await page.locator('[name="classroom_activity"][value="groups"]').check();
        await page.screenshot({ path: "storage/framework/testing/smart-board/classrooms-" + width + ".png" });
        await page.locator("[data-classroom-confirm]").click();
        assert.equal(await page.locator('[data-widget-id][data-widget-type="groups"]').count(), 1);
        await page.locator("#undoBoardBtn").click();
        assert.equal(await page.locator('[data-widget-id][data-widget-type="groups"]').count(), 0);
        assert.deepEqual(errors, []);
      } finally { await page.close(); }
    });
  }

  test("empty classes search pagination and retry never import silently", async () => {
    let fail = true;
    const { page, errors } = await openBoard({ width: 390, height: 844 }, true, (route) => {
      const url = new URL(route.request().url());
      if (url.pathname.endsWith("/roster")) return route.fulfill({ json: { data: { id: 2, name: "صف فارغ", students: [] } } });
      if (fail) { fail = false; return route.fulfill({ status: 500, json: { message: "تعذر التحميل" } }); }
      if (url.searchParams.has("search")) return route.fulfill({ json: { data: [], next_page_url: null } });
      return route.fulfill({ json: { data: [{ id: 2, name: "صف فارغ", students_count: 0 }], next_page_url: url.searchParams.has("page") ? null : new URL("/teacher/classrooms?page=2", baseUrl).href } });
    });
    try {
      await page.locator("#importClassroomBtn").click();
      await page.locator("[data-classroom-retry]").click();
      await page.locator("[data-classroom-more]").click();
      await page.waitForFunction(() => document.querySelectorAll("[data-classroom-list] button").length === 2);
      assert.equal(await page.locator("[data-classroom-list] button").count(), 2);
      await page.locator("[data-classroom-list] button").first().click();
      await page.waitForFunction(() => document.querySelector("[data-classroom-status]").textContent.includes("لا يحتوي"));
      assert.equal(await page.locator("[data-classroom-confirm]").isDisabled(), true);
      await page.locator("[data-classroom-search]").fill("غير موجود");
      await page.waitForFunction(() => document.querySelector("[data-classroom-status]").textContent.includes("لا توجد صفوف بهذا الاسم"));
      assert.equal(await page.locator("[data-classroom-list] button").count(), 0);
      assert.equal(await page.locator("[data-widget-id]").count(), 3);
      assert.deepEqual(errors, []);
    } finally { await page.close(); }
  });
}
