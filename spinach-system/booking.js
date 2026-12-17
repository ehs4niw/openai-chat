document.querySelectorAll('[data-sn-booking]').forEach((form) => {
    const calendar = form.querySelector('[data-booking-persian]');
    const selected = form.querySelector('[data-booking-selection]');
    const count = form.querySelector('[data-booking-count]');
    const submit = form.querySelector('[data-booking-submit]');
    const inputs = Array.from(form.querySelectorAll('input[name="slots[]"]'));
    const permitted = !submit.disabled;
    const dayPanels = new Map(Array.from(form.querySelectorAll('[data-booking-date]'), (panel) => [panel.dataset.bookingDate, panel]));
    const digits = new Intl.NumberFormat('fa-IR');
    const parse = (key) => Date.parse(key + 'T12:00:00Z');
    const dayLength = 86400000;
    let activeDay = '';
    let renderCalendar = () => {};

    const caption = (input) => {
        if (!calendar.hidden) {
            const date = input.closest('[data-booking-date]').dataset.bookingDate;
            return new Intl.DateTimeFormat('fa-IR-u-ca-persian', {weekday: 'long', month: 'long', day: 'numeric', timeZone: 'UTC'})
                .format(parse(date)) + '، ساعت ' + input.dataset.clock.replace(/\d/g, (value) => digits.format(Number(value)));
        }
        return input.dataset.caption;
    };

    const renderSelection = () => {
        const picked = inputs.filter((input) => input.checked);
        inputs.forEach((input) => { input.disabled = !input.checked && picked.length >= 3; });
        submit.disabled = !permitted || !picked.length;
        count.textContent = digits.format(picked.length) + ' از ۳';
        selected.replaceChildren();
        ['اول', 'دوم', 'سوم'].forEach((label, index) => {
            const row = document.createElement('li');
            const title = document.createElement('strong');
            title.textContent = 'زمان پیشنهادی ' + label;
            const time = document.createElement('small');
            const input = picked[index];
            time.textContent = input ? caption(input) : 'انتخاب نشده';
            row.append(title, time);
            if (input) {
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.textContent = '×';
                remove.setAttribute('aria-label', 'برداشتن زمان پیشنهادی ' + label);
                remove.addEventListener('click', () => {
                    input.checked = false;
                    renderSelection();
                    selected.children[index]?.querySelector('button')?.focus();
                });
                row.append(remove);
            }
            selected.append(row);
        });
        renderCalendar();
    };

    const numeric = new Intl.DateTimeFormat('en-u-ca-persian', {day: 'numeric', timeZone: 'UTC'});
    if (numeric.resolvedOptions().calendar === 'persian') {
        const monthTitle = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {month: 'long', year: 'numeric', timeZone: 'UTC'});
        const persianDay = (timestamp) => Number(numeric.formatToParts(timestamp).find((part) => part.type === 'day').value);
        const firstDay = (timestamp) => timestamp - (persianDay(timestamp) - 1) * dayLength;
        const keyOf = (timestamp) => new Date(timestamp).toISOString().slice(0, 10);
        const start = inputs.find((input) => input.checked)?.closest('[data-booking-date]').dataset.bookingDate || calendar.dataset.today;
        let month = firstDay(parse(start));

        const jumpToDate = (key) => {
            activeDay = key;
            dayPanels.forEach((panel, date) => { panel.hidden = date !== key; panel.open = date === key; });
            renderCalendar();
            dayPanels.get(key)?.querySelector('summary').focus();
        };
        renderCalendar = () => {
            calendar.replaceChildren();
            const nav = document.createElement('div');
            nav.className = 'sn-booking-month-nav';
            const title = document.createElement('strong');
            title.textContent = monthTitle.format(month);
            const arrow = (label, text, step) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = text;
                button.setAttribute('aria-label', label);
                button.addEventListener('click', () => {
                    month = firstDay(month + step * dayLength);
                    renderCalendar();
                    calendar.querySelector('[aria-label="' + label + '"]').focus();
                });
                return button;
            };
            nav.append(arrow('ماه قبل', '›', -1), title, arrow('ماه بعد', '‹', 32));
            const grid = document.createElement('div');
            grid.className = 'sn-booking-calendar';
            ['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'].forEach((label) => {
                const cell = document.createElement('span');
                cell.textContent = label;
                grid.append(cell);
            });
            const offset = (new Date(month).getUTCDay() + 1) % 7;
            for (let index = 0; index < offset; index++) grid.append(document.createElement('span'));
            for (let day = 0; day < 31; day++) {
                const timestamp = month + day * dayLength;
                if (day && persianDay(timestamp) === 1) break;
                const key = keyOf(timestamp);
                const available = dayPanels.has(key);
                const cell = document.createElement(available ? 'button' : 'span');
                cell.textContent = digits.format(day + 1);
                if (available) {
                    cell.type = 'button';
                    cell.setAttribute('aria-pressed', String(activeDay === key));
                    cell.addEventListener('click', () => jumpToDate(key));
                } else cell.className = 'is-unavailable';
                grid.append(cell);
            }
            calendar.append(nav, grid);
        };
        const firstMatch = Array.from(dayPanels.keys()).find((key) => firstDay(parse(key)) === month) || '';
        dayPanels.forEach((panel, key) => { panel.hidden = key !== firstMatch; panel.open = key === firstMatch; });
        activeDay = firstMatch;
        calendar.hidden = false;
    }
    form.addEventListener('change', renderSelection);
    renderSelection();
});
