import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { createRequire } from "node:module";
import { readFile } from "node:fs/promises";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const baseUrl = process.env.SHORT_LINK_TEST_URL || "http://localhost:8000/tools/short-url";
const origin = new URL(baseUrl).origin;
const artifacts = "storage/framework/testing/short-links";
let browser;
let svg;

before(async () => {
  browser = await chromium.launch({ headless: true, ...(process.env.BROWSER_EXECUTABLE_PATH ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH } : { channel: "msedge" }) });
  svg = await readFile(`${artifacts}/qr.svg`, "utf8");
});
after(async () => { await browser?.close(); });

function result(slug = "science-class", version = 1) {
  return { message: "تم حفظ الرابط.", data: {
    id: 91, slug, version, short_url: `${origin}/short/${slug}`, qr_url: `${origin}/short-links/91/qr`,
    update_slug_url: `${origin}/short-links/91/slug`, update_qr_design_url: `${origin}/short-links/91/qr-design`,
    management_url: `${origin}/dashboard/links/91`, filename: `muallem-${slug}`,
    qr_design: { style: "classic", foreground_color: "#111827", eye_color: "#6d28d9", background_color: "#ffffff" }
  } };
}

async function openEditor(width = 1366, height = 900, fixture = "editor") {
  const page = await browser.newPage({ viewport: { width, height }, reducedMotion: "reduce" });
  page.setDefaultTimeout(10000);
  const errors = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await page.route("**/activity-metrics", (route) => route.fulfill({ status: 204 }));
  await page.route(`${baseUrl}*`, async (route) => {
    if (new URL(route.request().url()).pathname !== new URL(baseUrl).pathname) return route.continue();
    await route.fulfill({ contentType: "text/html", body: await readFile(`${artifacts}/${fixture}.html`, "utf8") });
  });
  await page.route("**/short-links/*/qr*", (route) => {
    if (route.request().method() !== "GET") return route.fulfill({ status: 500 });
    return route.fulfill({ contentType: "image/svg+xml", body: svg });
  });
  await page.addInitScript(() => {
    Object.defineProperty(navigator, "clipboard", { value: { writeText: async (value) => { window.copiedLink = value; } } });
  });
  await page.goto(baseUrl, { waitUntil: "networkidle" });
  await page.addStyleTag({ content: ".phpdebugbar { display: none !important; }" });
  await page.waitForFunction(() => document.querySelector("#shortLinkStudio i[data-board-icon]"));
  return { page, errors };
}

async function createLink(page) {
  await page.route("**/short-links", (route) => route.fulfill({ status: 201, json: result() }));
  await page.locator("[data-short-link-destination]").fill("https://example.com/lesson");
  await page.locator("[data-create-short-link-button]").click();
  await page.locator("[data-short-link-result]:not([hidden])").waitFor();
}

for (const [width, height] of [[320, 568], [390, 844], [768, 1024], [844, 390], [1024, 600], [1366, 900], [1920, 1080]]) {
  test(`short link workspace fits ${width}x${height} and keeps its toolbar visible`, async () => {
    const { page, errors } = await openEditor(width, height);
    try {
      assert.equal(await page.locator("#siteHeader, footer, #backToTopBtn").count(), 0);
      assert.equal(await page.locator("header [data-tool-brand]").count(), 1);
      assert.equal(await page.locator("#shortLinkStudio i:not([data-board-icon])").count(), 0);
      await page.screenshot({ path: `${artifacts}/editor-${width}.png` });
      await page.locator('[data-creation-mode][value="custom"]').locator("..").click();
      await page.locator("[data-custom-alias-input]").fill("science-class");
      await page.locator("details summary").click();
      await page.locator("[data-expiry-toggle]").locator("..").click();
      await page.locator("[data-expiry-input]").fill("2030-05-01T12:00");
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth && document.documentElement.scrollHeight <= innerHeight + 1), true);
      await createLink(page);
      await page.locator("[data-copy-short-link]").click();
      assert.equal(await page.evaluate(() => window.copiedLink), result().data.short_url);
      assert.equal(new URL(page.url()).searchParams.get("short_link"), "91");
      assert.equal((await page.locator(".short-link-topbar").boundingBox()).y, 0);
      await page.screenshot({ path: `${artifacts}/result-${width}.png` });
      await page.locator("[data-toggle-qr-customizer]").click();
      await page.locator("[data-short-link-qr]").evaluate((image) => image.decode());
      assert.equal(await page.locator("dialog[open]").evaluate((dialog) => dialog.scrollWidth <= dialog.clientWidth + 1), true);
      await page.locator('[data-download-qr="png"]').scrollIntoViewIfNeeded();
      await page.screenshot({ path: `${artifacts}/qr-${width}.png` });
      await page.locator("dialog[open]").evaluate((dialog) => { dialog.scrollTop = dialog.scrollHeight; });
      const closeButton = await page.locator("[data-close-qr-customizer]").boundingBox();
      assert.ok(closeButton.y >= 0 && closeButton.y + closeButton.height <= height);
      await page.keyboard.press("Escape");
      await page.waitForFunction(() => !document.querySelector("dialog[open]"));
      assert.equal(await page.locator("[data-toggle-qr-customizer]").getAttribute("aria-expanded"), "false");
      assert.equal(await page.locator("[data-toggle-qr-customizer]").evaluate((node) => node === document.activeElement), true);
      await page.locator("[data-create-another-short-link]").click();
      assert.equal(await page.locator("[data-short-link-destination]").inputValue(), "");
      assert.equal(await page.locator("[data-custom-alias-fields]").isVisible(), false);
      assert.equal(await page.locator("[data-expiry-input]").isDisabled(), true);
      assert.equal(new URL(page.url()).searchParams.has("short_link"), false);
      assert.deepEqual(errors, []);
    } finally { await page.close(); }
  });
}

