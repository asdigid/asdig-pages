(() => {
    const list = document.querySelector('[data-story-list]');
    if (!list) return;

    const filters = list.querySelector('[data-story-filters]');
    const bulk = list.querySelector('[data-story-bulk]');
    const results = list.querySelector('[data-cms-results]');
    const status = list.querySelector('[data-story-list-status]');
    const count = list.querySelector('[data-story-selected]');
    const apply = list.querySelector('[data-story-apply]');
    const action = bulk.elements.namedItem('action');
    const returnKey = 'xkar-publishing-return:' + location.pathname.split('/').slice(0, 3).join('/');
    let currentUrl = new URL(location.href);
    let loading;
    let timer;
    let saving = false;

    const rows = () => [...results.querySelectorAll('[data-story-select]')];

    function updateSelection() {
        const checkboxes = rows();
        const selected = checkboxes.filter(row => row.checked).length;
        const all = results.querySelector('[data-story-select-all]');
        if (all) {
            all.checked = selected > 0 && selected === checkboxes.length;
            all.indeterminate = selected > 0 && selected < checkboxes.length;
        }
        count.textContent = selected ? `${selected} selected` : '';
        apply.disabled = Boolean(loading || timer || saving || !selected || !action.value);
    }

    function syncFilters(url) {
        for (const field of filters.elements) {
            if (field.name) field.value = url.searchParams.get(field.name) ?? '';
        }
    }

    function stopTimer() {
        clearTimeout(timer);
        timer = undefined;
    }

    async function load(url, { push = false, success = '' } = {}) {
        stopTimer();
        loading?.abort();
        const request = new AbortController();
        loading = request;
        results.setAttribute('aria-busy', 'true');
        results.inert = true;
        status.textContent = 'Loading stories…';
        updateSelection();
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            if (!response.ok || response.redirected || response.headers.get('X-XKAR-CMS-Table') !== '1') {
                throw new Error('Could not load stories. Try again.');
            }
            const markup = await response.text();
            if (loading !== request || request.signal.aborted) return;
            results.innerHTML = markup;
            currentUrl = new URL(url);
            if (push && location.href !== currentUrl.href) history.pushState(null, '', currentUrl);
            status.textContent = success;
        } catch (error) {
            if (loading === request && error.name !== 'AbortError') {
                status.textContent = success ? success + ' Reload to see the updated list.' : error.message;
            }
        } finally {
            if (loading === request) {
                loading = undefined;
                results.removeAttribute('aria-busy');
                results.inert = saving;
                updateSelection();
            }
        }
    }

    function refreshFilters() {
        const url = new URL(filters.action);
        for (const [name, value] of new FormData(filters)) {
            if (value.trim()) url.searchParams.set(name, value.trim());
        }
        load(url, { push: true });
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

    list.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a');
        if (!link) return;
        if (link.matches('[data-story-reset], .cms-pagination a')) {
            event.preventDefault();
            if (saving) return;
            if (timer && !link.matches('[data-story-reset]')) {
                refreshFilters();
                return;
            }
            const url = new URL(link.href);
            syncFilters(url);
            load(url, { push: true });
        } else if (link.matches('[data-new-entry]') || results.contains(link)) {
            try {
                sessionStorage.setItem(returnKey, JSON.stringify({ url: location.href, y: window.scrollY }));
            } catch {}
        }
    });

    window.addEventListener('popstate', () => {
        const url = new URL(location.href);
        syncFilters(url);
        load(url);
    });

    bulk.addEventListener('change', event => {
        if (event.target.matches('[data-story-select-all]')) {
            for (const row of rows()) row.checked = event.target.checked;
        }
        updateSelection();
    });
    bulk.addEventListener('submit', async event => {
        event.preventDefault();
        if (apply.disabled) return;
        const data = new FormData(bulk);
        saving = true;
        filters.inert = results.inert = action.disabled = true;
        updateSelection();
        status.textContent = 'Updating selected stories…';
        try {
            const response = await fetch(bulk.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: data,
            });
            if (response.redirected) throw new Error('Sign in again to update stories.');
            const payload = await response.json();
            if (!response.ok) {
                const validation = Object.values(payload.errors ?? {}).flat()[0];
                throw new Error(validation || 'Could not update the selected stories.');
            }
            action.value = '';
            for (const row of rows()) row.checked = false;
            const url = new URL(currentUrl);
            url.searchParams.delete('page');
            await load(url, { push: true, success: payload.message });
        } catch (error) {
            status.textContent = error.message;
        } finally {
            saving = false;
            filters.inert = results.inert = action.disabled = false;
            updateSelection();
        }
    });

    try {
        const saved = JSON.parse(sessionStorage.getItem(returnKey) ?? 'null');
        if (saved?.url === location.href) {
            sessionStorage.removeItem(returnKey);
            requestAnimationFrame(() => window.scrollTo(0, Number(saved.y)));
        }
    } catch {}
    updateSelection();
})();
