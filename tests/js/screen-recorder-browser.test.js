import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { createRequire } from "node:module";
import { mkdir, readFile } from "node:fs/promises";
import { Input, BlobSource, ALL_FORMATS } from "mediabunny";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const baseUrl = process.env.RECORDER_TEST_URL || "http://localhost:8000/tools/screen-recorder";
const artifacts = "storage/framework/testing/screen-recorder";
let browser;

before(async () => {
  browser = await chromium.launch({ headless: true, channel: "msedge" });
  await mkdir(artifacts, { recursive: true });
});
after(async () => { await browser?.close(); });

async function openEditor(width = 1366, height = 900) {
  const page = await browser.newPage({ viewport: { width, height }, reducedMotion: "reduce" });
  page.setDefaultTimeout(15000);
  const errors = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await page.route("**/activity-metrics", (route) => route.fulfill({ status: 204 }));
  await page.goto(baseUrl, { waitUntil: "networkidle" });
  await page.addStyleTag({ content: ".phpdebugbar { display:none !important; }" });
  await page.locator('[data-initialized="true"]').waitFor();
  return { page, errors };
}

async function importImage(page) {
  const data = await page.evaluate(() => {
    const canvas = document.createElement("canvas");
    canvas.width = 640; canvas.height = 360;
    const context = canvas.getContext("2d");
    context.fillStyle = "#173b52"; context.fillRect(0, 0, 640, 360);
    context.fillStyle = "#5eead4"; context.fillRect(40, 40, 560, 20);
    context.fillStyle = "white"; context.font = "40px sans-serif"; context.fillText("Lesson 01", 210, 190);
    return canvas.toDataURL().split(",")[1];
  });
  await page.locator("#screenRecorderMediaInput").setInputFiles({ name: "lesson.png", mimeType: "image/png", buffer: Buffer.from(data, "base64") });
  await page.locator('[data-workspace-state="ready"][data-busy="false"]').waitFor();
  await page.waitForFunction(() => document.querySelector("#screenRecorderExportBtn").disabled === false);
}

async function savedProject(page) {
  await page.locator("#screenRecorderSaveBtn").click();
  await page.waitForFunction(() => document.querySelector("#screenRecorderSaveStatus").textContent.includes("محفوظ محليًا"));
  return page.evaluate(async () => {
    const db = await new Promise((resolve, reject) => {
      const request = indexedDB.open("mo3alem-screen-recorder");
      request.onsuccess = () => resolve(request.result); request.onerror = () => reject(request.error);
    });
    const projects = await new Promise((resolve) => {
      const request = db.transaction("projects").objectStore("projects").getAll();
      request.onsuccess = () => resolve(request.result);
    });
    db.close();
    return projects.sort((a, b) => b.updatedAt.localeCompare(a.updatedAt))[0];
  });
}

