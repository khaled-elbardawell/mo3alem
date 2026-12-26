import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { createRequire } from "node:module";
import { mkdir, readFile } from "node:fs/promises";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const baseUrl = process.env.WHEEL_TEST_URL || "http://localhost:8000/tools/wheel";
let browser;

before(async () => {
    browser = await chromium.launch({
        headless: true,
        ...(process.env.BROWSER_EXECUTABLE_PATH
            ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH }
            : { channel: "msedge" }),
    });
    await mkdir("storage/framework/testing/wheel", { recursive: true });
});

after(async () => { await browser?.close(); });

async function openWheel(viewport) {
    const page = await browser.newPage({ viewport, reducedMotion: "reduce" });
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await page.goto(baseUrl, { waitUntil: "networkidle" });
    await page.locator("#emptyStageNamesBtn").waitFor();
    await page.locator("#toolbarSoundBtn").click();
    return { page, errors };
}

async function assertFits(page, selectors) {
    const measurements = await page.evaluate((selectors) => {
        const root = document.querySelector(".wheel-app");
        return {
            documentHeight: document.documentElement.scrollHeight,
            rootHeight: root.scrollHeight,
            rootWidth: root.scrollWidth,
            height: innerHeight,
            width: innerWidth,
            elements: selectors.map((selector) => {
                const element = document.querySelector(selector);
                const rect = element.getBoundingClientRect();
                return { selector, top: rect.top, bottom: rect.bottom, left: rect.left, right: rect.right, width: rect.width, height: rect.height };
            }),
        };
    }, selectors);
    assert.ok(measurements.documentHeight <= measurements.height + 1, JSON.stringify(measurements));
    assert.ok(measurements.rootHeight <= measurements.height + 1, JSON.stringify(measurements));
    assert.ok(measurements.rootWidth <= measurements.width + 1, JSON.stringify(measurements));
    for (const rect of measurements.elements) {
        assert.ok(rect.width > 0 && rect.height > 0 && rect.top >= 0 && rect.left >= -1 && rect.bottom <= measurements.height + 1 && rect.right <= measurements.width + 1, JSON.stringify(rect));
    }
}

for (const [width, height] of [[1920, 1080], [1440, 900], [1366, 768], [1280, 720], [1024, 600]]) {
    test(`desktop ${width}×${height} keeps controls in the viewport`, async () => {
        const { page, errors } = await openWheel({ width, height });
        try {
            await assertFits(page, ["#wheelCanvas", "#spinBtn", "#quickNameInput", "#clearBtn", "#wheelSettingsTab"]);
            await page.locator("#pasteNamesBtn").click();
            await page.locator("#pasteNamesInput").fill(Array.from({ length: 120 }, (_, index) => `طالب ${index + 1}`).join("\n"));
            await page.locator("#confirmPasteNames").click();
            await page.waitForFunction(() => document.querySelector("#participantCount").textContent === "120");
            await assertFits(page, ["#wheelCanvas", "#spinBtn", "#clearBtn"]);
            await page.locator("#virtualList").evaluate((list) => { list.scrollTop = list.scrollHeight; });
            await page.locator(".name-row__name").filter({ hasText: /^طالب 120$/ }).waitFor();
            await page.locator("#wheelSettingsTab").click();
            assert.equal(await page.locator("#resultsPage").isVisible(), false);
            await assertFits(page, ["#autoExclude", "#soundEnabled", "#spinDuration", "#autoSpinDelay"]);
            await page.locator("#wheelSettingsTab").press("Home");
            assert.equal(await page.locator("#resultsPage").isVisible(), true);
            await page.screenshot({ path: `storage/framework/testing/wheel/desktop-${width}.png` });
            assert.deepEqual(errors, []);
        } finally { await page.close(); }
    });
}

