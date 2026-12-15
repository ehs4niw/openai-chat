const { login, id, routes, chromium } = require("./capture.cjs"),
  fs = require("fs"),
  assert = require("node:assert/strict");
const stamp = Date.now().toString().slice(-7);
const selected = new RegExp(process.argv[2] || ".");
const panel = (t) => "?spinach_panel=1&sn_tab=" + t;
const post = async (p, selector) => {
  await Promise.all([
    p.waitForNavigation({ waitUntil: "domcontentloaded", timeout: 25000 }),
    p.locator(selector).first().click(),
  ]);
  await p.waitForLoadState("load");
};
const form = (action) => 'form:has(input[value="' + action + '"])';
const results = [];
async function run() {
  const b = await chromium.launch({
    executablePath: process.env.CHROMIUM || "/usr/bin/chromium",
    args: ["--no-sandbox", "--disable-gpu"],
  });
  const sessions = {};
  async function page(role = "guest") {
    sessions[role] ??= login(b, role);
    const p = await (await sessions[role]).newPage();
    p.setDefaultTimeout(10000);
    p.on("pageerror", (e) => {
      console.error("JS", e.message);
      process.exitCode = 1;
    });
    return p;
  }
  async function test(name, role, cb) {
    if (!selected.test(name)) return;
    let p;
    try {
      p = await page(role);
      await cb(p);
      results.push([name, "PASS"]);
      console.log("PASS", name);
    } catch (e) {
      results.push([name, "FAIL"]);
      console.error(
        "FAIL",
        name,
        String(e).slice(0, 450),
        p?.url().split("?")[0],
        await p
          ?.locator("body")
          .innerText()
          .then((s) => s.slice(-260))
          .catch(() => ""),
      );
      process.exitCode = 1;
    } finally {
      await p?.close();
    }
  }
  await test("login-form", "guest", async (p) => {
    await p.setViewportSize({ width: 390, height: 820 });
    await p.goto("?" + routes.A25[1]);
    await p.fill("#spinach-log", "qastudent");
    await p.fill("#spinach-pwd", fs.readFileSync("pwd", "utf8").trim());
    await post(p, "form:has(#spinach-log) button[type=submit]");
    await p.reload();
    assert((await p.context().cookies()).some((c) => c.name.includes("wordpress_logged_in")));
    assert(await p.locator(".sn-student-layout").count());
  });
  for (const kind of ["course", "package"]) {
    await test("draft-" + kind, "admin", async (p) => {
      const name = "پیش‌نویس " + kind + " " + stamp;
      await p.goto(panel("manage-courses") + "&new=1&sn_kind=" + kind);
      await p.fill("[name=title]", name);
      assert(await p.isChecked("[name=sn_kind][value=" + kind + "]"));
      await p.click('[data-sn-step="1"]');
      if (kind === "package") {
        await p.selectOption('[name="sn_package_courses[]"]', String(id.course));
      } else {
        const title = p.locator('[name$="[title]"]:visible').first();
        await title.fill("درس " + stamp);
        await p.locator('[name$="[chapter]"]:visible').first().fill("فصل اول");
        await p.locator('[name$="[video]"]:visible').first().fill("https://example.org/test.webm");
      }
      await p.click('[data-sn-step="2"]');
      await p.fill("[name=price]", "100200");
      await post(p, "button[name=status][value=draft]");
      if (!(await p.locator("[data-sn-product-editor]").count())) {
        const link = await p
          .locator('a[href*="edit="]')
          .evaluateAll(
            (nodes, name) => nodes.find((n) => n.parentElement.parentElement.textContent.includes(name))?.href,
            name,
          );
        assert(link, "no draft edit link");
        await p.goto(link);
      }
      await p.reload();
      assert.equal(await p.inputValue("[name=title]"), name);
      assert.equal(await p.inputValue("[name=sn_kind]:checked"), kind);
      assert.equal(Number(await p.inputValue("[name=price]")), 100200);
      await p.click('[data-sn-step="1"]');
      if (kind === "package") assert.equal(await p.inputValue('[name="sn_package_courses[]"]'), String(id.course));
      else assert.equal(await p.locator('[name$="[title]"]').first().inputValue(), "درس " + stamp);
      await p.goto("?" + routes.F01[1]);
      assert(!(await p.innerText(".sn-listing-grid")).includes(name));
    });
  }
  await test("assignment", "admin", async (p) => {
    const title = "آزمون جامع زیست " + stamp;
    await p.goto("?" + routes.N20[1]);
    await p.fill("[name=exam_title]", title);
    await p.selectOption("select[name=grade]", { label: "دوازدهم" });
    await p.selectOption("select[name=lesson]", { label: "زیست‌شناسی" });
    await p.fill("[name=count]", "4");
    await post(p, "[value=spinach_build_exam]");
    const exam = await p.inputValue("#sn-assign-form [name=exam_id]");
    assert(+exam > 0);
    await p.check('#sn-assign-form [name="students[]"][value="' + id.student + '"]');
    await p.fill("[name=start_date]", new Date(Date.now() + 172800000).toISOString().slice(0, 10));
    await p.fill("[name=start_time]", "10:30");
    await p.check("#sn-assign-form [name=active]");
    await post(p, "#sn-assign-form .sn-assign-actions button");
    const q = await page("student");
    await q.goto("?" + routes.A15[1]);
    assert((await q.textContent("#sn-assigned-" + exam)).includes(title));
    await q.goto("?" + routes.N19[1]);
    assert((await q.innerText(".sn-exam-center-layout aside")).includes("آزمون جامع زیست"));
    const unrelated = await page("unassigned");
    await unrelated.goto("?" + routes.A15[1]);
    assert.equal(await unrelated.locator("#sn-assigned-" + exam).count(), 0);
    await q.close();
    await unrelated.close();
  });
  await test("resources", "admin", async (p) => {
    await p.goto("?" + routes.A01[1]);
    const category = '.sn-facet-edit:has([name=facet][value=category]):has([name=term_id][value="0"])';
    const label = "تکمیلی " + stamp;
    await p.fill(category + " [name=name]", label);
    await post(p, category + " [value=save]");
    await p.reload();
    assert(await p.locator('[name=name][value="' + label + '"]').count());
    await p.goto("?" + routes.F08[1]);
    await p.locator(".sn-center-card").nth(4).click();
    await post(p, "[data-sn-resource-picker] button[type=submit]");
    const name = "جزوه آزمایشی " + stamp;
    await p.fill("#sn-resource-form [name=title]", name);
    const grades = '[name="sn_facet_grade[]"]';
    await p.locator(".sn-facet-field:has(" + grades + ") summary").click();
    for (let i = 0; i < 2; i++) await p.locator(grades).nth(i).check();
    await p.locator(".sn-facet-field:has(" + grades + ") summary").click();
    await p.locator('.sn-facet-field:has([name="sn_facet_category[]"]) summary').click();
    await p.locator(".sn-facet-options label").filter({ hasText: label }).click();
    await p.setInputFiles("[name=resource_pdf]", "wordpress/wp-content/uploads/test.pdf");
    await p.setInputFiles('[name="sn_cover[]"]', "media/02-1.png");
    await post(p, "#sn-resource-form button.sn-workspace-primary");
    await p.reload();
    assert.equal(await p.inputValue("#sn-resource-form [name=title]"), name);
    assert.equal(await p.locator(grades + ":checked").count(), 2);
    assert.equal(await p.locator('[name="sn_facet_category[]"]:checked').count(), 1);
    assert.equal(await p.inputValue("#sn-resource-form [name=status]"), "draft");
    const saved = await p.locator('#sn-resource-form a[href$=".pdf"]').getAttribute("href");
    assert((await p.request.get(saved)).ok());
    const guest = await page("guest");
    await guest.goto("?" + routes.A10[1]);
    assert(!(await guest.innerText("body")).includes(name));
    await guest.close();
  });
  await test("panel-menu", "student", async (p) => {
    for (const width of [390, 360]) {
      await p.setViewportSize({ width, height: 820 });
      await p.goto("?" + routes.N01[1]);
      await p.click(".sn-panel-menu-toggle");
      assert(await p.isVisible("dialog.sn-mobile-drawer[open]"));
      await p.keyboard.press("Escape");
      await p.waitForSelector("dialog.sn-mobile-drawer", { state: "hidden" });
    }
  });
  await test("class-filter", "admin", async (p) => {
    await p.goto("?" + routes.F09[1]);
    await p.selectOption("[data-sn-class-teacher]", String(id.teacher));
    const visible = "[data-sn-class-row]:visible";
    assert((await p.locator(visible).count()) > 0);
    await p.selectOption("[data-sn-class-state]", "on");
    assert(await p.locator(visible).evaluateAll((nodes) => nodes.every((n) => n.dataset.state === "on")));
    await p.fill("[data-sn-class-filter]", "کوچکترین عنوان ناموجود");
    assert.equal(await p.locator(visible).count(), 0);
    assert(await p.isVisible("[data-sn-class-empty]"));
  });
  await test("reader", "guest", async (p) => {
    await p.goto("?" + routes.N18[1]);
    await p.waitForSelector("[data-reader-ready]", { timeout: 15000 });
    assert(
      await p
        .locator(".sn-reader-sheet canvas")
        .first()
        .evaluate(
          (c) =>
            c.width > 200 &&
            c
              .getContext("2d")
              .getImageData(0, 0, c.width, c.height)
              .data.some((v, i) => i % 4 === 0 && v < 160),
        ),
    );
    await p.click('[data-do="notes"]');
    await p.fill(".sn-reader-note textarea", stamp);
    await p.click('[data-do="mark"]');
    await p.click('[data-do="plus"]');
    await p.waitForTimeout(300);
    await p.click('[data-do="pen"]');
    const area = await p.locator(".sn-reader-sheet").boundingBox();
    await p.mouse.move(area.x + 30, area.y + 30);
    await p.mouse.down();
    await p.mouse.move(area.x + 90, area.y + 80, { steps: 5 });
    await p.mouse.up();
    await p.reload();
    await p.waitForSelector("[data-reader-ready]");
    assert.equal(await p.inputValue(".sn-reader-note textarea"), stamp);
    assert(
      await p
        .locator(".sn-reader-sheet canvas")
        .last()
        .evaluate((c) =>
          c
            .getContext("2d")
            .getImageData(0, 0, c.width, c.height)
            .data.some((v) => v > 0),
        ),
    );
    assert.equal(await p.getAttribute('[data-do="mark"]', "aria-pressed"), "true");
    await p.click('[data-do="undo"]');
  });
  await test("tabs", "guest", async (p) => {
    for (const key of ["F03", "A05"]) {
      await p.goto("?" + routes[key][1]);
      const tabs = p.locator("[data-sn-course-tabs] a");
      assert((await tabs.count()) >= 3);
      for (const el of await tabs.all()) {
        const href = await el.getAttribute("href");
        await el.click();
        assert(await p.locator(href).isVisible(), href);
      }
    }
  });
  await test("notebook", "student", async (p) => {
    const msg = "خلاصه زیست " + stamp;
    await p.goto("?" + routes.N12[1]);
    const selector = form("spinach_add_note_entry");
    await p.fill(selector + " [name=title]", msg);
    await p.fill(selector + " [name=body]", "مرور فصل انتقال اطلاعات");
    const sample = "wordpress/wp-content/uploads/test.pdf";
    await p.setInputFiles("[name=report_card]", sample);
    await post(p, selector + " button");
    await p.reload();
    const record = p.locator(".sn-note-record").filter({ hasText: msg });
    const download = await record.locator(".sn-note-download").getAttribute("href");
    const result = await p.request.get(download);
    assert.equal(result.status(), 200);
    assert.deepEqual(await result.body(), fs.readFileSync(sample));
    const other = await page("unassigned");
    await other.goto("?" + routes.N12[1]);
    assert.equal(await other.locator(".sn-note-record").filter({ hasText: msg }).count(), 0);
    assert.equal((await other.request.get(download)).status(), 403);
    await other.close();
    const payload = await p
      .locator(selector)
      .evaluate((f) => Object.fromEntries([...new FormData(f)].filter(([n]) => n !== "report_card")));
    const invalid = await p.request.post("/wp-admin/admin-post.php", {
      multipart: {
        ...payload,
        title: "invalid",
        report_card: { name: "bad.pdf", mimeType: "application/pdf", buffer: Buffer.from("incorrect") },
      },
    });
    assert.equal(invalid.status(), 400);
  });
  await test("planner", "student", async (p) => {
    const label = "مرور فصل سوم " + stamp;
    await p.goto("?" + routes.N24[1]);
    const selector = "form:has([name=task])";
    if (!(await p.isVisible(selector))) await p.click("details:has([name=task]) summary");
    await p.fill(selector + " [name=task]", label);
    await p.fill(selector + " [name=subject]", "زیست‌شناسی");
    await p.fill(selector + " [name=target_minutes]", "25");
    await post(p, selector + " button");
    const target = '.sn-planner-task:has-text("' + label + '")';
    await post(p, target);
    await p.reload();
    assert.equal(await p.getAttribute(target, "aria-pressed"), "true");
  });
  await test("quiz", "student", async (p) => {
    for (const [i, lesson] of ["ریاضی", "فیزیک", "شیمی", "زیست‌شناسی"].entries()) {
      await p.goto("?" + routes.N09[1]);
      await p.selectOption("select[name=grade]", { label: "دوازدهم" });
      await p.selectOption("select[name=lesson]", { label: lesson });
      await p.fill("[name=count]", "4");
      await post(p, "[value=spinach_create_quiz]");
      for (let j = 0; j < 4; j++) await p.check('[name="answer[' + j + ']"][value="' + (j <= i ? 0 : 1) + '"]');
      await post(p, form("spinach_grade_quiz") + " button");
      await p.goto("?" + routes.N02[1]);
      assert((await p.textContent(".sn-report-history")).includes(lesson));
    }
  });
  await test("family", "parent", async (p) => {
    await p.goto("?" + routes.N14[1] + "&child=" + id.other);
    assert.equal(await p.innerText(".sn-family .sn-parent-profile h2"), "آرمان رضایی");
    assert((await p.innerText("#sn-family-results")).includes("زیست‌شناسی"));
  });
  await test("booking", "student", async (p) => {
    await p.goto("?" + routes.N25[1]);
    const choice = p.locator("[data-booking-date][open] label").first();
    await choice.click();
    assert.equal(await p.locator('[name="slots[]"]:checked').count(), 1);
    const time = await p.locator('[name="slots[]"]:checked').inputValue();
    await p.fill("[name=request]", "جلسه معارفه " + stamp);
    await post(p, "[data-booking-submit]");
    const a = await page("advisor");
    await a.goto("?" + routes.N26[1]);
    const group = 'form:has([name=proposal_choice][value="' + time + '"])';
    await a
      .locator(group + " [name=proposal_choice]")
      .first()
      .check();
    await a
      .locator(group + " summary")
      .first()
      .click();
    const url = "https://example.org/meeting-" + stamp;
    await a
      .locator(group + " [name=meeting_url]")
      .first()
      .fill(url);
    await post(a, group + " button");
    await a.reload();
    assert(await a.locator('a[href="' + url + '"]').count());
    await a.close();
  });
  await test("store", "guest", async (p) => {
    await p.goto("?sn_catalog=shop");
    assert.equal(await p.locator(".sn-listing-card").count(), 4);
    for (const width of [1440, 1280, 768, 390, 360]) {
      await p.setViewportSize({ width, height: 830 });
      if (width <= 850) {
        await p.click(".sn-filter-open");
        await p.keyboard.press("Escape");
        assert(!(await p.isVisible("#sn-store-filters")));
        await p.click(".sn-filter-open");
      }
      for (const t of ["book", "package"]) await p.check('input[value="' + t + '"][name="sp_type[]"]');
      await post(p, "#sn-filter-form button");
      assert.equal(await p.locator(".sn-listing-card").count(), 2);
      assert.equal(await p.locator('input[name="sp_type[]"]:checked').count(), 2);
    }
    await p.goto("?spinach_view=school-textbooks");
    await p.click(".sn-filter-open");
    await p.click(".sn-filter-close");
    const file = await p.locator('a[href$=".pdf"]').first().getAttribute("href");
    const pdf = await p.request.get(file);
    assert.equal((await pdf.body()).subarray(0, 4).toString(), "%PDF");
    await p.click(".sn-menu-toggle");
    assert.equal(await p.getAttribute(".sn-menu-toggle", "aria-expanded"), "true");
    await p.keyboard.press("Escape");
  });
  await test("learning", "student", async (p) => {
    await p.goto("?" + routes.F04[1]);
    await p.waitForSelector("video");
    const t = await p
      .locator("video")
      .first()
      .evaluate(async (v) => {
        v.muted = true;
        await v.play();
        await new Promise((r) => setTimeout(r, 800));
        v.pause();
        return v.currentTime;
      });
    assert(t > 0);
    await p.locator("[data-sn-video-time]").nth(1).click();
    await p.waitForFunction(() => document.querySelector("video").currentTime >= 5);
    await p.click("[data-reader-next]");
    await p.click("[data-reader-bookmark]");
    const task = p.locator('[name="lesson_task[]"]').nth(4);
    const previous = await task.isChecked();
    await task.setChecked(!previous);
    await post(p, "[name=save_checklist]");
    await p.reload();
    assert.equal(await task.isChecked(), !previous);
    const finish = form("spinach_finish_lesson") + " button.sn-workspace-primary";
    if (await p.locator(finish).count()) {
      await post(p, finish);
      console.log("Lesson completed this run");
    } else {
      assert((await p.textContent("body")).includes("این جلسه تکمیل شده است"));
      console.log("Previously completed lesson reloaded");
    }
    await p.reload();
    assert((await p.locator(".sn-course-lesson-link[aria-current] .sn-learning-done").count()) > 0);
  });
  await test("restricted", "unassigned", async (p) => {
    await p.goto("?" + routes.F04[1]);
    assert.equal(await p.locator("video").count(), 0);
    assert((await p.innerText("body")).includes("در دسترس نیست"));
    await p.goto("?" + routes.F09[1]);
    assert.equal(await p.locator(".sn-class-table").count(), 0);
    await p.goto(panel("live"));
    assert.equal(await p.locator(".sn-oc-card").count(), 0);
  });
  await test("roster", "admin", async (p) => {
    await p.goto(panel("class-new"));
    const student = p.locator('[name="students[]"][value="' + id.student + '"]');
    for (const mode of ["group", "course"]) {
      await p.click("[data-oc-mode=" + mode + "]");
      const row = p.locator("[data-oc-bulk=" + mode + "]");
      const choice = mode === "course" ? String(id.course) : await student.getAttribute("data-group");
      assert(choice);
      await row.locator("select").selectOption(choice);
      await row.locator("button").click();
      await p.waitForFunction(() => document.querySelector("[data-oc-message]").textContent.includes("افزوده"));
      assert(await student.isChecked());
      await student.uncheck();
    }
  });
  await test("classes", "admin", async (p) => {
    const name = "کلاس بررسی " + stamp;
    await p.goto(panel("class-new"));
    await p.fill("input[name=title]", name);
    await p.fill("input[name=join]", "https://example.org/session-" + stamp);
    await p.fill("input[name=subject]", "زیست");
    await p.selectOption("[name=teacher]", String(id.teacher));
    await p.check('[name="students[]"][value="' + id.student + '"]');
    await post(p, form("sn_oc_save") + " button[type=submit]");
    const row = p.locator("[data-sn-class-row]").filter({ hasText: name });
    await row.waitFor();
    assert.equal(await row.getAttribute("data-state"), "pending");
    const href = await row.locator('a[href*="attendance"]').getAttribute("href");
    const t = await page("teacher"),
      s = await page("student"),
      u = await page("second");
    await u.goto(panel("live"));
    assert.equal(await u.locator(".sn-oc-card").filter({ hasText: name }).count(), 0);
    const forbidden = await u.goto(href.replace("manage-classes", "live"));
    assert.equal(forbidden.status(), 403);
    await s.goto(panel("live"));
    const target = '.sn-oc-card:has-text("' + name + '") ';
    assert.equal(await s.locator(target + ".sn-oc-join").count(), 0);
    await t.goto(panel("live"));
    await post(t, target + form("sn_oc_approve") + " button");
    await post(t, target + form("sn_oc_toggle") + " button");
    await s.reload();
    await s.waitForSelector(target + ".sn-oc-join");
    const payload = await s
      .locator(target + form("sn_oc_join"))
      .evaluate((f) => Object.fromEntries(new FormData(f)));
    const redirect = await s.request.post("/wp-admin/admin-post.php", { form: payload, maxRedirects: 0 });
    assert.equal(redirect.status(), 303);
    assert.equal(redirect.headers().location, "https://example.org/session-" + stamp);
    await t.goto(href.replace("manage-classes", "live"));
    await t.click("[data-oc-all]");
    await t.selectOption("[data-oc-status]", "late");
    await post(t, form("sn_oc_att") + " button:not([type=button])");
    await t.reload();
    assert.equal(await t.inputValue("[data-oc-status]"), "late");
    await t.selectOption("[data-oc-status]", "excused");
    await post(t, form("sn_oc_att") + " button:not([type=button])");
    await s.reload();
    assert((await s.locator(target + "details").textContent()).includes("غیبت موجه"));
    await p.goto(href);
    assert.equal(await p.inputValue("[data-oc-status]"), "excused");
    for (const format of ["xlsx", "csv"]) {
      const download = p.waitForEvent("download");
      await p.click("[name=format][value=" + format + "]");
      await (await download).saveAs("attendance." + format);
    }
    await Promise.all([s.close(), u.close(), t.close()]);
  });
  await test("media", "admin", async (p) => {
    const title = "آزمون کتاب " + stamp;
    await p.goto("?" + routes.A24[1]);
    await p.fill("[name=title]", title);
    await p.click('[data-sn-step="1"]');
    await p.click('[data-sn-media-tab="gallery"]');
    await p.setInputFiles('input[name="sn_cover[]"]', "media/02-1.png");
    await p.click('[data-sn-step="2"]');
    await p.fill("[name=price]", "120000");
    await p.selectOption("select[name=sn_visibility]", "hidden");
    await post(p, "[data-sn-publish]");
    let href = await p
      .locator('a[href*="edit="]')
      .evaluateAll((nodes) => nodes.map((n) => [n.href, n.parentElement.parentElement.textContent]));
    href = href.find((pair) => pair[1].includes(title))?.[0];
    assert(href);
    await p.goto(href);
    assert.equal(await p.inputValue("[name=title]"), title);
    await p.fill("[name=title]", title + " ویرایش");
    await p.click('[data-sn-step="2"]');
    await post(p, "[data-sn-publish]");
    await p.goto(href);
    assert.equal(await p.inputValue("[name=title]"), title + " ویرایش");
    const ids = async (n) =>
      p.locator('input[name="sn_' + n + '_ids[]"]').evaluateAll((ns) => ns.map((e) => e.value));
    for (let i = 0; i < 2; i++) {
      await p.click('[data-sn-step="1"]');
      await p.click("[data-sn-media-tab=samples]");
      for (const k of [6, 7])
        await p.setInputFiles('input[name="sn_samples[]"]', "media/02-" + (k + i * 2) + ".png");
      await p.click("[data-sn-media-tab=gallery]");
      await p.setInputFiles('input[name="sn_gallery[]"]', [
        "media/01-" + (1 + i * 2) + ".png",
        "media/01-" + (2 + i * 2) + ".png",
      ]);
      await post(p, "[name=sn_save_media]");
      await p.reload();
      for (const name of ["sample", "gallery"]) assert.equal((await ids(name)).length, (i + 1) * 2);
    }
    const a = await ids("sample"),
      g = await ids("gallery");
    for (const name of ["gallery", "samples"]) {
      await p.click("[data-sn-media-tab=" + name + "]");
      await p
        .locator("[data-sn-media-panel=" + name + "] [data-sn-up]")
        .nth(1)
        .click();
    }
    await post(p, "[name=sn_save_media]");
    await p.reload();
    assert.deepEqual(await ids("gallery"), [g[1], g[0], ...g.slice(2)]);
    assert.deepEqual(await ids("sample"), [a[1], a[0], ...a.slice(2)]);
    assert.equal(await p.inputValue("[name=sn_visibility]"), "hidden");
    assert.equal(await p.inputValue("[name=price]"), "120000");
    assert((await p.textContent("[data-sn-publish]")).includes("به‌روزرسانی"));
  });
  await test("review", "student", async (p) => {
    await p.goto("?" + routes.F02[1]);
    await p.click(".sn-book-review-panel summary");
    const msg = "بررسی ثبت نظر " + stamp;
    await p.fill("#comment", msg);
    await p.evaluate(() => {
      const r = document.querySelector("#rating");
      if (r) {
        r.value = "4";
        r.dispatchEvent(new Event("change", { bubbles: true }));
      }
    });
    await post(p, "#commentform [type=submit]");
    await p.reload();
    assert((await p.textContent("body")).includes(msg));
  });
  const buyer = process.env.SPINACH_QA_BUYER || "buyer";
  assert(/^buyer[a-z0-9]*$/.test(buyer));
  await test("checkout", buyer, async (p) => {
    for (const k of ["F02", "F03"]) {
      await p.goto("?" + routes[k][1]);
      await post(p, ".single_add_to_cart_button");
    }
    await p.goto("?page_id=" + id.cart);
    assert.equal(await p.locator("tr.cart_item").count(), 2);
    await p.goto("?page_id=" + id.checkout);
    await p.waitForSelector("form.checkout");
    const data = await p.locator("form.checkout").evaluate((f) => Object.fromEntries(new FormData(f)));
    const response = await p.request.post("/?wc-ajax=checkout", {
      form: {
        ...data,
        billing_first_name: "پارسا",
        billing_last_name: "علوی",
        billing_phone: "09120000000",
        billing_country: "IR",
        billing_state: "THR",
        billing_city: "تهران",
        billing_address_1: "آزمایش محلی",
        billing_postcode: "1234567891",
        billing_email: buyer + "@example.test",
        "shipping_method[0]": data["shipping_method[0]"] || "free_shipping:1",
        payment_method: "cod",
        terms: "1",
      },
    });
    const result = await response.json();
    if (result.result !== "success") throw Error(result.messages.replace(/<[^>]+>/g, "").slice(0, 350));
    assert.equal(new URL(result.redirect).origin, "http://127.0.0.1:8317");
    await p.goto(result.redirect);
    await p.reload();
    assert(await p.locator(".woocommerce-order").count());
    assert.equal(await p.locator(".woocommerce-table__line-item").count(), 2);
    console.log("COD order", await p.locator(".woocommerce-order-overview__order strong").textContent());
    fs.writeFileSync("order-local-" + buyer, result.redirect, { mode: 0o600 });
    await p.goto("?" + routes.F03[1]);
    assert.equal(await p.locator(".single_add_to_cart_button").count(), 0);
    assert(await p.locator('a[href*="sn_tab=learning"]').count());
  });
  fs.writeFileSync("flows-" + stamp + ".json", JSON.stringify(results));
  await b.close();
}
run().catch((e) => {
  console.error(e);
  process.exit(1);
});
