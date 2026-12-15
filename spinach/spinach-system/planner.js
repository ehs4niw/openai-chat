(() => {
    const timer = document.querySelector('[data-study-timer]');
    const form = document.getElementById('sn-planner-log');
    if (!timer || !form) return;
    const output = timer.querySelector('output');
    const toggle = timer.querySelector('[data-timer-toggle]');
    let started = 0;
    let elapsed = 0;
    const duration = () => elapsed + (started ? Date.now() - started : 0);
    const render = () => {
        const seconds = Math.floor(duration() / 1000);
        output.value = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60]
            .map((value) => String(value).padStart(2, '0')).join(':');
        toggle.textContent = started ? 'مکث' : elapsed ? 'ادامه' : 'شروع';
    };
    const pause = () => {
        elapsed = duration();
        started = 0;
        render();
    };
    toggle.addEventListener('click', () => {
        if (started) pause();
        else { started = Date.now(); render(); }
    });
    timer.querySelector('[data-timer-reset]').addEventListener('click', () => {
        started = elapsed = 0;
        render();
    });
    timer.querySelector('[data-timer-use]').addEventListener('click', () => {
        pause();
        const minutes = Math.min(1440, Math.round(elapsed / 60000));
        form.elements.hours.value = Math.floor(minutes / 60);
        form.elements.minutes.value = minutes % 60;
        form.elements.subject.focus();
    });
    setInterval(() => { if (started) render(); }, 250);
    timer.hidden = false;
})();
