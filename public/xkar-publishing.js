document.addEventListener('xkar-admin-content-ready', ({ detail: { signal } }) => {
    const editor = document.querySelector('[data-publishing-editor]');
    const list = document.querySelector('[data-cms-list]');
    const key = 'xkar-publishing-return:' + location.pathname.split('/').slice(0, 3).join('/');
    if (list) {
        document.addEventListener('click', (event) => {
            if (!event.target.closest('[data-cms-results] a:not(.cms-pagination a), [data-new-entry]')) return;
            try {
                sessionStorage.setItem(key, JSON.stringify({ url: location.href, y: window.scrollY }));
            } catch {}
        }, { signal });
        try {
            const saved = JSON.parse(sessionStorage.getItem(key) ?? 'null');
            if (saved?.url === location.href) {
                sessionStorage.removeItem(key);
                requestAnimationFrame(() => window.scrollTo(0, Number(saved.y)));
            }
        } catch {}
    }
    if (!editor) return;
    const back = document.querySelector('[data-publishing-back]');
    try {
        const saved = JSON.parse(sessionStorage.getItem(key) ?? 'null');
        if (saved && back) {
            const target = new URL(saved.url);
            const fallback = new URL(back.href);
            if (target.origin === fallback.origin && (target.pathname === fallback.pathname || target.pathname === '/admin/publishing/content')) back.href = target.href;
        }
    } catch {}
    const body = editor.elements.body;
    let dirty = false;
    editor.addEventListener('input', () => { dirty = true; });
    editor.addEventListener('change', () => { dirty = true; });
    editor.addEventListener('submit', (event) => {
        if (event.submitter?.value !== 'preview') dirty = false;
    });
    window.addEventListener('beforeunload', (event) => {
        if (dirty) { event.preventDefault(); event.returnValue = ''; }
    }, { signal });
    document.addEventListener('xkar-admin-before-navigation', (event) => {
        if (dirty && !window.confirm('Leave this page without saving your changes?')) event.preventDefault();
    }, { signal });
    editor.querySelectorAll('[data-format]').forEach((button) => {
        button.addEventListener('click', () => {
            const selected = body.value.slice(body.selectionStart, body.selectionEnd);
            const formats = { bold: '**' + (selected || 'Text') + '**', heading: '\n## ' + (selected || 'Heading') + '\n', list: '\n- ' + (selected || 'Item') + '\n' };
            const cover = editor.elements.cover_path.value;
            const replacement = button.dataset.format === 'image'
                ? (cover ? '\n![](/site-media/' + cover + ')\n' : '')
                : formats[button.dataset.format];
            if (!replacement) { editor.elements.cover_path.focus(); return; }
            editor.elements.body_format.value = 'markdown';
            body.setRangeText(replacement, body.selectionStart, body.selectionEnd, 'end');
            body.dispatchEvent(new Event('input', { bubbles: true }));
            body.focus();
        });
    });
});
