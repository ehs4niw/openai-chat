(() => {
    const form = document.querySelector('[data-sn-product-editor]');
    if (!form) return;
    const field = name => form.elements.namedItem(name);
    const number = new Intl.NumberFormat('fa-IR');
    const make = (tag, text) => {
        const node = document.createElement(tag);
        node.textContent = text;
        return node;
    };
    const list = form.querySelector('[data-sn-lessons]');
    const lessonField = (row, name) => row.querySelector('[name$="[' + name + ']"]');
    const lessons = () => [...list.querySelectorAll('[data-sn-lesson]')];
    let selected = list?.firstElementChild;
    const lessonTitle = row => lessonField(row, 'title').value.trim() || 'جلسهٔ بدون عنوان';
    const refreshCourse = () => {
        if (!list) return;
        const rows = lessons();
        if (!rows.includes(selected)) selected = rows[0];
        const chapters = new Map();
        const outline = form.querySelector('[data-sn-lesson-preview]');
        outline.replaceChildren();
        for (const row of rows) {
            row.hidden = row !== selected;
            const name = lessonField(row, 'chapter').value.trim() || 'بدون فصل';
            if (!chapters.has(name)) chapters.set(name, []);
            chapters.get(name).push(row);
            if (lessonField(row, 'title').value.trim()) {
                const access = field('sn_free_course')?.checked || lessonField(row, 'preview').checked ? 'نمونهٔ رایگان' : 'پس از خرید';
                outline.append(make('li', lessonTitle(row) + ' · ' + access));
            }
        }
        const tree = form.querySelector('[data-sn-course-tree]');
        const focusedIndex = [...tree.querySelectorAll('button')].indexOf(document.activeElement);
        tree.replaceChildren();
        for (const [name, group] of chapters) {
            const section = make('section', '');
            section.append(make('h5', name + ' · ' + number.format(group.length) + ' جلسه'));
            for (const row of group) {
                const button = make('button', lessonTitle(row));
                button.type = 'button';
                button.setAttribute('aria-pressed', String(row === selected));
                button.addEventListener('click', () => { selected = row; refreshCourse(); });
                section.append(button);
            }
            tree.append(section);
        }
        if (focusedIndex >= 0) tree.querySelectorAll('button')[focusedIndex]?.focus();
        const preview = form.querySelector('[data-sn-lesson-view]');
        preview.replaceChildren();
        if (!selected) {
            preview.append(make('p', 'برای پیش‌نمایش، یک جلسه اضافه کنید.'));
            return;
        }
        preview.append(make('h4', lessonTitle(selected)));
        const duration = lessonField(selected, 'duration').value;
        if (duration) preview.append(make('p', number.format(duration) + ' دقیقه'));
        for (const [name, label] of [['video','ویدیوی جلسه'],['resource','درسنامهٔ جلسه']]) {
            const input = lessonField(selected, name);
            if (!input.validity.valid || !/^https?:\/\//i.test(input.value)) continue;
            const link = make('a', label);
            link.href = input.value;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            preview.append(link);
        }
        for (const name of ['markers','resources','checklist']) {
            for (const line of lessonField(selected, name).value.split('\n').filter(line => line.trim())) preview.append(make('p', line));
        }
        for (const name of ['practice','exam','stage_exam']) {
            const input = lessonField(selected, name);
            if (input.value) preview.append(make('p', input.selectedOptions[0].textContent));
        }
    };
    if (list) {
        const template = list.lastElementChild.cloneNode(true);
        if (list.childElementCount > 1) list.lastElementChild.remove();
        let index = 0;
        const add = chapter => {
            const row = template.cloneNode(true);
            index++;
            for (const input of row.querySelectorAll('input,textarea,select')) {
                input.name = input.name.replace('[new-0]', '[new-' + index + ']');
                if (input.type === 'checkbox') input.checked = false;
                else input.value = '';
            }
            lessonField(row, 'chapter').value = chapter;
            list.append(row);
            selected = row;
            refreshCourse();
            lessonField(row, chapter ? 'title' : 'chapter').focus();
        };
        form.querySelector('[data-sn-add-lesson]').addEventListener('click', () => add(selected ? lessonField(selected, 'chapter').value : ''));
        form.querySelector('[data-sn-add-chapter]').addEventListener('click', () => add(''));
        form.addEventListener('spinach:select-lesson', event => { selected = event.detail; refreshCourse(); });
        new MutationObserver(refreshCourse).observe(list, {childList:true});
    }

    const reader = form.querySelector('[data-sn-reader]');
    let readerSources = [];
    let page = 0;
    const showPage = () => {
        const spread = reader.classList.contains('is-zoomed') ? 1 : 2;
        reader.querySelectorAll('.sn-reader-spread img').forEach((image, index) => {
            const src = index < spread ? readerSources[page + index] : '';
            image.hidden = !src;
            if (src) image.src = src;
            else image.removeAttribute('src');
        });
        const range = spread === 2 && readerSources[page + 1]
            ? number.format(page + 1) + ' و ' + number.format(page + 2) : number.format(page + 1);
        reader.querySelector('[data-sn-reader-empty]').hidden = !!readerSources.length;
        reader.querySelector('[data-sn-reader-caption]').hidden = !readerSources.length;
        reader.querySelector('[data-sn-reader-caption]').textContent = readerSources.length ? range + ' از ' + number.format(readerSources.length) : 'هنوز نمونه‌صفحه‌ای انتخاب نشده است.';
        reader.querySelector('[data-sn-page="-1"]').disabled = page === 0;
        reader.querySelector('[data-sn-page="1"]').disabled = page + spread >= readerSources.length;
        reader.querySelector('[data-sn-zoom]').disabled = !readerSources.length;
    };
    if (reader) {
        const mediaTab = name => {
            field('sn_media_tab').value = name;
            for (const button of form.querySelectorAll('[data-sn-media-tab]')) {
                button.setAttribute('aria-pressed', String(button.dataset.snMediaTab === name));
            }
            form.querySelectorAll('[data-sn-media-panel]').forEach(panel => { panel.hidden = panel.dataset.snMediaPanel !== name; });
        };
        for (const button of form.querySelectorAll('[data-sn-media-tab]')) {
            button.addEventListener('click', () => mediaTab(button.dataset.snMediaTab));
        }
        const params = new URLSearchParams(location.search);
        if (params.get('sn_media') === 'samples' || params.get('sn_media') === 'gallery') {
            form.querySelector('[data-sn-step="1"]').click();
            mediaTab(params.get('sn_media'));
        }
        const uploadQueues = new Map();
        const coverInput = field('sn_cover[]');
        const uploadError = form.querySelector('[data-sn-upload-error]');
        const allFiles = () => [...coverInput.files, ...[...uploadQueues.values()].flatMap(getFiles => getFiles())];
        // Serialize queues explicitly: selecting another batch must never discard earlier files.
        form.addEventListener('formdata', event => {
            for (const [name, getFiles] of uploadQueues) {
                const files = getFiles();
                event.formData.delete(name);
                files.forEach(file => event.formData.append(name, file, file.name));
                event.formData.set('sn_count_' + name.replace('[]', ''), String(files.length));
            }
            event.formData.set('sn_count_sn_cover', String(coverInput.files.length));
        });
        form.addEventListener('submit', event => {
            const files = allFiles();
            const maxFiles = Number(form.dataset.uploadMaxFiles);
            const maxSize = Number(form.dataset.uploadMaxSize);
            const postMax = Number(form.dataset.postMaxSize);
            const tooBig = files.find(file => maxSize > 0 && file.size > maxSize);
            const bytes = files.reduce((sum, file) => sum + file.size, 0);
            let error = '';
            if (maxFiles > 0 && files.length > maxFiles) error = 'تعداد فایل‌ها از محدودیت سرور بیشتر است؛ در چند نوبت ذخیره کنید.';
            else if (tooBig) error = 'حجم فایل «' + tooBig.name + '» از محدودیت سرور بیشتر است.';
            else if (postMax > 0 && bytes >= postMax) error = 'حجم مجموع فایل‌ها بیش از ظرفیت درخواست سرور است؛ در چند نوبت ذخیره کنید.';
            uploadError.hidden = !error;
            uploadError.textContent = error;
            if (error) {
                event.preventDefault();
                form.querySelector('[data-sn-step="1"]').click();
                uploadError.scrollIntoView({block:'center'});
            }
        });
        const setupMedia = (name, ordered, update) => {
            const input = field(name);
            const wrapper = form.querySelector(ordered);
            const queue = [...form.querySelectorAll('[data-sn-new-media]')].find(node => node.dataset.snNewMedia === name);
            let URLs = [];
            let pending = [];
            const notice = make('p', '');
            notice.className = 'sn-media-notice';
            notice.setAttribute('role', 'status');
            wrapper.after(queue);
            queue.before(notice);
            uploadQueues.set(name, () => pending);
            const syncFiles = () => { input.value = ''; };
            const sampleList = name === 'sn_samples[]';
            let draggedRow = null;
            for (const list of [wrapper, queue]) {
                list.addEventListener('dragstart', event => {
                    const handle = event.target.closest('.sn-media-grip');
                    if (!handle) return;
                    draggedRow = handle.parentElement;
                    event.dataTransfer.setData('text/plain', '');
                    event.dataTransfer.effectAllowed = 'move';
                });
                list.addEventListener('dragover', event => {
                    if (draggedRow?.parentElement === list) event.preventDefault();
                });
                list.addEventListener('drop', event => {
                    if (draggedRow?.parentElement !== list) return;
                    event.preventDefault();
                    const rows = Array.from(list.children);
                    const from = rows.indexOf(draggedRow);
                    const to = rows.findIndex(row => row.contains(event.target));
                    if (to < 0 || to === from) return;
                    if (list === wrapper) {
                        list.insertBefore(draggedRow, from < to ? rows[to].nextElementSibling : rows[to]);
                    } else {
                        const [file] = pending.splice(from, 1);
                        pending.splice(to, 0, file);
                        syncFiles();
                        refresh();
                    }
                    draggedRow = null;
                });
                list.addEventListener('dragend', () => { draggedRow = null; });
            }
            const labelItem = (index) => (sampleList ? 'صفحهٔ ' : 'تصویر ') + number.format(index + 1);
            const styleRow = (row, index) => {
                let label = row.querySelector('.sn-media-item-label');
                if (!label) {
                    label = make('span', '');
                    label.className = 'sn-media-item-label';
                    row.prepend(label);
                    const grip = make('span', '⠿');
                    grip.className = 'sn-media-grip';
                    grip.draggable = true;
                    grip.setAttribute('aria-hidden', 'true');
                    row.append(grip);
                }
                label.textContent = labelItem(index);
                const up = row.querySelector('[data-sn-up]');
                const remove = row.querySelector('[data-sn-remove]');
                up.textContent = '↑';
                up.setAttribute('aria-label', 'انتقال ' + labelItem(index) + ' به بالا');
                remove.textContent = '';
                remove.innerHTML = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V3h8v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/></svg>';
                remove.setAttribute('aria-label', 'حذف ' + labelItem(index));
            };
            const refresh = () => {
                const savedRows = Array.from(wrapper.children);
                savedRows.forEach(styleRow);
                URLs.forEach(url => URL.revokeObjectURL(url));
                const files = [...pending];
                URLs = files.slice(0,12).map(file => URL.createObjectURL(file));
                queue.replaceChildren(...URLs.map((url, index) => {
                    const card = make('div', '');
                    if (url) {
                        const img = new Image();
                        img.src = url;
                        img.alt = '';
                        card.append(img);
                    }
                    card.title = files[index].name;
                    card.append(make('small', 'در انتظار ذخیره'));
                    for (const [label, remove] of [['بالا', false], ['حذف', true]]) {
                        const button = make('button', label);
                        button.type = 'button';
                        button.className = 'sn-student-button';
                        if (remove) button.dataset.snRemove = '';
                        else button.dataset.snUp = '';
                        button.disabled = !remove && index === 0;
                        button.addEventListener('click', () => {
                            const [file] = files.splice(index, 1);
                            if (!remove) files.splice(index - 1, 0, file);
                            pending = files;
                            syncFiles();
                            notice.textContent = '';
                            refresh();
                        });
                        card.append(button);
                    }
                    styleRow(card, savedRows.length + index);
                    return card;
                }));
                const sources = [...wrapper.querySelectorAll('img')].map(img => img.dataset.full || img.src).concat(URLs.filter(Boolean));
                update(sources);
                const tab = name === 'sn_samples[]' ? 'samples' : 'gallery';
                form.querySelector('[data-sn-media-tab="' + tab + '"] [data-sn-media-count]').textContent = '(' + number.format(sources.length) + ')';
                form.querySelectorAll('[data-sn-ready] li:last-child').forEach(node => {
                    if (name === 'sn_samples[]') node.textContent = 'نمونه‌صفحات' + (readerSources.length ? ' · آماده' : ' · تکمیل نشده');
                });
            };
            input.addEventListener('change', () => {
                const selectedFiles = [...input.files];
                const signature = file => [file.name, file.size, file.lastModified].join(':');
                const queued = new Set(pending.map(signature));
                const added = selectedFiles.filter(file => {
                    const key = signature(file);
                    if (queued.has(key) || !(/^(image\/(jpeg|png|webp))$/.test(file.type) || (!file.type && /\.(jpe?g|png|webp)$/i.test(file.name)))) return false;
                    queued.add(key);
                    return true;
                });
                notice.textContent = pending.length + added.length > 12 ? 'در هر ذخیره می‌توانید تا ۱۲ تصویر جدید اضافه کنید.' : (selectedFiles.length !== added.length ? 'فایل تکراری یا با فرمت نامعتبر اضافه نشد.' : '');
                pending = pending.concat(added).slice(0, 12);
                syncFiles();
                refresh();
            });
            new MutationObserver(refresh).observe(wrapper, {childList:true});
            refresh();
        };
        setupMedia('sn_samples[]', '[data-sn-sample-order]', sources => {
            readerSources = sources;
            page = Math.max(0, Math.min(page, sources.length - 1));
            if (!reader.classList.contains('is-zoomed')) page -= page % 2;
            showPage();
        });
        const galleryPreview = form.querySelector('[data-sn-gallery-preview]');
        const featured = form.querySelector('[data-sn-gallery-feature]');
        let selectedGallery = 0;
        setupMedia('sn_gallery[]', '[data-sn-gallery-order]', sources => {
            selectedGallery = Math.max(0, Math.min(selectedGallery, sources.length - 1));
            const selectImage = index => {
                selectedGallery = index;
                featured.src = sources[index];
                featured.alt = 'تصویر ' + number.format(index + 1) + ' گالری';
                Array.from(galleryPreview.children).forEach((button, position) => {
                    button.setAttribute('aria-pressed', String(index === position));
                });
            };
            featured.hidden = !sources.length;
            form.querySelector('[data-sn-gallery-empty]').hidden = !!sources.length;
            galleryPreview.replaceChildren(...sources.map((src, index) => {
                const button = make('button', '');
                const img = new Image();
                img.src = src;
                img.alt = 'تصویر ' + number.format(index + 1);
                button.type = 'button';
                button.append(img);
                button.addEventListener('click', () => selectImage(index));
                return button;
            }));
            if (sources.length) selectImage(selectedGallery);
        });
        reader.addEventListener('click', event => {
            const button = event.target.closest('button');
            if (!button) return;
            if (button.dataset.snPage) {
                page = Math.max(0, page + Number(button.dataset.snPage) * (reader.classList.contains('is-zoomed') ? 1 : 2));
                showPage();
            } else {
                button.setAttribute('aria-pressed', String(reader.classList.toggle('is-zoomed')));
                if (!reader.classList.contains('is-zoomed')) page -= page % 2;
                button.textContent = reader.classList.contains('is-zoomed') ? '▤ نمایش دو صفحه' : '▤ نمونه‌خوان';
                showPage();
            }
        });
        form.querySelector('[data-sn-open-reader]').addEventListener('click', () => {
            form.querySelector('[data-sn-step="1"]').click();
            mediaTab('samples');
            reader.scrollIntoView({block:'nearest'});
        });
    }
    const refreshPrice = () => {
        const regular = field('price')?.value;
        const sale = field('sn_sale_price')?.value;
        const free = field('sn_free_course')?.checked;
        const onSale = !free && regular && sale !== undefined && sale !== '' && Number(sale) < Number(regular);
        const price = free ? '0' : onSale ? sale : regular;
        form.querySelector('[data-sn-effective-price]').textContent = free ? 'دسترسی رایگان' : price ? 'قیمت خرید: ' + number.format(price) : 'قیمت وارد نشده است.';
        const original = form.querySelector('[data-sn-original-price]');
        original.hidden = !onSale;
        original.textContent = onSale ? number.format(regular) : '';
        const quantity = form.querySelector('[data-sn-preview-quantity]');
        if (quantity) {
            form.querySelector('[data-sn-preview-total]').textContent = price && quantity.validity.valid && quantity.value
                ? 'جمع خرید: ' + number.format(Number(price) * Number(quantity.value)) : '';
        }
    };
    const refresh = () => {
        refreshCourse();
        refreshPrice();
        const checks = [
            ['عنوان', field('title').value.trim()],
            ['تصویر جلد', field('sn_cover[]').files.length || form.dataset.hasCover === '1'],
            [reader ? 'نمونه‌صفحات' : 'حداقل یک جلسه', reader ? readerSources.length : lessons().some(row => lessonField(row, 'title').value.trim())],
        ];
        for (const ready of form.querySelectorAll('[data-sn-ready]')) {
            ready.replaceChildren(...checks.map(([name, ok]) => make('li', name + (ok ? ' · آماده' : ' · تکمیل نشده'))));
        }
    };
    form.addEventListener('input', refresh);
    const editLines = (input, config) => {
        if (input.dataset.enhanced) return;
        input.dataset.enhanced = '1';
        const list = make('div', '');
        list.className = 'sn-editor-lines';
        const add = make('button', config.add);
        add.type = 'button';
        add.className = 'sn-student-button';
        input.after(list, add);
        input.hidden = true;
        const sync = () => {
            input.value = [...list.children].map(row => [...row.querySelectorAll('input')].map(field => field.value.trim()).join(config.separator)).filter(value => value && value !== config.separator).join('\n');
            refresh();
        };
        const insert = (value = '') => {
            const row = make('div', '');
            const parts = config.separator ? value.split(/\s*\|\s*/, 2) : [value];
            config.fields.forEach(([label, type], index) => {
                const control = make('input', '');
                control.setAttribute('aria-label', label);
                control.placeholder = label;
                control.type = type;
                control.value = parts[index] || '';
                row.append(control);
            });
            for (const [label, remove] of [['بالا', false], ['حذف', true]]) {
                const button = make('button', label);
                button.type = 'button';
                button.className = 'sn-student-button';
                button.addEventListener('click', () => {
                    if (remove) row.remove();
                    else if (row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
                    sync();
                });
                row.append(button);
            }
            row.addEventListener('input', event => { event.stopPropagation(); sync(); });
            list.append(row);
            return row.querySelector('input');
        };
        input.value.split(/\r?\n/).filter(Boolean).forEach(insert);
        add.addEventListener('click', () => insert().focus());
    };
    const enhanceLessons = () => {
        for (const row of lessons()) {
            editLines(lessonField(row, 'markers'), {add:'افزودن نقطهٔ زمانی', separator:' | ', fields:[['ثانیه','number'],['عنوان','text']]});
            editLines(lessonField(row, 'resources'), {add:'افزودن جزوه', separator:'', fields:[['نشانی جزوه','url']]});
            editLines(lessonField(row, 'checklist'), {add:'افزودن کار', separator:'', fields:[['عنوان کار','text']]});
        }
    };
    if (list) {
        enhanceLessons();
        new MutationObserver(enhanceLessons).observe(list, {childList:true});
    }
    if (reader) editLines(field('sn_features'), {add:'افزودن ویژگی', separator:'', fields:[['متن ویژگی','text']]});
    refresh();
})();