test("creation validation preserves inputs and blocked clipboard leaves a usable result", async () => {
  const { page, errors } = await openEditor(390, 844);
  try {
    let submissions = 0;
    await page.route("**/short-links", async (route) => {
      submissions++;
      if (submissions === 1) return route.fulfill({ status: 422, json: { errors: { destination_url: ["تعذر إنشاء الرابط، حاول مجددًا."] } } });
      await route.fulfill({ status: 201, json: result() });
    });
    await page.evaluate(() => { navigator.clipboard.writeText = async () => { throw new Error("Denied"); }; });
    await page.locator("[data-create-short-link-button]").click();
    assert.equal(submissions, 0);
    await page.locator("[data-short-link-destination]").fill("https://example.com/lesson");
    await page.locator("[data-create-short-link-button]").click();
    await page.locator("[data-short-link-create-status]:visible").waitFor();
    assert.equal(await page.locator("[data-short-link-destination]").inputValue(), "https://example.com/lesson");
    await page.locator("[data-create-short-link-button]").click();
    await page.locator("[data-short-link-result]:visible").waitFor();
    assert.match(await page.locator("[data-short-link-status]").textContent(), /انسخه/);
    await page.locator("[data-copy-short-link]").click();
    assert.equal(await page.locator("[data-short-url-output]").evaluate((node) => node.selectionEnd - node.selectionStart), result().data.short_url.length);
    assert.equal(submissions, 2);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("slug errors remain in the modal and keyboard focus stays inside until dismissal", async () => {
  const { page, errors } = await openEditor();
  try {
    await createLink(page);
    await page.route("**/short-links/91/slug", (route) => route.fulfill({ status: 422, json: { errors: { slug: ["هذا المقطع مستخدم."] } } }));
    await page.locator("[data-toggle-slug-editor]").click();
    await page.locator("[data-short-link-slug]").fill("reserved-link");
    await page.locator("[data-save-short-link-slug]").click();
    await page.locator("[data-slug-status]:visible").waitFor();
    assert.match(await page.locator("dialog[open]").textContent(), /هذا المقطع مستخدم/);
    for (let i = 0; i < 7; i++) {
      await page.keyboard.press("Tab");
      assert.equal(await page.evaluate(() => document.activeElement === document.body || Boolean(document.activeElement.closest("dialog[open]"))), true);
    }
    await page.route("**/short-links/91/slug", (route) => route.fulfill({ json: result("new-class", 2) }));
    await page.locator("[data-short-link-slug]").fill("new-class");
    await page.locator("[data-save-short-link-slug]").click();
    await page.waitForFunction(() => !document.querySelector("dialog[open]"));
    assert.equal(await page.locator("[data-short-url-output]").inputValue(), result("new-class").data.short_url);
    assert.equal(await page.locator("[data-short-link-version]").inputValue(), "2");
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("guest handoff restores the custom alias and expiry after authentication", async () => {
  const { page, errors } = await openEditor(390, 844, "guest");
  try {
    await page.route("**/tools/short-url/auth/login", (route) => route.fulfill({ contentType: "text/html", body: "<p>Sign in</p>" }));
    await page.locator("[data-short-link-destination]").fill("https://example.com/homework");
    await page.locator('[data-creation-mode][value="custom"]').locator("..").click();
    await page.locator("[data-custom-alias-input]").fill("homework-class");
    await page.locator("details summary").click();
    await page.locator("[data-expiry-toggle]").locator("..").click();
    await page.locator("[data-expiry-input]").fill("2030-05-01T12:00");
    await page.locator("[data-create-short-link-button]").click();
    await page.waitForURL("**/auth/login");
    await page.route(baseUrl, async (route) => route.fulfill({ contentType: "text/html", body: await readFile(`${artifacts}/editor.html`, "utf8") }));
    await page.goto(baseUrl, { waitUntil: "networkidle" });
    await page.locator("[data-expiry-input]:visible").waitFor();
    assert.equal(await page.locator("[data-custom-alias-input]").inputValue(), "homework-class");
    assert.equal(await page.locator("[data-expiry-input]").inputValue(), "2030-05-01T12:00");
    assert.equal(await page.locator("[data-short-link-destination]").inputValue(), "https://example.com/homework");
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("saved link QR changes save before PNG and SVG download", async () => {
  const { page, errors } = await openEditor(1366, 900, "saved");
  try {
    let savedDesign;
    await page.route("**/tools/qr/render", (route) => route.fulfill({ json: { svg } }));
    await page.route("**/short-links/*/qr-design", (route) => {
      savedDesign = route.request().postDataJSON().design;
      return route.fulfill({ json: { message: "تم الحفظ", data: { design: savedDesign, version: 2, qr_url: result().data.qr_url } } });
    });
    await page.locator("[data-toggle-qr-customizer]").click();
    await page.locator('[data-qr-style][value="dots"]').locator("..").click();
    await page.locator('[data-qr-color="foreground_color"]').fill("#193c62");
    for (const format of ["png", "svg"]) {
      const downloading = page.waitForEvent("download");
      await page.locator(`[data-download-qr="${format}"]`).click();
      const download = await downloading;
      assert.equal(await download.failure(), null);
      await download.saveAs(`${artifacts}/download.${format}`);
      const bytes = await readFile(`${artifacts}/download.${format}`);
      if (format === "png") assert.equal(bytes.subarray(1, 4).toString(), "PNG");
      else assert.match(bytes.toString(), /<svg/);
    }
    assert.equal(savedDesign.style, "dots");
    assert.equal(savedDesign.foreground_color, "#193c62");
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("native sharing sends the current link and handles cancellation and failure", async () => {
  const { page, errors } = await openEditor();
  try {
    await page.addInitScript(() => {
      navigator.share = async (data) => {
        if (window.shareFailure) throw new DOMException("Sharing failed", window.shareFailure);
        window.sharedLink = data.url;
      };
    });
    await page.reload({ waitUntil: "networkidle" });
    await createLink(page);
    await page.locator("[data-share-short-link]").click();
    assert.equal(await page.evaluate(() => window.sharedLink), result().data.short_url);
    const message = await page.locator("[data-short-link-status]").textContent();
    await page.evaluate(() => { window.shareFailure = "AbortError"; });
    await page.locator("[data-share-short-link]").click();
    assert.equal(await page.locator("[data-short-link-status]").textContent(), message);
    await page.evaluate(() => { window.shareFailure = "NotAllowedError"; });
    await page.locator("[data-share-short-link]").click();
    assert.match(await page.locator("[data-short-link-status]").textContent(), /تعذرت المشاركة/);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
});

test("fullscreen includes dialogs and the unverified page still initializes its toolbar", async () => {
  const { page, errors } = await openEditor();
  try {
    await createLink(page);
    await page.locator("[data-short-link-fullscreen]").click();
    await page.waitForFunction(() => document.fullscreenElement?.id === "shortLinkStudio");
    await page.locator("[data-toggle-slug-editor]").click();
    assert.equal(await page.locator("dialog[open]").isVisible(), true);
    await page.keyboard.press("Escape");
    await page.locator("[data-short-link-fullscreen]").click();
    await page.waitForFunction(() => !document.fullscreenElement);
    assert.deepEqual(errors, []);
  } finally { await page.close(); }
  const unverified = await openEditor(320, 568, "unverified");
  try {
    assert.equal(await unverified.page.locator("[data-short-link-create]").count(), 0);
    assert.equal(await unverified.page.locator("#shortLinkStudio i:not([data-board-icon])").count(), 0);
    assert.deepEqual(unverified.errors, []);
  } finally { await unverified.page.close(); }
});
