(() => {
    const form = document.querySelector('#sn-assign-form');
    if (!form) return;
    const fields = form.elements;
    const students = [...form.querySelectorAll('[data-student-list] label')];
    const bulk = form.querySelector('[data-bulk-list]');
    const list = form.querySelector('[data-student-list]');
    const search = form.querySelector('[data-student-search]');
    const selectedList = form.querySelector('[data-selected-list]');
    const noStudents = form.querySelector('[data-no-students]');
    const summary = Object.fromEntries([...document.querySelectorAll('[data-assign-summary]')].map(node => [node.dataset.assignSummary, node]));
    const format = new Intl.NumberFormat('fa-IR');
    let mode = 'individual';

    function updateSummary() {
        const selected = students.filter(row => row.firstElementChild.checked);
        selectedList.replaceChildren();
        for (const row of selected) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = row.lastElementChild.textContent + ' ×';
            button.addEventListener('click', () => {
                row.firstElementChild.checked = false;
                refresh();
            });
            selectedList.append(button);
        }
        const exam = fields.exam_id.selectedOptions[0];
        form.querySelector('[data-selected-count]').textContent = format.format(selected.length);
        for (const card of form.querySelectorAll('[data-exam]')) {
            card.setAttribute('aria-pressed', String(card.dataset.exam === exam.value));
        }
        const startDate = fields.start_date.value;
        const date = startDate ? new Date(startDate + 'T12:00:00') : null;
        const values = {
            title: exam.value ? exam.textContent : 'آزمونی انتخاب نشده',
            type: exam.dataset.type,
            count: exam.dataset.count && format.format(exam.dataset.count),
            students: format.format(selected.length) + ' نفر',
            start: date && date.toLocaleDateString('fa-IR') + ' · ' + fields.start_time.value,
            duration: fields.duration.value && format.format(fields.duration.value) + ' دقیقه',
            access: fields.active.checked ? 'فعال' : 'غیرفعال',
            key: fields.answers.checked || fields.video.checked ? (fields.deadline.value || fields.duration.value ? 'پس از پایان آزمون' : 'از زمان شروع') : 'غیرفعال',
        };
        for (const [key, value] of Object.entries(values)) summary[key].textContent = value || '—';
    }

    function refresh() {
        const query = search.value.trim().toLowerCase();
        list.hidden = mode !== 'individual';
        bulk.hidden = mode === 'individual';
        bulk.replaceChildren();
        const groups = new Map();
        let visible = 0;
        for (const row of students) {
            const matches = (row.textContent + ' ' + row.dataset.login).toLowerCase().includes(query);
            row.hidden = !matches;
            if (matches) visible++;
            const group = row.dataset[mode];
            if (!group) continue;
            if (!groups.has(group)) groups.set(group, []);
            groups.get(group).push(row.firstElementChild);
        }
        for (const [name, members] of groups) {
            if (!name.toLowerCase().includes(query)) continue;
            const label = document.createElement('label');
            const box = document.createElement('input');
            box.type = 'checkbox';
            box.checked = members.every(input => input.checked);
            box.indeterminate = !box.checked && members.some(input => input.checked);
            box.addEventListener('change', () => {
                for (const input of members) input.checked = box.checked;
                refresh();
            });
            label.append(box, document.createTextNode(name + ' · ' + format.format(members.length) + ' نفر'));
            bulk.append(label);
        }
        noStudents.hidden = mode === 'individual' ? visible > 0 : bulk.childElementCount > 0;
        noStudents.textContent = mode === 'individual' ? 'دانش‌آموزی برای نمایش وجود ندارد.' : 'موردی پیدا نشد. گروه، کلاس و برچسب را در بخش دانش‌آموزان ثبت کنید.';
        updateSummary();
    }

    for (const button of form.querySelectorAll('[data-mode]')) {
        button.addEventListener('click', () => {
            mode = button.dataset.mode;
            for (const item of form.querySelectorAll('[data-mode]')) item.setAttribute('aria-pressed', String(item === button));
            search.value = '';
            search.placeholder = mode === 'individual' ? 'جست‌وجو با نام یا نام کاربری…' : 'جست‌وجو در دسته‌ها…';
            refresh();
        });
    }
    for (const button of form.querySelectorAll('[data-exam]')) {
        button.addEventListener('click', () => {
            fields.exam_id.value = button.dataset.exam;
            fields.exam_id.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }
    form.querySelector('[data-exam-other]')?.addEventListener('click', () => fields.exam_id.focus());
    fields.exam_id.addEventListener('change', () => {
        fields.duration.value = fields.exam_id.selectedOptions[0].dataset.minutes || '';
        updateSummary();
    });
    search.addEventListener('input', refresh);
    list.addEventListener('change', updateSummary);
    form.addEventListener('input', event => {
        if (event.target !== search && !bulk.contains(event.target)) updateSummary();
    });
    form.addEventListener('submit', event => {
        const selected = students.filter(row => row.firstElementChild.checked).length;
        if (selected > 0 && selected <= 250) return;
        event.preventDefault();
        noStudents.textContent = selected ? 'حداکثر ۲۵۰ دانش‌آموز انتخاب کنید.' : 'حداقل یک دانش‌آموز انتخاب کنید.';
        noStudents.hidden = false;
        search.focus();
    });
    fields.exam_id.dispatchEvent(new Event('change', { bubbles: true }));
    refresh();
})();
