import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { readFile, mkdir } from "node:fs/promises";
import path from "node:path";
import { createRequire } from "node:module";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const artifacts = path.resolve("storage/framework/testing/admin-panel");
const publicRoot = path.resolve("public");
const errors = [];
let browser, context, pages;

before(async () => {
    pages = JSON.parse(await readFile(path.join(artifacts, "pages.json"), "utf8"));
    await mkdir(artifacts, { recursive: true });
    browser = await chromium.launch({ headless: true, ...(process.env.BROWSER_EXECUTABLE_PATH
        ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH } : { channel: "msedge" }) });
    context = await browser.newContext({ reducedMotion: "reduce" });
    await context.route("**/*", async route => {
        const url = new URL(route.request().url());
        if (url.hostname !== "localhost") return route.abort();
        if (route.request().isNavigationRequest()) {
            assert.ok(pages[url.pathname], `Missing fixture for ${url.pathname}`);
            return route.fulfill({ contentType: "text/html", body: pages[url.pathname] });
        }
        const file = path.resolve(publicRoot, "." + decodeURIComponent(url.pathname));
        assert.ok(file.startsWith(publicRoot + path.sep));
        const types = { ".css": "text/css", ".js": "text/javascript", ".png": "image/png", ".svg": "image/svg+xml", ".ttf": "font/ttf", ".woff2": "font/woff2" };
        try {
            return await route.fulfill({ contentType: types[path.extname(file)] || "application/octet-stream", body: await readFile(file) });
        } catch { return route.abort(); }
    });
    context.on("page", page => {
        page.setDefaultTimeout(10000);
        page.on("pageerror", error => errors.push(error.message));
    });
});

after(async () => { await browser?.close(); });

for (const [width, height] of [[320, 568], [390, 844], [768, 1024], [844, 390], [1024, 600], [1366, 900]]) {
    test(`admin navigation and pages fit ${width}x${height}`, async () => {
        const page = await context.newPage();
        await page.setViewportSize({ width, height });
        try {
            const paths = [320, 1366].includes(width) ? Object.keys(pages).filter(url => url.startsWith("/admin")) : ["/admin", "/admin/users", "/admin/analytics"];
            for (const url of paths) {
                await page.goto("http://localhost" + url);
                await page.locator(".site-header").waitFor();
                await page.evaluate(() => document.fonts.ready);
                const overflowing = await page.evaluate(() => [...document.querySelectorAll("main *")].filter(element => {
                    const box = element.getBoundingClientRect();
                    return box.width && (box.left < -1 || box.right > innerWidth + 1) && !element.closest(".overflow-auto, .overflow-x-auto");
                }).slice(0, 4).map(element => element.outerHTML.slice(0, 160)));
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true, `${url} overflows ${width}: ${overflowing.join("; ")}`);
                const header = await page.locator(".site-header").boundingBox();
                const main = await page.locator("#admin-content h1").boundingBox();
                assert.ok(main.y >= header.y + header.height, `${url} content hidden behind header`);
                const navigation = width >= 1024 ? page.locator("aside nav") : page.locator("[data-admin-menu] nav");
                if (width < 1024) await page.locator("[data-admin-menu] summary").click();
                assert.equal(await navigation.locator('[aria-current="page"]').count(), 1, url);
                assert.equal(await navigation.locator("a").count(), 14);
                if (width < 1024) await page.locator("[data-admin-menu] summary").click();
                if ([390, 1366].includes(width) && ["/admin", "/admin/users", "/admin/analytics"].includes(url)) {
                    await page.screenshot({ path: path.join(artifacts, `${url.split("/").at(-1)}-${width}.png`), fullPage: true });
                }
            }
        } finally { await page.close(); }
    });
}

