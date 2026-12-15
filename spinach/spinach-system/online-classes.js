document.addEventListener("DOMContentLoaded", () => {
  const selects = [...document.querySelectorAll("[data-oc-status]")];
  const update = () =>
    document
      .querySelectorAll("[data-oc-count]")
      .forEach((e) => (e.textContent = selects.filter((s) => s.value === e.dataset.ocCount).length));
  selects.forEach((s) => s.addEventListener("change", update));
  document.querySelector("[data-oc-all]")?.addEventListener("click", () => {
    selects.forEach((s) => (s.value = "present"));
    update();
  });
  document
    .querySelector("[data-oc-search]")
    ?.addEventListener("input", (e) =>
      document
        .querySelectorAll(".sn-oc-roster label")
        .forEach((l) => (l.hidden = !l.textContent.includes(e.target.value.trim()))),
    );
});
document.addEventListener("DOMContentLoaded", () => {
  const editor = document.querySelector(".sn-book-workflow");
  if (editor) {
    const refresh = () => {
      const digital = editor.querySelector("[name=sn_kind]:checked")?.value === "digital-book";
      ["sn_stock", "sn_shipping_class", "sn_free_shipping", "sn_weight"].forEach((n) => {
        const el = editor.querySelector("[name=" + n + "]");
        if (el?.closest("label")) el.closest("label").hidden = digital;
      });
      const file = editor.querySelector("[name=sn_digital_file]");
      if (file?.closest("label")) file.closest("label").hidden = !digital;
    };
    editor.querySelectorAll("[name=sn_kind]").forEach((el) => el.addEventListener("change", refresh));
    refresh();
  }
});

document.addEventListener("change", function (e) {
  const input = e.target;
  if (!input.matches("[data-sn-local-cover],[data-sn-local-pdf]")) return;
  let preview = input.parentElement.querySelector(".sn-local-preview");
  if (!preview) {
    preview = document.createElement("div");
    preview.className = "sn-local-preview";
    input.after(preview);
  }
  if (preview.dataset.url) URL.revokeObjectURL(preview.dataset.url);
  preview.replaceChildren();
  delete preview.dataset.url;
  const file = input.files[0];
  if (!file) return;
  const caption = document.createElement("small");
  caption.textContent = file.name + " — " + (file.size / 1048576).toFixed(2) + " MB";
  preview.append(caption);
  if (input.hasAttribute("data-sn-local-cover") && file.type.startsWith("image/")) {
    const img = document.createElement("img");
    preview.dataset.url = URL.createObjectURL(file);
    img.src = preview.dataset.url;
    img.alt = "پیش‌نمایش جلد";
    preview.append(img);
  }
});

{
  const table = document.querySelector(".sn-class-list");
  if (table) {
    const query = table.querySelector("[data-sn-class-filter]");
    const filter = table.querySelector("[data-sn-class-state]");
    const teacher = table.querySelector("[data-sn-class-teacher]");
    function refresh() {
      let count = 0;
      for (const row of table.querySelectorAll("[data-sn-class-row]")) {
        row.hidden =
          (teacher.value && row.dataset.teacher !== teacher.value) ||
          (filter.value && row.dataset.state !== filter.value) ||
          !row.textContent.toLocaleLowerCase("fa").includes(query.value.trim().toLocaleLowerCase("fa"));
        if (!row.hidden) count++;
      }
      table.querySelector("[data-sn-class-empty]").hidden = count > 0;
    }
    query.addEventListener("input", refresh);
    filter.addEventListener("change", refresh);
    teacher.addEventListener("change", refresh);
  }
  const editor = document.querySelector(".sn-oc-form form");
  if (editor) {
    const preview = document.querySelector(".sn-class-preview");
    function refresh() {
      const fields = editor.elements,
        values = preview.querySelectorAll("dd");
      preview.querySelector("strong").textContent = fields.title.value || "کلاس جدید";
      values[0].textContent = fields.teacher.selectedOptions[0].textContent;
      values[1].textContent = editor
        .querySelectorAll('[name="students[]"]:checked')
        .length.toLocaleString("fa-IR");
      values[2].textContent = [fields.grade.value, fields.subject.value].filter(Boolean).join(" · ") || "—";
      values[3].textContent = fields.start.value.replace("T", " ") || "تعیین نشده";
      values[4].textContent = fields.join.value || "ثبت نشده";
      const selected = editor.querySelector("[data-oc-count-selected]");
      selected.textContent = values[1].textContent;
    }
    editor.addEventListener("input", refresh);
    refresh();
  }
  document.querySelector("[data-oc-att-filter]")?.addEventListener("input", (e) => {
    document
      .querySelectorAll("[data-oc-att-row]")
      .forEach((row) => (row.hidden = !row.textContent.includes(e.target.value.trim())));
  });

  const picker = document.querySelector("[data-sn-resource-picker]");
  if (picker) {
    const chosen = () => picker.querySelector("input:checked");
    const update = () => {
      picker.querySelector("[data-sn-destination]").textContent = chosen().dataset.destination;
      picker.querySelector("ol").hidden = ["handout", "pdf", "free-book", "textbook"].includes(
        new URL(chosen().value).searchParams.get("resource_kind") ||
          new URL(chosen().value).searchParams.get("sn_kind"),
      );
    };
    picker.addEventListener("change", update);
    picker.addEventListener("submit", (e) => {
      e.preventDefault();
      const next = new URL(chosen().value);
      if (next.origin === location.origin) location.assign(next.href);
    });
    update();
  }
}
