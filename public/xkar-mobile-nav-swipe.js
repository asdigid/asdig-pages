(() => {
    const explicitBar = '[id*="bottom-nav"], [class*="bottom-nav"], [data-mobile-nav]';
    const menuSelector = `${explicitBar}, nav, [role="navigation"]`;
    const activeLinks = new WeakMap();
    const setting = document.querySelector('meta[name="xkar-mobile-nav-scroll"]');
    const scrollEnabled = setting?.content !== 'off';
    const onUserDashboard = Boolean(document.querySelector('script[src*="xkar-account-active.js"]'));
    const accountUrl = (scrollEnabled && setting?.dataset.layout === 'home-account') || onUserDashboard
        ? setting.dataset.accountUrl : null;
    const mobile = window.matchMedia('(max-width: 767px)');

    function isHome(link) {
        const url = new URL(link.href, location.href);
        return url.origin === location.origin && url.pathname === '/' &&
            (url.hash === '' || url.hash === '#home');
    }

    function createTab(home, href, text, pathData) {
        const item = home.cloneNode(true);
        const link = item.matches('a') ? item : item.querySelector('a');
        item.removeAttribute('data-xkar-nav-home');
        link.href = href;
        link.removeAttribute('aria-current');
        link.removeAttribute('id');
        link.removeAttribute('aria-label');
        link.classList.remove('active', 'is-active');
        const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        icon.setAttribute('viewBox', '0 0 24 24');
        icon.setAttribute('width', '24');
        icon.setAttribute('height', '24');
        icon.setAttribute('aria-hidden', 'true');
        icon.setAttribute('fill', 'none');
        icon.setAttribute('stroke', 'currentColor');
        icon.setAttribute('stroke-width', '1.8');
        const shape = document.createElementNS(icon.namespaceURI, 'path');
        shape.setAttribute('d', pathData);
        icon.append(shape);
        const label = document.createElement('span');
        label.textContent = text;
        link.replaceChildren(icon, label);
        return item;
    }

    function reveal(bar, home, account, active) {
        if (!active || home.contains(active) || account?.contains(active)) return;
        const item = active.getBoundingClientRect();
        const left = home.getBoundingClientRect().right;
        const right = account?.getBoundingClientRect().left ??
            (bar.getBoundingClientRect().left + bar.clientWidth);
        if (item.right > right) bar.scrollLeft += item.right - right;
        else if (item.left < left) bar.scrollLeft += item.left - left;
    }

    function update(force = false) {
        for (const bar of document.querySelectorAll(menuSelector)) {
            const items = Array.from(bar.children);
            const links = items.map(item => item.matches('a[href]') ? item : item.querySelector('a[href]'));
            const home = items[links.findIndex(link => link && isHome(link))];
            if (!home || !links.every(Boolean)) continue;
            const dock = bar.closest(explicitBar);
            const style = getComputedStyle(dock ?? bar);
            if (!dock && (style.position !== 'fixed' || style.bottom === 'auto')) continue;
            if (!links.some(link => new URL(link.href, location.href).hash === '#about')) {
                home.after(createTab(home, '/#about', 'About',
                    'M12 11v6m0-10v1 M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Z'));
                continue;
            }
            const showAccount = Boolean(accountUrl && mobile.matches);
            let account = bar.querySelector(':scope > [data-xkar-generated-account]');
            if (showAccount && !account) {
                account = createTab(home, accountUrl, 'Account',
                    'M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm4 13H4v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5Z');
                account.setAttribute('data-xkar-generated-account', '');
                bar.append(account);
                continue;
            }
            if (!showAccount && account) {
                account.remove();
                continue;
            }
            const overflow = scrollEnabled && mobile.matches && items.length > 5 && bar.clientWidth > 0;
            account?.toggleAttribute('data-xkar-nav-account', overflow);
            bar.toggleAttribute('data-xkar-nav-overflow', overflow);
            home.toggleAttribute('data-xkar-nav-home', overflow);
            if (!overflow) {
                activeLinks.delete(bar);
                continue;
            }

            const about = location.pathname === '/' && location.hash === '#about'
                ? links.find(link => new URL(link.href, location.href).hash === '#about')
                : null;
            const active = about ?? links.find(link => link.matches('[aria-current]:not([aria-current="false"]), .is-active, .active'));
            const previous = activeLinks.get(bar);
            home.removeAttribute('data-xkar-nav-home');
            const homeColor = getComputedStyle(links[items.indexOf(home)]).backgroundColor;
            const transparent = 'rgba(0, 0, 0, 0)';
            const background = homeColor !== transparent
                ? homeColor : style.backgroundColor;
            bar.style.setProperty('--xkar-nav-home-background', background === transparent
                ? 'Canvas' : background);
            bar.style.setProperty('--xkar-nav-dock-background',
                style.backgroundColor === transparent ? 'Canvas' : style.backgroundColor);
            home.setAttribute('data-xkar-nav-home', '');
            if (force || previous !== active || !activeLinks.has(bar)) reveal(bar, home, account, active);
            activeLinks.set(bar, active);
        }
    }

    function refresh() { update(true); }
    window.addEventListener('resize', refresh);
    window.addEventListener('hashchange', refresh);
    window.addEventListener('pageshow', refresh);
    new MutationObserver(() => update()).observe(document.body, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: ['aria-current', 'class', 'href'],
    });
    refresh();
})();
