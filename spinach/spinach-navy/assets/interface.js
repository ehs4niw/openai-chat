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

// Store and textbook filters share a bottom sheet on narrow viewports.
(() => {
    const panel = document.querySelector('#sn-store-filters');
    const open = document.querySelector('.sn-filter-open');
    if (!panel || !open) return;
    const close = panel.querySelector('.sn-filter-close');
    const mobile = matchMedia('(max-width:850px)');
    function toggle(show) {
        panel.classList.toggle('is-open', show);
        open.setAttribute('aria-expanded', String(show));
        if (show) {
            panel.setAttribute('role','dialog');
            panel.setAttribute('aria-modal','true');
            close.focus();
        } else {
            panel.removeAttribute('role');
            panel.removeAttribute('aria-modal');
            if (mobile.matches) open.focus();
        }
    }
    open.addEventListener('click', () => toggle(true));
    close.addEventListener('click', () => toggle(false));
    mobile.addEventListener('change', () => {
        if (panel.classList.contains('is-open')) toggle(false);
    });
    document.addEventListener('pointerdown', e => {
        if (panel.classList.contains('is-open') && !panel.contains(e.target)) {
            e.preventDefault();
            toggle(false);
        }
    });
    panel.addEventListener('keydown', e => {
        if (!panel.classList.contains('is-open')) return;
        if (e.key === 'Escape') toggle(false);
        if (e.key !== 'Tab') return;
        const items = [...panel.querySelectorAll('summary,button,a,input,select')].filter(n => !n.disabled && n.getClientRects().length);
        const first = items[0], last = items[items.length - 1];
        if ((e.shiftKey && e.target === first) || (!e.shiftKey && e.target === last)) {
            e.preventDefault();
            (e.shiftKey ? last : first).focus();
        }
    });
})();
