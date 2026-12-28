import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { createRequire } from "node:module";
import { mkdir, readFile } from "node:fs/promises";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const baseUrl = process.env.QR_TEST_URL || "http://localhost:8000/tools/qr";
const artifactDirectory = "storage/framework/testing/qr";
let browser;

before(async () => {
  browser = await chromium.launch({ headless: true, ...(process.env.BROWSER_EXECUTABLE_PATH ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH } : { channel: "msedge" }) });
  await mkdir(artifactDirectory, { recursive: true });
});
after(async () => { await browser?.close(); });

async function openEditor(width = 1366, height = 900, saved = false) {
  const page = await browser.newPage({ viewport: { width, height }, reducedMotion: "reduce" });
  page.setDefaultTimeout(12000);
  const errors = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await page.route("**/activity-metrics", (route) => route.fulfill({ status: 204 }));
  if (saved) {
    const fixture = typeof saved === "string" ? saved : "saved";
    const html = await readFile(`${artifactDirectory}/${fixture}.html`, "utf8");
    await page.route(baseUrl, (route) => route.fulfill({ contentType: "text/html", body: html }));
  }
  await page.goto(baseUrl, { waitUntil: "networkidle" });
  await page.addStyleTag({ content: ".phpdebugbar { display: none !important; }" });
  await page.waitForFunction(() => document.querySelector("#generateQrBtn").hasAttribute("aria-label"));
  return { page, errors };
}

async function ready(page) {
  await page.waitForFunction(() => !document.querySelector("#qrPreviewReadyBadge").classList.contains("hidden") && document.querySelector("#qrPreviewImage").naturalWidth > 0);
}

for (const [width, height] of [[320, 568], [390, 844], [768, 1024], [844, 390], [1024, 600], [1366, 900], [1920, 1080]]) {
  test(`focused QR editor fits ${width}x${height} with reachable controls`, async () => {
    const { page, errors } = await openEditor(width, height);
    try {
      assert.equal(await page.locator("header [data-tool-brand]").count(), 1);
      assert.equal(await page.locator("#siteHeader, footer, #backToTopBtn").count(), 0);
      await page.locator("#qrUrl").fill("https://example.com/lesson");
      await ready(page);
      if (width < 1024) {
        assert.equal(await page.locator("#qrPreviewPanel").isVisible(), false);
        await page.locator("#qrMobilePreviewBtn").click();
      }
      assert.equal(await page.locator("#qrPreviewImage").isVisible(), true);
      for (const selector of ["#qrRibbon", "#generateQrBtn", "#qrEditorRail"]) {
        const box = await page.locator(selector).boundingBox();
        assert.ok(box.x >= 0 && box.y >= 0 && box.x + box.width <= width + 1 && box.y + box.height <= height + 1, `${selector}: ${JSON.stringify(box)}`);
      }
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth && document.documentElement.scrollHeight <= innerHeight + 1), true);
      await page.screenshot({ path: `${artifactDirectory}/preview-${width}.png` });
      await page.locator('[data-qr-sidebar-tab="frames"]').click();
      assert.equal(await page.locator('[data-qr-sidebar-panel="frames"]').isVisible(), true);
      assert.equal(await page.locator('[data-qr-sidebar-tab="frames"]').getAttribute("aria-pressed"), "true");
      const header = await page.locator("#qrRibbon").boundingBox();
      assert.equal(header.y, 0);
      await page.locator('[data-qr-sidebar-tab="content"]').click();
      await ready(page);
      await page.screenshot({ path: `${artifactDirectory}/editor-${width}.png` });
      assert.equal(await page.locator("#qrStudio i:not([data-board-icon])").count(), 0);
      assert.deepEqual(errors, []);
    } finally { await page.close(); }
  });
}