for (const [width, height] of [[390, 844], [320, 568], [768, 1024]]) {
    test(`compact ${width}×${height} supports adding, spinning and reviewing results`, async () => {
        const { page, errors } = await openWheel({ width, height });
        try {
            await assertFits(page, ["#wheelCanvas", "#spinBtn", "#mobileNamesBtn"]);
            assert.equal(await page.locator("#namesPanel").isVisible(), false);
            await page.locator("#emptyStageNamesBtn").click();
            await page.locator("#quickNameInput").fill("سارة");
            await page.locator("#quickNameInput").press("Enter");
            await page.locator("#quickNameInput").fill("أحمد");
            await page.locator("#quickAddNameBtn").click();
            await assertFits(page, ["#quickNameInput"]);
            await page.locator("#clearBtn").scrollIntoViewIfNeeded();
            await assertFits(page, ["#clearBtn"]);
            await page.screenshot({ path: `storage/framework/testing/wheel/mobile-names-${width}.png` });
            await page.locator('[data-wheel-view="results"]').click();
            await page.locator("#wheelSettingsTab").click();
            await page.locator("#spinDuration").selectOption("3");
            await page.locator('[data-wheel-view="wheel"]').click();
            await page.locator("#spinBtn").click();
            await page.locator("#celebration.is-show").waitFor({ timeout: 10000 });
            await page.locator("#keepCelebrationWinnerBtn").click();
            await page.locator('[data-wheel-view="results"]').click();
            await page.locator("#wheelResultsTab").click();
            assert.equal(await page.locator("#winnersList li").count(), 1);
            const download = page.waitForEvent("download");
            await page.locator("#exportResultsBtn").click();
            assert.equal((await download).suggestedFilename(), "wheel-results.csv");
            await page.locator("#guestSaveBtn").click();
            assert.equal(await page.locator("#guestSaveDialog").isVisible(), true);
            await page.locator('#guestSaveDialog button').click();
            await page.reload({ waitUntil: "networkidle" });
            await page.locator('[data-wheel-view="results"]').click();
            assert.equal(await page.locator("#winnersList li").count(), 1);
            await page.locator("#mobileNamesBtn").click();
            assert.equal(await page.locator("#participantCount").textContent(), "2");
            await page.locator('[data-wheel-view="wheel"]').click();
            await page.screenshot({ path: `storage/framework/testing/wheel/mobile-wheel-${width}.png` });
            assert.deepEqual(errors, []);
        } finally { await page.close(); }
    });
}

test("fullscreen keeps the winner decision visible and locks edits during a spin", async () => {
    const { page, errors } = await openWheel({ width: 1366, height: 768 });
    try {
        await page.locator("#quickNameInput").fill("سارة");
        await page.locator("#quickAddNameBtn").click();
        await page.locator("#wheelSettingsTab").click();
        await page.locator("#spinDuration").selectOption("3");
        await page.locator("#toolbarFullscreenBtn").click();
        await page.waitForFunction(() => document.fullscreenElement?.id === "wheelStage");
        await page.locator("#spinBtn").click();
        assert.equal(await page.locator("#quickAddNameBtn").isDisabled(), true);
        await page.locator("#celebration.is-show").waitFor({ timeout: 10000 });
        assert.equal(await page.locator("#wheelStage #celebration").count(), 1);
        await page.locator("#keepCelebrationWinnerBtn").press("Tab");
        assert.equal(await page.evaluate(() => document.activeElement.id), "celebrationCloseBtn");
        await page.locator("#keepCelebrationWinnerBtn").click();
        await page.locator("#exitStageFullscreenBtn").click();
        await page.waitForFunction(() => !document.fullscreenElement);
        assert.equal(await page.locator("#sideResultsCount").textContent(), "1");
        assert.deepEqual(errors, []);
    } finally { await page.close(); }
});

if (process.env.WHEEL_TEST_TEACHERS) {
    for (const fixture of ["teacher", "competition"]) {
        for (const [width, height] of [[1366, 768], [1024, 600], [390, 844]]) {
            test(`${fixture} workspace at ${width}×${height} keeps names and saved work accessible`, async () => {
                const page = await browser.newPage({ viewport: { width, height }, reducedMotion: "reduce" });
                const errors = [];
                page.on("pageerror", (error) => errors.push(error.message));
                try {
                    const html = await readFile(`storage/framework/testing/wheel/${fixture}.html`, "utf8");
                    await page.route(baseUrl, (route) => route.fulfill({ contentType: "text/html", body: html }));
                    await page.route("**/teacher/classrooms**", (route) => route.fulfill({ json: { data: [], links: { next: null }, meta: { current_page: 1, last_page: 1 } } }));
                    await page.route("**/competitions?**", (route) => route.fulfill({ json: { data: [], links: { next: null }, meta: { current_page: 1, last_page: 1 } } }));
                    await page.goto(baseUrl, { waitUntil: "networkidle" });
                    if (width < 1024) await page.locator("#mobileNamesBtn").click();
                    await assertFits(page, ["#classroomSelect", "#quickNameInput", "#clearBtn", "#openSavedWorksBtn"]);
                    await page.locator("#openSavedWorksBtn").click();
                    assert.equal(await page.locator("#teacherWorkspaceDialog").isVisible(), true);
                    assert.equal(await page.locator("#competitionsBrowser").isVisible(), true);
                    await page.keyboard.press("Escape");
                    if (fixture === "competition") {
                        await page.locator("#saveCurrentSessionBtn").click();
                        assert.equal(await page.locator("#createCompetitionDialog").isVisible(), false);
                    }
                    await page.screenshot({ path: `storage/framework/testing/wheel/${fixture}-${width}.png` });
                    assert.deepEqual(errors, []);
                } finally { await page.close(); }
            });
        }
    }
}
