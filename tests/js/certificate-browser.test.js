import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { createRequire } from "node:module";
import { mkdir, readFile } from "node:fs/promises";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const baseUrl = process.env.CERTIFICATE_TEST_URL || "http://localhost:8000/tools/certificates";
const artifactDirectory = "storage/framework/testing/certificates";
let browser;

before(async () => {
  browser = await chromium.launch({ headless: true, ...(process.env.BROWSER_EXECUTABLE_PATH ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH } : { channel: "msedge" }) });
  await mkdir(artifactDirectory, { recursive: true });
});
after(async () => { await browser?.close(); });

test("wheel certificates board and QR share matching responsive header branding", async () => {
  for (const width of [320, 844, 1366]) {
    const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: "reduce" });
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    let reference;
    try {
      for (const tool of ["wheel", "certificates", "smart-board", "qr"]) {
        await page.goto(new URL(`/tools/${tool}`, baseUrl).href, { waitUntil: "networkidle" });
        await page.addStyleTag({ content: ".phpdebugbar { display: none !important; }" });
        const brand = page.locator("header [data-tool-brand]");
        assert.equal(await brand.count(), 1);
        const dimensions = await brand.evaluate((node) => {
          const style = getComputedStyle(node);
          const logo = node.querySelector("img").getBoundingClientRect();
          const title = node.querySelector("[data-tool-brand-title]");
          const titleStyle = getComputedStyle(title);
          return { font: style.fontFamily, weight: style.fontWeight, gap: style.gap, padding: style.paddingInline,
            minHeight: style.minHeight, radius: style.borderRadius, logoWidth: logo.width, logoHeight: logo.height,
            titleDisplay: titleStyle.display, titleSize: titleStyle.fontSize, titleColor: titleStyle.color,
            divider: titleStyle.borderRightWidth };
        });
        reference ||= dimensions;
        assert.deepEqual(dimensions, reference, `${tool} at ${width}px`);
        assert.equal(dimensions.logoWidth, width < 1024 ? 32 : 44);
        assert.equal(dimensions.titleDisplay === "none", width < 640);
        const box = await brand.boundingBox();
        assert.ok(box.x >= 0 && box.y >= 0 && box.x + box.width <= width);
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
        if (tool === "smart-board") {
          assert.equal(await page.locator("#boardTitleInput").isVisible(), false);
          await page.locator("#boardFileMenu summary").click();
          const title = await page.locator("#boardTitleInput").boundingBox();
          assert.ok(title.width >= 120 && title.x >= 0 && title.x + title.width <= width);
          await page.locator("#boardTitleInput").fill("حصة العلوم");
          assert.equal(await page.locator("#boardTitleInput").inputValue(), "حصة العلوم");
          await page.locator("#boardFileMenu summary").click();
        }
        await page.screenshot({ path: `${artifactDirectory}/brand-${tool}-${width}.png` });
      }
      assert.deepEqual(errors, []);
    } finally { await page.close(); }
  }
});

async function openEditor(viewport = { width: 1366, height: 900 }, teacher = false, classroomHandler = null) {
  const page = await browser.newPage({ viewport, reducedMotion: "reduce" });
  page.setDefaultTimeout(12000);
  const errors = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await page.route("**/activity-metrics", (route) => route.fulfill({ status: 204 }));
  if (teacher) {
    const html = await readFile(`${artifactDirectory}/${teacher === "saved" ? "saved" : "teacher"}.html`, "utf8");
    await page.route(baseUrl, (route) => route.fulfill({ contentType: "text/html", body: html }));
    await page.route("**/teacher/classrooms**", classroomHandler || ((route) => {
      if (new URL(route.request().url()).pathname.endsWith("/roster")) return route.fulfill({ json: { data: { id: 1, name: "الخامس أ", students: [{ name: "سارة أحمد" }, { name: "ليان عمر" }, { name: "سارة أحمد" }] } } });
      return route.fulfill({ json: { data: [{ id: 1, name: "الخامس أ", students_count: 3 }], next_page_url: null } });
    }));
  }
  await page.goto(baseUrl, { waitUntil: "networkidle" });
  await page.addStyleTag({ content: ".phpdebugbar { display: none !important; }" });
  await page.locator("[data-certificate-element]").first().waitFor();
  return { page, errors };
}

