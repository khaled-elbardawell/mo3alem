import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { readFile } from "node:fs/promises";
import { createRequire } from "node:module";
import path from "node:path";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const artifacts = path.resolve("storage/framework/testing/email-independent");
const publicRoot = path.resolve("public");
const tools = [
    ["wheel", "wheelAppConfig", "saveCurrentSessionBtn", "createCompetitionDialog"],
    ["qr", "qrAppConfig", "saveQrBtn", "saveQrDialog"],
    ["certificates", "certificateAppConfig", "saveCertificateBtn", "saveCertificateDialog"],
    ["smart-board", "smartBoardConfig", "saveBoardBtn", null],
];
let browser;
let adminPages;

before(async () => {
    adminPages = JSON.parse(await readFile("storage/framework/testing/admin-panel/pages.json", "utf8"));
    browser = await chromium.launch({ headless: true, ...(process.env.BROWSER_EXECUTABLE_PATH
        ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH } : { channel: "msedge" }) });
});

after(async () => { await browser?.close(); });

async function openPage(urlPath, html, width = 1366) {
    const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: "reduce" });
    page.setDefaultTimeout(10000);
    const errors = [];
    page.on("pageerror", error => errors.push(error.message));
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
    await page.goto("http://localhost" + urlPath);
    return { page, errors };
}

for (const [tool, configuration, button, dialog] of tools) {
    test(`unverified teachers can start saving in ${tool}`, async () => {
        const html = await readFile(path.join(artifacts, `tools.${tool}.html`), "utf8");
        const { page, errors } = await openPage(`/tools/${tool}`, html);
        try {
            const config = await page.locator(`#${configuration}`).evaluate(element => JSON.parse(element.dataset.config));
            assert.equal(config.authenticated, true);
            assert.equal(config.verified, false);
            assert.equal(config.canSave, true);
            if (tool === "qr") {
                const svg = await readFile("storage/framework/testing/short-links/qr.svg", "utf8");
                await page.route("**/tools/qr/render", route => route.fulfill({ json: { svg } }));
                await page.locator("#qrUrl").fill("https://example.com/lesson");
            }
            if (tool === "smart-board") {
                await page.locator("[data-widget-id]").first().waitFor();
                await page.locator("#onboardingDialog").evaluate(element => element.close());
                await page.route("**/smart-boards", route => route.fulfill({ status: 201, json: { data: { id: 91, version: 1 } } }));
                const saved = page.waitForRequest(request => new URL(request.url()).pathname === "/smart-boards" && request.method() === "POST");
                await page.locator(`#${button}`).click();
                const request = await saved;
                assert.ok(request.postDataJSON().state);
                await page.waitForFunction(() => document.getElementById("boardSaveStatus").textContent === "تم الحفظ على حسابك");
            } else {
                await page.locator(`#${button}`).click();
                await page.locator(`#${dialog}[open]`).waitFor();
            }
            assert.equal(new URL(page.url()).pathname, `/tools/${tool}`);
            assert.deepEqual(errors, []);
        } finally { await page.close(); }
    });
}

for (const width of [390, 1366]) {
    test(`admin password forms work without invitations at ${width}px`, async () => {
        const paths = ["/admin/teachers/create", Object.keys(adminPages).find(url => /^\/admin\/users\/\d+\/edit$/.test(url))];
        assert.ok(paths[1], "Missing account edit fixture");
        for (const url of paths) {
            const { page, errors } = await openPage(url, adminPages[url], width);
            try {
                const password = page.locator('[name="password"]');
                const confirmation = page.locator('[name="password_confirmation"]');
                assert.equal(await password.getAttribute("type"), "password");
                assert.equal(await confirmation.getAttribute("type"), "password");
                assert.equal(await password.evaluate(element => element.required), url.endsWith("/create"));
                assert.equal(await page.locator('form[action$="/invite"]').count(), 0);
                await password.fill("TeacherPassword123");
                await confirmation.fill("TeacherPassword123");
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
                await page.screenshot({ path: path.join(artifacts, `${url.endsWith("/create") ? "create" : "edit"}-${width}.png`), fullPage: true });
                assert.deepEqual(errors, []);
            } finally { await page.close(); }
        }
    });
}
