const { chromium } = require("playwright"),
  assert = require("node:assert/strict");
(async () => {
  const b = await chromium.launch({
    executablePath: process.env.CHROMIUM,
    args: ["--no-sandbox", "--disable-gpu"],
  });
  try {
    const p = await b.newPage({ viewport: { width: 1450, height: 980 } });
    const errors = [];
    p.on("pageerror", (e) => errors.push(e.message));
    await p.goto("file://" + process.cwd() + "/verify-review/index.html");
    assert.equal(await p.locator("#page option").count(), 74);
    const issues = await p.evaluate(async () => {
      const issues = [];
      for (let i = 0; i < keys.length; i++) {
        page.selectedIndex = i;
        show();
        if ($("diff")) $("diff").click();
        for (const id of $("diff") ? ["source", "screen", "mask"] : ["screen"]) {
          try {
            await $(id).decode();
          } catch (err) {
            issues.push([keys[i], id]);
          }
        }
      }
      page.selectedIndex = 0;
      show();
      return issues;
    });
    assert.deepEqual(issues, []);
    assert.deepEqual(errors, []);
    await p.click('button:has-text("360")');
    assert((await p.getAttribute("#screen", "src")).startsWith("360/"));
    await p.setViewportSize({ width: 360, height: 800 });
    assert.equal(await p.evaluate(() => document.documentElement.scrollWidth), 360);
    console.log("74 routes, 41 diff masks and sources, 360 switch OK");
  } finally {
    await b.close();
  }
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
