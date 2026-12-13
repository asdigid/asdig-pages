let nextMenuRow = 0;

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-menu-add], [data-menu-remove]');
    const list = button?.closest('[data-menu-list]');
    if (!list) return;

    if (button.matches('[data-menu-remove]')) {
        button.closest('[data-menu-row]').remove();
        return;
    }
    const rows = list.querySelector('[data-menu-rows]');
    if (rows.children.length >= 40) return;
    const row = list.querySelector('template').content.cloneNode(true);
    for (const field of row.querySelectorAll('[name]')) {
        field.name = field.name.replace('__ROW__', 'new' + nextMenuRow);
    }
    nextMenuRow++;
    rows.append(row);
    rows.lastElementChild.querySelector('select').focus();
});

const menuIconOptions = document.querySelector('#xkar-menu-icon-options');
if (menuIconOptions) {
    const iconPaths = new Map(Array.from(menuIconOptions.options, option => [option.value, option.dataset.path]));
    const keywords = new Map(Object.entries(JSON.parse(menuIconOptions.dataset.keywords)));

    function updateMenuIcon(row) {
        const field = row.querySelector('[data-menu-icon]');
        if (!field) return;

        const choice = field.value || 'auto';
        field.setCustomValidity(iconPaths.has(choice) ? '' : 'Choose Auto or an icon name from the list.');
        const option = row.querySelector('select[aria-label="Link destination"]').selectedOptions[0];
        const labelField = row.querySelector('input[aria-label="Link label"]');
        const label = (!labelField.disabled && labelField.value.trim()) || option?.dataset.iconLabel || '';
        const destination = option?.value === 'manual'
            ? row.querySelector('input[aria-label="Manual URL"]').value.trim()
            : option?.dataset.iconDestination || '';
        const tokens = (label + ' ' + destination.replace(/^https?:\/\/[^/?#]+/i, '')).toLowerCase().match(/[a-z0-9]+/g) || [];
        const automatic = destination === '/' ? 'home' : (tokens.map(token => keywords.get(token)).find(Boolean) || 'link');
        row.querySelector('.xkar-menu-icon-picker path').setAttribute('d', iconPaths.get(choice) || iconPaths.get(automatic));
    }

    for (const row of document.querySelectorAll('[data-menu-row]')) updateMenuIcon(row);
    for (const eventName of ['input', 'change', 'focusin']) {
        document.addEventListener(eventName, event => {
            const row = event.target.closest('[data-menu-row]');
            if (row) updateMenuIcon(row);
        });
    }
}

const menuIconDialog = document.querySelector('#xkar-menu-icon-dialog');
if (menuIconDialog) {
    const search = menuIconDialog.querySelector('#xkar-menu-icon-search');
    const results = menuIconDialog.querySelector('.xkar-icon-results');
    const choices = [...menuIconDialog.querySelectorAll('[data-menu-icon-choice]')];
    const empty = menuIconDialog.querySelector('[data-menu-icon-empty]');
    let trigger;

    function filterMenuIcons() {
        const query = search.value.toLowerCase().trim().replace(/\s+/g, '-');
        for (const choice of choices) {
            choice.hidden = !choice.dataset.menuIconChoice.includes(query);
        }
        empty.hidden = choices.some(choice => !choice.hidden);
        results.scrollTop = 0;
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-menu-icon-open]');
        if (!button || menuIconDialog.open) return;

        trigger = button;
        const field = button.closest('[data-menu-row]').querySelector('[data-menu-icon]');
        for (const choice of choices) {
            choice.setAttribute('aria-pressed', String(choice.dataset.menuIconChoice === (field.value || 'auto')));
        }
        search.value = '';
        filterMenuIcons();
        menuIconDialog.showModal();
    });

    search.addEventListener('input', filterMenuIcons);
    menuIconDialog.addEventListener('click', event => {
        const choice = event.target.closest('[data-menu-icon-choice]');
        if (!choice || !trigger) return;

        const field = trigger.closest('[data-menu-row]').querySelector('[data-menu-icon]');
        field.value = choice.dataset.menuIconChoice;
        field.dispatchEvent(new Event('input', { bubbles: true }));
        menuIconDialog.close();
    });

    menuIconDialog.addEventListener('close', () => {
        trigger?.focus();
        trigger = undefined;
    });
}

(() => {
    const rowSelector = '[data-menu-row]';
    const fields = row => ({
        source: row.querySelector('[data-menu-source-mode]'),
        mode: row.querySelector('[data-menu-label-mode]'),
        route: row.querySelector('select[aria-label="Link destination"]'),
        url: row.querySelector('input[aria-label="Manual URL"]'),
        label: row.querySelector('input[aria-label="Link label"]'),
        preview: row.querySelector('[data-menu-auto-label]'),
    });

    function sync(row) {
        const { source, mode, route, url, label, preview } = fields(row);
        if (!source) return;
        const manual = route.value === 'manual';
        source.value = manual ? 'manual' : 'system';
        if (manual) mode.value = 'manual';
        mode.options[0].disabled = manual;
        route.hidden = manual;
        url.hidden = !manual;
        url.disabled = !manual;
        url.required = manual;
        label.hidden = mode.value === 'auto';
        label.disabled = label.hidden;
        label.required = !label.hidden;
        preview.hidden = !label.hidden;
        preview.textContent = route.selectedOptions[0]?.dataset.iconLabel || '';
    }

    document.querySelectorAll(rowSelector).forEach(sync);
    document.addEventListener('change', event => {
        const row = event.target.closest(rowSelector);
        if (!row) return;
        const { source, route, label } = fields(row);
        if (!source) return;
        if (event.target === source) {
            if (source.value === 'manual') {
                route.dataset.previousRoute = route.value;
                route.value = 'manual';
            } else {
                route.value = route.dataset.previousRoute || route.options[1]?.value || 'manual';
                if (!route.value) route.value = 'manual';
            }
        }
        sync(row);
        label.dispatchEvent(new Event('input', { bubbles: true }));
    });

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-menu-add]');
        const row = button?.closest('[data-menu-list]')?.querySelector('[data-menu-rows]')?.lastElementChild;
        if (row) sync(row);
    });
})();

