(() => {
    const button = document.querySelector('.sn-panel-menu-toggle');
    const content = button && document.getElementById(button.getAttribute('aria-controls'));
    if (!content || typeof HTMLDialogElement === 'undefined' || !HTMLDialogElement.prototype.showModal) return;

    const mobile = matchMedia('(max-width: 760px)');
    const marker = document.createComment('mobile menu position');
    content.before(marker);
    const drawer = document.createElement('dialog');
    drawer.className = 'sn-mobile-drawer';
    drawer.setAttribute('aria-label', button.getAttribute('aria-label'));
    drawer.innerHTML = '<div class="sn-drawer-heading"><strong>منوی پنل اسپیناچ</strong><button class="sn-drawer-close" type="button" aria-label="بستن منو">×</button></div>';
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
    const header = document.querySelector('.spinach-admin-top, .sn-student-top');
    if (header) header.prepend(button);
    marker.parentElement.classList.add('sn-sidebar-drawer-ready');
    button.classList.add('is-ready');
})();