test("QR content design draft and PNG/SVG downloads work together", async () => {
  const { page, errors } = await openEditor();
  try {
    await page.locator('[name="content_type"][value="text"]').locator("..").click();
    await page.locator("#qrText").fill("نشاط الصف الخامس");
    await ready(page);
    await page.locator('[data-qr-sidebar-tab="appearance"]').click();
    await page.locator('[name="qr_style"][value="dots"]').locator("..").click();
    await page.locator("#qrForegroundColor").fill("#193c62");
    await ready(page);
    await page.locator('[data-qr-sidebar-tab="center"]').click();
    await page.locator('[name="center_type"][value="text"]').locator("..").click();
    await page.locator("#qrCenterText").fill("علوم");
    await ready(page);
    await page.locator('[data-qr-sidebar-tab="frames"]').click();
    await page.locator('[name="qr_frame"][value="template-1"]').locator("..").click();
    await ready(page);
    await page.locator("#generateQrBtn").click();
    await page.locator("#qrExportDialog[open]").waitFor();
    for (const format of ["Svg", "Png"]) {
      const downloadPromise = page.waitForEvent("download");
      await page.locator(`#downloadQr${format}`).click();
      const download = await downloadPromise;
      const path = `${artifactDirectory}/qr.${format.toLowerCase()}`;
      await download.saveAs(path);
      assert.equal(await download.failure(), null);
      const data = await readFile(path);
      if (format === "Svg") assert.match(data.toString(), /<svg/);
      else assert.equal(data.subarray(1, 4).toString(), "PNG");
    }
    await page.keyboard.press("Escape");
    await page.reload({ waitUntil: "networkidle" });
    await ready(page);
    assert.equal(await page.locator("#qrText").inputValue(), "نشاط الصف الخامس");
    assert.equal(await page.locator('[name="qr_frame"][value="template-1"]').isChecked(), true);
    await page.locator("#saveQrBtn").click();
    await page.locator("#guestQrDialog[open]").waitFor();
    await page.keyboard.press("Escape");
    await page.locator("#qrFileMenu summary").click();
    await page.locator("#createNewQrLink").click();
    await page.waitForFunction(() => document.querySelector("#qrUrl")?.value === "" && document.querySelector("#generateQrBtn").hasAttribute("aria-label"));
    assert.equal(await page.locator("#qrPreviewEmptyState").isVisible(), true);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("mobile validation returns to the content and dynamic flow explains activation", async () => {
  const { page, errors } = await openEditor(390, 844);
  try {
    await page.locator("#qrMobilePreviewBtn").click();
    await page.locator("#generateQrBtn").click();
    assert.equal(await page.locator("#qrSettings").isVisible(), true);
    assert.equal(await page.locator("#qrUrl").evaluate((node) => node === document.activeElement), true);
    assert.match(await page.locator("#qrFormStatus").textContent(), /http/);
    await page.locator('[name="mode"][value="dynamic"]').locator("..").click();
    await page.locator("#qrMobilePreviewBtn").click();
    assert.equal(await page.locator("#qrDynamicLockedState").isVisible(), true);
    await page.locator("#generateQrBtn").click();
    await page.locator("#guestQrDialog[open]").waitFor();
    await page.keyboard.press("Escape");
    await page.locator('[data-qr-sidebar-tab="content"]').click();
    await page.locator('[name="mode"][value="static"]').locator("..").click();
    await page.locator('[name="content_type"][value="wifi"]').locator("..").click();
    await page.locator("#qrWifiSsid").fill("Classroom");
    await page.locator("#qrWifiEncryption").selectOption("nopass");
    await ready(page);
    assert.equal(await page.locator("#qrWifiPassword").isDisabled(), true);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("preview failures clear the previous QR and allow retry", async () => {
  const { page, errors } = await openEditor();
  try {
    await page.locator("#qrUrl").fill("https://example.com/first");
    await ready(page);
    await page.route("**/tools/qr/render", (route) => route.fulfill({ status: 503, json: { message: "تعذر الاتصال. حاول مجددًا." } }));
    await page.locator("#qrUrl").fill("https://example.com/second");
    await page.waitForFunction(() => document.querySelector("#qrFormStatus").textContent.includes("تعذر الاتصال"));
    assert.equal(await page.locator("#qrPreviewImage").isVisible(), false);
    assert.equal(await page.locator("#generateQrBtn").isEnabled(), true);
    await page.unroute("**/tools/qr/render");
    await page.locator("#generateQrBtn").click();
    await page.locator("#qrExportDialog[open]").waitFor();
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("fullscreen keeps the header and export dialog accessible", async () => {
  const { page, errors } = await openEditor();
  try {
    await page.locator("#qrFileMenu summary").click();
    await page.locator("#qrFullscreenBtn").click();
    await page.waitForFunction(() => document.fullscreenElement?.id === "qrStudio");
    await page.locator("#qrUrl").fill("https://example.com/fullscreen");
    await ready(page);
    await page.locator("#generateQrBtn").click();
    await page.locator("#qrExportDialog[open]").waitFor();
    await page.locator("[data-close-qr-export]").click();
    await page.locator("#qrFileMenu summary").click();
    await page.locator("#qrFullscreenBtn").click();
    await page.waitForFunction(() => !document.fullscreenElement);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("a slow preview cannot overwrite newer edits or restore cleared content", async () => {
  const { page, errors } = await openEditor();
  const svg = (label) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><title>${label}</title><rect width="100" height="100"/></svg>`;
  try {
    let release;
    let received;
    let finished;
    const firstReceived = new Promise((resolve) => { received = resolve; });
    const oldFinished = new Promise((resolve) => { finished = resolve; });
    await page.route("**/tools/qr/render", async (route) => {
      if (route.request().postDataJSON().payload.url.endsWith("/old")) {
        received();
        await new Promise((resolve) => { release = resolve; });
        await route.fulfill({ json: { svg: svg("OLD") } }).catch(() => {});
        finished();
      } else {
        await route.fulfill({ json: { svg: svg("LATEST") } });
      }
    });
    await page.locator("#qrUrl").fill("https://example.com/old");
    await firstReceived;
    await page.locator("#qrUrl").fill("https://example.com/latest");
    await ready(page);
    release();
    await oldFinished;
    const content = await page.locator("#qrPreviewImage").evaluate(async (image) => (await fetch(image.src)).text());
    assert.match(content, /LATEST/);
    assert.doesNotMatch(content, /OLD/);
    await page.locator("#qrUrl").fill("");
    assert.equal(await page.locator("#qrPreviewImage").isVisible(), false);
    assert.equal(await page.locator("#qrPreviewEmptyState").isVisible(), true);
    assert.equal(await page.locator("#generateQrBtn").isEnabled(), true);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("saved QR opens with its title and account actions on mobile", async () => {
  const { page, errors } = await openEditor(390, 844, true);
  try {
    await ready(page);
    assert.equal(await page.locator("#qrUrl").inputValue(), "https://example.com/saved");
    assert.equal(await page.locator("#saveQrButtonLabel").textContent(), "تعديل");
    await page.locator("#qrFileMenu summary").click();
    assert.equal(await page.locator("#qrMyCodesLink").isVisible(), true);
    await page.keyboard.press("Escape");
    await page.locator("#saveQrBtn").click();
    await page.locator("#saveQrDialog[open]").waitFor();
    assert.equal(await page.locator("#qrSaveTitle").inputValue(), "رمز النشاط المحفوظ");
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

for (const [fixture, fullMode, availableMode, message] of [
  ["static-limit", "static", "dynamic", "5 رموز QR ثابتة محفوظة"],
  ["dynamic-limit", "dynamic", "static", "10 رموز QR ديناميكية محفوظة"],
]) {
  test(`QR saving enforces the selected mode quota with ${fixture}`, async () => {
    const { page, errors } = await openEditor(1366, 900, fixture);
    try {
      await page.route("**/tools/qr/render", (route) => route.fulfill({ json: {
        svg: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100"/></svg>',
      } }));
      await page.locator("#qrUrl").fill("https://example.com/quota");
      await page.locator(`[name="mode"][value="${fullMode}"]`).locator("..").click();
      await page.locator("#saveQrBtn").click();
      await page.waitForFunction((text) => document.querySelector("#qrFormStatus").textContent.includes(text), message);
      assert.equal(await page.locator("#saveQrDialog").evaluate((dialog) => dialog.open), false);

      await page.locator(`[name="mode"][value="${availableMode}"]`).locator("..").click();
      await page.locator("#saveQrBtn").click();
      await page.locator("#saveQrDialog[open]").waitFor();
      assert.equal(await page.locator("#confirmSaveQrBtn").isEnabled(), true);
      assert.deepEqual(errors, []);
    } finally { await page.close(); }
  });
}
