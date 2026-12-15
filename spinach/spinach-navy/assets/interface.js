(() => {
    const button = document.querySelector('.sn-menu-toggle');
    const content = button && document.getElementById(button.getAttribute('aria-controls'));
    if (!content || typeof HTMLDialogElement === 'undefined' || !HTMLDialogElement.prototype.showModal) return;

    const mobile = matchMedia('(max-width: 720px)');
    const marker = document.createComment('mobile menu position');
    content.before(marker);
    const drawer = document.createElement('dialog');
    drawer.className = 'sn-mobile-drawer';
    drawer.setAttribute('aria-label', button.getAttribute('aria-label'));
    drawer.innerHTML = '<div class="sn-drawer-heading"><strong>منوی آکادمی اسپیناچ</strong><button class="sn-drawer-close" type="button" aria-label="بستن منو">×</button></div>';
    document.body.append(drawer);
    const closeButton = drawer.querySelector('.sn-drawer-close');

    button.addEventListener('click', () => {
        if (!mobile.matches || drawer.open) return;
        drawer.append(content);
        drawer.showModal();
        button.setAttribute('aria-expanded', 'true');
        closeButton.focus();
    });
    closeButton.addEventListener('click', () => drawer.close());
    drawer.addEventListener('click', (event) => {
        if (event.target.closest('a') || event.clientX < drawer.getBoundingClientRect().left) drawer.close();
    });
    drawer.addEventListener('close', () => {
        marker.after(content);
        button.setAttribute('aria-expanded', 'false');
        if (mobile.matches) button.focus();
    });
    mobile.addEventListener('change', () => {
        if (!mobile.matches && drawer.open) drawer.close();
    });
    button.classList.add('is-ready');
})();
document.querySelectorAll('[data-sn-slider]').forEach((slider) => {
    const slides = [...slider.querySelectorAll('[data-sn-slide]')];
    let index = 0;
    slider.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!button || slides.length < 2) return;
        index = (index + (button.hasAttribute('data-sn-next') ? 1 : -1) + slides.length) % slides.length;
        slider.parentElement.querySelectorAll('.sn-dots i').forEach((dot, i) => {
            dot.classList.toggle('is-active', i === index);
            dot.parentElement.classList.add('is-interacted');
        });
        if (slider.hasAttribute('data-single')) {
            slides.forEach((slide, i) => { slide.hidden = i !== index; });
        } else {
            slides[0].parentElement.classList.add('has-selection');
            slides.forEach((slide, i) => {
                slide.style.order = (i - index + slides.length) % slides.length;
                slide.toggleAttribute('data-sn-active', i === index);
            });
        }
    });
});
const notebook = document.querySelector('#sn-note');
if (notebook) {
    const text = document.querySelector('#sn-note-text');
    const status = document.querySelector('#sn-note-status');
    try { text.value = sessionStorage.getItem('sn-notebook-demo') || ''; } catch {}
    notebook.addEventListener('submit', (event) => {
        event.preventDefault();
        try {
            sessionStorage.setItem('sn-notebook-demo', text.value);
            status.textContent = 'یادداشت در همین نشست مرورگر ذخیره شد.';
        } catch {
            status.textContent = 'ذخیره در این مرورگر ممکن نیست.';
        }
    });
}
const store = document.querySelector('[data-sn-store]');
if (store) {
    const form = store.querySelector('form');
    const cards = [...store.querySelectorAll('.sn-products article')];
    const tabs = [...store.querySelectorAll('[data-sn-category]')];
    let category = '';
    function filter() {
        const data = new FormData(form);
        let count = 0;
        cards.forEach((card) => {
            const matches = ['grade', 'subject', 'type'].every((name) => {
                const selected = data.getAll(name);
                return selected.length === 0 || selected.includes(card.dataset[name]);
            });
            card.hidden = !matches || (category !== '' && card.dataset.type !== category);
            if (!card.hidden) count++;
        });
        store.querySelector('[data-sn-count]').textContent = 'نمایش ' + count.toLocaleString('fa-IR') + ' محصول نمونه';
    }
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        filter();
    });
    form.addEventListener('reset', () => setTimeout(filter, 0));
    tabs.forEach((tab) => tab.addEventListener('click', () => {
        category = tab.dataset.snCategory;
        tabs.forEach((item) => {
            item.setAttribute('aria-pressed', String(item === tab));
            item.classList.toggle('sn-light', item !== tab);
        });
        filter();
    }));
}

const checklist = document.querySelector('[data-sn-checklist]');
if (checklist) {
    const boxes = [...checklist.querySelectorAll('input[type="checkbox"]')];
    const count = checklist.querySelector('[data-sn-check-count]');
    const format = (number) => number.toLocaleString('fa-IR');
    const update = () => {
        count.textContent = format(boxes.filter((box) => box.checked).length) + ' از ' + format(boxes.length) + ' انجام شده';
    };
    checklist.addEventListener('change', update);
    update();
}

