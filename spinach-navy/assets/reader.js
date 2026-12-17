(async function () {
  const root = document.querySelector("[data-sn-reader]");
  if (!root) return;
  const find = (s) => root.querySelector(s),
    control = (k) => find('[data-do="' + k + '"]');
  const status = find("[role=status]"),
    sheet = find(".sn-reader-sheet"),
    scroll = find(".sn-reader-scroll");
  const number = find("[type=number]"),
    note = find("textarea"),
    layer = find("canvas+canvas");
  const key = "spinach-reader-" + root.dataset.key;
  const warn = () => {
    status.textContent = "ذخیره در این مرورگر امکان‌پذیر نیست.";
  };
  let saved = {};
  try {
    saved = JSON.parse(localStorage.getItem(key) || "{}");
  } catch {
    warn();
  }
  let timer=0, pending=false, inFlight=false, conflict=false, serverRevision=0;
  const syncStatus=find('[data-reader-sync]');
  if(root.dataset.sync){try{const remote=JSON.parse(root.dataset.saved||'{}');serverRevision=Number(remote.revision||0);const localRevision=Number(saved.revision||0);if(remote.updated&&(serverRevision>localRevision||(serverRevision===localRevision&&!saved.unsynced))){if(saved.unsynced&&serverRevision>localRevision){localStorage.setItem(key+'-unsynced-backup',JSON.stringify(saved));}saved=remote;}else if(remote.updated&&!saved.updated)saved=remote;}catch{}}

  async function flush(){if(!root.dataset.sync||!pending||inFlight||conflict)return;pending=false;inFlight=true;const snapshot=JSON.stringify(saved);try{const body=new URLSearchParams({action:'sn242_reader_save',nonce:root.dataset.nonce,id:root.dataset.resourceId,source:root.dataset.source,lesson:root.dataset.lesson,index:root.dataset.index,revision:String(serverRevision),state:snapshot});const resp=await fetch(root.dataset.sync,{method:'POST',credentials:'same-origin',body,keepalive:snapshot.length<20000});const data=await resp.json();if(!resp.ok||!data.success){if(resp.status===409)conflict=true;throw Error('sync');}serverRevision=Number(data.data.revision||serverRevision);saved.revision=serverRevision;saved.unsynced=!!pending;try{localStorage.setItem(key,JSON.stringify(saved));}catch{}if(syncStatus)syncStatus.textContent='آخرین تغییرات در حساب ذخیره شد.';}catch{if(syncStatus)syncStatus.textContent=conflict?'تغییرات همزمان در دستگاه دیگر؛ نسخه محلی محفوظ است. صفحه را دوباره باز کنید.':'ذخیره حساب ناموفق؛ نسخه محلی محفوظ است.';}finally{inFlight=false;if(pending)flush();}}
  const persist = () => {
    saved.updated=Math.floor(Date.now()/1000);if(root.dataset.sync)saved.unsynced=true;
    if(pdf)saved.total=pdf.numPages;
    try { localStorage.setItem(key,JSON.stringify(saved)); } catch { warn(); }
    if(root.dataset.sync&&!conflict){pending=true;clearTimeout(timer);timer=setTimeout(flush,650);if(syncStatus)syncStatus.textContent='در حال ذخیره تغییرات…';}
  };
  document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')flush();});
  const fa = (n) => n.toLocaleString("fa-IR", { useGrouping: false });
  let page = 1,
    zoom = 1,
    tool = "",
    drawing,
    renderId = 0,
    searchId = 0;
  const pageData = () => (saved[page] ??= {});
  const marks = () => (pageData().strokes ??= []);
  function draw() {
    const ctx = layer.getContext("2d"),
      w = layer.width,
      h = layer.height;
    ctx.clearRect(0, 0, w, h);
    ctx.lineCap = "round";
    ctx.lineJoin = "round";
    for (const stroke of marks()) {
      ctx.beginPath();
      ctx.globalAlpha = stroke.highlight ? 0.35 : 1;
      ctx.lineWidth = w * (stroke.highlight ? 0.023 : 0.003);
      ctx.strokeStyle = stroke.color;
      for (const [x, y] of stroke.path) ctx.lineTo(x * w, y * h);
      ctx.stroke();
    }
  }
  function trace(e) {
    const rect = layer.getBoundingClientRect();
    drawing.path.push([(e.clientX - rect.left) / rect.width, (e.clientY - rect.top) / rect.height]);
    draw();
  }
  layer.onpointerdown = (e) => {
    if (!tool || !e.isPrimary) return;
    layer.setPointerCapture(e.pointerId);
    drawing = { color: find("[type=color]").value, highlight: tool === "highlight", path: [] };
    marks().push(drawing);
    trace(e);
  };
  layer.onpointermove = (e) => {
    if (drawing && e.isPrimary) trace(e);
  };
  layer.onlostpointercapture = () => {
    drawing = null;
    persist();
  };
  note.oninput = () => {
    pageData().note = note.value;
    persist();
  };
  function link(parent, label, index) {
    const btn = document.createElement("button");
    btn.textContent = label;
    btn.dataset.page = index;
    btn.onclick = () => show(index);
    parent.append(btn);
  }
  function bookmarks() {
    const list = find(".sn-reader-marks");
    list.replaceChildren();
    control("mark").setAttribute("aria-pressed", !!pageData().mark);
    for (const n of Object.keys(saved)) if (saved[n]?.mark) link(list, "صفحه " + fa(+n), +n);
    if (!list.childElementCount) list.textContent = "نشانکی ثبت نشده است.";
  }
  let pdf;
  function failed() {
    status.textContent = "نمایش این صفحه ممکن نشد. برای مطالعه از پیوند فایل PDF استفاده کنید.";
  }
  async function show(n) {
    if (!pdf || !Number.isInteger(n) || n < 1 || n > pdf.numPages) {
      number.value = page;
      return;
    }
    const ticket = ++renderId;
    drawing = null;
    page = n;
    number.value = page;
    note.value = pageData().note || "";
    saved.last = page;
    status.textContent = "";
    persist();
    bookmarks();
    control("prev").disabled = page === 1;
    control("next").disabled = page === pdf.numPages;
    root.querySelectorAll("[data-page]").forEach((b) => b.setAttribute("aria-current", +b.dataset.page === page));
    find("[data-scale]").textContent = fa(Math.round(100 * zoom)) + "٪";
    try {
      const source = await pdf.getPage(page);
      if (ticket !== renderId) return;
      const original = source.getViewport({ scale: 1 });
      const scale = Math.min(
        (Math.min(2, devicePixelRatio) * scroll.clientWidth * zoom) / original.width,
        Math.sqrt(9000000 / (original.width * original.height)),
      );
      const viewport = source.getViewport({ scale }),
        canvas = document.createElement("canvas");
      canvas.width = viewport.width;
      canvas.height = viewport.height;
      await source.render({ canvas, viewport }).promise;
      if (ticket !== renderId) return;
      canvas.setAttribute("aria-label", root.querySelector("h1").textContent + " صفحه " + fa(page));
      find("canvas").replaceWith(canvas);
      layer.width = canvas.width;
      layer.height = canvas.height;
      sheet.style.width = 100 * zoom + "%";
      draw();
      scroll.scrollTo(0, 0);
      root.dataset.readerReady = page;
    } catch {
      if (ticket === renderId) failed();
    }
  }
  try {
    const lib = await import(root.dataset.library + "pdf.min.js");
    lib.GlobalWorkerOptions.workerSrc = root.dataset.library + "pdf.worker.min.js";
    pdf = await lib.getDocument({ url: root.dataset.file, isEvalSupported: false, useSystemFonts: true }).promise;
  } catch {
    failed();
    return;
  }
  number.max = pdf.numPages;
  find("output").textContent = fa(pdf.numPages);
  number.onchange = () => show(number.valueAsNumber);
  const actions = {
    prev: () => show(page - 1),
    next: () => show(page + 1),
    plus: () => {
      zoom = Math.min(3, zoom + 0.25);
      show(page);
    },
    minus: () => {
      zoom = Math.max(0.5, zoom - 0.25);
      show(page);
    },
    full: async () => {
      if (document.fullscreenElement) await document.exitFullscreen();
      else await root.requestFullscreen();
    },
    night: () => control("night").setAttribute("aria-pressed", sheet.classList.toggle("night")),
    notes: () => {
      find(".sn-reader-note").open = true;
      note.focus();
    },
    mark: () => {
      pageData().mark = !pageData().mark;
      bookmarks();
      persist();
    },
    undo: () => {
      marks().pop();
      draw();
      persist();
    },
  };
  if (!root.requestFullscreen) control("full").hidden = true;
  for (const [k, fn] of Object.entries(actions)) control(k).onclick = () => Promise.resolve(fn()).catch(failed);
  for (const t of ["highlight", "pen"])
    control(t).onclick = () => {
      tool = tool === t ? "" : t;
      sheet.classList.toggle("drawing", !!tool);
      for (const mode of ["highlight", "pen"]) control(mode).setAttribute("aria-pressed", tool === mode);
    };
  const normalize = (s) =>
    s
      .replaceAll("ي", "ی")
      .replaceAll("ك", "ک")
      .replace(/[\s\u200c]/g, "")
      .toLowerCase();
  find("form").onsubmit = async (e) => {
    e.preventDefault();
    const q = normalize(find("[type=search]").value);
    if (!q) return;
    const id = ++searchId,
      start = page;
    status.textContent = "در حال جستجو…";
    try {
      for (let i = 0; i < pdf.numPages; i++) {
        const index = ((start + i) % pdf.numPages) + 1;
        const text = await (await pdf.getPage(index)).getTextContent();
        if (id !== searchId) return;
        if (normalize(text.items.map((item) => item.str).join("")).includes(q)) {
          await show(index);
          status.textContent = "نتیجه در صفحه " + fa(index);
          return;
        }
      }
      status.textContent = "نتیجه‌ای در متن قابل جستجو پیدا نشد.";
    } catch {
      failed();
    }
  };
  await show(saved.last > 0 && saved.last <= pdf.numPages ? saved.last : 1);
  const chapters = find(".sn-reader-chapters");
  try {
    for (const entry of (await pdf.getOutline()) || []) {
      const dest = typeof entry.dest === "string" ? await pdf.getDestination(entry.dest) : entry.dest;
      if (dest)
        link(chapters, entry.title, 1 + (typeof dest[0] === "number" ? dest[0] : await pdf.getPageIndex(dest[0])));
    }
  } catch {}
  if (!chapters.childElementCount) {
    const interval = Math.max(1, Math.ceil(pdf.numPages / 80));
    for (let n = 1; n <= pdf.numPages; n += interval) link(chapters, "صفحه " + fa(n), n);
  }
  chapters.querySelector('[data-page="' + page + '"]')?.setAttribute("aria-current", "true");
})();
