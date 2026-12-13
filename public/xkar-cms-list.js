document.addEventListener('xkar-admin-content-ready', ({ detail: { signal } }) => {
    const listing = document.querySelector('[data-cms-list]');
    if (!listing) return;

    const form = listing.querySelector('form');
    const results = listing.querySelector('[data-cms-results]');
    const status = listing.querySelector('[data-cms-status]');
    let currentUrl = new URL(location.href);
    let pending;
    let dragged;
    let saving = false;
    signal.addEventListener('abort', () => pending?.abort(), { once: true });

    async function load(url) {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        status.textContent = 'Loading entries…';
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            if (!response.ok || response.redirected || response.headers.get('X-XKAR-CMS-Table') !== '1') {
                throw new Error('Could not load the entries. Reload the page and try again.');
            }
            const markup = await response.text();
            if (signal.aborted) return;
            results.innerHTML = markup;
            currentUrl = new URL(url);
            window.history.replaceState(null, '', currentUrl);
            document.dispatchEvent(new Event('xkar-admin-list-url-changed'));
            status.textContent = '';
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = error.message;
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const url = new URL(form.action);
        url.search = new URLSearchParams(new FormData(form));
        load(url);
    });
    form.elements.status.addEventListener('change', () => form.requestSubmit());
    listing.addEventListener('click', (event) => {
        const link = event.target.closest('[data-cms-reset], .cms-pagination a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (link.hasAttribute('data-cms-reset')) {
            form.elements.q.value = '';
            form.elements.status.value = '';
        }
        load(link.href);
    });

    if (!listing.dataset.reorder) return;
    const clear = () => results.querySelectorAll('[data-drop]').forEach((row) => delete row.dataset.drop);
    function markDrop(row, id, y) {
        clear();
        if (!id || !row || row.dataset.pageId === id) return null;
        const bounds = row.getBoundingClientRect();
        const fraction = (y - bounds.top) / bounds.height;
        row.dataset.drop = fraction < .27 ? 'before' : fraction > .73 ? 'after' : 'inside';
        return row;
    }

    let touchDrag;

    function rowAt(event) {
        const row = document.elementFromPoint(event.clientX, event.clientY)?.closest('tr[data-page-id]');
        return row && results.contains(row) ? row : null;
    }

    results.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'touch' || !event.isPrimary || saving || touchDrag) return;
        const grip = event.target.closest('[data-cms-grip]');
        if (!grip) return;
        event.preventDefault();
        grip.setPointerCapture(event.pointerId);
        touchDrag = { pointerId: event.pointerId, id: grip.closest('tr').dataset.pageId };
    });

    results.addEventListener('pointermove', (event) => {
        if (touchDrag?.pointerId !== event.pointerId) return;
        markDrop(rowAt(event), touchDrag.id, event.clientY);
    });

    results.addEventListener('pointerup', (event) => {
        if (touchDrag?.pointerId !== event.pointerId) return;
        const id = touchDrag.id;
        touchDrag = undefined;
        const row = markDrop(rowAt(event), id, event.clientY);
        if (row) saveDrop(id, row);
    });

    function cancelTouchDrag(event) {
        if (touchDrag?.pointerId !== event.pointerId) return;
        touchDrag = undefined;
        clear();
    }

    results.addEventListener('pointercancel', cancelTouchDrag);
    results.addEventListener('lostpointercapture', cancelTouchDrag);

    results.addEventListener('dragstart', (event) => {
        const grip = event.target.closest('[data-cms-grip]');
        if (!grip || saving || touchDrag) {
            event.preventDefault();
            return;
        }
        dragged = grip.closest('tr').dataset.pageId;
        event.dataTransfer.setData('text/plain', dragged);
        event.dataTransfer.effectAllowed = 'move';
    });
    results.addEventListener('dragover', (event) => {
        const row = event.target.closest('tr[data-page-id]');
        if (!markDrop(row, dragged, event.clientY)) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
    });
    results.addEventListener('dragend', () => {
        dragged = undefined;
        clear();
    });
    results.addEventListener('drop', (event) => {
        const row = event.target.closest('tr[data-drop]');
        if (!row || !dragged || saving) return;
        event.preventDefault();
        saveDrop(dragged, row);
    });

    async function saveDrop(id, row) {
        if (saving) return;
        const data = { id, target: row.dataset.pageId, position: row.dataset.drop };
        clear();
        dragged = undefined;
        saving = true;
        status.textContent = 'Saving page order…';
        try {
            const response = await fetch(listing.dataset.reorder, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('[data-publishing-editor-token] input[name="_token"]').value,
                },
                body: JSON.stringify(data),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.errors?.position?.[0] ?? 'Could not save page order.');
            if (!signal.aborted) await load(currentUrl);
        } catch (error) {
            status.textContent = error.message;
        } finally {
            saving = false;
        }
    }
});