document.querySelectorAll('[data-sn-product-gallery]').forEach(gallery => {
    const photo = gallery.parentElement.querySelector('[data-sn-product-image]');
    const links = [...gallery.querySelectorAll('a')];
    if (!photo || !links.length) return;
    let active = 0;
    const select = index => {
        active = (index + links.length) % links.length;
        const link = links[active];
        photo.removeAttribute('srcset');
        photo.removeAttribute('sizes');
        photo.src = link.href;
        photo.alt = link.getAttribute('aria-label') || '';
        links.forEach((item, i) => item.setAttribute('aria-current', String(i === active)));
        if (link.offsetParent && (link.offsetLeft < link.parentElement.scrollLeft ||
            link.offsetLeft + link.offsetWidth > link.parentElement.scrollLeft + link.parentElement.clientWidth)) {
            link.scrollIntoView({block:'nearest', inline:'nearest'});
        }
    };
    gallery.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (!link || !links.includes(link) || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        select(links.indexOf(link));
    });
    gallery.querySelector('[data-sn-gallery-prev]')?.addEventListener('click', () => select(active - 1));
    gallery.querySelector('[data-sn-gallery-next]')?.addEventListener('click', () => select(active + 1));
});

for (const reader of document.querySelectorAll('[data-sn-public-reader]')) {
    const pages = [...reader.querySelectorAll('figure')];
    const previous = reader.querySelector('[data-sn-reader-prev]');
    const next = reader.querySelector('[data-sn-reader-next]');
    const zoom = reader.querySelector('[data-sn-reader-zoom]');
    const counter = reader.querySelector('[data-sn-reader-count]');
    const format = new Intl.NumberFormat('fa-IR');
    const dots = [...reader.querySelectorAll('[data-sn-sample-index]')];
    const screen = matchMedia('(max-width: 640px)');
    let index = 0;
    function show() {
        const visible = reader.classList.contains('is-zoomed') || pages.length === 1 ? 1 : (screen.matches ? 2 : 4);
        index = Math.min(index, Math.max(0, pages.length - visible));
        pages.forEach((page, i) => { page.hidden = i < index || i >= index + visible; });
        reader.style.setProperty('--sn-visible-samples', Math.min(visible, pages.length - index));
        if (previous) previous.disabled = index === 0;
        const last = Math.max(0, pages.length - visible);
        if (next) next.disabled = index >= last;
        dots.forEach((dot, position) => {
            dot.hidden = position > last;
            dot.setAttribute('aria-current', String(position === index));
        });
        counter.textContent = format.format(index + 1) + (visible > 1 ? '–' + format.format(Math.min(index + visible, pages.length)) : '') + ' از ' + format.format(pages.length);
        zoom.textContent = reader.classList.contains('is-zoomed') ? 'بازگشت به نمونه‌ها' : 'بزرگ‌نمایی';
    }
    previous?.addEventListener('click', () => { index--; show(); });
    next?.addEventListener('click', () => { index++; show(); });
    reader.querySelectorAll('[data-sn-open-sample]').forEach(button => button.addEventListener('click', () => { index = Number(button.dataset.snOpenSample); reader.classList.add('is-zoomed'); zoom.setAttribute('aria-pressed','true'); show(); }));
    zoom.addEventListener('click', () => { zoom.setAttribute('aria-pressed', String(reader.classList.toggle('is-zoomed'))); show(); });
    dots.forEach((dot, position) => dot.addEventListener('click', () => { index = position; show(); }));
    screen.addEventListener('change', show);
    show();
}

for (const input of document.querySelectorAll('.sn-book-detail input.qty')) {
    if (input.type !== 'number') continue;
    for (const [label, step] of [['−',-1], ['+',1]]) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'sn-book-qty';
        button.textContent = label;
        button.setAttribute('aria-label', step > 0 ? 'افزایش تعداد' : 'کاهش تعداد');
        button.addEventListener('click', () => {
            if (step > 0) input.stepUp();
            else input.stepDown();
            input.dispatchEvent(new Event('change', {bubbles:true}));
        });
        if (step < 0) input.before(button);
        else input.after(button);
    }
}

const bookReviewPanel = document.querySelector('.sn-book-review-panel');
if (bookReviewPanel) {
    const openBookReviews = () => {
        if (!/^#(?:sn-product-reviews|reviews|respond|comment-\d+)$/.test(location.hash)) return;
        bookReviewPanel.open = true;
        document.getElementById(location.hash.slice(1))?.scrollIntoView();
    };
    addEventListener('hashchange', openBookReviews);
    openBookReviews();
}
;document.addEventListener('DOMContentLoaded',function(){const panel=document.querySelector('#sn-store-filters'),open=document.querySelector('.sn-filter-open');if(!panel||!open)return;const close=panel.querySelector('.sn-filter-close');const set=v=>{panel.classList.toggle('is-open',v);open.setAttribute('aria-expanded',String(v));if(v)close.focus();else open.focus();};open.addEventListener('click',()=>set(true));close.addEventListener('click',()=>set(false));document.addEventListener('keydown',e=>{if(e.key==='Escape'&&panel.classList.contains('is-open'))set(false);});});
