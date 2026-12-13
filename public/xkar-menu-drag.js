(() => {
    function updateWeights(group) {
        Array.from(group.children).forEach((row, index) => {
            const weight = row.querySelector('input[name$="[position]"]');
            if (weight) weight.value = index * 10;
        });
    }

    for (const table of document.querySelectorAll('[data-xkar-menu-table]')) {
        const toggle = table.parentElement.querySelector('[data-xkar-menu-weights]');
        const weights = table.querySelectorAll('[data-xkar-menu-weight]');
        toggle.addEventListener('click', () => {
            const visible = toggle.getAttribute('aria-expanded') !== 'true';
            toggle.setAttribute('aria-expanded', String(visible));
            toggle.textContent = visible ? 'Hide row weights' : 'Show row weights';
            for (const cell of weights) cell.hidden = !visible;
        });
    }

    const handleSelector = '[data-xkar-menu-grip]';
    const rowSelector = '[data-menu-row], [data-xkar-menu-row]';
    let drag;

    function announce(group) {
        updateWeights(group);
        const status = group.closest('form')?.querySelector('[data-xkar-menu-order-status]');
        if (status) status.textContent = 'Link moved. Save menu to apply the order.';
    }

    function depth(row) {
        return Number(row?.querySelector('[data-xkar-menu-depth]')?.value || 0);
    }

    function branch(row) {
        const rows = [row];
        for (let next = row.nextElementSibling; next && depth(next) > depth(row); next = next.nextElementSibling) {
            rows.push(next);
        }
        return rows;
    }

    function paint(row) {
        row.style.setProperty('--xkar-menu-depth', depth(row));
        row.toggleAttribute('data-xkar-menu-nested', depth(row) > 0);
    }

    function branchPlacement(row, target, before, horizontal) {
        const group = row.parentElement;
        const rows = branch(row);
        if (target && rows.includes(target)) return;
        const oldDepth = depth(row);
        const deepest = Math.max(...rows.map(depth)) - oldDepth;
        const remaining = Array.from(group.children).filter(item => !rows.includes(item));
        let index = target ? remaining.indexOf(target) : Array.from(group.children).indexOf(row);
        if (target && !before) {
            const after = branch(target).filter(item => !rows.includes(item)).at(-1);
            index = remaining.indexOf(after) + 1;
        }

        // A rightward drop on the bottom half of a row makes this branch its first child.
        if (target && !before && horizontal >= 24 && depth(target) < 3 - deepest) {
            index = remaining.indexOf(target) + 1;
        }

        const previous = remaining[index - 1];
        const following = remaining[index];
        const maxDepth = previous ? Math.min(depth(previous) + 1, 3 - deepest) : 0;
        const minDepth = following ? Math.max(0, depth(following)) : 0;
        if (minDepth > maxDepth) return;
        const requested = target && !before && horizontal >= 24
            ? depth(target) + 1
            : horizontal === 0 && target ? depth(target) : oldDepth + Math.trunc(horizontal / 24);
        const nextDepth = Math.min(maxDepth, Math.max(minDepth, requested));
        return { group, rows, following, shift: nextDepth - oldDepth, nextDepth };
    }

    function placeBranch(row, target, before, horizontal) {
        const placement = branchPlacement(row, target, before, horizontal);
        if (!placement) return;
        const { group, rows, following, shift } = placement;
        if (!shift && rows.at(-1).nextElementSibling === (following || null)) return;
        for (const item of rows) {
            item.querySelector('[data-xkar-menu-depth]').value = depth(item) + shift;
            paint(item);
            group.insertBefore(item, following || null);
        }
        announce(group);
    }

    for (const row of document.querySelectorAll('[data-menu-row]')) paint(row);

    document.addEventListener('keydown', event => {
        const grip = event.target.closest(handleSelector);
        if (!grip || !['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        const row = grip.closest(rowSelector);
        if (row.querySelector('[data-xkar-menu-depth]')) {
            event.preventDefault();
            if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                placeBranch(row, null, true, event.key === 'ArrowRight' ? 24 : -24);
            } else if (event.key === 'ArrowDown') {
                const next = branch(row).at(-1).nextElementSibling;
                if (next && depth(next) === depth(row)) placeBranch(row, next, false, 0);
            } else {
                let previous = row.previousElementSibling;
                while (previous && depth(previous) > depth(row)) previous = previous.previousElementSibling;
                if (previous && depth(previous) === depth(row)) placeBranch(row, previous, true, 0);
            }
            grip.focus();
            return;
        }
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') return;
        const up = event.key === 'ArrowUp';
        const other = up ? row.previousElementSibling : row.nextElementSibling;
        if (!other?.matches(rowSelector)) return;
        event.preventDefault();
        const group = row.parentElement;
        if (up) other.before(row);
        else other.after(row);
        grip.focus();
        announce(group);
    });

    document.addEventListener('pointerdown', event => {
        const grip = event.target.closest(handleSelector);
        if (!grip || drag || event.button !== 0 || !event.isPrimary) return;
        const row = grip.closest(rowSelector);
        if (!row) return;
        grip.focus();
        grip.setPointerCapture(event.pointerId);
        drag = { id: event.pointerId, row, group: row.parentElement, target: null, startX: event.clientX };
        const nested = row.querySelector('[data-xkar-menu-depth]');
        drag.rows = nested ? branch(row) : [row];
        const origin = drag.group.getBoundingClientRect().top;
        drag.bounds = Array.from(drag.group.children, item => {
            const box = item.getBoundingClientRect();
            return { item, top: box.top - origin, height: box.height };
        });
        for (const item of drag.rows) item.classList.add('xkar-menu-moving');
    });

    function rowPositions(group) {
        return new Map(Array.from(group.children, row => [row, row.getBoundingClientRect().top]));
    }

    function animateRows(positions) {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        for (const [row, top] of positions) {
            const offset = top - row.getBoundingClientRect().top;
            if (offset) row.animate([
                { transform: `translateY(${offset}px)` }, { transform: 'translateY(0)' },
            ], { duration: 180, easing: 'ease-out' });
        }
    }

    function previewDepth(placement) {
        for (const row of drag.rows) {
            const shownDepth = depth(row) + (placement?.shift ?? 0);
            row.style.setProperty('--xkar-menu-depth', shownDepth);
            row.toggleAttribute('data-xkar-menu-nested', shownDepth > 0);
        }
    }

    function targetAt(event) {
        const hit = document.elementFromPoint(event.clientX, event.clientY);
        if (hit?.closest('tbody') !== drag.group) return null;
        const y = event.clientY - drag.group.getBoundingClientRect().top;
        const slot = drag.bounds.find(({ top, height }) => y >= top && y < top + height);
        if (!slot || drag.rows.includes(slot.item)) return null;
        return { row: slot.item, before: y < slot.top + slot.height / 2 };
    }

    function previewOrder(placement, target, before) {
        const rows = drag.bounds.map(({ item }) => item);
        const remaining = rows.filter(item => !drag.rows.includes(item));
        if (placement || (target && !drag.row.querySelector('[data-xkar-menu-depth]'))) {
            const index = placement
                ? (placement.following ? remaining.indexOf(placement.following) : remaining.length)
                : remaining.indexOf(target) + (before ? 0 : 1);
            remaining.splice(index, 0, ...drag.rows);
        } else {
            remaining.splice(0, remaining.length, ...rows);
        }

        const boundsByRow = new Map(drag.bounds.map(bound => [bound.item, bound]));
        let top = drag.bounds[0].top;
        for (const row of remaining) {
            const bounds = boundsByRow.get(row);
            row.classList.add('xkar-menu-preview-position');
            row.style.setProperty('--xkar-menu-preview-y', `${top - bounds.top}px`);
            top += bounds.height;
        }
    }

    function clearTarget() {
        drag.target?.row.removeAttribute('data-xkar-menu-drop');
        drag.target = null;
    }

    document.addEventListener('pointermove', event => {
        if (drag?.id !== event.pointerId) return;
        clearTarget();
        drag.target = targetAt(event);
        const horizontal = event.clientX - drag.startX;
        const { row: target, before } = drag.target ?? {};
        const placement = drag.row.querySelector('[data-xkar-menu-depth]')
            ? branchPlacement(drag.row, target, before, horizontal)
            : null;
        previewDepth(placement);
        previewOrder(placement, target, before);
        if (target) {
            const child = !before && placement?.nextDepth === depth(target) + 1;
            target.dataset.xkarMenuDrop = before ? 'before' : child ? 'child' : 'after';
        }
    });

    function finish(event, commit = false) {
        if (drag?.id !== event.pointerId) return;
        const target = commit ? targetAt(event) : null;
        clearTarget();
        const { row, group, startX, rows, bounds } = drag;
        const positions = commit ? rowPositions(group) : null;
        drag = null;
        for (const { item } of bounds) {
            item.classList.remove('xkar-menu-preview-position');
            item.style.removeProperty('--xkar-menu-preview-y');
        }
        for (const item of rows) {
            paint(item);
            item.classList.remove('xkar-menu-moving');
        }
        if (!commit) return;
        if (row.querySelector('[data-xkar-menu-depth]')) {
            if (target || Math.abs(event.clientX - startX) >= 24) {
                placeBranch(row, target?.row, target?.before, event.clientX - startX);
                animateRows(positions);
            }
            return;
        }
        if (!target) return;
        if (target.before) target.row.before(row);
        else target.row.after(row);
        animateRows(positions);
        announce(group);
    }

    document.addEventListener('pointerup', event => finish(event, true));
    document.addEventListener('pointercancel', event => finish(event));
    document.addEventListener('lostpointercapture', event => finish(event));
})();
