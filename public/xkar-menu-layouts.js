function syncMenuLayout() {
    for (const menu of document.querySelectorAll('.xkar-layout-menu nav')) {
        const current = new URL(location.href);
        const anchors = Array.from(menu.querySelectorAll('a[href]'));
        const active = anchors.map(link => {
            const url = new URL(link.href);
            if (url.origin !== current.origin) return [link, 0];
            if (url.pathname === '/' && url.hash) {
                if (current.pathname === '/') {
                    return [link, url.hash === (current.hash || '#home') ? 1 : 0];
                }
                const section = url.hash === '#news' ? 'stories' : url.hash.slice(1);
                const parts = current.pathname.split('/').filter(Boolean);
                return [link, section === (parts[0] === 'pages' ? parts[1] : parts[0]) ? 1 : 0];
            }
            return [link, current.pathname === url.pathname ? 10000 :
                (url.pathname !== '/' && current.pathname.startsWith(url.pathname + '/') ? url.pathname.length : 0)];
        }).sort((a, b) => b[1] - a[1])[0];
        for (const link of anchors) {
            if (active?.[1] && link === active[0]) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        }
        const item = active?.[1] ? active[0] : null;
        const lane = item?.closest('.xkar-layout-menu-bar--scroll .xkar-layout-menu-group--none');
        if (lane?.clientWidth) {
            const frame = lane.getBoundingClientRect();
            const rect = item.getBoundingClientRect();
            if (rect.left < frame.left) lane.scrollLeft += rect.left - frame.left;
            else if (rect.right > frame.right) lane.scrollLeft += rect.right - frame.right;
        }
    }
}
for (const event of ['hashchange', 'pageshow', 'resize']) window.addEventListener(event, syncMenuLayout);
document.addEventListener('click', event => {
    const drawer = event.target.closest('.xkar-layout-menu--sidebar details');
    if (drawer && event.target.closest('a[href]')) drawer.open = false;
});
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    for (const drawer of document.querySelectorAll('.xkar-layout-menu--sidebar details[open]')) {
        drawer.open = false;
        drawer.querySelector('summary').focus();
    }
});
syncMenuLayout();

const mobileBottomBar = document.querySelector('[data-xkar-bottom-style].xkar-layout-menu--bottom');
if (mobileBottomBar && 'ResizeObserver' in window) {
    new ResizeObserver(() => {
        document.body.style.setProperty('--xkar-mobile-bar-height', mobileBottomBar.offsetHeight + 'px');
    }).observe(mobileBottomBar);
}
