(() => {
    const aliases = new Map([
        ['news', 'stories'], ['story', 'stories'], ['projects', 'portfolio'],
        ['project', 'portfolio'], ['service', 'services'],
        ['about-xkar', 'about'], ['contact-xkar', 'contact'],
        ['websites-and-cms', 'services'], ['business-applications', 'services'],
        ['hosting-and-operations', 'services'],
    ]);
    const sections = new Set(['home', 'about', 'services', 'portfolio', 'stories', 'contact']);
    const normalize = (path) => path.replace(/\/+$/, '') || '/';
    const sectionKey = (segment) => aliases.get(segment) ?? segment;

    function linkInfo(link) {
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin) return null;

        const path = normalize(url.pathname);
        const key = path === '/' ? sectionKey(url.hash.slice(1) || 'home') : null;
        return { link, path, key };
    }

    function syncNavigation() {
        const path = normalize(location.pathname);
        if (path === '/') return;

        const segments = path.slice(1).split('/');
        const section = sectionKey(segments[0] === 'pages' ? segments[1] : segments[0]);
        for (const nav of document.querySelectorAll('header nav, nav, [role="navigation"]')) {
            const links = Array.from(nav.querySelectorAll('a[href]'), linkInfo).filter(Boolean);
            const standardCount = new Set(links.map(({ key }) => key).filter((key) => sections.has(key))).size;
            if (!nav.matches('header nav, #xkar-public-menu, [id*="bottom-nav"], [class*="bottom-nav"]') && standardCount < 2) continue;

            let active;
            let bestScore = 0;
            for (const item of links) {
                let score = 0;
                if (item.path !== '/' && (path === item.path || path.startsWith(item.path + '/'))) {
                    score = 100 + item.path.length;
                } else if (sections.has(section) && item.key === section) {
                    score = 1;
                }
                if (score > bestScore) {
                    active = item;
                    bestScore = score;
                }
            }

            if (!active) continue;
            for (const item of links) {
                if (item === active) {
                    item.link.setAttribute('aria-current', item.path === path ? 'page' : 'location');
                } else {
                    item.link.removeAttribute('aria-current');
                }
            }
        }
    }

    window.addEventListener('pageshow', syncNavigation);
    window.addEventListener('popstate', syncNavigation);
    if (normalize(location.pathname) !== '/') {
        new MutationObserver(syncNavigation).observe(document.body, { childList: true, subtree: true });
    }
    syncNavigation();
})();
