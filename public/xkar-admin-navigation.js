(() => {
    const workspace = document.querySelector('[data-xkar-admin-workspace]');
    const main = workspace.querySelector('#main');
    const loader = workspace.querySelector('[data-xkar-admin-loader]');
    const breadcrumb = workspace.querySelector('.xkar-breadcrumbs strong');
    const sidebarLinks = [...workspace.querySelectorAll('aside nav a')];
    const styleAnchor = document.getElementById('xkar-admin-style-anchor');
    const styleSelector = 'link[data-xkar-page-style]';
    let page = new AbortController();
    let pending;
    let currentUrl = location.href;

    function initializeContent() {
        document.dispatchEvent(new CustomEvent('xkar-admin-content-ready', {
            detail: { signal: page.signal },
        }));
    }

    function canLeave() {
        return document.dispatchEvent(new CustomEvent('xkar-admin-before-navigation', { cancelable: true }));
    }

    function isAdmin(url) {
        return url.origin === location.origin && (url.pathname === '/admin' || url.pathname.startsWith('/admin/'));
    }

    async function navigate(url, fromHistory = false) {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        const incomingStyles = [];
        main.setAttribute('aria-busy', 'true');
        loader.hidden = false;

        try {
            // Request the full workspace. The CMS listing uses a separate partial-response protocol.
            const response = await fetch(url, { signal: request.signal, headers: { Accept: 'text/html' } });
            const destination = new URL(response.url);
            const markup = await response.text();
            if (request.signal.aborted) return;
            const incoming = new DOMParser().parseFromString(markup, 'text/html');
            const nextWorkspace = incoming.querySelector('[data-xkar-admin-workspace]');
            const nextMain = nextWorkspace?.querySelector('#main');
            if (!response.ok || !isAdmin(destination) || !nextMain) {
                location.assign(destination.href);
                return;
            }

            const previousStyles = [...document.head.querySelectorAll(styleSelector)];
            await Promise.all([...incoming.head.querySelectorAll(styleSelector)].map((link) => {
                const stylesheet = document.importNode(link, true);
                incomingStyles.push(stylesheet);
                return new Promise((resolve, reject) => {
                    stylesheet.addEventListener('load', resolve, { once: true });
                    stylesheet.addEventListener('error', reject, { once: true });
                    request.signal.addEventListener('abort', resolve, { once: true });
                    styleAnchor.before(stylesheet);
                });
            }));
            if (request.signal.aborted) return;

            page.abort();
            page = new AbortController();
            previousStyles.forEach((link) => link.remove());
            incomingStyles.length = 0;
            if (fromHistory) history.replaceState(history.state, '', destination);
            else if (destination.href !== location.href) history.pushState(null, '', destination);
            currentUrl = location.href;
            document.title = incoming.title;
            breadcrumb.textContent = nextWorkspace.querySelector('.xkar-breadcrumbs strong').textContent;
            const active = nextWorkspace.querySelector('aside nav a[aria-current="page"]')?.getAttribute('href');
            sidebarLinks.forEach((link) => {
                if (link.getAttribute('href') === active) {
                    link.setAttribute('aria-current', 'page');
                    const group = link.closest('details.xkar-module-menu');
                    if (group) group.open = true;
                } else {
                    link.removeAttribute('aria-current');
                }
            });
            workspace.querySelector('.account')?.removeAttribute('open');
            main.replaceChildren(...nextMain.childNodes);
            main.focus({ preventScroll: true });
            window.scrollTo({ top: 0, behavior: 'instant' });
            initializeContent();
        } catch {
            if (!request.signal.aborted) location.assign(url.href);
        } finally {
            incomingStyles.forEach((link) => link.remove());
            if (pending === request) {
                main.removeAttribute('aria-busy');
                loader.hidden = true;
            }
        }
    }

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!workspace.contains(link) || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;
        const url = new URL(link.href);
        if (!isAdmin(url) || url.hash) return;
        event.preventDefault();
        if (canLeave()) navigate(url);
    });

    window.addEventListener('popstate', () => {
        if (!canLeave()) {
            history.pushState(null, '', currentUrl);
            return;
        }
        navigate(new URL(location.href), true);
    });

    document.addEventListener('xkar-admin-list-url-changed', () => { currentUrl = location.href; });

    initializeContent();
})();
