import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { readFile } from "node:fs/promises";
import { createRequire } from "node:module";
import path from "node:path";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const artifacts = path.resolve("storage/framework/testing/password-visibility");
const publicRoot = path.resolve("public");
const forms = [
  "login", "register", "password.confirm-teacher", "profile.edit-teacher", "profile.edit-admin",
  "admin.teachers.create-admin", "admin.users.create-admin", "admin.users.edit-admin",
  "teacher-invitations.edit", "typing.play.show", "tools.qr",
];
let browser;

before(async () => {
  browser = await chromium.launch({ headless: true, ...(process.env.BROWSER_EXECUTABLE_PATH
    ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH } : { channel: "msedge" }) });
});

after(async () => { await browser?.close(); });

async function openForm(form, width, javaScriptEnabled = true) {
  const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: "reduce", javaScriptEnabled });
  page.setDefaultTimeout(10000);
  const errors = [];
  page.on("pageerror", error => errors.push(error.message));
  const html = await readFile(path.join(artifacts, `${form}.html`), "utf8");
  await page.route("**/*", async route => {
    const url = new URL(route.request().url());
    if (url.hostname !== "localhost") return route.abort();
    if (route.request().isNavigationRequest()) return route.fulfill({ contentType: "text/html", body: html });
    if (url.pathname === "/activity-metrics") return route.fulfill({ status: 204 });
    const file = path.resolve(publicRoot, "." + decodeURIComponent(url.pathname));
    assert.ok(file.startsWith(publicRoot + path.sep));
    const types = { ".css": "text/css", ".js": "text/javascript", ".png": "image/png", ".svg": "image/svg+xml", ".ttf": "font/ttf", ".woff2": "font/woff2" };
    try {
      return await route.fulfill({ contentType: types[path.extname(file)] || "application/octet-stream", body: await readFile(file) });
    } catch { return route.abort(); }
  });
  await page.goto("http://localhost/" + form);
  if (javaScriptEnabled && form === "tools.qr") {
    await page.locator('input[name="content_type"][value="wifi"]').locator("..").click();
  }
  if (javaScriptEnabled) {
    await page.locator("[data-password-toggle]").first().waitFor({ state: "visible" });
    await page.evaluate(() => {
      window.passwordFormSubmissions = 0;
      document.addEventListener("submit", event => {
        event.preventDefault();
        window.passwordFormSubmissions++;
      }, true);
    });
  }
  return { page, errors };
}

for (const width of [390, 1366]) {
  for (const form of forms) {
    test(`${form} toggles each password independently at ${width}px`, async () => {
      const { page, errors } = await openForm(form, width);
      try {
        const fields = page.locator("[data-password-field]");
        const count = await fields.count();
        assert.ok(count > 0);
        for (let index = 0; index < count; index++) {
          const field = fields.nth(index);
          const input = field.locator("input");
          const button = field.locator("button");
          const password = `Test-${index}-كلمة123!`;
          assert.equal(await input.getAttribute("type"), "password");
          await input.fill(password);
          await input.evaluate(element => element.setSelectionRange(2, 6));
          const originalBounds = await input.boundingBox();
          const showLabel = await button.getAttribute("aria-label");
          await button.locator("svg").click();
          assert.equal(await input.getAttribute("type"), "text");
          assert.equal(await input.inputValue(), password);
          assert.match(await button.getAttribute("aria-label"), /^إخفاء كلمة المرور/);
          assert.equal(await field.locator("[data-password-slash]").getAttribute("class"), "");
          assert.deepEqual(await input.evaluate(element => [element.selectionStart, element.selectionEnd]), [2, 6]);
          assert.equal(await page.locator('[data-password-input][type="text"]').count(), 1);
          assert.deepEqual(await input.boundingBox(), originalBounds);
          if (await input.getAttribute("name")) {
            assert.equal(await input.evaluate(element => new FormData(element.form).get(element.name)), password);
          }
          await button.focus();
          await page.keyboard.press("Space");
          assert.equal(await input.getAttribute("type"), "password");
          assert.equal(await button.getAttribute("aria-label"), showLabel);
          await page.keyboard.press("Enter");
          assert.equal(await input.getAttribute("type"), "text");
          await page.keyboard.press("Enter");
          assert.equal(await input.getAttribute("type"), "password");
          assert.equal(await input.inputValue(), password);
          const geometry = await input.evaluate(element => {
            const inputBox = element.getBoundingClientRect();
            const buttonBox = element.parentElement.querySelector("button").getBoundingClientRect();
            const style = getComputedStyle(element);
            return {
              padding: parseFloat(style.paddingInlineEnd),
              inside: buttonBox.left >= inputBox.left && buttonBox.right <= inputBox.right,
              onEnd: style.direction === "rtl" ? buttonBox.left < inputBox.left + 6 : buttonBox.right > inputBox.right - 6,
            };
          });
          assert.ok(geometry.padding >= 44);
          assert.equal(geometry.inside, true);
          assert.equal(geometry.onEnd, true);
        }
        assert.equal(await page.evaluate(() => window.passwordFormSubmissions), 0);
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
        if (form === "register") {
          await fields.first().locator("button").click();
          await page.screenshot({ path: path.join(artifacts, `register-${width}.png`), fullPage: true });
          await fields.first().locator("input").evaluate(element => element.form.reset());
          assert.equal(await fields.first().locator("input").getAttribute("type"), "password");
        }
        assert.deepEqual(errors, []);
      } finally { await page.close(); }
    });
  }
}

test("password forms remain usable without JavaScript", async () => {
  const { page } = await openForm("login", 390, false);
  try {
    const input = page.locator('[name="password"]');
    assert.equal(await input.getAttribute("type"), "password");
    assert.equal(await page.locator("[data-password-toggle]").isVisible(), false);
    await input.fill("FallbackPassword123");
    assert.equal(await input.inputValue(), "FallbackPassword123");
  } finally { await page.close(); }
});
