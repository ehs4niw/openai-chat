(() => {
    const number = new Intl.NumberFormat('fa-IR');
    const text = (form, name) => {
        const field = form.elements.namedItem(name) ||
            form.elements.namedItem(name.replace(/^sn_/, 'sn_facet_') + '[]');
        if (!field) return '';
        if (field instanceof RadioNodeList) return [...field].find(option => option.checked)?.dataset.caption || '';
        if (field.type === 'checkbox') return field.checked ? 'فعال' : 'غیرفعال';
        if (field instanceof HTMLSelectElement) {
            return [...field.selectedOptions].map(option => option.value ? option.textContent.trim() : '').filter(Boolean).join('، ');
        }
        if (field.type === 'number' && field.value !== '') return number.format(field.value);
        if (field.type === 'url' && field.value.trim()) return field.validity.valid ? 'پیوند وارد شده' : 'پیوند نامعتبر';
        return field.value.trim();
    };

    for (const form of document.querySelectorAll('[data-sn-workflow]')) {
        const values = form.querySelectorAll('[data-sn-workflow-value]');
        const sync = () => {
            for (const node of values) {
                node.textContent = text(form, node.dataset.snWorkflowValue) || node.dataset.snPlaceholder || '';
            }
            for (const link of form.querySelectorAll('[data-sn-workflow-link]')) {
                const field = form.elements.namedItem(link.dataset.snWorkflowLink);
                const url = field?.value.trim();
                const enabled = url && field.validity.valid && /^https?:\/\//i.test(url);
                if (enabled) link.href = url;
                else link.removeAttribute('href');
                link.hidden = !enabled;
            }
            const correct = form.elements.namedItem('correct');
            if (correct) {
                form.querySelectorAll('[data-sn-answer]').forEach(row => {
                    const active = row.dataset.snAnswer === correct.value;
                    row.classList.toggle('is-correct', active);
                    row.querySelector('small').hidden = !active;
                });
            }
        };
        form.addEventListener('input', sync);
        form.addEventListener('change', sync);
        sync();

        for (const image of form.querySelectorAll('[data-sn-workflow-image]')) {
            const original = image.getAttribute('src');
            let objectUrl;
            form.elements.namedItem(image.dataset.snWorkflowImage)?.addEventListener('change', event => {
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                const file = event.target.files[0];
                objectUrl = file?.type.startsWith('image/') ? URL.createObjectURL(file) : '';
                const source = objectUrl || original;
                if (source) image.src = source;
                else image.removeAttribute('src');
                image.hidden = !source;
            });
        }
    }

})();
