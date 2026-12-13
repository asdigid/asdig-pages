(() => {
    const originalNames = new Set(['Linen Blue', 'Sage Studio', 'Midnight Indigo', 'Carbon Amber']);
    const cardSelector = '.xkar-variant-card';
    const dialogSelector = 'dialog, [role="dialog"]';

    function findGrid() {
        const titles = Array.from(document.querySelectorAll('h2, h3, h4, h5, strong, b, span, div, p'))
            .filter(node => node.children.length === 0 && originalNames.has(node.textContent.trim()) &&
                !node.closest(dialogSelector) && !node.closest(cardSelector));

        for (const title of titles) {
            let container = title.parentElement;
            while (container) {
                if (container.matches('body, main, section, [role="tabpanel"]')) break;
                if (/grid|flex/.test(getComputedStyle(container).display)) {
                    const groups = Array.from(container.children).map(child =>
                        new Set(titles.filter(node => child.contains(node)).map(node => node.textContent.trim()))
                    ).filter(group => group.size);
                    if (groups.length === 4 && groups.every(group => group.size === 1) &&
                        new Set(groups.flatMap(group => [...group])).size === 4) return container;
                }
                container = container.parentElement;
            }
        }
        return null;
    }

    function placeCards() {
        const variants = document.querySelectorAll(cardSelector);
        if (!variants.length) return;
        const grid = findGrid();
        if (!grid) return;

        for (const card of variants) {
            if (card.parentElement !== grid) grid.append(card);
        }
        const filter = Array.from(document.querySelectorAll('select')).find(select => {
            if (select.closest(dialogSelector)) return false;
            const labels = Array.from(select.options, option => option.textContent.trim().toLowerCase());
            return ['all', 'light', 'dark'].every(label => labels.includes(label));
        });
        const mode = filter?.selectedOptions[0]?.textContent.trim().toLowerCase();
        for (const card of variants) {
            const hidden = (mode === 'light' || mode === 'dark') && card.dataset.xkarVariantMode !== mode;
            card.hidden = hidden;
        }
    }

    document.addEventListener('change', event => {
        if (event.target.matches('select')) placeCards();
    });
    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-xkar-variant-open]');
        if (!trigger) return;
        const dialog = document.getElementById(trigger.dataset.xkarVariantOpen);
        if (!dialog || dialog.open) return;
        const preview = dialog.querySelector('iframe');
        if (!preview.hasAttribute('src')) preview.src = preview.dataset.src;
        dialog.showModal();
    });

    new MutationObserver(placeCards).observe(document.body, {
        subtree: true, childList: true, attributes: true, attributeFilter: ['class'],
    });
    placeCards();
})();
