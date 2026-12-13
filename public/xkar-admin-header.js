(() => {
    const workspace = document.querySelector('.workspace');
    const button = document.querySelector('.xkar-sidebar-toggle');
    const sidebar = document.getElementById('xkar-admin-sidebar');
    if (!workspace || !button || !sidebar) return;

    const narrow = matchMedia('(max-width: 680px)');
    const key = 'xkar-admin-sidebar-collapsed';
    let desktopCollapsed = false;
    let mobileCollapsed = true;
    try { desktopCollapsed = localStorage.getItem(key) === 'true'; } catch {}

    function render() {
        const collapsed = narrow.matches ? mobileCollapsed : desktopCollapsed;
        sidebar.hidden = collapsed;
        workspace.classList.toggle('xkar-sidebar-collapsed', collapsed);
        button.setAttribute('aria-expanded', String(!collapsed));
        button.setAttribute('aria-label', collapsed ? 'Show sidebar' : 'Hide sidebar');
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
