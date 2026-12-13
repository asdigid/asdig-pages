(() => {
    const dockSelector = '[data-xkar-menu-device="mobile"], [data-xkar-configured-mobile], [data-mobile-nav], [id*="bottom-nav"], [class*="bottom-nav"]';

    function highlightAccount() {
        for (const dock of document.querySelectorAll(dockSelector)) {
            const account = Array.from(dock.querySelectorAll('a[href]')).find(link => {
                const target = new URL(link.href, location.href);
                return target.origin === location.origin && target.pathname === location.pathname;
            });
            if (!account) continue;
            account.classList.add('xkar-account-current');
            if (account.getAttribute('aria-current') !== 'page') {
                account.setAttribute('aria-current', 'page');
            }
        }
    }

    new MutationObserver(highlightAccount).observe(document.body, { childList: true, subtree: true });
    window.addEventListener('pageshow', highlightAccount);
    highlightAccount();
})();
