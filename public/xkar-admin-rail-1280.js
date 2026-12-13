(() => {
    const workspace = document.querySelector('.workspace');
    const button = document.querySelector('.xkar-sidebar-toggle');
    const sidebar = document.getElementById('xkar-admin-sidebar');
    if (!workspace || !button || !sidebar) return;

    const narrow = matchMedia('(max-width: 1280px)');
    const key = 'xkar-admin-sidebar-collapsed';
    let desktopCollapsed = false;
    let mobileCollapsed = true;
    try { desktopCollapsed = localStorage.getItem(key) === 'true'; } catch {}

    const iconPaths = {
        Website: 'M3 4h18v16H3z M3 9h18 M6 6.5h.01 M9 6.5h.01',
        'Media Library': 'M3 4h18v16H3z M3 16l5-5 4 4 3-3 6 6 M16 8h.01',
        Categories: 'M3 4h8l9 9-7 7-10-10z M7 8h.01',
        Dashboard: 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
        Pages: 'M6 3h9l4 4v14H6z M14 3v5h5 M9 12h7 M9 16h7',
        Stories: 'M4 4h7l1 2 1-2h7v15h-7l-1 2-1-2H4z M12 6v15',
        Portfolio: 'M3 7h18v13H3z M8 7V4h8v3 M3 12h18',
        Users: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M22 21v-2a4 4 0 0 0-3-4',
        Appearance: 'M12 3a9 9 0 1 0 9 9 7 7 0 0 1-9-9z',
        Settings: 'M4 6h16 M4 12h16 M4 18h16 M8 4v4 M15 10v4 M10 16v4',
    };
    const svgNamespace = 'http://www.w3.org/2000/svg';
    for (const link of sidebar.querySelectorAll('nav a')) {
        const label = link.textContent.trim();
        link.title = label;
        link.setAttribute('aria-label', label);
        for (const text of [...link.childNodes]) {
            if (text.nodeType !== Node.TEXT_NODE || !text.textContent.trim()) continue;
            const span = document.createElement('span');
            span.textContent = text.textContent;
            text.replaceWith(span);
        }
        if (link.querySelector('svg')) continue;
        const svg = document.createElementNS(svgNamespace, 'svg');
        const path = document.createElementNS(svgNamespace, 'path');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', '16');
        svg.setAttribute('height', '16');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.7');
        svg.setAttribute('aria-hidden', 'true');
        svg.classList.add('xkar-rail-added-icon');
        path.setAttribute('d', iconPaths[label] ?? 'M5 5h14v14H5z M8 9h8 M8 13h8');
        svg.append(path);
        link.prepend(svg);
    }

    function render() {
        const collapsed = narrow.matches ? mobileCollapsed : desktopCollapsed;
        sidebar.hidden = narrow.matches && collapsed;
        workspace.classList.toggle('xkar-icon-rail', !narrow.matches && collapsed);
        workspace.classList.toggle('xkar-sidebar-collapsed', collapsed);
        button.setAttribute('aria-expanded', String(!collapsed));
        button.setAttribute('aria-label', collapsed ? 'Expand sidebar' : (narrow.matches ? 'Hide sidebar' : 'Collapse sidebar'));
    }
    button.addEventListener('click', () => {
        if (narrow.matches) {
            mobileCollapsed = !mobileCollapsed;
        } else {
            desktopCollapsed = !desktopCollapsed;
            try { localStorage.setItem(key, String(desktopCollapsed)); } catch {}
        }
        render();
    });
    narrow.addEventListener('change', render);
    render();
    button.hidden = false;
})();