(() => {
    const editor = document.querySelector('.xkar-navigation-editor');
    if (!editor || !('HTMLDialogElement' in window)) return;

    const dialog = document.createElement('dialog');
    dialog.className = 'xkar-route-lookup';
    dialog.setAttribute('aria-label', 'Route lookup');
    dialog.innerHTML = '<header><strong>Route lookup</strong><form method="dialog"><button>Close</button></form></header>'
        + '<label>Search routes<input type="search" autofocus></label>'
        + '<div class="xkar-route-results"></div><p role="status" hidden>No routes match your search.</p>';
    document.body.append(dialog);
    const search = dialog.querySelector('input');
    const results = dialog.querySelector('.xkar-route-results');
    const empty = dialog.querySelector('[role="status"]');
    let trigger;

    function sync(row) {
        const route = row?.querySelector('select[aria-label="Link destination"]');
        if (!route) return;
        let picker = row.querySelector('.xkar-route-picker');
        if (!picker) {
            picker = document.createElement('span');
            picker.className = 'xkar-route-picker';
            picker.innerHTML = '<span></span><button type="button" aria-haspopup="dialog" aria-label="Look up route" title="Look up route">'
                + '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m14.5 14.5 6 6"/></svg></button>';
            route.after(picker);
            route.classList.add('xkar-route-select-replaced');
        }
        picker.hidden = route.value === 'manual';
        picker.firstElementChild.textContent = route.selectedOptions[0]?.textContent.trim() || 'Choose route';
        picker.firstElementChild.title = picker.firstElementChild.textContent;
    }

    function renderRoutes() {
        const route = trigger.closest('[data-menu-row]').querySelector('select[aria-label="Link destination"]');
        const query = search.value.trim().toLowerCase();
        const matches = [...route.options].filter(option =>
            option.value && option.value !== 'manual' && !option.disabled && option.textContent.toLowerCase().includes(query)
        );
        results.replaceChildren(...matches.map(option => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = option.textContent.trim();
            button.dataset.routeValue = option.value;
            button.setAttribute('aria-pressed', String(option.selected));
            return button;
        }));
        results.scrollTop = 0;
        empty.hidden = matches.length > 0;
    }

    editor.querySelectorAll('[data-menu-row]').forEach(sync);
    document.addEventListener('change', event => {
        if (editor.contains(event.target)) sync(event.target.closest('[data-menu-row]'));
    });
    document.addEventListener('click', event => {
        const add = event.target.closest('[data-menu-add]');
        if (add && editor.contains(add)) {
            sync(add.closest('[data-menu-list]')?.querySelector('[data-menu-rows]')?.lastElementChild);
        }
        const button = event.target.closest('.xkar-route-picker button');
        if (!button || !editor.contains(button) || dialog.open) return;
        trigger = button;
        search.value = '';
        renderRoutes();
        dialog.showModal();
    });
    search.addEventListener('input', renderRoutes);
    results.addEventListener('click', event => {
        const choice = event.target.closest('[data-route-value]');
        if (!choice || !trigger) return;
        const route = trigger.closest('[data-menu-row]').querySelector('select[aria-label="Link destination"]');
        route.value = choice.dataset.routeValue;
        route.dispatchEvent(new Event('change', { bubbles: true }));
        dialog.close();
    });
    dialog.addEventListener('close', () => {
        trigger?.focus();
        trigger = undefined;
    });
})();



