(() => {
    if (window.xkarUsersTableInitialized) return;
    window.xkarUsersTableInitialized = true;

    const selection = (region) => Array.from(region.querySelectorAll('input[name="user_ids[]"]:checked'));
    const feedback = (region, message) => {
        const status = region.querySelector('[data-users-feedback]');
        status.textContent = message;
        status.hidden = !message;
    };

    function updateSelection(region) {
        const selected = selection(region);
        const boxes = region.querySelectorAll('input[name="user_ids[]"]');
        for (const button of region.querySelectorAll('[data-users-bulk] button')) {
            button.disabled = selected.length === 0
                || (button.value === 'delete' && selected.some(box => box.dataset.canDelete !== '1'));
        }
        const all = region.querySelector('[data-users-select-all]');
        all.checked = boxes.length > 0 && selected.length === boxes.length;
        all.indeterminate = selected.length > 0 && !all.checked;
        region.querySelector('[data-users-count]').textContent = selected.length + ' selected';
    }

    const requests = new WeakMap();
    const timers = new WeakMap();
    const mutations = new WeakSet();

    function filterUrl(region) {
        const form = region.querySelector('[data-users-filter]');
        const url = new URL(form.action);
        for (const [name, value] of new FormData(form)) {
            if (value) url.searchParams.set(name, value);
        }
        return url;
    }

    function loading(region, busy) {
        region.querySelector('[data-users-loader]').hidden = !busy;
        const content = region.querySelector('[data-users-table-content]');
        content.inert = busy;
        content.setAttribute('aria-busy', String(busy));
    }

    async function refresh(region, url, preserveFeedback = false) {
        clearTimeout(timers.get(region));
        requests.get(region)?.abort();
        const controller = new AbortController();
        requests.set(region, controller);
        if (!preserveFeedback) feedback(region, '');
        loading(region, true);
        try {
            const response = await fetch(url, {
                headers: { 'X-XKAR-Users-Table': '1', 'Accept': 'text/html' },
                signal: controller.signal,
            });
            if (!response.ok || response.redirected) throw new Error('Unable to load accounts. Try filtering again.');
            const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const table = documentFragment.querySelector('[data-users-table-content]');
            if (!table || !table.querySelector('[data-users-count]') || !table.querySelector('[data-users-select-all]')) {
                throw new Error('The server did not return the accounts table.');
            }
            if (controller.signal.aborted || !region.isConnected) return;
            region.querySelector('[data-users-table-content]').replaceWith(table);
            history.replaceState(history.state, '', url);
            updateSelection(region);
        } catch (error) {
            if (error.name !== 'AbortError') feedback(region, error.message);
        } finally {
            if (requests.get(region) === controller) {
                requests.delete(region);
                loading(region, false);
            }
        }
    }

    document.addEventListener('input', event => {
        if (!event.target.matches('[data-users-filter] input[type="search"]')) return;
        const region = event.target.closest('[data-xkar-users]');
        if (mutations.has(region)) return;
        clearTimeout(timers.get(region));
        timers.set(region, setTimeout(() => refresh(region, filterUrl(region)), 275));
    });

    document.addEventListener('change', event => {
        const region = event.target.closest('[data-xkar-users]');
        if (!region || mutations.has(region)) return;
        if (event.target.matches('[data-users-filter] select')) refresh(region, filterUrl(region));
        if (event.target.matches('[data-users-select-all]')) {
            for (const box of region.querySelectorAll('input[name="user_ids[]"]')) box.checked = event.target.checked;
        }
        if (event.target.matches('[data-users-select-all], input[name="user_ids[]"]')) updateSelection(region);
    });

    document.addEventListener('click', event => {
        const region = event.target.closest('[data-xkar-users]');
        if (!region || mutations.has(region)) return;
        if (event.target.closest('[data-users-clear]')) {
            for (const control of region.querySelectorAll('[data-users-filter] input, [data-users-filter] select')) {
                control.value = '';
            }
            refresh(region, filterUrl(region));
            return;
        }
        const page = event.target.closest('[data-users-pages] a');
        if (page && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            event.preventDefault();
            event.stopPropagation();
            refresh(region, new URL(page.href));
            return;
        }
        const row = event.target.closest('[data-user-row]');
        if (!row || (!event.target.closest('[data-user-open]')
            && event.target.closest('a, button, input, select, label, details, form'))) return;

        if (row.hasAttribute('data-xkar-own-account')
            && window.xkarAccountProfileModalInitialized
            && document.getElementById('xkar-account-profile-modal')) return;

        const dialog = region.querySelector('[data-users-details]');
        for (const key of ['name', 'email', 'role']) {
            dialog.querySelector('[data-user-detail="' + key + '"]').textContent = row.dataset[key];
        }
        if (!dialog.open) dialog.showModal();
    }, true);

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('[data-users-filter], [data-users-bulk]')) return;
        event.preventDefault();
        event.stopPropagation();
        const region = form.closest('[data-xkar-users]');
        if (mutations.has(region)) return;
        if (form.matches('[data-users-filter]')) {
            refresh(region, filterUrl(region));
            return;
        }

        const selected = selection(region);
        const action = event.submitter?.value;
        if (!selected.length || !['role', 'delete'].includes(action)) return;
        if (action === 'delete' && !window.confirm('Permanently delete ' + selected.length + ' selected accounts?')) return;
        const payload = new FormData(form);
        payload.set('action', action);
        if (action === 'delete') payload.set('confirm_delete', '1');

        clearTimeout(timers.get(region));
        mutations.add(region);
        loading(region, true);
        feedback(region, '');
        try {
            const response = await fetch(form.action, { method: 'POST', body: payload, headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'The selected action failed.');
            feedback(region, result.message);
            await refresh(region, filterUrl(region), true);
        } catch (error) {
            feedback(region, error.message);
        } finally {
            mutations.delete(region);
            loading(region, false);
        }
    }, true);
})();
