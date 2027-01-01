import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { spawn, spawnSync } from "node:child_process";
import { mkdir, mkdtemp, writeFile } from "node:fs/promises";
import path from "node:path";
import { createRequire } from "node:module";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const baseUrl = "http://127.0.0.1:8023";
const artifacts = path.resolve("storage/framework/testing/teacher-panel");
let browser, server, context, fixtures, competition;
const errors = [];

before(async () => {
    await mkdir(artifacts, { recursive: true });
    const temporary = await mkdtemp(path.join(artifacts, "run-"));
    const database = path.join(temporary, "browser.sqlite");
    await writeFile(database, "");
    const env = { ...process.env, APP_ENV: "testing", APP_URL: baseUrl, APP_DEBUG: "false", DEBUGBAR_ENABLED: "false",
        DB_CONNECTION: "sqlite", DB_DATABASE: database, CACHE_STORE: "array", SESSION_DRIVER: "file",
        SESSION_COOKIE: "teacher_panel_browser", SESSION_SECURE_COOKIE: "false", QUEUE_CONNECTION: "sync", MAIL_MAILER: "array" };
    for (const command of [["artisan", "migrate", "--force", "--no-interaction"], ["artisan", "db:seed", "--class=TypingChallengeSeeder", "--force", "--no-interaction"]]) {
        const result = spawnSync("php", command, { env, encoding: "utf8", windowsHide: true });
        assert.equal(result.status, 0, result.stdout + result.stderr);
        const match = result.stdout.match(/TYPING_FIXTURES_JSON:(.+)/);
        if (match) fixtures = JSON.parse(match[1]);
    }
    server = spawn("php", ["-S", "127.0.0.1:8023", path.resolve("vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php")], {
        cwd: path.resolve("public"), env, windowsHide: true, stdio: "ignore",
    });
    for (let attempt = 0; attempt < 60; attempt++) {
        try { if ((await fetch(baseUrl + "/up")).ok) break; } catch {}
        await new Promise(resolve => setTimeout(resolve, 200));
    }
    browser = await chromium.launch({ headless: true, ...(process.env.BROWSER_EXECUTABLE_PATH ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH } : { channel: "msedge" }) });
    context = await browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: "reduce" });
    await context.route(/googletagmanager\.com/, route => route.abort());
    context.on("page", page => { page.setDefaultTimeout(10000); page.on("pageerror", error => errors.push(error.message)); });
    const page = await context.newPage();
    await page.goto(baseUrl + "/login");
    await page.locator('[name="email"]').fill(fixtures.email);
    await page.locator('[name="password"]').fill("password");
    await Promise.all([page.waitForURL("**/dashboard"), page.locator('form[action$="/login"] button[type="submit"]').click()]);
    const response = await page.request.post(baseUrl + "/competitions", {
        headers: { Accept: "application/json", "X-CSRF-TOKEN": await page.locator('meta[name="csrf-token"]').getAttribute("content") },
        data: { title: "مسابقة العلوم والتجارب الصفية", names: ["أحمد", "سارة", "ليان"] },
    });
    assert.equal(response.status(), 201);
    competition = (await response.json()).data;
    await page.close();
}, { timeout: 60000 });

after(async () => { await browser?.close(); server?.kill(); });

for (const [width, height] of [[320, 568], [390, 844], [768, 1024], [844, 390], [1024, 600], [1366, 900], [1920, 1080]]) {
    test(`teacher pages fit ${width}x${height} with accessible navigation`, async () => {
        const page = await context.newPage();
        await page.setViewportSize({ width, height });
        try {
            for (const [name, url] of [["dashboard", "/dashboard"], ["competitions", "/dashboard?section=competitions"], ["classrooms", "/teacher/classrooms"], ["students", `/teacher/classrooms/${fixtures.classroom}`], ["typing", "/teacher/typing"]]) {
                const response = await page.goto(baseUrl + url);
                assert.equal(response.status(), 200);
                assert.equal(await page.locator(".site-header").isVisible(), true);
                if (name === "dashboard") {
                    assert.equal(await page.locator('[aria-labelledby="my-resources-title"] a').count(), 6);
                    const recentWorks = page.locator('[aria-labelledby="recent-works-title"]');
                    assert.match(await recentWorks.innerText(), /مسابقات العجلة/);
                    assert.match(await recentWorks.innerText(), /تحديات الطباعة/);
                }
                if (name === "classrooms" || name === "students") {
                    assert.equal(await page.locator("tbody .teacher-row-menu, tbody summary").count(), 0);
                    const row = page.locator("tbody tr").first();
                    assert.equal(await row.getByRole(name === "classrooms" ? "button" : "link", { name: /^تعديل / }).isVisible(), true);
                    assert.equal(await row.getByRole("button", { name: name === "classrooms" ? /^حذف / : /^إزالة .* من الصف$/ }).isVisible(), true);
                    if (name === "students") assert.equal(await page.getByRole("link", { name: "تحدي طباعة", exact: true }).count(), 0);
                }
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true, `${name} overflow at ${width}`);
                const nav = width >= 1024 ? page.locator("aside nav") : page.locator("[data-teacher-menu] nav");
                if (width < 1024) await page.locator("[data-teacher-menu] summary").click();
                assert.equal(await nav.locator('[aria-current="page"]').count(), 1);
                if (width < 1024) await page.locator("[data-teacher-menu] summary").click();
                if ([390, 1366].includes(width)) await page.screenshot({ path: path.join(artifacts, `${name}-${width}.png`), fullPage: true });
            }
        } finally { await page.close(); }
    });
}

