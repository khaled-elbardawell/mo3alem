import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { readFile } from "node:fs/promises";
import { createRequire } from "node:module";
import path from "node:path";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const artifacts = path.resolve("storage/framework/testing/public-site");
const publicRoot = path.resolve("public");
const fixtures = { "/": "home", "/about": "about", "/faqs": "faqs.index", "/privacy-policy": "privacy-policy" };
let browser;

before(async () => {
  browser = await chromium.launch({ headless: true, ...(process.env.BROWSER_EXECUTABLE_PATH
    ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH } : { channel: "msedge" }) });
});

after(async () => { await browser?.close(); });

for (const width of [390, 768, 1366]) {
  test(`public navigation and platform cards work at ${width}px`, async () => {
    const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: "reduce" });
    page.setDefaultTimeout(10000);
    const errors = [];
    page.on("pageerror", error => errors.push(error.message));
    await page.route("**/*", async route => {
      const url = new URL(route.request().url());
      if (url.hostname !== "localhost") return route.abort();
      if (route.request().isNavigationRequest()) {
        assert.ok(fixtures[url.pathname], `Unexpected page: ${url.pathname}`);
        return route.fulfill({ contentType: "text/html", body: await readFile(path.join(artifacts, `${fixtures[url.pathname]}.html`), "utf8") });
      }
      if (url.pathname === "/activity-metrics") return route.fulfill({ status: 204 });
      const file = path.resolve(publicRoot, "." + decodeURIComponent(url.pathname));
      assert.ok(file.startsWith(publicRoot + path.sep));
      const types = { ".css": "text/css", ".js": "text/javascript", ".png": "image/png", ".svg": "image/svg+xml", ".ttf": "font/ttf", ".woff2": "font/woff2" };
      try {
        return await route.fulfill({ contentType: types[path.extname(file)] || "application/octet-stream", body: await readFile(file) });
      } catch { return route.abort(); }
    });

    try {
      await page.goto("http://localhost/");
      const heading = page.getByRole("heading", { name: "أدوات المعلم", exact: true });
      const headingBounds = await heading.boundingBox();
      assert.ok(headingBounds.width > 100 && headingBounds.height >= 30);
      assert.equal(await page.getByText("اختر المهمة التي تريد إنجازها اليوم.", { exact: true }).isVisible(), true);
      assert.ok((await page.locator("[data-tool-grid]").boundingBox()).y > headingBounds.y + headingBounds.height);
      assert.equal(await page.locator("[data-tool-card]").count(), 8);
      assert.equal(await page.locator("#toolSearch, [data-tool-filter], [data-tool-count], #faq").count(), 0);
      assert.equal(await page.locator("#platforms h2").innerText(), "منصات تعليمية");
      const cards = page.locator('#platforms a[target="_blank"]');
      assert.deepEqual(await cards.locator("strong").allTextContents(), ["إنجازي", "محك", "معلم الحاسب"]);
      const boxes = await Promise.all([0, 1, 2].map(index => cards.nth(index).boundingBox()));
      assert.ok(width >= 768 ? boxes[0].x > boxes[1].x && boxes[1].x > boxes[2].x : boxes[0].y < boxes[1].y && boxes[1].y < boxes[2].y);
      const footerIcons = page.locator('#footer nav[aria-label="روابط معلم"] a');
      assert.equal(await footerIcons.count(), 3);
      for (const icon of await footerIcons.all()) {
        assert.equal(await icon.isVisible(), true);
        assert.ok(await icon.getAttribute("aria-label"));
      }
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
      await page.screenshot({ path: path.join(artifacts, `home-${width}.png`), fullPage: true });

      await page.evaluate(() => scrollTo(0, 0));
      if (width < 1024) await page.locator("#mobileMenuBtn").click();
      const menu = page.locator(width < 1024 ? "#mobileDrawer" : ".nav-links");
      assert.deepEqual(await menu.locator(":scope > a").allTextContents(), ["الرئيسية", "الأدوات", "من نحن", "الأسئلة الشائعة"]);
      await menu.locator('a[href$="/faqs"]').click();
      await page.waitForURL("**/faqs");
      assert.equal(await page.locator("#faq details").count(), 14);
      assert.equal(await page.locator("#tools").count(), 0);
      const question = page.locator("#faq details").first();
      await question.locator("summary").click();
      assert.equal(await question.locator("p").isVisible(), true);
      await page.screenshot({ path: path.join(artifacts, `faqs-${width}.png`), fullPage: true });
      const footer = page.locator('nav[aria-label="روابط الفوتر"]');
      assert.deepEqual(await footer.locator("a").allTextContents(), ["من نحن", "الأسئلة الشائعة", "سياسة الخصوصية"]);
      await footer.locator('a[href$="/about"]').click();
      await page.waitForURL("**/about");
      assert.equal(await page.locator("h1").innerText(), "من نحن");
      await page.locator('#footer a[href$="/privacy-policy"]').click();
      await page.waitForURL("**/privacy-policy");
      assert.equal(await page.locator("h1").innerText(), "سياسة الخصوصية");
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
      assert.deepEqual(errors, []);
    } finally { await page.close(); }
  });
}
