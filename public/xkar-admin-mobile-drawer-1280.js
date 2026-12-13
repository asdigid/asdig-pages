(() => {
    const sidebar = document.getElementById('xkar-admin-sidebar');
    const toggle = document.querySelector('.xkar-sidebar-toggle');
    if (!sidebar || !toggle) return;

    const mobile = matchMedia('(max-width: 1280px)');
    const scrim = document.createElement('div');
    scrim.className = 'xkar-admin-drawer-scrim';
    scrim.hidden = true;
    scrim.setAttribute('aria-hidden', 'true');
    sidebar.after(scrim);

    const isOpen = () => mobile.matches && !sidebar.hidden;
    function sync() {
        const open = isOpen();
        if (open === !scrim.hidden) return;
        scrim.hidden = !open;
        if (open) sidebar.querySelector('nav a[aria-current], nav a')?.focus({ preventScroll: true });
    }

    function close(restoreFocus = true) {
        if (!isOpen()) return;
        toggle.click();
        if (restoreFocus) toggle.focus({ preventScroll: true });
    }

    scrim.addEventListener('click', () => close());
    sidebar.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || (link.target && link.target !== '_self') || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        close();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            event.preventDefault();
            close();
        }
    });
    new MutationObserver(sync).observe(sidebar, { attributes: true, attributeFilter: ['hidden'] });
    mobile.addEventListener('change', sync);
    sync();
})();
