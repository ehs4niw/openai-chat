(() => {
  const button = document.querySelector(".sn-menu-toggle");
  const content = button && document.getElementById(button.getAttribute("aria-controls"));
  const header = button?.closest('.sn-header');
  if (!header || !content) return;
  const compact = matchMedia("(max-width: 1180px)");
  const small = matchMedia("(max-width: 620px)");
  const search=header.querySelector('.sn-purchase-search');
  const marker = document.createComment("mobile menu position");content.before(marker);
  const searchMarker=document.createComment('header search position');if(search)search.before(searchMarker);
  const canDialog = typeof HTMLDialogElement !== "undefined" && !!HTMLDialogElement.prototype.showModal;
  const drawer = document.createElement(canDialog?'dialog':'div');
  drawer.className = "sn-mobile-drawer";drawer.setAttribute("aria-label", button.getAttribute("aria-label"));
  drawer.innerHTML='<div class="sn-drawer-heading"><strong>منوی آکادمی اسپیناچ</strong><button class="sn-drawer-close" type="button" aria-label="بستن منو">×</button></div>';
  document.body.append(drawer);
  const closeButton=drawer.querySelector('.sn-drawer-close');
  if(!canDialog)drawer.hidden=true;
  const opened=()=>canDialog?drawer.open:!drawer.hidden;
  function restore(){marker.after(content);if(search)searchMarker.after(search);button.setAttribute('aria-expanded','false');if(header.classList.contains('sn-nav-compact'))button.focus();}
  function close(){if(canDialog){if(drawer.open)drawer.close();}else{drawer.hidden=true;restore();}}
  function measure(){
    if(opened()){close();restore();}
    header.classList.toggle('sn-nav-compact',compact.matches);
    if(!compact.matches && content.clientWidth>0 && content.scrollWidth>content.clientWidth+2)header.classList.add('sn-nav-compact');
  }
  button.addEventListener('click',()=>{
    if(opened())return;
    if(!header.classList.contains('sn-nav-compact')&&!compact.matches)return;
    if(search&&small.matches)drawer.append(search);drawer.append(content);
    if(canDialog)drawer.showModal();else drawer.hidden=false;
    button.setAttribute('aria-expanded','true');closeButton.focus();
  });
  closeButton.addEventListener('click',close);
  drawer.addEventListener('click',event=>{if(event.target.closest('a')||(canDialog&&event.clientX<drawer.getBoundingClientRect().left))close();});
  if(canDialog)drawer.addEventListener('close',restore);
  // Restore synchronously when crossing a breakpoint, then remeasure the one-row menu.
  let timer;window.addEventListener('resize',()=>{clearTimeout(timer);timer=setTimeout(measure,100);});
  button.classList.add('is-ready');measure();document.fonts?.ready.then(()=>{if(!opened())measure();});
})();
document.querySelectorAll("[data-sn-slider]").forEach((slider) => {
  const slides = [...slider.querySelectorAll("[data-sn-slide]")];
  let index = 0;
  slider.addEventListener("click", (event) => {
    const button = event.target.closest("button");
    if (!button || slides.length < 2) return;
    index = (index + (button.hasAttribute("data-sn-next") ? 1 : -1) + slides.length) % slides.length;
    slider.parentElement.querySelectorAll(".sn-dots i").forEach((dot, i) => {
      dot.classList.toggle("is-active", i === index);
      dot.parentElement.classList.add("is-interacted");
    });
    if (slider.hasAttribute("data-single")) {
      slides.forEach((slide, i) => {
        slide.hidden = i !== index;
      });
    } else {
      slides[0].parentElement.classList.add("has-selection");
      slides.forEach((slide, i) => {
        slide.style.order = (i - index + slides.length) % slides.length;
        slide.toggleAttribute("data-sn-active", i === index);
      });
    }
  });
});
document.querySelectorAll("[data-sn-product-gallery]").forEach((gallery) => {
  const photo = gallery.parentElement.querySelector("[data-sn-product-image]");
  const links = [...gallery.querySelectorAll("a")];
  if (!photo || !links.length) return;
  let active = 0;
  const select = (index) => {
    active = (index + links.length) % links.length;
    const link = links[active];
    photo.removeAttribute("srcset");
    photo.removeAttribute("sizes");
    photo.src = link.href;
    photo.alt = link.getAttribute("aria-label") || "";
    links.forEach((item, i) => item.setAttribute("aria-current", String(i === active)));
    if (
      link.offsetParent &&
      (link.offsetLeft < link.parentElement.scrollLeft ||
        link.offsetLeft + link.offsetWidth > link.parentElement.scrollLeft + link.parentElement.clientWidth)
    ) {
      link.scrollIntoView({ block: "nearest", inline: "nearest" });
    }
  };
  gallery.addEventListener("click", (event) => {
    const link = event.target.closest("a");
    if (!link || !links.includes(link) || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    select(links.indexOf(link));
  });
  gallery.querySelector("[data-sn-gallery-prev]")?.addEventListener("click", () => select(active - 1));
  gallery.querySelector("[data-sn-gallery-next]")?.addEventListener("click", () => select(active + 1));
});

for (const reader of document.querySelectorAll("[data-sn-public-reader]")) {
  const pages = [...reader.querySelectorAll("figure")];
  const previous = reader.querySelector("[data-sn-reader-prev]");
  const next = reader.querySelector("[data-sn-reader-next]");
  const zoom = reader.querySelector("[data-sn-reader-zoom]");
  const counter = reader.querySelector("[data-sn-reader-count]");
  const format = new Intl.NumberFormat("fa-IR");
  const dots = [...reader.querySelectorAll("[data-sn-sample-index]")];
  const screen = matchMedia("(max-width: 640px)");
  let index = 0;
  function show() {
    const visible = pages.length === 1 ? 1 : screen.matches ? 2 : 4;
    index = Math.min(index, Math.max(0, pages.length - visible));
    pages.forEach((page, i) => {
      page.hidden = i < index || i >= index + visible;
    });
    reader.style.setProperty("--sn-visible-samples", Math.min(visible, pages.length - index));
    if (previous) previous.disabled = index === 0;
    const last = Math.max(0, pages.length - visible);
    if (next) next.disabled = index >= last;
    dots.forEach((dot, position) => {
      dot.hidden = position > last;
      dot.setAttribute("aria-current", String(position === index));
    });
    counter.textContent =
      format.format(index + 1) +
      (visible > 1 ? "–" + format.format(Math.min(index + visible, pages.length)) : "") +
      " از " +
      format.format(pages.length);
    zoom.textContent = "بزرگ‌نمایی";
  }
  previous?.addEventListener("click", () => {
    index--;
    show();
  });
  next?.addEventListener("click", () => {
    index++;
    show();
  });
  const dialog=document.createElement('dialog');
  dialog.className='sn-sample-dialog'; dialog.setAttribute('aria-label','نمایش نمونه‌صفحات کتاب');
  dialog.innerHTML=`<div class="sn-sample-toolbar"><button data-light="close" aria-label="بستن">×</button><button data-light="prev" aria-label="صفحه قبل">→</button><span data-light-count></span><button data-light="next" aria-label="صفحه بعد">←</button><button data-light="minus" aria-label="کوچک‌نمایی">−</button><button data-light="reset" aria-label="اندازه اصلی">۱۰۰٪</button><button data-light="plus" aria-label="بزرگ‌نمایی">+</button></div><div class="sn-sample-stage"><img alt="نمونه صفحه کتاب"></div>`;
  document.body.append(dialog); let selected=0, scale=1, opener=null, oldOverflow='', touch=null;
  const stage=dialog.querySelector('.sn-sample-stage'), image=stage.querySelector('img');
  function update(reset=false){ if(reset)scale=1;const src=pages[selected].querySelector('img');image.src=src.dataset.snSampleFull||src.currentSrc||src.src;image.alt=src.alt;image.style.setProperty('--sample-scale',scale);dialog.querySelector('[data-light-count]').textContent=format.format(selected+1)+' از '+format.format(pages.length);dialog.querySelector('[data-light=reset]').textContent=format.format(Math.round(scale*100))+'٪';dialog.querySelector('[data-light=prev]').disabled=selected===0;dialog.querySelector('[data-light=next]').disabled=selected===pages.length-1;dialog.querySelector('[data-light=minus]').disabled=scale<=1;dialog.querySelector('[data-light=plus]').disabled=scale>=3;if(reset)stage.scrollTo(0,0);}
  function openAt(i,button){selected=i;opener=button;oldOverflow=document.documentElement.style.overflow;document.documentElement.style.overflow='hidden';update(true);dialog.showModal();dialog.querySelector('[data-light=close]').focus();}
  function move(delta){selected=Math.min(pages.length-1,Math.max(0,selected+delta));update(true);}
  dialog.addEventListener('click',e=>{if(e.target===dialog){dialog.close();return;}const k=e.target.closest('[data-light]')?.dataset.light;if(k==='close')dialog.close();if(k==='prev')move(-1);if(k==='next')move(1);if(k==='plus'){scale=Math.min(3,scale+.25);update();}if(k==='minus'){scale=Math.max(1,scale-.25);update();}if(k==='reset')update(true);});
  dialog.addEventListener('close',()=>{document.documentElement.style.overflow=oldOverflow;opener?.focus({preventScroll:true});});
  dialog.addEventListener('keydown',e=>{if(e.key==='ArrowLeft'){e.preventDefault();move(1);}if(e.key==='ArrowRight'){e.preventDefault();move(-1);}});
  stage.addEventListener('touchstart',e=>{touch=e.changedTouches[0].clientX;},{passive:true});stage.addEventListener('touchend',e=>{if(touch!==null&&scale===1){const dx=e.changedTouches[0].clientX-touch;if(Math.abs(dx)>60)move(dx>0?1:-1);}touch=null;},{passive:true});
  reader.querySelectorAll('[data-sn-open-sample]').forEach(button=>button.addEventListener('click',()=>openAt(Number(button.dataset.snOpenSample),button)));
  zoom?.addEventListener('click',()=>openAt(index,zoom));
  dots.forEach((dot, position) =>
    dot.addEventListener("click", () => {
      index = position;
      show();
    }),
  );
  screen.addEventListener("change", show);
  show();
}

for (const input of document.querySelectorAll(".sn-book-detail input.qty")) {
  if (input.type !== "number") continue;
  for (const [label, step] of [
    ["−", -1],
    ["+", 1],
  ]) {
    const button = document.createElement("button");
    button.type = "button";
    button.className = "sn-book-qty";
    button.textContent = label;
    button.setAttribute("aria-label", step > 0 ? "افزایش تعداد" : "کاهش تعداد");
    button.addEventListener("click", () => {
      if (step > 0) input.stepUp();
      else input.stepDown();
      input.dispatchEvent(new Event("change", { bubbles: true }));
    });
    if (step < 0) input.before(button);
    else input.after(button);
  }
}

const bookReviewPanel = document.querySelector(".sn-book-review-panel");
if (bookReviewPanel) {
  const openBookReviews = () => {
    if (!/^#(?:sn-product-reviews|reviews|respond|sn242-review-form|sn242-reviews|comment-\d+)$/.test(location.hash)) return;
    bookReviewPanel.open = true;
    document.getElementById(location.hash.slice(1))?.scrollIntoView();
  };
  addEventListener("hashchange", openBookReviews);
  openBookReviews();
}

// Store and textbook filters share a bottom sheet on narrow viewports.
(() => {
  const panel = document.querySelector("#sn-store-filters");
  const open = document.querySelector(".sn-filter-open");
  if (!panel || !open) return;
  const close = panel.querySelector(".sn-filter-close");
  const mobile = matchMedia("(max-width:850px)");
  function toggle(show) {
    panel.classList.toggle("is-open", show);
    open.setAttribute("aria-expanded", String(show));
    if (show) {
      panel.setAttribute("role", "dialog");
      panel.setAttribute("aria-modal", "true");
      close.focus();
    } else {
      panel.removeAttribute("role");
      panel.removeAttribute("aria-modal");
      if (mobile.matches) open.focus();
    }
  }
  open.addEventListener("click", () => toggle(true));
  close.addEventListener("click", () => toggle(false));
  mobile.addEventListener("change", () => {
    if (panel.classList.contains("is-open")) toggle(false);
  });
  document.addEventListener("pointerdown", (e) => {
    if (panel.classList.contains("is-open") && !panel.contains(e.target)) {
      e.preventDefault();
      toggle(false);
    }
  });
  panel.addEventListener("keydown", (e) => {
    if (!panel.classList.contains("is-open")) return;
    if (e.key === "Escape") toggle(false);
    if (e.key !== "Tab") return;
    const items = [...panel.querySelectorAll("summary,button,a,input,select")].filter(
      (n) => !n.disabled && n.getClientRects().length,
    );
    const first = items[0],
      last = items[items.length - 1];
    if ((e.shiftKey && e.target === first) || (!e.shiftKey && e.target === last)) {
      e.preventDefault();
      (e.shiftKey ? last : first).focus();
    }
  });
})();

// Count an initiated download, without delaying or replacing the original PDF link.
document.querySelectorAll('[data-sn-library-download]').forEach(link=>link.addEventListener('click',()=>{
 const data=new URLSearchParams({action:'sn_library_download',resource:link.dataset.snLibraryDownload,token:link.dataset.token});
 try {if(navigator.sendBeacon && navigator.sendBeacon(link.dataset.endpoint,data))return;}catch{}
 fetch(link.dataset.endpoint,{method:'POST',body:data,credentials:'same-origin',keepalive:true}).catch(()=>{});
}));
for(const root of document.querySelectorAll('[data-sn242-slider]')){
 const slides=[...root.querySelectorAll('.sn242-slide')],dots=[...root.querySelectorAll('[data-slide-index]')],prev=root.querySelector('[data-slide-prev]'),next=root.querySelector('[data-slide-next]');if(!slides.length)continue;
 const loop=root.dataset.loop!=='0',auto=root.dataset.auto==='1',hover=root.dataset.hover==='1',delay=Math.max(2,Math.min(60,Number(root.dataset.seconds)||5))*1000;let i=0,timer,paused=false,focused=false;
 function show(n){i=loop?(n+slides.length)%slides.length:Math.max(0,Math.min(slides.length-1,n));slides.forEach((s,j)=>s.hidden=j!==i);dots.forEach((d,j)=>d.setAttribute('aria-current',String(i===j)));if(prev)prev.disabled=!loop&&i===0;if(next)next.disabled=!loop&&i===slides.length-1;}
 function schedule(){clearInterval(timer);if(auto&&slides.length>1&&!paused&&!focused&&!document.hidden&&!matchMedia('(prefers-reduced-motion: reduce)').matches&&(loop||i<slides.length-1))timer=setInterval(()=>{show(i+1);if(!loop&&i===slides.length-1)clearInterval(timer);},delay);}
 function move(n){show(n);schedule();}prev?.addEventListener('click',()=>move(i-1));next?.addEventListener('click',()=>move(i+1));dots.forEach((d,j)=>d.addEventListener('click',()=>move(j)));root.addEventListener('mouseenter',()=>{if(hover){paused=true;schedule();}});root.addEventListener('mouseleave',()=>{paused=false;schedule();});root.addEventListener('focusin',()=>{focused=true;schedule();});root.addEventListener('focusout',e=>{if(!root.contains(e.relatedTarget)){focused=false;schedule();}});document.addEventListener('visibilitychange',schedule);show(0);schedule();
}
document.querySelector('.sn242-lib-toolbar select')?.addEventListener('change',e=>e.target.form?.requestSubmit());