test("mobile admin navigation and public header open independently", async () => {
    const page = await context.newPage();
    await page.setViewportSize({ width: 390, height: 844 });
    try {
        await page.goto("http://localhost/admin");
        await page.locator("[data-admin-menu] summary").click();
        await page.locator('[data-admin-menu] a[href$="/admin/users"]').click();
        await page.waitForURL("**/admin/users");
        assert.equal(await page.locator("[data-admin-menu]").getAttribute("open"), null);
        await page.locator("#mobileMenuBtn").click();
        assert.equal(await page.locator("#mobileMenuBtn").getAttribute("aria-expanded"), "true");
        assert.equal(await page.locator("#mobileDrawer").isVisible(), true);
        await page.locator('#mobileDrawer a[href$="/faqs"]').click();
        await page.waitForURL("**/faqs");
        assert.equal(await page.locator("#faq details").count(), 14);
        const question = page.locator("#faq details").nth(9);
        await question.locator("summary").click();
        assert.equal(await question.evaluate(element => element.open), true);
        await question.locator("summary").focus();
        await page.keyboard.press("Enter");
        assert.equal(await question.evaluate(element => element.open), false);
        await page.screenshot({ path: path.join(artifacts, "faq-mobile.png"), fullPage: true });
    } finally { await page.close(); }
});

test("daily activity remains compact on mobile and expands on demand", async () => {
    const page = await context.newPage();
    await page.setViewportSize({ width: 390, height: 844 });
    try {
        await page.goto("http://localhost/admin/analytics");
        assert.equal(await page.locator("[data-activity-day][open]").count(), 1);
        const day = page.locator("[data-activity-day]").nth(1);
        await day.locator("summary").click();
        assert.equal(await day.locator("dl").isVisible(), true);
        await day.locator("summary").click();
        assert.equal(await day.locator("dl").isVisible(), false);
    } finally { await page.close(); }
});

test("privacy policy editor formats previews and submits the current content", async () => {
    const page = await context.newPage();
    await page.setViewportSize({ width: 390, height: 844 });
    try {
        await page.goto("http://localhost/admin/privacy-policy");
        const editor = page.locator('[name="content"]');
        await page.locator('[data-editor-action="bold"]').waitFor({ state: "visible" });
        await editor.fill("بيانات الحساب");
        await editor.evaluate(element => { element.focus(); element.setSelectionRange(7, 13); });
        await page.locator('[data-editor-action="bold"]').click();
        assert.equal(await editor.inputValue(), "بيانات **الحساب**");

        let previewPayload;
        await page.route("**/admin/privacy-policy/preview", async route => {
            previewPayload = route.request().postDataJSON();
            assert.ok(route.request().headers()["x-csrf-token"]);
            await route.fulfill({ contentType: "application/json", body: JSON.stringify({ html: "<p>بيانات <strong>الحساب</strong></p>" }) });
        });
        await page.locator("[data-editor-preview-button]").click();
        await page.locator("[data-editor-preview-panel]").waitFor({ state: "visible" });
        assert.equal(previewPayload.content, "بيانات **الحساب**");
        assert.equal(await page.locator("[data-editor-preview] strong").textContent(), "الحساب");
        await page.screenshot({ path: path.join(artifacts, "privacy-editor-mobile.png"), fullPage: true });

        await editor.fill("سياسة جديدة محفوظة");
        assert.equal(await page.locator("[data-editor-preview-panel]").isVisible(), false);
        const [saveRequest] = await Promise.all([
            page.waitForRequest(request => request.method() === "POST" && new URL(request.url()).pathname === "/admin/privacy-policy"),
            page.locator('[data-markdown-editor] button[type="submit"]').click(),
        ]);
        const saved = new URLSearchParams(saveRequest.postData());
        assert.equal(saved.get("_method"), "PUT");
        assert.equal(saved.get("content"), "سياسة جديدة محفوظة");
    } finally { await page.close(); }
});

