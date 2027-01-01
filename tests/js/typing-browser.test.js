import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { spawn, spawnSync } from "node:child_process";
import { mkdir, mkdtemp, writeFile } from "node:fs/promises";
import path from "node:path";
import { createRequire } from "node:module";

const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT_MODULE_PATH || "playwright");
const baseUrl = "http://127.0.0.1:8017";
const artifacts = path.resolve("storage/framework/testing/typing");
let browser, server, fixtures, teacherContext;
const errors = [];
before(async () => {
  await mkdir(artifacts, { recursive: true });
  const temporary = await mkdtemp(path.join(artifacts, "run-"));
  const database = path.join(temporary, "browser.sqlite");
  await writeFile(database, "");
  const env = { ...process.env, APP_ENV: "testing", APP_URL: baseUrl, APP_DEBUG: "false", DEBUGBAR_ENABLED: "false",
    DB_CONNECTION: "sqlite", DB_DATABASE: database, CACHE_STORE: "array", SESSION_DRIVER: "file",
    SESSION_COOKIE: "typing_browser_test", SESSION_SECURE_COOKIE: "false", QUEUE_CONNECTION: "sync", MAIL_MAILER: "array" };
  for (const command of [["artisan", "migrate", "--force", "--no-interaction"], ["artisan", "db:seed", "--class=TypingChallengeSeeder", "--force", "--no-interaction"]]) {
    const result = spawnSync("php", command, { env, encoding: "utf8", windowsHide: true });
    assert.equal(result.status, 0, result.stdout + result.stderr);
    const match = result.stdout.match(/TYPING_FIXTURES_JSON:(.+)/);
    if (match) fixtures = JSON.parse(match[1]);
  }
  server = spawn("php", ["-S", "127.0.0.1:8017", path.resolve("vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php")], {
    cwd: path.resolve("public"), env, windowsHide: true, stdio: ["ignore", "ignore", "ignore"],
  });
  for (let attempt = 0; attempt < 60; attempt++) {
    try { const response = await fetch(baseUrl + "/up"); if (response.ok) break; } catch {}
    await new Promise((resolve) => setTimeout(resolve, 200));
  }
  browser = await chromium.launch({ headless: true, ...(process.env.BROWSER_EXECUTABLE_PATH ? { executablePath: process.env.BROWSER_EXECUTABLE_PATH } : { channel: "msedge" }) });
  teacherContext = await context();
  const page = await teacherContext.newPage();
  await page.goto(baseUrl + "/login");
  await page.locator('[name="email"]').fill(fixtures.email);
  await page.locator('[name="password"]').fill("password");
  await Promise.all([page.waitForURL("**/dashboard"), page.locator('form[action$="/login"] button[type="submit"]').click()]);
  await page.close();
}, { timeout: 60000 });
after(async () => { await browser?.close(); server?.kill(); });

