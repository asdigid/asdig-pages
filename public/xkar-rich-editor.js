function initializeXkarRichEditor() {
    const editor = document.querySelector('[data-rich-editor]');
    if (!editor || editor.dataset.richInitialized) return;
    editor.dataset.richInitialized = '1';
    const form = editor.closest('form');
    const body = form.elements.namedItem('body');
    const format = form.elements.namedItem('body_format');
    const visual = editor.querySelector('[data-rich-content]');
    const sourceToolbar = form.querySelector('.publishing-format');
    const originalFormat = editor.dataset.originalFormat;
    const originalBody = body.defaultValue;
    body.after(editor);
    const contentLabel = form.querySelector('label[for="body"]');
    let lastFormat = format.value;

    function sync() {
        const rich = format.value === 'rich';
        editor.hidden = !rich;
        if (contentLabel) {
            contentLabel.htmlFor = rich ? 'xkar-rich-content' : 'body';
            visual.setAttribute('aria-labelledby', contentLabel.id);
        }
        body.required = !rich;
        body.toggleAttribute('data-rich-source-hidden', rich);
        sourceToolbar?.toggleAttribute('data-rich-source-hidden', rich);
    }

    format.addEventListener('change', () => {
        if (format.value === 'rich' && (body.value !== originalBody || (originalBody.trim() && lastFormat !== originalFormat))) {
            alert('Save your current changes before switching to Rich text.');
            format.value = lastFormat;
            return;
        }
        if (lastFormat === 'rich' && format.value !== 'rich' &&
            ((originalFormat === 'rich' && originalBody.trim()) || body.value !== originalBody)) {
            alert('Keep this entry in Rich text to preserve its formatting.');
            format.value = lastFormat;
            return;
        }
        lastFormat = format.value;
        sync();
    });

    visual.addEventListener('paste', event => {
        event.preventDefault();
        document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
    });
    visual.addEventListener('drop', event => event.preventDefault());
    visual.addEventListener('input', () => {
        body.value = visual.innerHTML;
        body.dispatchEvent(new Event('input', { bubbles: true }));
    });
    editor.addEventListener('pointerdown', event => {
        if (event.target.closest('[data-rich-command]')) event.preventDefault();
    });
    editor.addEventListener('click', event => {
        const command = event.target.closest('[data-rich-command]')?.dataset.richCommand;
        if (!command) return;
        visual.focus();
        if (command !== 'undo' && command !== 'redo') {
            document.execCommand('styleWithCSS', false, false);
        }
        if (command === 'link') {
            const link = prompt('Link URL');
            if (link && /^(https?:\/\/|\/(?![/\\])|#)\S*$/i.test(link)) {
                document.execCommand('createLink', false, link);
            }
        } else if (command === 'image') {
            const cover = form.elements.namedItem('cover_path')?.value;
            if (cover) {
                const alt = prompt('Image description', '');
                if (alt !== null) {
                    const image = document.createElement('img');
                    image.src = '/site-media/' + encodeURIComponent(cover);
                    image.alt = alt;
                    document.execCommand('insertHTML', false, image.outerHTML);
                }
            }
            else alert('Choose a cover image in Publishing settings first.');
        } else if (command === 'heading') {
            const block = document.queryCommandValue('formatBlock').toLowerCase();
            document.execCommand('formatBlock', false, block === 'h2' ? 'p' : 'h2');
        } else {
            document.execCommand(command);
        }
        visual.dispatchEvent(new Event('input', { bubbles: true }));
    });
    form.addEventListener('submit', event => {
        if (format.value !== 'rich') return;
        if (originalFormat !== 'rich' || body.value !== originalBody) body.value = visual.innerHTML;
        if ((!visual.textContent.trim() && !visual.querySelector('img')) || Array.from(body.value).length > 30000) {
            event.preventDefault();
            event.stopImmediatePropagation();
            alert('Enter content and keep it within the 30,000-character limit, including formatting.');
            visual.focus();
        }
    }, true);
    form.addEventListener('xkar-editor-recovery-applied', () => {
        lastFormat = format.value;
        sync();
    });
    sync();
}

document.addEventListener('DOMContentLoaded', initializeXkarRichEditor);
document.addEventListener('xkar-admin-content-ready', initializeXkarRichEditor);