for (const [width, height] of [[320, 568], [390, 844], [768, 1024], [844, 390], [1024, 600], [1366, 900], [1600, 720], [1920, 800], [1920, 1080]]) {
  test(`recorder focus workspace fits ${width}x${height}`, async () => {
    const { page, errors } = await openEditor(width, height);
    try {
      assert.equal(await page.locator("header [data-tool-brand]").count(), 1);
      assert.equal(await page.locator("#siteHeader, .site-footer, #screenRecorderMobileBlocker").count(), 0);
      for (const selector of [".screen-recorder-topbar", "#screenRecorderExportBtn", ".screen-recorder-tool-rail", ".screen-recorder-timeline"]) {
        const box = await page.locator(selector).boundingBox();
        assert.ok(box && box.x >= -1 && box.y >= -1 && box.x + box.width <= width + 1 && box.y + box.height <= height + 1, `${selector}: ${JSON.stringify(box)}`);
      }
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth && document.documentElement.scrollHeight <= innerHeight + 1), true);
      const preview = await page.locator("#screenRecorderEmptyPreview").boundingBox();
      for (const element of await page.locator("#screenRecorderEmptyPreview > *, .screen-recorder-welcome-actions button").all()) {
        if (!await element.isVisible()) continue;
        const box = await element.boundingBox();
        assert.ok(box.x >= preview.x && box.y >= preview.y && box.x + box.width <= preview.x + preview.width + 1 && box.y + box.height <= preview.y + preview.height + 1, `welcome content is fully visible: ${JSON.stringify(box)}, preview: ${JSON.stringify(preview)}`);
      }
      await page.locator(".screen-recorder-timeline-body").evaluate((element) => { element.scrollTop = element.scrollHeight; });
      const timelineBody = await page.locator(".screen-recorder-timeline-body").boundingBox();
      const lastTrack = await page.locator(".screen-recorder-track-row").last().boundingBox();
      assert.ok(lastTrack.y >= timelineBody.y - 1 && lastTrack.y + lastTrack.height <= timelineBody.y + timelineBody.height + 1, "last timeline track remains reachable");
      await page.locator(".screen-recorder-timeline-body").evaluate((element) => { element.scrollTop = 0; });
      await page.screenshot({ path: `${artifacts}/empty-${width}.png` });
      await importImage(page);
      await page.waitForFunction(() => {
        const viewport = document.querySelector("#screenRecorderPreviewViewport").getBoundingClientRect();
        const canvas = document.querySelector("#screenRecorderCanvasShell").getBoundingClientRect();
        return canvas.width > 0 && canvas.height > 0 && canvas.x >= viewport.x && canvas.y >= viewport.y && canvas.right <= viewport.right + 1 && canvas.bottom <= viewport.bottom + 1;
      });
      await page.locator('[data-editor-tool="text"]').click();
      await page.locator('[data-add-overlay="title"]').click();
      await page.locator('[data-effect-field="text"]').fill("عنوان الدرس");
      await page.locator('[data-effect-field="color"]').fill("#fbbf24");
      if (width < 1024) await page.locator('button[data-mobile-panel="preview"]').click();
      await page.screenshot({ path: `${artifacts}/editor-${width}.png` });
      const project = await savedProject(page);
      assert.equal(project.effects[0].color, "#fbbf24");
      assert.equal(await page.locator("#screenRecorderApp i.fa-solid:not([data-board-icon]), #screenRecorderApp i.fa-regular:not([data-board-icon])").count(), 0);
      assert.deepEqual(errors, []);
    } finally { await page.close(); }
  });
}

