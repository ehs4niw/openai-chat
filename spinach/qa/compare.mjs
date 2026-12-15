// Coordinates read from the supplied boards in CSS pixels. The only automatic
// alignment is removal of the board label (F01) or the outer editor (F14b).
import { readFileSync, writeFileSync, mkdirSync } from "node:fs";
import { createHash } from "node:crypto";
import pixelmatch from "pixelmatch";
import { PNG } from "pngjs";
const refs = JSON.parse(readFileSync(new URL("./references.json", import.meta.url)));
const [suite = "tested", out = "proof-current"] = process.argv.slice(2);
mkdirSync(out + "/diff", { recursive: true });
const aliases = { N03: "N04", N07: "F02", N08: "F04", N15: "F01", N16: "F03", N21: "F11" };
const regions = {
  N03: [
    ["sn-workspace-banner", 22, 89, 1241, 139],
    ["sn-assign-tabs", 22, 242, 1245, 52],
  ],
  N15: [
    ["sn-shop-banner", 20, 90, 1490, 147],
    ["sn-store-filters", 1193, 262, 313, 729],
  ],
  N21: [
    ["sn-oc-hero", 465, 213, 914, 202],
    ["sn-oc-card", 463, 428, 916, 147],
  ],
  F01: [
    ["sn-shop-banner", 16, 188, 1416, 140],
    ["sn-store-filters", 1145, 348, 288, 676],
    ["sn-listing-card", 859, 481, 267, 565],
    ["sn-store-tabs", 326, 348, 795, 51],
  ],
  F02: [
    ["sn-product-hero", 62, 129, 1018, 319],
    ["sn-book-samples", 46, 458, 1056, 170],
    ["sn-book-experience", 37, 644, 1075, 273],
  ],
  F03: [
    ["sn-course-reference", 380, 136, 1118, 376],
    ["sn-course-facts", 38, 136, 325, 352],
    ["sn-detail-nav", 380, 528, 1118, 47],
  ],
  F04: [
    ["sn-course-heading", 289, 62, 505, 122],
    ["sn-learning-progress", 16, 62, 268, 122],
    ["sn-learning-video", 16, 242, 492, 240],
    ["sn-course-section", 16, 551, 777, 395],
  ],
  F05: [
    ["sn-resource-hero", 22, 78, 1247, 113],
    ["sn-resource-row", 25, 536, 713, 106],
  ],
  F06: [["sn-resource-hero", 23, 127, 1241, 134]],
  F07: [
    ["sn-oc-hero", 34, 104, 1146, 161],
    ["sn-oc-stats", 35, 290, 1145, 113],
  ],
  F08: [
    ["sn-oc-hero", 22, 92, 1233, 162],
    ["sn-center-type-0", 965, 283, 289, 143],
  ],
  F09: [
    ["sn-oc-hero", 20, 132, 1354, 149],
    ["sn-oc-stats", 20, 304, 1354, 147],
    ["sn-class-table", 21, 539, 1350, 330],
  ],
  F10: [
    ["sn-oc-form", 505, 142, 766, 852],
    ["sn-class-preview", 18, 142, 466, 852],
  ],
  F11: [
    ["sn-oc-hero", 22, 106, 1228, 158],
    ["sn-oc-stats", 22, 285, 1228, 95],
    ["sn-oc-card", 650, 415, 599, 263],
  ],
  F13: [
    ["sn-workflow-steps", 413, 141, 830, 59],
    ["sn-workflow-grid", 21, 222, 1220, 735],
  ],
  F14: [["sn-book-media-stage", 21, 208, 1222, 746]],
  F14b: [
    ["sn-book-media-stage", 0, 0, 1002, 443],
    ["sn-media-title", 0, 0, 1002, 50],
    ["sn-media-workspace", 12, 94, 977, 297],
  ],
  F15: [
    ["sn-workflow-steps", 432, 101, 798, 60],
    ["sn-workflow-grid", 22, 182, 1209, 763],
  ],
  N00: [
    ["sn-hero", 0, 43, 801, 213],
    ["sn-shortcuts", 25, 266, 778, 80],
    ["sn-weekly", 25, 356, 778, 162],
  ],
  N01: [
    ["sn-student-welcome", 21, 90, 1240, 178],
    ["sn-progress-overview", 22, 286, 1238, 226],
  ],
  N02: [
    ["sn-workspace-banner", 20, 86, 1263, 132],
    ["sn-report-kpis", 23, 237, 1261, 121],
  ],
  N04: [
    ["sn-workspace-banner", 22, 87, 1245, 145],
    ["sn-assign-tabs", 22, 252, 1244, 53],
    ["sn-assignment-grid", 23, 323, 1243, 680],
  ],
  N05: [
    ["sn-workspace-banner", 26, 90, 1234, 147],
    ["sn-archive-sources", 26, 251, 1235, 63],
    ["sn-archive-row", 27, 426, 1232, 119],
  ],
  N09: [["sn-builder-view", 179, 180, 1070, 497]],
  N10: [["sn-student-welcome", 23, 85, 1190, 171]],
  N11: [
    ["sn-planner-header", 14, 75, 1268, 118],
    ["sn-planner-calendar", 404, 278, 866, 303],
  ],
  N12: [["sn-notebook-frame", 18, 158, 1202, 841]],
  N13: [["sn-advisor-metrics", 19, 157, 1242, 104]],
  N14: [
    ["sn-parent-profile", 22, 93, 453, 142],
    ["sn-family-grid", 18, 365, 1256, 628],
  ],
  N17: [["sn-purchase-stages", 259, 107, 1010, 73]],
  N18: [["sn-reader-layout", 18, 112, 1505, 900]],
  N19: [["sn-public-exam-hero", 354, 87, 934, 145]],
  N20: [["sn-builder-view", 21, 174, 1334, 730]],
  N22: [["sn-consult-banner", 25, 92, 1336, 196]],
  N23: [["sn-student-welcome", 24, 97, 1291, 133]],
  N24: [["sn-planner-calendar", 367, 145, 910, 329]],
  N25: [
    ["sn-booking-profile", 1075, 83, 426, 896],
    ["sn-booking-main", 24, 86, 1023, 880],
  ],
  N26: [
    ["sn-advisor-metrics", 17, 105, 1349, 108],
    ["sn-advisor-request", 366, 418, 1003, 115],
  ],
};
function crop(img, x, y, width, height) {
  const c = new PNG({ width, height });
  c.data.fill(255);
  const w = Math.min(width, img.width - x),
    h = Math.min(height, img.height - y);
  if (w > 0 && h > 0) PNG.bitblt(img, c, x, y, w, h, 0, 0);
  return c;
}
function delta(a, b, save) {
  const { width, height } = a;
  const mask = save ? new PNG({ width, height }) : null;
  const n = pixelmatch(a.data, b.data, mask?.data ?? null, width, height, {
    threshold: 0.1,
    includeAA: false,
    diffMask: true,
    diffColor: [236, 37, 76],
  });
  if (save) writeFileSync(out + "/diff/" + save + ".png", PNG.sync.write(mask));
  return n;
}
const results = {};
for (const [key, ref] of Object.entries(refs)) {
  const target = aliases[key] || key;
  const path = suite + "/ref/" + key;
  const dom = JSON.parse(readFileSync(path + ".json"));
  const bytes = readFileSync((key.startsWith("F") ? "ref" : "parts") + "/" + ref.file);
  if (createHash("sha256").update(bytes).digest("hex") !== ref.sha256) throw Error("Source mismatch " + key);
  const a = PNG.sync.read(bytes),
    b = PNG.sync.read(readFileSync(path + ".png"));
  const find = (name) => dom.boxes.find((v) => v[0].split(" ").includes(name));
  const offset = key === "F01" ? 88 : 0;
  const screenOffset = key === "F14b" ? find("sn-book-media-stage")[2] : 0;
  const w = a.width,
    h = a.height - offset;
  const fullDiff = delta(crop(a, 0, offset, w, h), crop(b, 0, screenOffset, w, h), key);
  const components = [];
  let anchors = [...(regions[key] || regions[target])];
  if (key !== "F14b")
    anchors.unshift([
      dom.boxes[0][0].split(" ")[0],
      0,
      offset,
      w,
      { F01: 83, F02: 86, F03: 76, F04: 46, N00: 43, N17: 82, N18: 84, N22: 75, N25: 69 }[target] || 68,
    ]);
  for (const [selector, x, y, sw, sh] of anchors) {
    const r = find(selector);
    if (!r) {
      console.warn("missing", key, selector);
      continue;
    }
    const [, u, v, bw, bh, font, size, weight, lineHeight] = r;
    const width = Math.min(sw, bw),
      height = Math.min(sh, bh);
    const changed = delta(crop(a, x, y, width, height), crop(b, u, v, width, height));
    components.push({
      selector,
      reference: [x, y, sw, sh],
      actual: [u, v, bw, bh],
      overlap: [width, height],
      changed,
      font,
      size,
      weight,
      lineHeight,
    });
  }
  results[key] = { target, offset, screenOffset, w, h, fullDiff, components };
  console.log(key, target, fullDiff, components.length);
}
writeFileSync(out + "/comparison.json", JSON.stringify(results, null, 2));
