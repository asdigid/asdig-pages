function xkarPageDropTarget(rows, dragged, hovered, offset, y) {
    const parentRow = row => rows.find(candidate => candidate.dataset.pageId === row.dataset.parentId);
    const currentParent = parentRow(dragged);
    if (offset < -20) {
        return currentParent ? { row: currentParent, position: 'after', hint: 'outdent' } : null;
    }
    if (offset > 24) {
        const preceding = rows.slice(0, rows.indexOf(dragged)).findLast(row => !row.dataset.parentId);
        const target = hovered === dragged ? preceding : (parentRow(hovered) ?? hovered);
        if (!target || target === dragged || target === currentParent || target.dataset.parentId
            || rows.some(row => row.dataset.parentId === dragged.dataset.pageId)) return null;
        return { row: target, position: 'inside', hint: 'inside' };
    }
    if (hovered === dragged || dragged.dataset.parentId !== hovered.dataset.parentId) return null;
    const bounds = hovered.getBoundingClientRect();
    const position = y < bounds.top + bounds.height / 2 ? 'before' : 'after';
    return { row: hovered, position, hint: position };
}

document.addEventListener('xkar-admin-content-ready', ({ detail: { signal } }) => {
    const list = document.querySelector('[data-page-list], [data-story-list], [data-portfolio-list]');
    if (!list) return;

    const pages = list.hasAttribute('data-page-list');
    const portfolio = list.hasAttribute('data-portfolio-list');
    const entryName = pages ? 'pages' : portfolio ? 'projects' : 'stories';
    const section = pages ? 'page' : portfolio ? 'portfolio' : 'story';
    const attr = name => `[data-${section}-${name}]`;
    const filters = list.querySelector(attr('filters'));
    const bulk = list.querySelector(attr('bulk'));
    const results = list.querySelector('[data-cms-results]');
    const status = list.querySelector(attr('list-status'));
    const count = list.querySelector(attr('selected'));
    const apply = list.querySelector(attr('apply'));
    const bulkResult = list.querySelector('[data-bulk-result]');
    const action = bulk?.elements.namedItem('action');
    const returnKey = 'xkar-publishing-return:' + location.pathname.split('/').slice(0, 3).join('/');
    let currentUrl = new URL(location.href);
    let loading;
    let timer;
    let saving = false;
    signal.addEventListener('abort', () => {
        clearTimeout(timer);
        loading?.abort();
    }, { once: true });
    const orderHelp = list.querySelector('[data-page-order-help]');

    function canReorder() {
        return Boolean(action) && !loading && !timer && !saving && list.dataset.ordering === 'available';
    }

    function updateOrdering() {
        if (!pages) return;
        const filtered = ['q', 'status', 'hierarchy', 'sort'].some(
            name => currentUrl.searchParams.get(name)?.trim()
        );
        list.dataset.ordering = filtered ? 'filtered' : 'available';
        orderHelp.textContent = filtered
            ? 'Reset filters and sorting to reorder or nest pages.'
            : 'Drag up or down to reorder siblings. Drag right on a row to nest it under the preceding top-level page, or left to unnest. You can also use Move to top level.';
    }

    function setSaving(value) {
        saving = value;
        filters.inert = action.disabled = value;
        results.inert = value || Boolean(loading);
        updateSelection();
    }

    const rows = () => [...results.querySelectorAll(attr('select'))];

    function updateSelection() {
        if (!bulk || !apply || !action) return;
        const checkboxes = rows();
        const selected = checkboxes.filter(row => row.checked).length;
        const all = results.querySelector(attr('select-all'));
        if (all) {
            all.checked = selected > 0 && selected === checkboxes.length;
            all.indeterminate = selected > 0 && selected < checkboxes.length;
        }
        const overLimit = pages && selected > 500;
        count.textContent = selected ? `${selected} selected${overLimit ? ' (500 per action)' : ''}` : '';
        apply.disabled = Boolean(loading || timer || saving || !selected || !action.value || overLimit);
    }

    function syncFilters(url) {
        for (const field of filters.elements) {
            if (field.name) field.value = url.searchParams.get(field.name) ?? field.dataset?.defaultValue ?? '';
        }
    }

    function stopTimer() {
        clearTimeout(timer);
        timer = undefined;
    }

    async function load(url, { push = false, success = '', focusSort = '' } = {}) {
        stopTimer();
        loading?.abort();
        const request = new AbortController();
        loading = request;
        results.setAttribute('aria-busy', 'true');
        results.inert = true;
        status.textContent = `Loading ${entryName}…`;
        status.classList.add('xkar-list-loading');
        updateSelection();
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            if (!response.ok || response.redirected || response.headers.get('X-XKAR-CMS-Table') !== '1') {
                throw new Error(`Could not load ${entryName}. Try again.`);
            }
            const markup = await response.text();
            if (loading !== request || request.signal.aborted) return;
            results.innerHTML = markup;
            currentUrl = new URL(url);
            updateOrdering();
            if (push && location.href !== currentUrl.href) {
                history.pushState(null, '', currentUrl);
                document.dispatchEvent(new Event('xkar-admin-list-url-changed'));
            }
            status.textContent = success;
        } catch (error) {
            if (loading === request && error.name !== 'AbortError') {
                status.textContent = success ? success + ' Reload to see the updated list.' : error.message;
            }
        } finally {
            if (loading === request) {
                loading = undefined;
                results.removeAttribute('aria-busy');
                status.classList.remove('xkar-list-loading');
                results.inert = saving;
                updateSelection();
                if (focusSort && !saving) {
                    [...results.querySelectorAll('[data-content-sort]')]
                        .find(link => link.dataset.contentSort === focusSort)?.focus({ preventScroll: true });
                }
            }
        }
    }

    function refreshFilters(focusSort = '') {
        const url = new URL(filters.action);
        for (const [name, value] of new FormData(filters)) {
            if (value.trim()) url.searchParams.set(name, value.trim());
        }
        load(url, { push: true, focusSort });
    }

    filters.addEventListener('submit', event => {
        event.preventDefault();
        refreshFilters();
    });
    filters.addEventListener('input', event => {
        if (event.target.name !== 'q') return;
        stopTimer();
        timer = setTimeout(refreshFilters, 300);
        updateSelection();
    });
    filters.addEventListener('change', event => {
        if (event.target.matches('select')) refreshFilters();
    });

    const preview = document.querySelector('[data-saved-preview]');
    const previewFrame = preview?.querySelector('[data-saved-preview-frame]');
    const previewTitle = preview?.querySelector('[data-saved-preview-title]');
    const previewTab = preview?.querySelector('[data-saved-preview-tab]');
    let previewOpener;

    if (preview && typeof preview.showModal === 'function') {
        preview.querySelector('[data-saved-preview-close]').addEventListener('click', () => preview.close());
        preview.addEventListener('close', () => {
            previewFrame.removeAttribute('src');
            previewOpener?.focus();
            previewOpener = undefined;
        });
        previewFrame.addEventListener('load', () => {
            if (!preview.open) return;
            previewFrame.contentDocument?.addEventListener('keydown', event => {
                if (event.key === 'Escape' && !event.defaultPrevented) {
                    event.preventDefault();
                    preview.close();
                }
            });
        });
    }

    function rememberPosition() {
        try {
            sessionStorage.setItem(returnKey, JSON.stringify({ url: location.href, y: window.scrollY }));
        } catch {}
    }

    let previousSelection;
    list.addEventListener('pointerdown', () => {
        const selection = window.getSelection();
        previousSelection = selection && !selection.isCollapsed ? {
            anchor: selection.anchorNode, anchorOffset: selection.anchorOffset,
            focus: selection.focusNode, focusOffset: selection.focusOffset,
        } : undefined;
    });

    list.addEventListener('click', event => {
        if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        const link = event.target.closest('a');
        if (link?.matches('[data-content-sort]')) {
            event.preventDefault();
            if (saving) return;
            const nextSort = new URL(link.href);
            filters.elements.namedItem('sort').value = nextSort.searchParams.get('sort') ?? '';
            filters.elements.namedItem('direction').value = nextSort.searchParams.get('direction') ?? '';
            refreshFilters(event.detail === 0 ? link.dataset.contentSort : '');
            return;
        }
        if (link?.matches(`${attr('reset')}, .cms-pagination a`)) {
            event.preventDefault();
            if (saving) return;
            if (timer && !link.matches(attr('reset'))) {
                refreshFilters();
                return;
            }
            const url = new URL(link.href);
            syncFilters(url);
            load(url, { push: true });
            return;
        }

        if (link?.matches('[data-row-preview]') && preview && typeof preview.showModal === 'function') {
            const url = new URL(link.href);
            if (url.origin !== location.origin || loading || saving) return;
            event.preventDefault();
            previewOpener = link;
            previewTitle.textContent = link.dataset.previewTitle || 'Saved preview';
            previewTab.href = url.href;
            preview.showModal();
            previewFrame.src = url.href;
            return;
        }

        if (link) {
            if (link.matches('[data-new-entry]') || results.contains(link)) rememberPosition();
            return;
        }

        const row = event.target.closest('tr[data-edit-row]');
        if (!row || loading || saving ||
            event.target.closest('button, input, select, textarea, label, [contenteditable="true"], .xkar-row-actions') ||
            event.target.closest('td')?.querySelector('[data-page-select], [data-story-select], [data-portfolio-select]')) {
            return;
        }
        const selection = window.getSelection();
        if (selection && !selection.isCollapsed && row.contains(selection.anchorNode) && (
            selection.anchorNode !== previousSelection?.anchor || selection.anchorOffset !== previousSelection?.anchorOffset ||
            selection.focusNode !== previousSelection?.focus || selection.focusOffset !== previousSelection?.focusOffset
        )) return;

        const editUrl = row.dataset.editUrl || row.querySelector('[data-row-edit]')?.href;
        if (editUrl) {
            rememberPosition();
            window.location.assign(editUrl);
        }
    });

    bulk?.addEventListener('change', event => {
        if (event.target.matches(attr('select-all'))) {
            for (const row of rows()) row.checked = event.target.checked;
        }
        updateSelection();
    });
    const confirmation = document.querySelector('[data-bulk-confirm]');
    const confirmationSummary = confirmation?.querySelector('[data-bulk-confirm-summary]');
    let confirmedData;

    function showBulkResult(message, state) {
        bulkResult.dataset.state = state;
        bulkResult.textContent = message;
    }

    async function saveBulk(data) {
        setSaving(true);
        status.textContent = '';
        showBulkResult(`Updating selected ${entryName}…`, 'pending');
        try {
            // The select named "action" can shadow HTMLFormElement.action.
            const response = await fetch(bulk.getAttribute('action'), {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: data,
            });
            if (response.redirected || response.status === 419) {
                throw new Error(`Reload the list and sign in again if prompted before updating ${entryName}.`);
            }
            const payload = await response.json().catch(() => null);
            if (!response.ok || typeof payload?.message !== 'string') {
                const validation = Object.values(payload?.errors ?? {}).flat()[0];
                throw new Error(validation || `Could not update the selected ${entryName}.`);
            }
            action.value = '';
            for (const row of rows()) row.checked = false;
            const url = new URL(currentUrl);
            url.searchParams.delete('page');
            await load(url, { push: true });
            showBulkResult(payload.message, 'success');
        } catch (error) {
            showBulkResult(error.message, 'error');
        } finally {
            setSaving(false);
        }
    }

    confirmation?.addEventListener('close', () => {
        const data = confirmedData;
        confirmedData = undefined;
        if (confirmation.returnValue === 'confirm' && data && !apply.disabled) saveBulk(data);
    });

    bulk?.addEventListener('submit', event => {
        event.preventDefault();
        if (!apply || apply.disabled) return;

        const data = new FormData(bulk);
        const selected = rows().filter(row => row.checked).length;
        const label = action.selectedOptions[0].textContent.trim();
        const noun = selected === 1 ? (portfolio ? 'project' : section) : entryName;
        const summary = `Apply “${label}” to ${selected} selected ${noun}?`;
        if (confirmation && typeof confirmation.showModal === 'function') {
            if (confirmation.open) return;
            confirmedData = data;
            confirmationSummary.textContent = summary;
            confirmation.returnValue = '';
            confirmation.showModal();
        } else if (window.confirm(summary)) {
            return saveBulk(data);
        }
    });

    if (pages) {
        const clearDropTargets = () => results.querySelectorAll('[data-drop]').forEach(row => delete row.dataset.drop);
        let dragged;
        let startX;
        let gripStart;
        let destination;
        results.addEventListener('pointerdown', event => {
            const grip = event.target.closest('[data-cms-grip]');
            gripStart = grip ? { grip, x: event.clientX } : null;
        });
        results.addEventListener('dragstart', event => {
            const grip = event.target.closest('[data-cms-grip]');
            if (!grip || !canReorder()) {
                event.preventDefault();
                return;
            }
            dragged = grip.closest('tr');
            startX = gripStart?.grip === grip ? gripStart.x : event.clientX;
            event.dataTransfer.setData('text/plain', dragged.dataset.pageId);
            event.dataTransfer.effectAllowed = 'move';
        });
        results.addEventListener('dragover', event => {
            clearDropTargets();
            destination = undefined;
            const row = event.target.closest('tr[data-page-id]');
            if (!dragged || !canReorder() || !row) return;
            destination = xkarPageDropTarget(
                [...results.querySelectorAll('tr[data-page-id]')], dragged, row, event.clientX - startX, event.clientY
            );
            if (!destination) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
            destination.row.dataset.drop = destination.hint;
        });
        function resetDrag() {
            dragged = destination = gripStart = undefined;
            clearDropTargets();
        }
        results.addEventListener('dragend', resetDrag);
        results.addEventListener('drop', event => {
            if (!destination || !dragged || !canReorder()) return;
            event.preventDefault();
            const data = { id: dragged.dataset.pageId, target: destination.row.dataset.pageId, position: destination.position };
            resetDrag();
            savePagePosition(data);
        });
        results.addEventListener('click', event => {
            const button = event.target.closest('[data-page-outdent]');
            if (!button || loading || timer || saving) return;
            const row = button.closest('tr[data-page-id]');
            savePagePosition({ id: row.dataset.pageId, target: row.dataset.parentId, position: 'after' });
        });

        async function savePagePosition(data) {
            setSaving(true);
            status.textContent = 'Saving page order…';
            try {
                const response = await fetch(list.dataset.reorder, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': bulk.elements.namedItem('_token').value,
                    },
                    body: JSON.stringify(data),
                });
                if (response.redirected) throw new Error('Sign in again to reorder pages.');
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.errors?.position?.[0] ?? 'Could not save page order.');
                await load(currentUrl, { success: payload.message });
            } catch (error) {
                status.textContent = error.message;
            } finally {
                setSaving(false);
            }
        }
        updateOrdering();
    }

    try {
        const saved = JSON.parse(sessionStorage.getItem(returnKey) ?? 'null');
        if (saved?.url === location.href) {
            sessionStorage.removeItem(returnKey);
            requestAnimationFrame(() => window.scrollTo(0, Number(saved.y)));
        }
    } catch {}
    updateSelection();
});