test("import trim split undo save reopen and create a separate project", async () => {
  const { page, errors } = await openEditor();
  try {
    await importImage(page);
    await page.locator("#screenRecorderProjectTitle").fill("شرح العلوم");
    await page.locator("#screenRecorderTracks [data-clip-id]").click({ position: { x: 100, y: 12 } });
    await page.locator("#screenRecorderSplitBtn").click();
    assert.equal(await page.locator("[data-clip-id]").count(), 2);
    await page.locator("#screenRecorderUndoBtn").click();
    assert.equal(await page.locator("[data-clip-id]").count(), 1);
    await page.locator("#screenRecorderTracks [data-clip-id]").click();
    await page.locator('[data-clip-field="out"]').fill("3");
    const project = await savedProject(page);
    assert.equal(project.title, "شرح العلوم");
    assert.equal(project.duration, 3);
    await page.locator("#screenRecorderFileMenu summary").click();
    await page.locator("#screenRecorderBlankBtn").click();
    await page.locator('[data-workspace-state="empty"]').waitFor();
    await page.locator("#screenRecorderProjectsBtn").click();
    await page.locator("[data-open-project]").first().click();
    await page.locator('[data-workspace-state="ready"]').waitFor();
    assert.equal(await page.locator("#screenRecorderProjectTitle").inputValue(), "شرح العلوم");
    await page.reload({ waitUntil: "networkidle" });
    await page.locator('[data-initialized="true"]').waitFor();
    await page.locator("#screenRecorderProjectsBtn").click();
    await page.locator("[data-open-project]").first().click();
    await page.waitForFunction(() => document.querySelector("#screenRecorderProjectTitle").value === "شرح العلوم");
    assert.equal(await page.locator("#screenRecorderProjectTitle").inputValue(), "شرح العلوم");
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("dialogs protect editing shortcuts and fullscreen contains dialogs", async () => {
  const { page, errors } = await openEditor();
  try {
    await importImage(page);
    await page.locator("#screenRecorderFileMenu summary").click();
    await page.locator("#screenRecorderFullscreenBtn").click();
    assert.equal(await page.evaluate(() => document.fullscreenElement?.id), "screenRecorderApp");
    await page.locator("#screenRecorderFileMenu summary").click();
    await page.locator("#screenRecorderHelpBtn").click();
    await page.keyboard.press("Control+z");
    await page.keyboard.press("Delete");
    assert.equal(await page.locator("[data-clip-id]").count(), 1);
    await page.keyboard.press("Escape");
    await page.locator("#screenRecorderProjectTitle").fill("عنوان جديد");
    await page.keyboard.press("Control+z");
    assert.equal(await page.locator("[data-clip-id]").count(), 1);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("WebM export downloads edited frames and cancellation leaves the project usable", async () => {
  const { page, errors } = await openEditor();
  try {
    await importImage(page);
    await page.evaluate(() => { window.showSaveFilePicker = undefined; delete window.showSaveFilePicker; });
    await page.locator("#screenRecorderExportBtn").click();
    await page.locator("#screenRecorderExportFormat").selectOption("webm");
    await page.locator("#screenRecorderExportQuality").selectOption("720p");
    const downloading = page.waitForEvent("download", { timeout: 30000 });
    await page.locator("#screenRecorderConfirmExportBtn").click();
    const download = await downloading;
    await download.saveAs(`${artifacts}/lesson.webm`);
    const bytes = await readFile(`${artifacts}/lesson.webm`);
    assert.equal(bytes.subarray(0, 4).toString("hex"), "1a45dfa3", `Export must contain WebM data: ${await page.locator("#screenRecorderExportProgressText").textContent()}`);
    assert.ok(bytes.length > 1000);
    const input = new Input({ source: new BlobSource(new Blob([bytes])), formats: ALL_FORMATS });
    const video = await input.getPrimaryVideoTrack();
    assert.equal(video.displayWidth, 1280);
    assert.equal(video.displayHeight, 720);
    const duration = await input.computeDuration();
    assert.ok(duration >= 4.5 && duration < 7, `duration=${duration}`);
    input.dispose();
    await page.locator("#screenRecorderExportDialog").waitFor({ state: "hidden" });
    await page.locator("#screenRecorderExportBtn").click();
    await page.locator("#screenRecorderExportFormat").selectOption("webm");
    await page.locator("#screenRecorderConfirmExportBtn").click();
    await page.keyboard.press("Escape");
    await page.locator('[data-busy="false"]').waitFor();
    assert.equal(await page.locator("[data-clip-id]").count(), 1);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("MP4 export produces a playable H264 file when the browser supports encoding", async (t) => {
  const { page, errors } = await openEditor();
  try {
    await importImage(page);
    await page.evaluate(() => { delete window.showSaveFilePicker; });
    await page.locator("#screenRecorderExportBtn").click();
    if (await page.locator('#screenRecorderExportFormat option[value="mp4"]').isDisabled()) {
      t.skip("MP4 encoder is unavailable on this browser"); return;
    }
    await page.locator("#screenRecorderExportFormat").selectOption("mp4");
    await page.locator("#screenRecorderExportQuality").selectOption("720p");
    await page.locator("#screenRecorderExportAspect").selectOption("9:16");
    const downloading = page.waitForEvent("download", { timeout: 45000 });
    await page.locator("#screenRecorderConfirmExportBtn").click();
    const download = await downloading;
    await download.saveAs(`${artifacts}/lesson.mp4`);
    const bytes = await readFile(`${artifacts}/lesson.mp4`);
    assert.equal(bytes.subarray(4, 8).toString(), "ftyp");
    const input = new Input({ source: new BlobSource(new Blob([bytes])), formats: ALL_FORMATS });
    const video = await input.getPrimaryVideoTrack();
    assert.equal(video.displayWidth, 720);
    assert.equal(video.displayHeight, 1280);
    assert.ok(await input.computeDuration() >= 4.5);
    input.dispose();
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("importing a recorded WebM detects its real duration and invalid media is rejected", async () => {
  const { page, errors } = await openEditor();
  try {
    const bytes = await readFile(`${artifacts}/lesson.webm`);
    await page.locator("#screenRecorderMediaInput").setInputFiles({ name: "recording.webm", mimeType: "video/webm", buffer: bytes });
    await page.locator('[data-busy="false"][data-workspace-state="ready"]').waitFor();
    const project = await savedProject(page);
    assert.ok(project.duration >= 4.5);
    assert.equal(project.sources[0].type, "media");
    await page.locator("#screenRecorderMediaInput").setInputFiles({ name: "broken.mp4", mimeType: "video/mp4", buffer: Buffer.from("invalid media") });
    await page.locator('[data-busy="false"]').waitFor();
    assert.match(await page.locator("#screenRecorderToast").textContent(), /تعذر استيراد/);
    assert.equal(await page.locator("[data-clip-id]").count(), 1);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("failed local save keeps the current project and shows a retryable error", async () => {
  const { page, errors } = await openEditor();
  try {
    await importImage(page);
    await savedProject(page);
    await page.evaluate(() => {
      const original = IDBObjectStore.prototype.put;
      IDBObjectStore.prototype.put = function (...args) {
        if (this.name === "projects" || this.name === "journals") throw new DOMException("Storage full", "QuotaExceededError");
        return original.apply(this, args);
      };
    });
    await page.locator("#screenRecorderProjectTitle").fill("مشروع يجب الحفاظ عليه");
    await page.locator("#screenRecorderSaveBtn").click();
    await page.waitForFunction(() => document.querySelector("#screenRecorderSaveStatus").textContent.includes("تعذر"));
    await page.locator("#screenRecorderFileMenu summary").click();
    await page.locator("#screenRecorderBlankBtn").click();
    assert.equal(await page.locator("[data-clip-id]").count(), 1);
    assert.equal(await page.locator("#screenRecorderProjectTitle").inputValue(), "مشروع يجب الحفاظ عليه");
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

async function fakeDevices(page, denied = false) {
  await page.evaluate((denied) => {
    window.testCaptureTracks = [];
    const video = () => {
      const canvas = document.createElement("canvas"); canvas.width = 640; canvas.height = 360;
      const context = canvas.getContext("2d"); context.fillStyle = "#475569"; context.fillRect(0, 0, 640, 360);
      const stream = canvas.captureStream(30);
      const timer = setInterval(() => { context.fillStyle = "#a78bfa"; context.fillRect(Math.random() * 600, 50, 30, 30); }, 50);
      stream.getVideoTracks()[0].addEventListener("ended", () => clearInterval(timer));
      window.testCaptureTracks.push(...stream.getTracks()); return stream;
    };
    navigator.mediaDevices.getDisplayMedia = async () => { if (denied) throw new DOMException("Denied", "NotAllowedError"); return video(); };
    navigator.mediaDevices.getUserMedia = async ({ video: wantsVideo }) => {
      if (wantsVideo) return video();
      const context = new AudioContext();
      const destination = context.createMediaStreamDestination();
      const silence = context.createConstantSource(); silence.offset.value = 0; silence.connect(destination); silence.start();
      window.testCaptureTracks.push(...destination.stream.getTracks());
      return destination.stream;
    };
  }, denied);
}

test("recording supports live preview pause markers stop and release devices", async () => {
  const { page, errors } = await openEditor();
  try {
    await fakeDevices(page);
    await page.locator("#screenRecorderNewBtn").click();
    await page.locator("#screenRecorderCountdownSelect").selectOption("0");
    await page.locator("#screenRecorderStartBtn").click();
    await page.locator("#screenRecorderApp.is-recording").waitFor();
    assert.equal(await page.locator("#screenRecorderLivePreview").isVisible(), true);
    await page.waitForTimeout(800);
    await page.locator("#screenRecorderPauseBtn").click();
    assert.equal(await page.locator("#screenRecorderApp").evaluate((el) => el.classList.contains("is-paused")), true);
    await page.locator("#screenRecorderPauseBtn").click();
    await page.locator("#screenRecorderRecordingMarkerBtn").click();
    await page.waitForTimeout(800);
    await page.locator("#screenRecorderStopBtn").click();
    await page.locator('[data-busy="false"][data-workspace-state="ready"]').waitFor();
    const project = await savedProject(page);
    assert.equal(project.sources.length, 2);
    assert.equal(project.markers.length, 1);
    assert.ok(project.duration > 1);
    assert.equal(await page.evaluate(() => window.testCaptureTracks.every((track) => track.readyState === "ended")), true);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("permission denial allows retry without stuck controls", async () => {
  const { page, errors } = await openEditor();
  try {
    await fakeDevices(page, true);
    await page.locator("#screenRecorderNewBtn").click();
    await page.locator("#screenRecorderStartBtn").click();
    await page.locator('[data-busy="false"]').waitFor();
    assert.equal(await page.locator("#screenRecorderLivePreview").isVisible(), false);
    await page.locator("#screenRecorderNewBtn").click();
    assert.equal(await page.locator("#screenRecorderSetupDialog").isVisible(), true);
    await page.keyboard.press("Escape");
    assert.equal(await page.evaluate(() => window.testCaptureTracks.every((track) => track.readyState === "ended")), true);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("camera-only capture becomes a full-frame video and does not request screen sharing", async () => {
  const { page, errors } = await openEditor();
  try {
    await fakeDevices(page, true);
    await page.locator("#screenRecorderNewBtn").click();
    await page.locator('.screen-recorder-mode-card:has([value="camera"])').click();
    assert.equal(await page.locator('[name="recording_mode"][value="camera"]').isChecked(), true);
    const dialog = await page.locator("#screenRecorderSetupDialog").boundingBox();
    assert.ok(Math.abs(dialog.x - (1366 - dialog.width) / 2) < 2);
    assert.ok(Math.abs(dialog.y - (900 - dialog.height) / 2) < 2);
    await page.screenshot({ path: `${artifacts}/recording-setup.png` });
    await page.locator("#screenRecorderCountdownSelect").selectOption("0");
    await page.locator("#screenRecorderStartBtn").click();
    await page.locator("#screenRecorderApp.is-recording").waitFor();
    await page.waitForTimeout(600);
    await page.locator("#screenRecorderStopBtn").click();
    await page.locator('[data-busy="false"][data-workspace-state="ready"]').waitFor();
    const project = await savedProject(page);
    assert.equal(project.sources.find((source) => source.name === "تسجيل الكاميرا").type, "screen");
    assert.equal(project.clips.find((clip) => clip.sourceId === project.sources[0].id).transform.scale, 1);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("an export destination failure appears inside the dialog and allows retry", async () => {
  const { page, errors } = await openEditor();
  try {
    await importImage(page);
    await page.evaluate(() => { window.showSaveFilePicker = async () => { throw new Error("تعذر الكتابة في المجلد المختار"); }; });
    await page.locator("#screenRecorderExportBtn").click();
    await page.locator("#screenRecorderConfirmExportBtn").click();
    await page.waitForFunction(() => document.querySelector("#screenRecorderExportProgressText").textContent.includes("تعذر الكتابة"));
    assert.equal(await page.locator("#screenRecorderConfirmExportBtn").isEnabled(), true);
    assert.equal(await page.locator("#screenRecorderExportDialog").isVisible(), true);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});
