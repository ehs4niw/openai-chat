(() => {
    const editor = document.querySelector('[data-sn-product-editor]');
    if (editor) {
        const sections = [...editor.querySelectorAll('[data-sn-stage]')];
        const steps = [...editor.querySelectorAll('[data-sn-step]')];
        const back = editor.querySelector('[data-sn-back]');
        const forward = editor.querySelector('[data-sn-forward]');
        let current = 0;
        function show(index) {
            current = index;
            sections.forEach((section, i) => { section.hidden = i !== index; });
            steps.forEach((step, i) => {
                if (i === index) step.setAttribute('aria-current', 'step');
                else step.removeAttribute('aria-current');
            });
            editor.dataset.stage = index;
            editor.querySelectorAll('[data-sn-preview-stage]').forEach(node => { node.hidden = Number(node.dataset.snPreviewStage) !== index; });
            const caption = editor.querySelector('[data-sn-stage-caption]');
            if (caption) caption.textContent = caption.dataset['caption' + index];
            const publish = editor.querySelector('[data-sn-publish]');
            if (publish) {
                publish.hidden = index !== sections.length - 1;
                publish.disabled = publish.hidden;
            }
            back.hidden = index === 0;
            forward.hidden = index === sections.length - 1;
        }
        steps.forEach((step, i) => step.addEventListener('click', () => show(i)));
        back.addEventListener('click', () => show(current - 1));
        forward.addEventListener('click', () => show(current + 1));
        editor.addEventListener('invalid', event => {
            const lesson = event.target.closest('[data-sn-lesson]');
            if (lesson) editor.dispatchEvent(new CustomEvent('spinach:select-lesson', {detail: lesson}));
            const index = sections.indexOf(event.target.closest('[data-sn-stage]'));
            if (index >= 0) show(index);
        }, true);
        show(0);
    }
    for (const input of document.querySelectorAll('[data-sn-image-input]')) {
        const preview = (input.closest('.sn-home-image-field') || editor)?.querySelector('[data-sn-current-image]');
        if (!preview) continue;
        const original = preview.src;
        let objectUrl;
        input.addEventListener('change', () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = input.files[0] ? URL.createObjectURL(input.files[0]) : null;
            preview.src = objectUrl || original;
        });
    }
    for (const ordered of document.querySelectorAll('[data-sn-ordered]')) {
        ordered.addEventListener('click', event => {
            const row = event.target.closest('[data-sn-order-item]');
            if (!row) return;
            if (event.target.closest('[data-sn-remove]')) row.remove();
            if (event.target.closest('[data-sn-up]') && row.previousElementSibling) {
                ordered.insertBefore(row, row.previousElementSibling);
                event.target.focus();
            }
        });
    }
    const video = document.querySelector('#sn-course-video video');
    if (video) {
        const key = 'spinach-video-' + video.dataset.snResume;
        const restore = () => {
            try {
                const saved = Number(localStorage.getItem(key));
                if (saved > 0 && saved < video.duration) video.currentTime = saved;
            } catch {}
        };
        if (video.readyState >= 1) restore();
        else video.addEventListener('loadedmetadata',restore,{once:true});
        let savedSecond = -1;
        video.addEventListener('timeupdate', () => {
            const second = Math.floor(video.currentTime);
            if (second === savedSecond) return;
            savedSecond = second;
            try { localStorage.setItem(key, String(second)); } catch {}
        });
        for (const marker of document.querySelectorAll('[data-sn-video-time]')) {
            marker.addEventListener('click', () => { video.currentTime = Number(marker.dataset.snVideoTime); });
        }
    }
})();