async function enterNames(page, names = "سارة أحمد\nليان عمر\nسارة أحمد") {
  await page.locator('[data-certificate-sidebar-tab="recipients"]').click();
  await page.locator('[data-certificate-mode="batch"]').click();
  await page.locator("#certificatePasteNamesBtn").click();
  await page.locator("#certificateNamesInput").fill(names);
  await page.locator("#certificateApplyNamesBtn").click();
}

async function downloadExport(page, format, filename) {
  await page.locator('[data-certificate-sidebar-tab="recipients"]').click();
  await page.locator("#certificateBatchExportBtn").click();
  await page.locator(`[name="certificate_export_format"][value="${format}"]`).check();
  const downloadPromise = page.waitForEvent("download", { timeout: 60000 });
  await page.locator("#certificateStartExportBtn").click();
  const download = await downloadPromise.catch(async (error) => {
    throw new Error(`${error.message}: ${await page.locator("#certificateExportStatus").textContent()}`);
  });
  await download.saveAs(`${artifactDirectory}/${filename}`);
  assert.equal(await download.failure(), null);
  assert.match(await page.locator("#certificateExportStatus").textContent(), /اكتمل/);
  await page.locator("#certificateCloseExportBtn").click();
  return readFile(`${artifactDirectory}/${filename}`);
}

function unzipStored(buffer) {
  const files = [];
  let offset = 0;
  while (buffer.readUInt32LE(offset) === 0x04034b50) {
    const size = buffer.readUInt32LE(offset + 18);
    const nameLength = buffer.readUInt16LE(offset + 26);
    const extraLength = buffer.readUInt16LE(offset + 28);
    const start = offset + 30 + nameLength + extraLength;
    files.push({ name: buffer.subarray(offset + 30, offset + 30 + nameLength).toString(), data: buffer.subarray(start, start + size) });
    offset = start + size;
  }
  return files;
}

for (const [width, height] of [[320, 568], [390, 844], [768, 1024], [844, 390], [1024, 600], [1366, 900], [1920, 1080]]) {
  test(`certificate editor and dialogs fit ${width}x${height}`, async () => {
    const { page, errors } = await openEditor({ width, height });
    try {
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
      const shell = await page.locator("#certificateStudio").boundingBox();
      assert.equal(shell.y, 0);
      assert.equal(shell.height, height);
      assert.equal(await page.locator("footer, #backToTopBtn, [data-tool-page-header]").count(), 0);
      for (const selector of ["#certificateRibbon", "#certificateEditorRail", "#saveCertificateBtn", "#printCertificateBtn"]) {
        const bounds = await page.locator(selector).boundingBox();
        assert.ok(bounds.x >= 0 && bounds.y >= 0 && bounds.x + bounds.width <= width && bounds.y + bounds.height <= height, selector);
      }
      if (width >= 1024 || (width >= 640 && height <= 500)) {
        const viewport = await page.locator("#certificateViewport").boundingBox();
        assert.ok(viewport.y + viewport.height <= height);
        assert.equal(await page.locator("#certificateBuilder").evaluate((node) => node.scrollHeight <= node.clientHeight + 1), true);
      }
      await page.screenshot({ path: `${artifactDirectory}/workspace-${width}.png` });
      await page.locator("#certificateStudentName").fill("سارة أحمد");
      assert.equal((await page.locator("#certificateRibbon").boundingBox()).y, 0);
      assert.match(await page.locator("#certificateCanvas").textContent(), /سارة أحمد/);
      await page.locator("#certificateFitBtn").click();
      assert.equal(await page.locator("#certificateFitBtn svg").count(), 1);
      const geometry = await page.evaluate(() => {
        const canvas = document.getElementById("certificateCanvas").getBoundingClientRect();
        const viewport = document.getElementById("certificateViewport").getBoundingClientRect();
        return { width: canvas.width, height: canvas.height, availableWidth: viewport.width, availableHeight: viewport.height };
      });
      assert.ok(geometry.width < geometry.availableWidth && geometry.height < geometry.availableHeight, JSON.stringify(geometry));
      await page.locator("#certificateStudentName").scrollIntoViewIfNeeded();
      await page.screenshot({ path: `${artifactDirectory}/editor-${width}.png` });
      await page.locator('[data-certificate-mode="batch"]').click();
      await page.locator("#certificateImportClassroomBtn").click();
      const dialog = await page.locator("#certificateClassroomDialog").boundingBox();
      assert.ok(dialog.x >= 0 && dialog.y >= 0 && dialog.x + dialog.width <= width && dialog.y + dialog.height <= height);
      await page.keyboard.press("Escape");
      await enterNames(page);
      await page.locator("#certificateBatchExportBtn").click();
      const exportBox = await page.locator("#certificateExportDialog").boundingBox();
      assert.ok(exportBox.x >= 0 && exportBox.y >= 0 && exportBox.width <= width && exportBox.height <= height);
      await page.keyboard.press("Escape");
      assert.deepEqual(errors, []);
    } finally { await page.close(); }
  });
}

