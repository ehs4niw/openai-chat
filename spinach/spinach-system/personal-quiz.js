(() => {
    const form = document.getElementById('sn-personal-quiz');
    const clock = document.querySelector('[data-sn-quiz-seconds]');
    if (clock) {
        const deadline = Date.now() + Number(clock.dataset.snQuizSeconds) * 1000;
        const timer = window.setInterval(() => {
            const seconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            clock.textContent = new Date(seconds * 1000).toISOString().slice(11, 19);
            if (!seconds) window.clearInterval(timer);
        }, 250);
    }
    for (const date of document.querySelectorAll('[data-sn-quiz-date]')) {
        date.textContent = new Date(date.dateTime).toLocaleDateString('fa-IR', { timeZone: 'Asia/Tehran' });
    }
    if (!form) return;
    const format = new Intl.NumberFormat('fa-IR');
    const catalog = JSON.parse(form.dataset.catalog);
    const { grade, lesson } = form.elements;
    const topicList = form.querySelector('[data-sn-topics]');
    const summary = document.querySelectorAll('[data-sn-summary]');
    const createButton = document.querySelector('.sn-builder-summary button[form="sn-personal-quiz"]');

    function updateSummary() {
        const topics = [...topicList.querySelectorAll(':checked')].map(input => input.value);
        for (const item of summary) {
            const field = item.dataset.snSummary;
            item.textContent = field === 'topic'
                ? (topics.join('، ') || 'همهٔ مباحث درس')
                : (form.elements[field].value || '—');
            if (field === 'count' || field === 'minutes') {
                item.textContent = form.elements[field].value ? format.format(form.elements[field].value) : '—';
            }
        }
        createButton.disabled = !lesson.value;
    }

    function updateTopics(selected = []) {
        topicList.replaceChildren();
        const subjects = catalog[grade.value] || {};
        const topics = Object.prototype.hasOwnProperty.call(subjects, lesson.value) ? subjects[lesson.value] : {};
        for (const topic of Object.keys(topics)) {
            const option = document.createElement('label');
            const input = document.createElement('input');
            input.type = 'checkbox';
            input.name = 'topics[]';
            input.value = topic;
            input.checked = selected.includes(topic);
            option.append(input, document.createTextNode(topic));
            topicList.append(option);
        }
        updateSummary();
    }

    function updateLessons(selected = '', selectedTopics = []) {
        lesson.replaceChildren(new Option('انتخاب درس', ''));
        for (const subject of Object.keys(catalog[grade.value] || {})) {
            lesson.add(new Option(subject, subject, false, selected === subject));
        }
        updateTopics(selectedTopics);
    }

    grade.addEventListener('change', () => updateLessons());
    lesson.addEventListener('change', () => updateTopics());
    form.addEventListener('input', updateSummary);
    const steps = form.querySelectorAll('.sn-builder-steps a');
    for (const step of steps) {
        step.addEventListener('click', () => {
            for (const item of steps) item.removeAttribute('aria-current');
            step.setAttribute('aria-current', 'step');
        });
    }
    updateLessons(lesson.dataset.selected, JSON.parse(topicList.parentElement.dataset.selected));
})();