async function context(viewport = { width: 1366, height: 900 }) {
  const ctx = await browser.newContext({ viewport, reducedMotion: "reduce" });
  await ctx.route(/^https:\/\//, (route) => route.abort());
  ctx.on("page", (page) => { page.setDefaultTimeout(15000); page.on("pageerror", (error) => errors.push(error.message)); });
  return ctx;
}

async function enterCourse(ctx, mode="name", student=0) {
  const page=await ctx.newPage(), room=fixtures.rooms[mode];
  await page.goto(baseUrl+"/typing/play/"+room.room);
  await page.locator('[data-play-ready="true"]').waitFor();
  await page.locator('[name="participant_id"]').selectOption(String(room.students[student].id));
  if (mode==="password") await page.locator('[name="password"]').fill(room.students[student].code);
  await page.locator("[data-play-join-form] button[type=submit]").click();
  await page.locator("[data-play-capture]:enabled").waitFor({state:"visible"});
  return page;
}
async function finishPassage(page,text) {
  await page.locator("[data-play-capture]").pressSequentially(text,{delay:45});
  await page.locator("[data-play-summary]").waitFor({state:"visible"});
}
for (const [width,height] of [[320,568],[390,844],[768,1024],[844,390],[1024,600],[1366,900],[1920,1080]]) {
  test(`focused trainer fits ${width}x${height}`,async()=>{
    const ctx=await context({width,height}), page=await ctx.newPage();
    try {
      await page.goto(baseUrl+"/tools/typing-trainer");
      await page.locator('[data-studio-ready="true"]').waitFor();
      assert.equal(await page.locator("header [data-tool-brand]").count(),1);
      assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
      await page.locator("[data-typing-start]").click();
      await page.locator("[data-typing-practice]").waitFor({state:"visible"});
      if (width<640) {
        const box=await page.locator("[data-typing-text]").boundingBox();
        assert.ok(box.y+30<height);
      }
      await page.screenshot({path:path.join(artifacts,`course-trainer-${width}.png`)});
    } finally {await ctx.close();}
  });
}
test("teacher creates a complete course in one form and exports Excel passwords",async()=>{
  const page=await teacherContext.newPage();
  try {
    await page.goto(baseUrl+"/teacher/typing/create?classroom="+fixtures.classroom);
    await page.locator('[name="title"]').fill("مسار البيت الجديد");
    await page.locator('[name="language"]').selectOption("en");
    await page.locator('[name="access_mode"][value="password"]').check();
    assert.equal(await page.locator('[data-course-preview="en"] li').count(),2);
    await page.screenshot({path:path.join(artifacts,"course-create.png"),fullPage:true});
    await Promise.all([page.waitForURL(/\/teacher\/typing\/\d+$/),page.locator("form[data-typing-create] button[type=submit]").click()]);
    assert.equal(await page.locator("tbody tr").count(),3);
    const calls=[];page.on("request",r=>{if(["xhr","fetch"].includes(r.resourceType()))calls.push(r.url());});
    await page.waitForTimeout(3500);
    assert.deepEqual(calls,[]);
    const download=page.waitForEvent("download");
    await page.getByRole("link",{name:"تنزيل Excel للطلاب وكلمات المرور"}).click();
    const file=await download;assert.match(file.suggestedFilename(),/\.xlsx$/);
    await file.saveAs(path.join(artifacts,"student-passwords.xlsx"));
    await page.screenshot({path:path.join(artifacts,"course-teacher.png"),fullPage:true});
    await page.getByRole("link",{name:"كلمات المرور وبطاقات الدخول"}).click();
    assert.equal(await page.locator("[data-student-code]").count(),3);
    await page.emulateMedia({media:"print"});
    await page.screenshot({path:path.join(artifacts,"course-cards.png"),fullPage:true});
  } finally {await page.close();}
});
test("name entry starts immediately without requests while idle or typing and completes the course",async()=>{
  const ctx=await context(), page=await enterCourse(ctx,"name",0);
  try {
    const calls=[];page.on("request",r=>{if(["xhr","fetch"].includes(r.resourceType()))calls.push(r.url());});
    await page.waitForTimeout(3500);
    await page.locator("[data-play-capture]").pressSequentially("hello ",{delay:50});
    assert.equal(await page.locator("[data-play-capture]").inputValue(),"hello ");
    await page.waitForTimeout(2500);
    assert.deepEqual(calls,[]);
    await finishPassage(page,"world");
    assert.equal(calls.length,1);assert.match(calls[0],/\/complete$/);
    assert.match(await page.locator("[data-summary-text]").textContent(),/1 من 2/);
    await page.locator("[data-play-next]").click();
    await page.locator("[data-play-capture]:enabled").waitFor({state:"visible"});
    assert.equal(await page.locator("[data-play-capture]").inputValue(),"");
    await finishPassage(page,"go on");
    assert.match(await page.locator("[data-summary-title]").textContent(),/أكملت المسار/);
    await page.reload();
    await page.locator('[data-play-ready="true"]').waitFor();
    assert.equal(await page.locator("[data-play-next]").isVisible(),false);
    await page.screenshot({path:path.join(artifacts,"course-finished.png")});
  } finally {await ctx.close();}
});
test("password course restores local unfinished text after reload and retries offline completion",async()=>{
  const ctx=await context({width:390,height:844}), page=await enterCourse(ctx,"password",0);
  try {
    await page.locator("[data-play-capture]").pressSequentially("hello ",{delay:40});
    await page.reload();
    await page.locator("[data-play-capture]:enabled").waitFor({state:"visible"});
    assert.equal(await page.locator("[data-play-progress]").textContent(),"55%");
    assert.equal(await page.locator("[data-play-capture]").inputValue(),"hello ");
    await ctx.setOffline(true);
    await page.locator("[data-play-capture]").pressSequentially("world",{delay:40});
    await page.locator("[data-play-save]:enabled").waitFor({state:"visible"});
    await ctx.setOffline(false);
    await page.locator("[data-play-save]").click();
    await page.locator("[data-play-summary]").waitFor({state:"visible"});
    assert.match(await page.locator("[data-summary-text]").textContent(),/1 من 2/);
  } finally {await ctx.close();}
});
test("Arabic course works on mobile and fullscreen preserves writing",async()=>{
  const ctx=await context({width:390,height:844}), page=await enterCourse(ctx,"arabic",0);
  try {
    assert.equal(await page.locator("[data-play-text]").getAttribute("dir"),"rtl");
    await page.locator("[data-studio-fullscreen]").click();
    await page.waitForFunction(()=>Boolean(document.fullscreenElement));
    await page.locator("[data-play-sound]").click();
    assert.equal(await page.locator("[data-play-sound]").getAttribute("aria-pressed"),"true");
    await page.locator("[data-studio-fullscreen]").click();
    await page.locator("[data-play-capture]").focus();
    await page.keyboard.insertText("ت ");
    assert.equal(await page.locator("[data-play-capture]").inputValue(),"ت ");
    assert.equal(await page.locator("[data-play-capture]").getAttribute("dir"),"rtl");
    await page.screenshot({path:path.join(artifacts,"course-arabic-mobile.png")});
    await finishPassage(page,"ن");
    assert.equal(await page.locator("[data-summary-accuracy]").textContent(),"100%");
  } finally {await ctx.close();}
});
test("typing box displays mistakes and correction without losing scored errors",async()=>{
  const ctx=await context(), page=await enterCourse(ctx,"name",1);
  try {
    const capture=page.locator("[data-play-capture]");
    await capture.pressSequentially("hex");
    assert.equal(await capture.inputValue(),"hex");
    assert.equal(await capture.getAttribute("aria-invalid"),"true");
    assert.equal(await page.locator("[data-play-errors]").textContent(),"1");
    await page.reload();
    await page.locator('[data-play-ready="true"]').waitFor();
    assert.equal(await capture.inputValue(),"hex");
    await capture.press("Backspace");
    assert.equal(await capture.inputValue(),"he");
    await page.keyboard.insertText("l");
    assert.equal(await capture.inputValue(),"hel");
    await capture.pressSequentially("x");
    assert.equal(await capture.inputValue(),"helx");
    await page.keyboard.insertText("lo ");
    assert.equal(await capture.inputValue(),"hello ");
    assert.equal(await capture.getAttribute("aria-invalid"),"false");
    assert.equal(await page.locator("[data-play-errors]").textContent(),"2");
    await page.screenshot({path:path.join(artifacts,"course-visible-writing.png")});
    await finishPassage(page,"world");
    assert.match(await page.locator("[data-summary-accuracy]").textContent(),/84\.6/);
  } finally {await ctx.close();}
});

test("small teacher form keeps all fields accessible",async()=>{
  const ctx=await context({width:320,height:568});
  await ctx.addCookies(await teacherContext.cookies());
  const page=await ctx.newPage();
  try {
    await page.goto(baseUrl+"/teacher/typing/create");
    assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
    await page.locator("[data-local-date=opens_at]").fill("2027-01-01T08:00");
    await page.locator("[data-local-date=closes_at]").fill("2027-01-02T08:00");
    await page.locator("button[type=submit]").scrollIntoViewIfNeeded();
    await page.screenshot({path:path.join(artifacts,"course-create-mobile.png")});
  } finally {await ctx.close();}
});
test("course guide index and completion work across screen sizes without losing typing",async()=>{
  const ctx=await context(), page=await ctx.newPage();
  try {
    await page.goto(baseUrl+"/typing/play/"+fixtures.rooms.name.room);
    await page.locator('[data-play-ready="true"]').waitFor();
    for (const [width,height] of [[320,568],[768,1024],[1366,900]]) {
      await page.setViewportSize({width,height});
      assert.equal(await page.locator('[data-play-join] img').evaluate(image=>image.complete && image.naturalWidth>0),true);
      assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
      await page.screenshot({path:path.join(artifacts,`course-guide-${width}.png`)});
    }
    await page.locator('[name="participant_id"]').selectOption(String(fixtures.rooms.name.students[2].id));
    await page.locator('[data-play-join-form] button[type=submit]').click();
    const capture=page.locator('[data-play-capture]');
    await page.locator('[data-play-capture]:enabled').waitFor();
    await capture.pressSequentially('he');
    const calls=[];page.on('request',r=>{if(['xhr','fetch'].includes(r.resourceType()))calls.push(r.url());});
    await page.locator('[data-play-practice] [data-play-help]').click();
    assert.equal(await page.locator('[data-play-help-dialog]').evaluate(dialog=>dialog.open),true);
    assert.equal(await page.locator('[data-help-timer]').isVisible(),true);
    for (const [width,height] of [[320,568],[1366,900]]) {
      await page.setViewportSize({width,height});
      const dialog=page.locator('[data-play-help-dialog]');
      assert.equal(await dialog.evaluate(element=>element.scrollWidth<=element.clientWidth),true);
      await page.screenshot({path:path.join(artifacts,`course-help-${width}.png`)});
    }
    await page.keyboard.press('Escape');
    assert.equal(await capture.evaluate(element=>element===document.activeElement),true);
    assert.equal(await capture.inputValue(),'he');
    await page.locator('[data-play-show-index]').first().click();
    assert.equal(await page.locator('[data-course-step="0"]').getAttribute('aria-current'),'step');
    assert.equal(await page.locator('[data-course-step="1"] [data-step-status]').textContent(),'لم تبدأ بعد');
    assert.deepEqual(calls,[]);
    await finishPassage(page,'llo world');
    assert.equal(await page.locator('[data-index-progress]').getAttribute('value'),'1');
    assert.equal(await page.locator('[data-course-step="0"]').getAttribute('data-status'),'completed');
    assert.equal(await page.locator('[data-course-step="1"]').getAttribute('data-status'),'next');
    assert.equal(await page.locator('[data-summary-title]').evaluate(element=>element===document.activeElement),true);
    await page.locator('[data-play-next]').click();
    await page.locator('[data-play-capture]:enabled').waitFor();
    await finishPassage(page,'go on');
    assert.equal(await page.locator('[data-play-summary]').evaluate(element=>element.classList.contains('is-finished')),true);
    assert.equal(await page.locator('[data-summary-accuracy]').textContent(),'100%');
    assert.match(await page.locator('[data-summary-fourth]').textContent(),/^#\d+$/);
    assert.equal(await page.locator('[data-play-next]').isVisible(),false);
    await page.reload();
    await page.locator('[data-play-ready="true"]').waitFor();
    assert.equal(await page.locator('[data-course-step][data-status="completed"]').count(),2);
    for (const [width,height] of [[320,568],[768,1024],[1366,900]]) {
      await page.setViewportSize({width,height});
      await page.locator('[data-summary-title]').scrollIntoViewIfNeeded();
      assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
      await page.screenshot({path:path.join(artifacts,`course-achievement-${width}.png`)});
    }
  } finally {await ctx.close();}
});

test("course pages finish without JavaScript exceptions",()=>assert.deepEqual(errors,[]));