document.addEventListener('xkar-admin-content-ready', ({ detail: { signal } }) => {
    const list = document.querySelector('[data-unified-content]');
    if (!list) return;

    const form = list.querySelector('[data-unified-filters]');
    const results = list.querySelector('[data-unified-results]');
    const status = list.querySelector('[data-unified-status]');
    let pending;
    let timer;
    signal.addEventListener('abort', () => {
        clearTimeout(timer);
        pending?.abort();
    }, { once: true });

    async function load(url) {
        clearTimeout(timer);
        pending?.abort();
        const request = new AbortController();
        pending = request;
        results.setAttribute('aria-busy', 'true');
        status.textContent = 'Loading content…';
        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok || response.redirected) throw new Error('Could not load content. Try again.');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = page.querySelector('[data-unified-results]');
            if (!next) throw new Error('Could not load content. Try again.');
            if (signal.aborted || request.signal.aborted) return;
            results.replaceChildren(...next.childNodes);
            if (location.href !== url.href) {
                history.pushState(null, '', url);
                document.dispatchEvent(new Event('xkar-admin-list-url-changed'));
            }
            status.textContent = '';
        } catch (error) {
            if (pending === request && !request.signal.aborted) status.textContent = error.message;
        } finally {
            if (pending === request) results.removeAttribute('aria-busy');
        }
    }

    function refresh() {
        const url = new URL(form.action);
        for (const [name, value] of new FormData(form)) {
            if (value.trim()) url.searchParams.set(name, value.trim());
        }
        load(url);
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        refresh();
    });
    form.addEventListener('input', event => {
        if (event.target.type !== 'search') return;
        clearTimeout(timer);
        timer = setTimeout(refresh, 300);
    });
    form.addEventListener('change', event => {
        if (event.target.matches('select')) refresh();
    });

    function remember(destination) {
        const section = new URL(destination).pathname.split('/')[2];
        if (!['pages', 'stories', 'portfolio'].includes(section)) return;
        try {
            sessionStorage.setItem('xkar-publishing-return:/admin/' + section, JSON.stringify({
                url: location.href, y: window.scrollY,
            }));
        } catch {}
    }

    list.addEventListener('click', event => {
        if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a');
        if (link?.matches('[data-unified-reset], [aria-label="Pagination"] a')) {
            event.preventDefault();
            if (link.matches('[data-unified-reset]')) {
                form.reset();
                for (const input of form.querySelectorAll('input[type="search"]')) input.value = '';
                form.elements.status.value = '';
                form.elements.sort.value = 'newest';
            }
            load(new URL(link.href));
            return;
        }
        if (link) {
            if (link.matches('[data-unified-edit], .xkar-content-actions a:not([target])')) remember(link.href);
            return;
        }
        if (event.target.closest('button, input, label, details, select, textarea') || !window.getSelection()?.isCollapsed) return;
        const editor = event.target.closest('[data-unified-row]')?.querySelector('[data-unified-edit]');
        editor?.click();
    });
});