test("privacy preview errors preserve the unsaved text", async () => {
    const page = await context.newPage();
    try {
        await page.goto("http://localhost/admin/privacy-policy");
        await page.locator("[data-editor-preview-button]").waitFor({ state: "visible" });
        await page.locator('[name="content"]').fill("نص لم يُحفظ بعد");
        await page.route("**/admin/privacy-policy/preview", route => route.fulfill({
            status: 422, contentType: "application/json",
            body: JSON.stringify({ errors: { content: ["تحقق من محتوى السياسة."] } }),
        }));
        await page.locator("[data-editor-preview-button]").click();
        await page.locator('[data-editor-status]').filter({ hasText: "تحقق من محتوى السياسة." }).waitFor();
        assert.equal(await page.locator('[name="content"]').inputValue(), "نص لم يُحفظ بعد");
        assert.equal(await page.locator("[data-editor-preview-panel]").isVisible(), false);
        assert.equal(await page.locator('[data-markdown-editor] button[type="submit"]').isEnabled(), true);
    } finally { await page.close(); }
});

test("the footer opens the seeded privacy policy on mobile", async () => {
    const page = await context.newPage();
    await page.setViewportSize({ width: 390, height: 844 });
    try {
        await page.goto("http://localhost/");
        await page.locator('#footer a[href$="/privacy-policy"]').click();
        await page.waitForURL("**/privacy-policy");
        assert.equal(await page.locator("h1").textContent(), "سياسة الخصوصية");
        assert.ok((await page.locator("[data-privacy-policy-content]").textContent()).includes("بيانات الحساب"));
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
        await page.screenshot({ path: path.join(artifacts, "privacy-policy-mobile.png"), fullPage: true });
    } finally { await page.close(); }
});

for (const [width, height] of [[390, 844], [1366, 900]]) {
    test(`administrators switch teaching and administration workspaces at ${width}px`, async () => {
        const page = await context.newPage();
        await page.setViewportSize({ width, height });
        try {
            await page.goto("http://localhost/");
            const mobile = width < 1024;
            if (mobile) await page.locator("#mobileMenuBtn").click();
            else await page.locator("header details summary").click();
            const menu = page.locator(mobile ? "#mobileDrawer" : "header details");
            assert.equal(await menu.locator('a[href$="/admin"]').isVisible(), true);
            assert.equal(await menu.locator('a[href$="/dashboard"]').isVisible(), true);
            await page.screenshot({ path: path.join(artifacts, `workspace-menu-${width}.png`), fullPage: false });
            await menu.locator('a[href$="/dashboard"]').click();
            await page.waitForURL("**/dashboard");
            await page.locator("#teacher-content").waitFor();
            assert.equal(await page.locator("#admin-content").count(), 0);
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
            await page.screenshot({ path: path.join(artifacts, `admin-teacher-dashboard-${width}.png`), fullPage: true });

            if (mobile) await page.locator("[data-teacher-menu] summary").click();
            let navigation = page.locator(mobile ? "[data-teacher-menu] nav" : "aside nav");
            await navigation.locator('a[href$="/teacher/classrooms"]').click();
            await page.waitForURL("**/teacher/classrooms");
            await page.locator("#teacher-content").waitFor();
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
            await page.screenshot({ path: path.join(artifacts, `admin-classrooms-${width}.png`), fullPage: true });

            if (mobile) await page.locator("[data-teacher-menu] summary").click();
            navigation = page.locator(mobile ? "[data-teacher-menu] nav" : "aside nav");
            await navigation.locator('a[href$="/admin"]').click();
            await page.waitForURL("**/admin");
            await page.locator("#admin-content").waitFor();
            assert.equal(await page.locator("#teacher-content").count(), 0);
            if (mobile) await page.locator("[data-admin-menu] summary").click();
            navigation = page.locator(mobile ? "[data-admin-menu] nav" : "aside nav");
            await navigation.locator('a[href$="/dashboard"]').click();
            await page.waitForURL("**/dashboard");
            await page.locator("#teacher-content").waitFor();
        } finally { await page.close(); }
    });
}

test("admin and public pages have no JavaScript errors", () => { assert.deepEqual(errors, []); });
