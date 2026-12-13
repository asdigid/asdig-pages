(() => {
    const form = document.querySelector('form[data-publishing-editor]');
    const content = form?.querySelector(':scope > textarea[name="body"]');
    const actions = form?.querySelector(':scope > .publishing-actions');
    if (!content || !actions || form.classList.contains('pages-writing-layout')) return;

    const writing = document.createElement('div');
    writing.className = 'pages-writing-body';
    const settings = document.createElement('details');
    settings.className = 'pages-writing-settings';
    settings.open = window.matchMedia('(min-width: 901px)').matches
        || Boolean(form.querySelector('[aria-invalid="true"]'));
    const title = document.createElement('summary');
    title.textContent = 'Publishing settings';
    const fields = document.createElement('div');
    fields.className = 'pages-writing-fields';
    settings.append(title, fields);

    const writingFields = new Set(['title', 'summary', 'body']);
    const controls = [...form.children].map(element => [element, element.matches('label') ? element.control : element]);
    for (const [element, field] of controls) {
        if (element === actions || element.matches('input[type="hidden"], script, template')) continue;
        const isWriting = writingFields.has(field?.name) || element.matches('.publishing-format');
        (isWriting ? writing : fields).append(element);
    }
    form.append(writing, settings, actions);
    form.classList.add('pages-writing-layout');
    actions.classList.add('pages-writing-actions');

    form.addEventListener('invalid', event => {
        if (settings.contains(event.target)) settings.open = true;
    }, true);

    const toolbar = writing.querySelector('.publishing-format');
    const format = form.elements.namedItem('body_format');
    if (!toolbar || !format) return;

    for (const [label, marker] of [['Italic', '*'], ['Inline code', '`']]) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.addEventListener('click', () => {
            const start = content.selectionStart;
            const selected = content.value.slice(start, content.selectionEnd) || 'Text';
            content.setRangeText(marker + selected + marker, start, content.selectionEnd, 'select');
            format.value = 'markdown';
            content.dispatchEvent(new Event('input', { bubbles: true }));
            content.focus();
            content.setSelectionRange(start + 1, start + 1 + selected.length);
        });
        toolbar.append(button);
    }
})();
