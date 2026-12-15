(() => {
    const show = (message, success) => {
        document.querySelector('.sn-feedback')?.remove();
        const notice = document.createElement('div');
        notice.className = 'sn-feedback ' + (success ? 'is-success' : 'is-error');
        notice.setAttribute('role', success ? 'status' : 'alert');
        const text = document.createElement('span');
        text.textContent = message;
        const close = document.createElement('button');
        close.type = 'button';
        close.textContent = '×';
        close.setAttribute('aria-label', 'بستن پیام');
        close.addEventListener('click', () => notice.remove());
        notice.append(text, close);
        (document.querySelector('dialog[open]') || document.body).append(notice);
    };
    document.addEventListener('invalid', (event) => {
        const input = event.target;
        if (input.form?.elements.namedItem('action')?.value?.startsWith('spinach_')) {
            show(input.validationMessage, false);
        }
    }, true);
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        const action = form.elements.namedItem('action')?.value;
        const endpoint = new URL(form.action, location.href);
        if (!action?.startsWith('spinach_') || form.method !== 'post' ||
            endpoint.origin !== location.origin || !endpoint.pathname.endsWith('/admin-post.php')) return;
        event.preventDefault();
        if (form.dataset.sending) return;
        const data = new FormData(form);
        if (event.submitter?.name) data.append(event.submitter.name, event.submitter.value);
        form.dataset.sending = '1';
        const button = event.submitter;
        if (button) button.disabled = true;
        try {
            const response = await fetch(endpoint, {method: 'POST', body: data, headers: {'X-Spinach-Form': '1'}, redirect: 'error'});
            const result = await response.json();
            if (!result.success) {
                const message = result.data?.message || 'انجام عملیات ممکن نشد.';
                show(message, false);
                if (/ایمیل|email/i.test(message)) form.querySelector('input[type=email]')?.focus();
                return;
            }
            const destination = new URL(result.data.location, location.href);
            if (destination.origin === location.origin && destination.searchParams.get('saved') === '1') {
                try { sessionStorage.setItem('spinach-feedback-saved', destination.pathname + destination.search); } catch {}
            }
            location.assign(destination.href);
        } catch {
            show('پاسخ سرور دریافت نشد. وضعیت عملیات را پیش از تلاش دوباره بررسی کنید.', false);
        } finally {
            delete form.dataset.sending;
            if (button) button.disabled = false;
        }
    });
    try {
        if (sessionStorage.getItem('spinach-feedback-saved') === location.pathname + location.search) {
            sessionStorage.removeItem('spinach-feedback-saved');
            show('تغییرات ذخیره شد.', true);
        }
    } catch {}
})();

document.querySelectorAll('[data-sn-editor]').forEach((editor) => {
    editor.querySelectorAll('[data-sn-copy]').forEach((input) => {
        const preview = editor.querySelector('[data-sn-preview="' + input.dataset.snCopy + '"]');
        input.addEventListener('input', () => { preview.textContent = input.value; });
    });
    let imageUrl;
    editor.querySelector('[data-sn-preview-file]')?.addEventListener('change', (event) => {
        const file = event.target.files[0];
        const image = editor.querySelector('[data-sn-preview-image]');
        if (!file || !file.type.startsWith('image/')) return;
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        imageUrl = URL.createObjectURL(file);
        image.src = imageUrl;
        image.hidden = false;
    });
    editor.querySelector('[data-sn-free]')?.addEventListener('change', (event) => {
        editor.querySelector('[data-sn-free-preview]').textContent = event.target.checked
            ? 'معارفهٔ رایگان فعال است' : 'معارفهٔ رایگان فعلاً در دسترس نیست';
    });
    editor.querySelectorAll('[data-sn-list]').forEach((field) => {
        const list = document.createElement('div');
        const items = [];
        const button = (text, label, action) => {
            const control = document.createElement('button');
            control.type = 'button';
            control.textContent = text;
            control.setAttribute('aria-label', label);
            control.addEventListener('click', action);
            return control;
        };
        const sync = () => { field.value = items.map((item) => item.value.trim()).filter(Boolean).join('\n'); };
        const render = () => {
            list.replaceChildren();
            items.forEach((input, index) => {
                const row = document.createElement('div');
                row.className = 'sn-editor-list-row';
                const move = (step) => {
                    const target = index + step;
                    if (target < 0 || target >= items.length) return;
                    [items[index], items[target]] = [items[target], items[index]];
                    sync();
                    render();
                    input.focus();
                };
                row.append(input, button('↑', 'انتقال به بالا', () => move(-1)), button('↓', 'انتقال به پایین', () => move(1)),
                    button('×', 'حذف ردیف', () => { items.splice(index, 1); sync(); render(); }));
                list.append(row);
            });
        };
        const add = (value) => {
            const input = document.createElement('input');
            input.value = value;
            input.setAttribute('aria-label', field.name === 'consult_guide' ? 'مرحلهٔ رزرو' : 'مزیت');
            input.addEventListener('input', sync);
            items.push(input);
            return input;
        };
        field.value.split(/\r?\n/).filter(Boolean).forEach(add);
        field.hidden = true;
        field.after(list, button('افزودن ردیف', 'افزودن ردیف', () => { const input = add(''); render(); input.focus(); }));
        render();
    });
});