test("classroom direct actions edit records and confirm classroom deletion and student removal", async () => {
    const page = await context.newPage();
    try {
        await page.goto(baseUrl + "/teacher/classrooms");
        await page.locator("[data-classroom-create]").click();
        await page.locator("[data-classroom-name]").fill("الصف الخامس الجديد");
        await Promise.all([page.waitForURL(/\/teacher\/classrooms\/\d+$/), page.locator("[data-classroom-submit]").click()]);
        await page.locator("#student-name").fill("طالب الاختبار");
        await Promise.all([page.waitForNavigation(), page.getByRole("button", { name: "إضافة الطالب", exact: true }).click()]);
        await page.getByRole("searchbox", { name: "ابحث عن طالب" }).fill("غير موجود");
        await Promise.all([page.waitForNavigation(), page.getByRole("button", { name: "بحث", exact: true }).click()]);
        assert.match(await page.locator("tbody").innerText(), /لا يوجد طلاب مطابقون/);
        await page.getByRole("link", { name: "مسح", exact: true }).click();
        assert.match(await page.locator("tbody").innerText(), /طالب الاختبار/);
        page.once("dialog", dialog => dialog.dismiss());
        await page.getByRole("button", { name: "إزالة طالب الاختبار من الصف", exact: true }).click();
        assert.match(await page.locator("tbody").innerText(), /طالب الاختبار/);
        await page.getByRole("link", { name: "تعديل طالب الاختبار", exact: true }).click();
        await page.locator('input[name="name"]').fill("طالب الاختبار الجديد");
        await Promise.all([page.waitForNavigation(), page.getByRole("button", { name: "حفظ", exact: true }).click()]);
        assert.match(await page.locator("tbody").innerText(), /طالب الاختبار الجديد/);
        page.once("dialog", dialog => dialog.accept());
        await Promise.all([page.waitForNavigation(), page.getByRole("button", { name: "إزالة طالب الاختبار الجديد من الصف", exact: true }).click()]);
        assert.doesNotMatch(await page.locator("tbody").innerText(), /طالب الاختبار الجديد/);
        await page.goto(baseUrl + "/teacher/classrooms");
        const row = page.locator("tbody tr").filter({ hasText: "الصف الخامس الجديد" });
        await row.locator("[data-classroom-edit]").click();
        await page.locator("[data-classroom-name]").fill("الصف الخامس المعدّل");
        await Promise.all([page.waitForNavigation(), page.locator("[data-classroom-submit]").click()]);
        assert.match(await page.locator("tbody").innerText(), /الصف الخامس المعدّل/);
        const updatedRow = page.locator("tbody tr").filter({ hasText: "الصف الخامس المعدّل" });
        page.once("dialog", dialog => dialog.dismiss());
        await updatedRow.getByRole("button", { name: "حذف الصف الخامس المعدّل", exact: true }).click();
        assert.equal(await updatedRow.locator("[data-classroom-edit]").isVisible(), true);
        page.once("dialog", dialog => dialog.accept());
        await Promise.all([page.waitForNavigation(), updatedRow.getByRole("button", { name: "حذف الصف الخامس المعدّل", exact: true }).click()]);
        assert.equal(await updatedRow.getByRole("button", { name: "استعادة", exact: true }).isVisible(), true);
        await Promise.all([page.waitForNavigation(), updatedRow.getByRole("button", { name: "استعادة", exact: true }).click()]);
        assert.equal(await updatedRow.locator("[data-classroom-edit]").isVisible(), true);
    } finally { await page.close(); }
});

test("competition search opens the wheel and saves edits without retired list requests", async () => {
    const page = await context.newPage(), requests = [];
    page.on("request", request => requests.push(request.url()));
    try {
        await page.goto(baseUrl + "/dashboard?section=competitions");
        await page.getByRole("searchbox", { name: "البحث", exact: true }).fill("العلوم");
        await Promise.all([page.waitForNavigation(), page.getByRole("button", { name: "بحث", exact: true }).click()]);
        await page.getByRole("link", { name: `فتح ${competition.title}`, exact: true }).click();
        await page.waitForFunction(title => document.getElementById("activeCompetitionTitle")?.textContent === title, competition.title);
        await page.locator("#quickNameInput").fill("نور");
        const saved = page.waitForResponse(response => response.url().endsWith(`/competitions/${competition.id}`) && response.request().method() === "PATCH");
        await page.locator("#quickAddNameBtn").click();
        const response = await saved;
        assert.equal(response.status(), 200);
        assert.ok((await response.json()).data.names.includes("نور"));
        assert.equal(requests.some(url => url.includes("saved-wheels")), false);
        await page.reload();
        await page.waitForFunction(() => document.querySelector("#virtualItems")?.textContent.includes("نور"));
        assert.match(await page.locator("#virtualItems").innerText(), /نور/);
        await page.locator("#backToCompetitionsBtn").click();
        assert.equal(await page.locator("#teacherWorkspaceDialog").isVisible(), true);
        await page.locator("[data-workspace-close]").click();
    } finally { await page.close(); }
});

test("student access cards print at full width without teacher navigation", async () => {
    const page = await context.newPage();
    try {
        await page.goto(`${baseUrl}/teacher/typing/${fixtures.rooms.password.id}/cards`);
        await page.emulateMedia({ media: "print" });
        assert.equal(await page.locator(".site-header").isVisible(), false);
        assert.equal(await page.locator("[data-teacher-menu]").isVisible(), false);
        assert.ok((await page.locator("#teacher-content").boundingBox()).width > 1000);
        assert.equal(await page.locator("[data-student-code]").count(), 3);
        await page.screenshot({ path: path.join(artifacts, "student-cards-print.png"), fullPage: true });
    } finally { await page.close(); }
});

test("teacher pages have no JavaScript errors", () => assert.deepEqual(errors, []));
