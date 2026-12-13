(() => {
    const fields = ['title', 'slug', 'summary', 'body', 'body_format', 'seo_title', 'seo_description'];
    const expiration = 7 * 24 * 60 * 60 * 1000;

    function initialize() {
        const form = document.querySelector('[data-publishing-editor][data-recovery-user]');
        if (!form || form.dataset.recoveryReady) return;
        form.dataset.recoveryReady = '1';

        const panel = document.querySelector('[data-editor-recovery]');
        const message = panel.querySelector('[data-editor-recovery-message]');
        const restore = panel.querySelector('[data-editor-recovery-restore]');
        const discard = panel.querySelector('[data-editor-recovery-discard]');
        const storageKey = path => 'xkar-editor-recovery:' + form.dataset.recoveryUser + ':' + path;
        const key = storageKey(form.dataset.recoveryPath);
        const version = form.elements.namedItem('editor_version')?.value ?? '';
        const submission = form.elements.namedItem('editor_submission');
        const field = name => form.elements.namedItem(name);

        function read(storagePath) {
            try {
                const saved = JSON.parse(localStorage.getItem(storagePath) ?? 'null');
                if (saved && typeof saved.values === 'object' && Date.now() - saved.time < expiration) return saved;
                if (saved) localStorage.removeItem(storagePath);
            } catch {}
            return null;
        }

        function clear(storagePath) {
            try { localStorage.removeItem(storagePath); } catch {}
        }

        const confirmed = form.dataset.recoveryClearSubmission;
        if (confirmed && form.dataset.recoveryClearPath) {
            const savedKey = storageKey(form.dataset.recoveryClearPath);
            if (read(savedKey)?.submission === confirmed) clear(savedKey);
        }

        const saved = read(key);
        if (saved) {
            panel.hidden = false;
            message.textContent = saved.version === version
                ? 'Unsaved text and SEO edits are available from this browser.'
                : 'Local edits are older than the saved version. Review the current content before restoring them.';
        }

        function write(submissionId) {
            const values = Object.fromEntries(fields.filter(name => field(name)).map(name => [name, field(name).value]));
            try {
                localStorage.setItem(key, JSON.stringify({ values, version, time: Date.now(), submission: submissionId }));
            } catch {}
        }

        function handleEdit(event) {
            if (!fields.includes(event.target.name)) return;
            panel.hidden = true;
            write(null);
        }
        form.addEventListener('input', handleEdit);
        form.addEventListener('change', handleEdit);

        form.addEventListener('submit', event => {
            if (event.defaultPrevented || event.submitter?.value === 'preview') return;
            submission.value = window.crypto?.randomUUID?.() ?? (Date.now() + '-' + Math.random().toString(36).slice(2));
            write(submission.value);
        });

        discard.addEventListener('click', () => {
            clear(key);
            panel.hidden = true;
        });

        restore.addEventListener('click', async () => {
            const snapshot = read(key);
            if (!snapshot) {
                panel.hidden = true;
                return;
            }
            const values = snapshot.values;
            const visual = form.querySelector('[data-rich-content]');
            let safeBody;
            if (values.body_format === 'rich' && visual) {
                restore.disabled = discard.disabled = true;
                try {
                    const response = await fetch(form.dataset.recoveryRichUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': field('_token').value,
                        },
                        body: JSON.stringify({ body: values.body }),
                    });
                    if (!response.ok) throw new Error('Recovery request failed.');
                    safeBody = (await response.json()).body;
                    if (!form.isConnected) return;
                } catch {
                    message.textContent = 'Could not restore rich text. Your local edits are still available. Try again after signing in.';
                    return;
                } finally {
                    restore.disabled = discard.disabled = false;
                }
            }
            for (const name of fields) {
                if (field(name) && typeof values[name] === 'string') field(name).value = values[name];
            }
            if (typeof safeBody === 'string') {
                field('body').value = safeBody;
                visual.innerHTML = safeBody;
            }
            form.dispatchEvent(new Event('xkar-editor-recovery-applied'));
            field('body')?.dispatchEvent(new Event('input', { bubbles: true }));
            panel.hidden = true;
        });
    }

    document.addEventListener('DOMContentLoaded', initialize);
    document.addEventListener('xkar-admin-content-ready', initialize);
})();
