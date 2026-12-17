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
    .querySelector(".sn-oc:not(:has(.sn-class-wizard)) [data-oc-search]")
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
  if (input.matches(".sn-report-drop input[type=file]")) {
    const text = input.closest("label").querySelector("b");
    text.dataset.initial ??= text.textContent;
    text.textContent = input.files[0]?.name || text.dataset.initial;
    input.setCustomValidity(input.files[0]?.size > 2097152 ? "حجم فایل بیشتر از ۲ مگابایت است." : "");
    return;
  }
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
      values[0].textContent = fields.teacher.selectedOptions[0]?.textContent || "انتخاب نشده";
      values[1].textContent = editor
        .querySelectorAll('[name="students[]"]:checked')
        .length.toLocaleString("fa-IR");
      values[2].textContent = [fields.grade.value, fields.subject.value].filter(Boolean).join(" · ") || "—";
      values[3].textContent = fields.start.value.replace("T", " ") || "تعیین نشده";
      values[4].textContent = fields.join.value || "ثبت نشده";
      const selected = editor.querySelector("[data-oc-count-selected]");
      selected.textContent = values[1].textContent;
    }
    const modes = editor.querySelector(".sn-roster-modes");
    const message = editor.querySelector("[data-oc-message]");
    const bulk = editor.querySelectorAll("[data-oc-bulk]");
    modes.hidden = false;
    for (const button of modes.querySelectorAll("button")) {
      button.onclick = () => {
        for (const item of modes.children) item.setAttribute("aria-pressed", String(item === button));
        for (const row of bulk) row.hidden = row.dataset.ocBulk !== button.dataset.ocMode;
        message.textContent = "";
      };
    }
    for (const row of bulk) {
      const add = row.querySelector("button");
      add.onclick = async () => {
        const value = row.querySelector("select").value;
        if (!value) return;
        const submit = editor.querySelector('[type="submit"]');
        const buttons = [...modes.children, add, submit];
        buttons.forEach((b) => (b.disabled = true));
        message.textContent = "در حال دریافت فهرست…";
        try {
          let buyers;
          if (row.dataset.ocBulk === "course") {
            const result = await fetch(modes.dataset.ocEndpoint, {
              method: "POST",
              body: new URLSearchParams({
                action: "sn_oc_buyers",
                _ajax_nonce: modes.dataset.token,
                course: value,
              }),
            });
            const answer = await result.json();
            if (!result.ok || !answer.success || !Array.isArray(answer.data)) throw Error();
            buyers = new Set(answer.data);
          }
          let added = 0;
          for (const box of editor.querySelectorAll('[name="students[]"]')) {
            if (box.checked || !(buyers ? buyers.has(Number(box.value)) : box.dataset.group === value)) continue;
            box.checked = true;
            added++;
          }
          const search = editor.querySelector("[data-oc-search]");
          search.value = "";
          search.dispatchEvent(new Event("input"));
          refresh();
          editor.dispatchEvent(new Event("input", { bubbles: true }));
          message.textContent = added.toLocaleString("fa-IR") + " دانش‌آموز به انتخاب شما افزوده شد.";
        } catch {
          message.textContent = "فهرست دریافت نشد. دوباره تلاش کنید.";
        } finally {
          buttons.forEach((b) => (b.disabled = false));
        }
      };
    }
    editor.addEventListener("input", refresh);
    editor.addEventListener("change", refresh);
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