(() => {
    const editor = document.querySelector('.xkar-navigation-editor');
    if (!editor || !('HTMLDialogElement' in window)) return;
    const mobile = matchMedia('(max-width: 680px)');
    const rowSelector = '[data-menu-row]';
    const pencil = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m4 16-1 5 5-1L20 8l-4-4L4 16Z M14 6l4 4"/></svg>';
    let session;

    function sync(row) {
        if (!row) return;
        const grip = row.querySelector('[data-xkar-menu-grip]');
        const label = row.querySelector('[aria-label="Link label"]');
        const route = row.querySelector('select[aria-label="Link destination"]');
        if (!grip || !label || !route) return;
        if (!row.hasAttribute('data-menu-modal-ready')) {
            const name = document.createElement('button');
            const edit = document.createElement('button');
            name.type = edit.type = 'button';
            name.className = 'xkar-mobile-link-name';
            edit.className = 'xkar-mobile-link-pencil';
            name.setAttribute('aria-haspopup', 'dialog');
            edit.setAttribute('aria-haspopup', 'dialog');
            edit.innerHTML = pencil;
            const destination = grip.parentElement;
            destination.before(grip, name, edit);
            row.setAttribute('data-menu-modal-ready', '');
        }
        const url = row.querySelector('[aria-label="Manual URL"]');
        const name = (!label.disabled && label.value.trim())
            || (route.value === 'manual' ? url.value.trim() : route.selectedOptions[0]?.dataset.iconLabel)
            || 'New link';
        row.querySelector('.xkar-mobile-link-name').textContent = name;
        row.querySelector('.xkar-mobile-link-pencil').setAttribute('aria-label', 'Edit ' + name);
    }

    function open(row, trigger, adding = false) {
        if (session || !row.hasAttribute('data-menu-modal-ready')) return;
        const dialog = document.createElement('dialog');
        dialog.className = 'xkar-mobile-link-dialog';
        dialog.setAttribute('aria-labelledby', 'xkar-mobile-link-title');
        dialog.innerHTML = '<h2 id="xkar-mobile-link-title"></h2><div class="xkar-mobile-link-fields"></div>'
            + '<footer><button type="button" data-link-cancel>Cancel</button>'
            + '<button type="button" class="button" data-link-apply>Apply</button></footer>';
        dialog.querySelector('h2').textContent = adding ? 'Add link' : 'Edit link';
        const fields = dialog.querySelector('.xkar-mobile-link-fields');
        const moved = [];
        for (const [index, cell] of [...row.cells].entries()) {
            const nodes = index === 0 ? [cell.querySelector('.xkar-menu-destination')] :
                cell.querySelector('input[type="checkbox"][name$="[active]"]') ? [] : [...cell.childNodes];
            if (!nodes.length || !nodes[0]) continue;
            const section = document.createElement('div');
            const heading = document.createElement('div');
            heading.className = 'xkar-mobile-field-label';
            heading.textContent = editor.querySelector('thead')?.rows[0]?.cells[index]?.textContent.trim() || '';
            section.append(heading, ...nodes);
            fields.append(section);
            moved.push({ cell, nodes });
        }
        const inputs = [...fields.querySelectorAll('input:not([type="hidden"]), select')];
        const snapshot = inputs.map(field => [field, field.value]);
        const route = fields.querySelector('select[aria-label="Link destination"]');
        const previousRoute = route.dataset.previousRoute;
        row.cells[0].append(dialog);
        session = { row, dialog };
        let applied = false;

        dialog.querySelector('[data-link-cancel]').addEventListener('click', () => dialog.close());
        dialog.querySelector('[data-link-apply]').addEventListener('click', () => {
            if (inputs.some(field => !field.reportValidity())) return;
            applied = true;
            dialog.close();
        });
        const remove = fields.querySelector('[data-menu-remove]');
        if (remove && adding) remove.hidden = true;
        remove?.addEventListener('click', event => {
            event.stopPropagation();
            if (!adding) {
                dialog.close('remove');
            }
        });
        dialog.addEventListener('keydown', event => {
            if (event.key === 'Enter' && event.target.matches('input')) {
                event.preventDefault();
                dialog.querySelector('[data-link-apply]').click();
            }
        });
        dialog.addEventListener('close', () => {
            for (const { cell, nodes } of moved) cell.append(...nodes);
            dialog.remove();
            session = undefined;
            if (dialog.returnValue === 'remove' || (adding && !applied)) {
                row.remove();
                (adding ? trigger : editor.querySelector('[data-menu-add]'))?.focus();
                return;
            }
            if (!applied) {
                for (const [field, value] of snapshot) field.value = value;
                if (previousRoute === undefined) delete route.dataset.previousRoute;
                else route.dataset.previousRoute = previousRoute;
                route.dispatchEvent(new Event('change', { bubbles: true }));
            }
            sync(row);
            trigger?.focus();
        });
        dialog.showModal();
        fields.querySelector('[data-menu-source-mode]')?.focus();
    }

    editor.querySelectorAll(rowSelector).forEach(sync);
    for (const type of ['input', 'change']) {
        document.addEventListener(type, event => {
            if (editor.contains(event.target)) sync(event.target.closest(rowSelector));
        });
    }
    let previousLastRow;
    editor.addEventListener('click', event => {
        const add = event.target.closest('[data-menu-add]');
        previousLastRow = add?.closest('[data-menu-list]')?.querySelector('[data-menu-rows]')?.lastElementChild;
    }, true);
    document.addEventListener('click', event => {
        const button = event.target.closest('.xkar-mobile-link-name, .xkar-mobile-link-pencil, [data-menu-add]');
        if (!button || !editor.contains(button)) return;
        if (button.matches('[data-menu-add]')) {
            const row = button.closest('[data-menu-list]')?.querySelector('[data-menu-rows]')?.lastElementChild;
            if (!row || row === previousLastRow) return;
            sync(row);
            if (mobile.matches) open(row, button, true);
        } else if (mobile.matches) {
            open(button.closest(rowSelector), button);
        }
    });
    editor.addEventListener('invalid', event => {
        const row = event.target.closest(rowSelector);
        if (mobile.matches && row && !session) open(row, row.querySelector('.xkar-mobile-link-name'));
    }, true);
})();
