const fs = require("fs"),
  { chromium } = require("playwright");
const id = JSON.parse(fs.readFileSync("ids.json")),
  routes = require("./routes.cjs")(id);
const base = "http://127.0.0.1:8317/";
async function login(browser, role) {
  const c = await browser.newContext({ baseURL: base, locale: "fa-IR", reducedMotion: "reduce" });
  await c.route("**/*", (r) =>
    r.request().url().startsWith(base) || r.request().url() === "http://127.0.0.1:8318/test.webm"
      ? r.continue()
      : r.abort(),
  );
  if (role != "guest") {
    const p = await c.newPage();
    await p.goto("wp-login.php?redirect_to=" + encodeURIComponent(base));
    await p.fill("#user_login", "qa" + role);
    await p.fill("#user_pass", fs.readFileSync("pwd", "utf8").trim());
    await p.click("#wp-submit");
    await p.waitForLoadState("domcontentloaded");
    if (!(await c.cookies()).some((x) => x.name.includes("wordpress_logged_in"))) throw Error("login " + role);
    await p.close();
  }
  return c;
}
async function run() {
  const b = await chromium.launch({
    executablePath: process.env.CHROMIUM || "/usr/bin/chromium",
    args: ["--no-sandbox", "--disable-gpu", "--disable-dev-shm-usage", "--disable-features=PaintHolding"],
  });
  const [dir = "baseline", widths = "ref", match = "."] = process.argv.slice(2);
  const dims = Object.fromEntries(
    Object.entries(require("./references.json")).map(([key, ref]) => [key, ref.size]),
  );
  if (widths === "ref") {
    for (const [extra, canonical] of Object.entries({
      N03: "N04",
      N07: "F02",
      N08: "F04",
      N15: "F01",
      N16: "F03",
      N21: "F11",
    }))
      routes[extra] = routes[canonical];
  }
  const jobs = Object.entries(routes).filter(([key]) => new RegExp(match).test(key));
  let contexts = {};
  async function worker() {
    while (jobs.length) {
      const [key, [role, url, view, step]] = jobs.shift();
      const group = ["N17", "A06"].includes(key) ? key : role;
      contexts[group] ??= login(b, role);
      const c = await contexts[group],
        p = await c.newPage(),
        errors = [];
      p.setDefaultTimeout(13000);
      p.on("pageerror", (e) => errors.push(e.message));
      p.on("response", (r) => {
        if (r.status() >= 400) errors.push(r.status() + " " + r.url().split("?")[0]);
      });
      try {
        if (key === "N17" || key === "A06") {
          for (const product of [id.book, id.course]) await c.request.get("?add-to-cart=" + product);
          await c.request.get("?page_id=" + id.cart);
        }
        for (const w of widths.split(",")) {
          const [width, height] = w === "ref" ? dims[key] || [1440, 1000] : [+w, +w < 600 ? 820 : 1000];
          if (url.includes("#") && w !== widths.split(",")[0]) await p.goto("about:blank");
          await p.setViewportSize({ width, height });
          const path = dir + "/" + w + "/" + key;
          fs.mkdirSync(dir + "/" + w, { recursive: true });
          const destination = key === "A32" ? fs.readFileSync("order-local", "utf8").trim() : "?" + url;
          if (new URL(destination, base).origin !== new URL(base).origin) throw Error("Local routes only");
          let r = await p.goto(destination, { timeout: 30000, waitUntil: "load" });
          if (["A28", "A29"].includes(key) && width <= 850) await p.click(".sn-filter-open");
          if (key === "A32") await p.waitForSelector(".woocommerce-order-overview");
          if (key === "A30") {
            [r] = await Promise.all([
              p.waitForNavigation({ waitUntil: "load", timeout: 20000 }),
              p.locator(".sn-archive-sources a").first().click(),
            ]);
            await p.waitForSelector(".sn-archive-row");
          }
          if (key === "N18") await p.waitForSelector("[data-reader-ready]", { timeout: 14000 });
          if (step != null)
            await p
              .locator('[data-sn-step="' + step + '"]')
              .first()
              .click();
          await p.evaluate(async () => {
            await document.fonts.ready;
            await Promise.all(
              [...document.images].map((i) => {
                i.loading = "eager";
                return i.decode().catch(() => null);
              }),
            );
          });
          await p.waitForTimeout(110);
          const summary = await p.evaluate(() => {
            let root = document.documentElement;
            let box = (e) => {
              let r = e.getBoundingClientRect(),
                s = getComputedStyle(e);
              return [
                e.className || e.tagName,
                ...[r.x, r.y, r.width, r.height].map(Math.round),
                s.fontFamily,
                s.fontSize,
                s.fontWeight,
                s.lineHeight,
              ];
            };
            let all = [...document.querySelectorAll("body *")].filter(
              (e) => e.clientWidth && typeof e.className === "string",
            );
            return {
              fontLoaded: [...document.fonts].some((f) => f.family.includes("Vazirmatn") && f.status === "loaded"),
              title: document.title,
              text: document.body.innerText.slice(0, 165),
              width: root.clientWidth,
              height: root.scrollHeight,
              over: root.scrollWidth - root.clientWidth,
              broken: [...document.images]
                .filter((i) => !i.naturalWidth && (!i.hidden || !!i.currentSrc))
                .map((i) => i.src.split("?")[0]),
              boxes: all
                .filter((e) =>
                  e.matches(
                    "body>header,main,aside,nav,h1,h2,footer,.sn-weekly,.sn-card,.sn-detail-box,.sn-student-card,.sn-oc-hero,.sn-shop-banner,button,.sn-listing-cover,.sn-listing-price,.sn-product-hero,.sn-book-cover-stage,.sn-student-layout,.sn-course-lesson-grid,.sn-workflow-grid,.sn-role-top,.sn-store-toolbar,.sn-store-layout,.sn-student-sidebar,.sn-oc-stats,.sn-learning-resource-grid,.sn-workspace-hero,.sn-content>section,.sn-book-media-stage,.sn-learning-design-five,.sn-course-design-three,.sn-detail-cover,.sn-hero,.sn-listing-card,.sn-reader-layout,.sn-purchase-stages,.sn-editor-wizard,.sn-oc-card,video,.sn-detail-title-copy,.sn-workspace-banner,.sn-advisor-heading,.sn-family-grid,.sn-live-heading,.sn-class-crumb,.sn-class-preview,.sn-progress-overview,.sn-oc-form,.sn-assignment-grid,.sn-media-title,.sn-media-workspace,.sn-book-samples,.sn-book-experience,.sn-student-welcome,.sn-planner-header,.sn-planner-calendar,.sn-notebook-frame,.sn-report-kpis,.sn-archive-row,.sn-builder-view,.sn-public-exam-hero,.sn-consult-banner,.sn-booking-main,.sn-advisor-metrics,.sn-resource-row,.sn-advisor-request,.sn-reader-layout,.sn-center-card,.sn-class-table,.sn-workflow-grid,.sn-product-hero,.sn-course-reference,.sn-course-overview,.sn-book-cover-stage,.sn-shop-facet",
                  ),
                )
                .slice(0, 95)
                .map(box),
              wide: all
                .filter(
                  (e) =>
                    e.getBoundingClientRect().right > root.clientWidth + 2 || e.getBoundingClientRect().left < -2,
                )
                .slice(0, 10)
                .map(box),
            };
          });
          Object.assign(summary, {
            status: r.status(),
            viewport: [width, height],
            errors: [...new Set(errors)],
            view,
            role,
          });
          if (summary.status !== 200 || summary.errors.length || summary.over > 0 || summary.broken.length)
            process.exitCode = 1;
          fs.writeFileSync(path + ".json", JSON.stringify(summary, null, 2));
          console.log(
            key,
            w,
            r.status(),
            summary.height,
            summary.over,
            summary.errors.join(" "),
            summary.text.slice(0, 20).replaceAll("\n", " "),
          );
          await p.screenshot({
            path: path + ".png",
            fullPage: !(["A28", "A29"].includes(key) && width <= 850),
            ...(key === "A32"
              ? {
                  mask: [p.locator(".woocommerce-customer-details,.woocommerce-order-overview__email")],
                  maskColor: "#d2dfed",
                }
              : {}),
            animations: "disabled",
            timeout: 16000,
          });
        }
      } catch (e) {
        process.exitCode = 1;
        console.log(key, "FAIL", String(e).slice(0, 280));
      } finally {
        await p.close();
      }
    }
  }
  await Promise.all([worker(), worker(), worker()]);
  await b.close();
}
if (require.main === module)
  run().catch((e) => {
    console.error(e);
    process.exit(1);
  });
module.exports = { login, base, id, routes, chromium };
