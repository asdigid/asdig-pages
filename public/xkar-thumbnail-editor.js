(() => {
    function preview(editor) {
        const select = editor.querySelector('#cover_path');
        const image = editor.querySelector('[data-cover-preview]');
        const url = select.selectedOptions[0]?.dataset.imageUrl;
        if (url) image.src = url;
        else image.removeAttribute('src');
        image.hidden = !url;
    }

    document.addEventListener('change', (event) => {
        const editor = event.target.closest('[data-xkar-cover-editor]');
        if (editor && event.target.id === 'cover_path') preview(editor);
    });

    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-cover-upload], [data-cover-generate]');
        if (!trigger) return;
        const editor = trigger.closest('[data-xkar-cover-editor]');
        const input = editor.querySelector('input[type="file"]');
        const status = editor.querySelector('[data-cover-status]');
        const select = editor.querySelector('#cover_path');
        const file = input.files[0];
        const generate = trigger.hasAttribute('data-cover-generate');
        if (!generate && !file) {
            status.textContent = 'Choose an image first.';
            return;
        }
        const body = new FormData();
        const form = editor.closest('form');
        if (generate) {
            body.append('title', form.elements.title?.value || 'Website');
            body.append('slug', form.elements.slug?.value || '');
        } else {
            body.append('image', file);
        }
        body.append('_token', form.elements._token.value);
        const buttons = editor.querySelectorAll('button');
        buttons.forEach((button) => { button.disabled = true; });
        status.textContent = generate ? 'Preparing thumbnail…' : 'Uploading…';
        try {
            const response = await fetch(generate ? editor.dataset.generateUrl : editor.dataset.uploadUrl, { method: 'POST', body, headers: { Accept: 'application/json' } });
            const image = await response.json();
            if (!response.ok || !image.path || !image.url) throw new Error(image.errors?.image?.[0] ?? 'Could not upload the image.');
            const option = new Option(image.name, image.path, false, true);
            option.dataset.imageUrl = image.url;
            select.add(option);
            select.dispatchEvent(new Event('change', { bubbles: true }));
            input.value = '';
            status.textContent = 'Added to Media Library. Save the entry to apply it.';
        } catch (error) {
            status.textContent = error instanceof SyntaxError ? 'Could not upload the image. Refresh and try again.' : error.message;
        } finally {
            buttons.forEach((button) => { button.disabled = false; });
        }
    });
})();