test("manual batch previews, selection, duplicate names and PDF/PNG ZIP downloads", async () => {
  const { page, errors } = await openEditor();
  try {
    await enterNames(page);
    assert.match(await page.locator("#certificateCanvas").textContent(), /سارة أحمد/);
    await page.locator("#certificateNextStudentBtn").click();
    assert.match(await page.locator("#certificateCanvas").textContent(), /ليان عمر/);
    await page.locator("#certificateRosterDetails summary").click();
    await page.locator("#certificateRecipientList input").nth(1).uncheck();
    assert.match(await page.locator("#certificateBatchExportBtn").textContent(), /2/);
    await page.locator("#certificateSelectAllBtn").click();
    const pdfs = unzipStored(await downloadExport(page, "pdf", "certificates-pdf.zip"));
    assert.deepEqual(pdfs.map((file) => file.name), ["001-سارة أحمد.pdf", "002-ليان عمر.pdf", "003-سارة أحمد.pdf"]);
    assert.notDeepEqual(pdfs[0].data, pdfs[1].data);
    assert.deepEqual(pdfs[0].data, pdfs[2].data);
    assert.ok(pdfs.every((file) => file.data.subarray(0, 8).toString() === "%PDF-1.4"));
    assert.ok(pdfs.every((file) => file.data.includes(Buffer.from("/MediaBox [0 0 841.89 595.28]"))));
    await page.locator("#certificateRecipientList input").nth(1).uncheck();
    const pngs = unzipStored(await downloadExport(page, "png", "certificates-png.zip"));
    assert.deepEqual(pngs.map((file) => file.name), ["001-سارة أحمد.png", "002-سارة أحمد.png"]);
    assert.equal(pngs[0].data.readUInt32BE(16), 3508);
    assert.ok(pngs[0].data.readUInt32BE(20) >= 2479);
    await page.reload({ waitUntil: "networkidle" });
    assert.match(await page.locator("#certificateBatchExportBtn").textContent(), /2/);
    assert.match(await page.locator("#certificateCanvas").textContent(), /ليان عمر/);
    await page.locator("#createNewCertificateLink").click();
    await page.locator("#certificateStudentName").waitFor();
    assert.equal(await page.locator("#certificateStudentName").inputValue(), "");
    assert.equal(await page.locator("#certificateRosterDetails").isVisible(), false);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("focused workspace keeps its toolbar, panels and export dialog available in fullscreen", async () => {
  const { page, errors } = await openEditor();
  try {
    await page.locator("#certificateFullscreenBtn").click();
    await page.waitForFunction(() => document.fullscreenElement?.id === "certificateStudio");
    assert.equal(await page.locator("#certificateRibbon").isVisible(), true);
    await enterNames(page);
    await page.locator('[data-certificate-sidebar-tab="templates"]').click();
    assert.equal(await page.locator("#certificateTemplatesPanel").isVisible(), true);
    assert.equal(await page.locator("#certificateRecipientsPanel").isVisible(), false);
    await page.locator("#printCertificateBtn").click();
    assert.equal(await page.locator("#certificateExportDialog").isVisible(), true);
    await page.locator("#certificateCloseExportBtn").click();
    await page.locator("#certificateFullscreenBtn").click();
    await page.waitForFunction(() => !document.fullscreenElement);
    assert.equal(await page.locator("#certificateCanvas").isVisible(), true);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("certificate icons stay single with external icon CSS and the heading stays simple", async () => {
  const { page, errors } = await openEditor();
  try {
    await page.addStyleTag({ content: '.fa-solid::before, .fa-regular::before { content: "\\f005"; display: inline-block; } .fa-solid::after, .fa-regular::after { content: "\\f005"; display: inline-block; }' });
    const checkIcons = async () => {
      const icons = await page.locator("#certificateStudio i[data-board-icon]").evaluateAll((nodes) => nodes.map((node) => ({
        name: node.dataset.boardIcon,
        count: node.querySelectorAll("svg").length,
        before: getComputedStyle(node, "::before").content,
        after: getComputedStyle(node, "::after").content,
      })));
      assert.ok(icons.length > 20);
      for (const icon of icons) {
        assert.equal(icon.count, 1, icon.name);
        assert.equal(icon.before, "none", icon.name);
        assert.equal(icon.after, "none", icon.name);
      }
    };
    await checkIcons();
    assert.match(await page.locator("#certificateRibbon [data-tool-brand-title]").textContent(), /الأدوات.*إنشاء الشهادات/s);
    assert.equal(await page.locator("#certificateRibbon #certificateSaveIndicator, #certificateRibbon #certificateWorkingTitle, #certificateRibbon h1 i").count(), 0);
    await page.locator("#addCertificateTextBtn").click();
    await page.locator(".certificate-element-actions.is-visible [data-certificate-element-action] svg").first().waitFor();
    await checkIcons();
    await page.locator("#certificateFullscreenBtn").click();
    await page.waitForFunction(() => document.querySelector("#certificateFullscreenBtn i").dataset.boardIcon === "compress");
    await checkIcons();
    await page.locator("#certificateFullscreenBtn").click();
    await page.screenshot({ path: `${artifactDirectory}/single-icons.png` });
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("mobile navigation switches panels while keeping save and export within reach", async () => {
  const { page, errors } = await openEditor({ width: 320, height: 568 });
  try {
    for (const panel of ["templates", "layers", "recipients"]) {
      await page.locator(`[data-certificate-sidebar-tab="${panel}"]`).click();
      assert.equal(await page.locator(`[data-certificate-sidebar-panel="${panel}"]`).isVisible(), true);
      assert.equal(await page.locator('[data-certificate-sidebar-panel]:visible').count(), 1);
      assert.equal(await page.locator(`[data-certificate-sidebar-tab="${panel}"]`).getAttribute("aria-pressed"), "true");
      const toolbar = await page.locator("#certificateRibbon").boundingBox();
      assert.equal(toolbar.y, 0);
    }
    await page.locator("#saveCertificateBtn").click();
    assert.equal(await page.locator("#guestCertificateDialog").isVisible(), true);
    await page.keyboard.press("Escape");
    await page.locator("#printCertificateBtn").click();
    assert.equal(await page.locator("#certificateExportDialog").isVisible(), true);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("moving a dynamic name can be undone and inline editing preserves its variable", async () => {
  const { page, errors } = await openEditor();
  try {
    await page.locator("#certificateStudentName").fill("ليان عمر");
    const element = page.locator("[data-certificate-element]").nth(1);
    await element.scrollIntoViewIfNeeded();
    const before = await element.evaluate((node) => ({ x: parseFloat(node.style.left), y: parseFloat(node.style.top) }));
    const box = await element.boundingBox();
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
    await page.mouse.down();
    await page.mouse.move(box.x + box.width / 2 + 30, box.y + box.height / 2 + 20, { steps: 5 });
    await page.mouse.up();
    assert.ok(await element.evaluate((node, original) => parseFloat(node.style.left) > original.x, before));
    await page.locator("#certificateUndoBtn").click();
    assert.equal(await element.evaluate((node) => parseFloat(node.style.left)), before.x);
    await element.dblclick();
    assert.equal(await element.locator(".certificate-text-content").textContent(), "{{student_name}}");
    await page.locator("#certificateCanvasToolbar").click({ position: { x: 3, y: 3 } });
    assert.equal(await element.locator(".certificate-text-content").textContent(), "ليان عمر");
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("teacher imports class with duplicate names and can cancel without replacing recipients", async () => {
  const { page, errors } = await openEditor({ width: 390, height: 844 }, true);
  try {
    await enterNames(page, "طالب سابق");
    await page.locator("#certificateImportClassroomBtn").click();
    await page.locator("[data-classroom-list] button").click();
    await page.locator("[data-classroom-confirm]").waitFor();
    await page.locator("[data-classroom-close]").click();
    assert.match(await page.locator("#certificateCanvas").textContent(), /طالب سابق/);
    await page.locator("#certificateImportClassroomBtn").click();
    await page.locator("[data-classroom-list] button").click();
    await page.locator("[data-classroom-confirm]").click();
    assert.equal(await page.locator("#certificatePreviewStudent option").count(), 3);
    assert.match(await page.locator("#certificateRosterSummary").textContent(), /الخامس أ/);
    await page.locator("#certificatePreviewStudent").selectOption("2");
    assert.match(await page.locator("#certificateCanvas").textContent(), /سارة أحمد/);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("missing variable blocks bulk export and binding restores dynamic preview", async () => {
  const { page, errors } = await openEditor();
  try {
    await enterNames(page);
    await page.locator("[data-certificate-element]").nth(1).click();
    await page.locator("#certificateTextContent").fill("نص ثابت");
    await page.locator("#printCertificateBtn").click();
    await page.locator("#certificateStartExportBtn").click();
    assert.match(await page.locator("#certificateExportStatus").textContent(), /متغيّر اسم الطالب/);
    await page.locator("#certificateCloseExportBtn").click();
    await page.locator("#certificateBindStudentBtn").click();
    assert.match(await page.locator("#certificateCanvas").textContent(), /سارة أحمد/);
    await page.locator("#certificateTextContent").focus();
    assert.equal(await page.locator("#certificateTextContent").inputValue(), "{{student_name}}");
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("export cancellation keeps the design intact and allows retry", async () => {
  const { page, errors } = await openEditor();
  try {
    await enterNames(page, Array(20).fill("طالب للاختبار").join("\n"));
    await page.locator("#certificateBatchExportBtn").click();
    let downloads = 0;
    page.on("download", () => downloads++);
    await page.locator("#certificateStartExportBtn").click();
    await page.locator("#certificateCancelExportBtn").click();
    await page.waitForFunction(() => document.getElementById("certificateExportStatus").textContent.includes("تم إلغاء"));
    assert.equal(downloads, 0);
    assert.equal(await page.locator("#certificateStartExportBtn").isEnabled(), true);
    await page.locator("#certificateCloseExportBtn").click();
    assert.match(await page.locator("#certificateCanvas").textContent(), /طالب للاختبار/);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("individual long names render and custom portrait templates download as A4 PDF", async () => {
  const { page, errors } = await openEditor();
  try {
    const name = "سارة أحمد عبد الرحمن محمد محمود علي عبد الله يوسف";
    await page.locator("#certificateStudentName").fill(name);
    const background = await page.evaluate(() => {
      const canvas = document.createElement("canvas");
      canvas.width = 600; canvas.height = 850;
      const context = canvas.getContext("2d");
      context.fillStyle = "#f9f5ed";
      context.fillRect(0, 0, 600, 850);
      context.strokeStyle = "#b99952";
      context.lineWidth = 5;
      context.strokeRect(24, 24, 552, 802);
      return canvas.toDataURL("image/png").split(",")[1];
    });
    await page.locator("#certificateBackgroundInput").setInputFiles({ name: "portrait.png", mimeType: "image/png", buffer: Buffer.from(background, "base64") });
    await page.waitForFunction(() => document.getElementById("certificateBackgroundHint").textContent.includes("600×850"));
    assert.match(await page.locator("#certificateCanvas").textContent(), new RegExp(name));
    await page.locator("#certificatePreviewBtn").click();
    await page.locator("#certificatePreviewImage").waitFor();
    await page.screenshot({ path: `${artifactDirectory}/portrait-preview.png` });
    await page.locator("#downloadCertificatePdfBtn").click();
    const downloading = page.waitForEvent("download");
    await page.locator("#certificateStartExportBtn").click();
    const download = await downloading;
    await download.saveAs(`${artifactDirectory}/individual-portrait.pdf`);
    const pdf = await readFile(`${artifactDirectory}/individual-portrait.pdf`);
    assert.ok(pdf.includes(Buffer.from("/MediaBox [0 0 595.28 841.89]")));
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("classroom loading supports retry, empty rosters, search and pagination", async () => {
  let shouldFail = true;
  const { page, errors } = await openEditor({ width: 1366, height: 900 }, true, (route) => {
    const url = new URL(route.request().url());
    if (url.pathname.endsWith("/roster")) return route.fulfill({ json: { data: { name: "صف فارغ", students: [] } } });
    if (shouldFail) { shouldFail = false; return route.fulfill({ status: 500, json: { message: "تعذر التحميل" } }); }
    if (url.searchParams.has("search")) return route.fulfill({ json: { data: [], next_page_url: null } });
    return route.fulfill({ json: { data: [{ id: url.searchParams.has("page") ? 2 : 1, name: "صف فارغ", students_count: 0 }], next_page_url: url.searchParams.has("page") ? null : "/teacher/classrooms?page=2" } });
  });
  try {
    await page.locator('[data-certificate-mode="batch"]').click();
    await page.locator("#certificateImportClassroomBtn").click();
    await page.locator("[data-classroom-retry]").click();
    await page.locator("[data-classroom-list] button").click();
    await page.waitForFunction(() => document.querySelector("[data-classroom-status]").textContent.includes("لا يحتوي طلابًا"));
    assert.equal(await page.locator("[data-classroom-confirm]").isDisabled(), true);
    await page.locator("[data-classroom-more]").click();
    await page.waitForFunction(() => document.querySelectorAll("[data-classroom-list] button").length === 2);
    await page.locator("[data-classroom-search]").fill("غير موجود");
    await page.waitForFunction(() => document.querySelector("[data-classroom-status]").textContent.includes("لا توجد صفوف بهذا الاسم"));
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("legacy placeholder becomes a variable without an overlapping text element", async () => {
  const { page, errors } = await openEditor();
  try {
    await page.locator("[data-certificate-element]").nth(1).click();
    await page.locator("#certificateTextContent").fill("اسم الطالب/ـة");
    await page.locator('[data-certificate-sidebar-tab="recipients"]').click();
    await page.locator("#certificateStudentName").fill("سارة أحمد");
    const count = await page.locator("[data-certificate-element]").count();
    await page.locator("#certificateSingleFields [data-insert-student-variable]").click();
    assert.equal(await page.locator("[data-certificate-element]").count(), count);
    assert.equal(await page.locator("#certificateTextContent").inputValue(), "{{student_name}}");
    assert.match(await page.locator("#certificateCanvas").textContent(), /سارة أحمد/);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("empty individual names and oversized batches show actionable export validation", async () => {
  const { page, errors } = await openEditor();
  try {
    await page.locator("#printCertificateBtn").click();
    await page.locator("#certificateStartExportBtn").click();
    assert.match(await page.locator("#certificateExportStatus").textContent(), /اكتب اسم الطالب/);
    await page.locator("#certificateCloseExportBtn").click();
    await enterNames(page, Array(201).fill("طالب").join("\n"));
    await page.locator("#certificateBatchExportBtn").click();
    await page.locator("#certificateStartExportBtn").click();
    assert.match(await page.locator("#certificateExportStatus").textContent(), /حتى 200 طالب/);
    assert.equal(await page.locator("#certificateStartExportBtn").isEnabled(), true);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("saved individual certificates restore their student on a fresh browser", async () => {
  const { page, errors } = await openEditor({ width: 1366, height: 900 }, "saved");
  try {
    assert.equal(await page.locator("#certificateStudentName").inputValue(), "سارة أحمد");
    assert.match(await page.locator("#certificateCanvas").textContent(), /سارة أحمد/);
    await page.locator("#certificateStudentName").fill("ليان عمر");
    let submitted;
    await page.route("**/certificates/*", async (route) => {
      submitted = route.request().postData();
      await route.fulfill({ status: 422, json: { message: "اختبار حفظ الاسم" } });
    });
    await page.locator("#saveCertificateBtn").click();
    await page.locator("#confirmSaveCertificateBtn").click();
    await page.waitForFunction(() => document.getElementById("certificateSaveStatus").textContent.includes("اختبار حفظ الاسم"));
    assert.ok(submitted.includes('name="design[student_name]"\r\n\r\nليان عمر'));
    assert.ok(submitted.includes("{{student_name}}"));
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});
