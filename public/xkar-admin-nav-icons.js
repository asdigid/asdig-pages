(() => {
    const workspace = document.querySelector('.workspace');
    if (!workspace) return;
    const targets = '#xkar-admin-sidebar nav :is(a[href], summary), '
        + ':is(.xkar-menu-tabs, .xkar-appearance-tabs, [data-workspace-tabs], [role="tablist"]) > :is(a, button, [role="tab"])';
    const paths = [
        [/comment/, 'M3 4h18v13H9l-6 4z M7 9h10 M7 13h7'],
        [/tag|categor/, 'M3 4h8l10 10-7 7L3 10z M7 8h.01'],
        [/dashboard|overview/, 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
        [/setting|configuration/, 'M3 6h18 M7 3v6 M3 12h18 M16 9v6 M3 18h18 M10 15v6'],
        [/theme|appearance|palette/, 'M12 3a9 9 0 1 0 0 18h1a2 2 0 0 0 0-4 2 2 0 0 1 0-4h6a2 2 0 0 0 2-2 9 9 0 0 0-9-8z M7 11h.01 M10 7h.01 M15 7h.01'],
        [/media|image/, 'M3 4h18v16H3z M3 17l5-5 4 4 4-6 5 7 M9 8h.01'],
        [/page|document/, 'M5 3h9l5 5v13H5z M14 3v5h5 M8 12h8 M8 16h8'],
        [/stor(y|ies)|news/, 'M4 3h16v18H4z M8 8h8 M8 12h8 M8 16h4'],
        [/portfolio|project/, 'M3 8h18v13H3z M8 8V4h8v4 M3 13h18'],
        [/user|account|admin/, 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2'],
        [/website|public/, 'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z M3 12h18 M12 3c5 5 5 13 0 18-5-5-5-13 0-18Z'],
    ];
    const ns = 'http://www.w3.org/2000/svg';

    function decorate(root) {
        const items = [...root.querySelectorAll(targets)];
        if (root.matches(targets)) items.unshift(root);
        for (const item of items) {
            if (item.querySelector('svg, img, [data-menu-icon]')) continue;
            const name = item.textContent.trim().toLowerCase();
            const drawing = paths.find(([pattern]) => pattern.test(name))?.[1] || 'M4 6h16M4 12h16M4 18h16';
            const icon = document.createElementNS(ns, 'svg');
            for (const [key, value] of Object.entries({
                class: 'xkar-admin-nav-icon', viewBox: '0 0 24 24', fill: 'none',
                stroke: 'currentColor', 'stroke-width': '1.75', 'stroke-linecap': 'round',
                'stroke-linejoin': 'round', 'aria-hidden': 'true', focusable: 'false',
            })) icon.setAttribute(key, value);
            const path = document.createElementNS(ns, 'path');
            path.setAttribute('d', drawing);
            icon.append(path);
            item.prepend(icon);
        }
    }

    decorate(workspace);
    new MutationObserver(records => {
        for (const record of records) {
            for (const node of record.addedNodes) {
                if (node instanceof HTMLElement) decorate(node);
            }
        }
    }).observe(workspace, { childList: true, subtree: true });
})();
