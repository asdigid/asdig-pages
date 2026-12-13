document.addEventListener('DOMContentLoaded', () => {
    for (const form of document.querySelectorAll('form[data-xkar-editor-layout]')) {
        const body = form.elements.namedItem('body');
        const actions = form.querySelector('.publishing-actions');
        if (!body || !actions || form.classList.contains('xkar-editor-layout')) continue;

        if (form.dataset.xkarEditorLayout === 'stories') {
            for (const fieldset of form.querySelectorAll('fieldset')) {
                if (/^section appearance$/i.test(fieldset.querySelector('legend')?.textContent.trim())) {
                    fieldset.hidden = true;
                }
            }
            const parent = form.querySelector('select[name="parent_id"]');
            if (parent) {
                for (const label of [...parent.labels]) label.remove();
                parent.remove();
            }
        }

        const make = (tag, className) => {
            const element = document.createElement(tag);
            element.className = className;
            return element;
        };
        const writing = make('div', 'xkar-editor-writing');
        const settings = make('div', 'xkar-editor-settings');
        const groups = new Map([
            ['media', 'Media'],
            ['seo', 'SEO'],
            ['style', 'Section appearance'],
            ['publishing', 'Publishing settings'],
        ].map(([key, title]) => {
            const publishing = key === 'publishing';
            const panel = make(publishing ? 'section' : 'details', 'xkar-editor-panel');
            const heading = document.createElement(publishing ? 'h2' : 'summary');
            heading.textContent = title;
            const fields = make('div', 'xkar-editor-fields');
            panel.dataset.editorSection = key;
            panel.append(heading, fields);
            return [key, {panel, fields}];
        }));
        const assigned = new Map();
        const writingFields = ['title', 'summary', 'body_format', 'body'];
        const legacyWriting = form.querySelector(':scope > .pages-writing-body');
        const legacySettings = form.querySelector(':scope > .pages-writing-settings');
        const legacyFields = legacySettings?.querySelector('.pages-writing-fields');

        const nodes = [...form.children].flatMap(element => {
            if (element === legacyWriting) return [...element.children];
            if (element === legacySettings && legacyFields) return [...legacyFields.children];
            return [element];
        });
        const controls = new Map();
        for (const node of nodes) {
            const control = node.matches('label') ? node.control : node;
            if (control?.name) controls.set(node, control.name);
        }

        function sectionFor(node, name, previous) {
            if (node.matches('[data-rich-editor], .publishing-format, label[for="xkar-rich-content"]')) return 'body';
            if (writingFields.includes(name)) return name;
            if (node.matches('[data-story-saved-links]')) return 'publishing';
            if (node.matches('fieldset') && /section appearance/i.test(node.querySelector('legend')?.textContent)) return 'style';
            if (/^seo_/.test(name) || node.querySelector('[name^="seo_"]')) return 'seo';
            if (node.matches('[data-story-images-editor]') || /(?:cover|thumbnail|media|image)/i.test(name) ||
                node.querySelector('[name="cover_path"], input[type="file"]')) return 'media';
            if (node.matches('p, small') && (/published url starts|keep the slug/i.test(node.textContent) || node.querySelector('time'))) {
                return 'publishing';
            }
            if (name || node.querySelector('input, select, textarea')) return 'publishing';
            return previous;
        }

        let previous = 'publishing';
        nodes.forEach(node => {
            if (node === actions || node.matches('input[type="hidden"], fieldset[hidden], script, template')) {
                if (node !== actions) form.append(node);
                return;
            }
            const name = controls.get(node) || '';
            const group = sectionFor(node, name, previous);
            if (!assigned.has(group)) assigned.set(group, []);
            assigned.get(group).push(node);
            previous = group;
        });

        function appendFields(target, elements, includeHelp = false) {
            for (let index = 0; index < elements.length; index++) {
                const element = elements[index];
                if (element.matches('label') && element.control && element.control === elements[index + 1]
                    && !element.control.matches('input[type="checkbox"], input[type="radio"]')) {
                    const field = make('div', 'xkar-editor-field');
                    field.append(element, elements[++index]);
                    const help = elements[index + 1];
                    if (includeHelp && help?.matches('p, small') && !help.querySelector('time')) {
                        field.append(help);
                        index++;
                    }
                    target.append(field);
                } else {
                    target.append(element);
                }
            }
        }

        for (const name of writingFields) appendFields(writing, assigned.get(name) || []);
        for (const [key, {panel, fields}] of groups) {
            const publishing = key === 'publishing';
            const elements = assigned.get(key) || [];
            if (!elements.length && !publishing) continue;
            appendFields(fields, elements, publishing);
            if (publishing) {
                const status = fields.querySelector('[name="published"]')?.closest('.xkar-editor-field');
                const date = fields.querySelector('[name="published_at"]')?.closest('.xkar-editor-field');
                if (status?.parentElement === fields && date?.parentElement === fields && date !== status) {
                    const row = make('div', 'xkar-editor-publication-row');
                    row.append(status, date);
                    fields.append(row);
                }
                const savedLinks = fields.querySelector(':scope > [data-story-saved-links]');
                if (savedLinks) fields.append(savedLinks);
                const history = actions.querySelector(':scope > a[href*="/publishing/history/"]');
                if (history) {
                    history.classList.add('xkar-editor-history');
                    actions.prepend(history);
                }
                fields.append(actions);
            }
            if (key === 'style') {
                for (const fieldset of fields.querySelectorAll('fieldset')) {
                    const grid = make('div', 'xkar-editor-style-grid');
                    appendFields(grid, [...fieldset.children].filter(element => !element.matches('legend')));
                    fieldset.append(grid);
                }
            }
            settings.append(panel);
        }
        legacyWriting?.remove();
        if (legacyFields) legacySettings.remove();
        form.classList.remove('pages-writing-layout');
        actions.classList.remove('pages-writing-actions');
        form.classList.add('xkar-editor-layout');
        form.append(writing, settings);

        const errorData = document.getElementById('xkar-editor-field-errors');
        const invalidNames = new Set(errorData ? JSON.parse(errorData.textContent) : []);
        for (const field of form.elements) {
            const fieldName = (field.name || '').replace(/\[([^\]]+)\]/g, '.$1');
            if (invalidNames.has(fieldName) ||
                (fieldName.startsWith('story_images.') && invalidNames.has('story_images'))) {
                const panel = field.closest('details.xkar-editor-panel');
                if (panel) panel.open = true;
            }
        }
        form.addEventListener('invalid', event => {
            const panel = event.target.closest('details.xkar-editor-panel');
            if (panel) panel.open = true;
        }, true);
    }
});
