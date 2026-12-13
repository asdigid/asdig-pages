(() => {
    const nav = document.getElementById('xkar-bottom-nav');
    const mobile = matchMedia('(max-width: 760px)');
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const tabs = Array.from(nav.querySelectorAll('a[data-section]'));
    const sections = tabs.map(tab => ({ tab, section: document.getElementById(tab.dataset.section) }))
        .filter(item => item.section);
    let animation = 0;
    let pending = 0;

    function headerOffset() {
        const header = document.querySelector('body > header');
        const padding = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
        return Math.max(padding, header ? Math.max(0, header.getBoundingClientRect().bottom) : 0);
    }

    function updateActive() {
        pending = 0;
        if (!mobile.matches || !sections.length) return;
        const offset = headerOffset() + 16;
        const ordered = sections.map(item => ({ ...item, top: item.section.getBoundingClientRect().top }))
            .sort((first, second) => first.top - second.top);
        let current = ordered[0];
        for (const item of ordered) {
            if (item.top <= offset) current = item;
        }
        const maxScroll = document.documentElement.scrollHeight - innerHeight;
        if (maxScroll > 0 && scrollY >= maxScroll - 2) current = ordered.at(-1);
        for (const tab of tabs) {
            if (tab === current.tab) tab.setAttribute('aria-current', 'location');
            else tab.removeAttribute('aria-current');
        }
    }

    function scheduleActive() {
        if (!pending) pending = requestAnimationFrame(updateActive);
    }

    function cancel() {
        cancelAnimationFrame(animation);
        animation = 0;
    }

    for (const event of ['wheel', 'touchstart', 'popstate', 'keydown']) {
        window.addEventListener(event, cancel, { passive: true });
    }
    window.addEventListener('scroll', scheduleActive, { passive: true });
    window.addEventListener('resize', scheduleActive);
    window.addEventListener('pageshow', scheduleActive);
    mobile.addEventListener('change', () => { cancel(); scheduleActive(); });

    nav.addEventListener('click', event => {
        const tab = event.target.closest('a[data-section]');
        if (!tab || event.defaultPrevented || event.button !== 0 ||
            event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
        const url = new URL(tab.href);
        const target = sections.find(item => item.tab === tab)?.section;
        if (!target || url.pathname !== location.pathname || url.search !== location.search) return;

        event.preventDefault();
        cancel();

        const start = scrollY;
        const maxScroll = document.documentElement.scrollHeight - innerHeight;
        const end = Math.max(0, Math.min(maxScroll, start + target.getBoundingClientRect().top - headerOffset()));
        if (location.hash !== url.hash) {
            const oldURL = location.href;
            history.pushState(history.state, '', url.hash);
            window.dispatchEvent(new HashChangeEvent('hashchange', { oldURL, newURL: location.href }));
        }
        if (reducedMotion.matches || Math.abs(end - start) < 2) {
            scrollTo({ top: end, behavior: 'instant' });
            scheduleActive();
            return;
        }
        const duration = Math.min(1100, Math.max(650, Math.abs(end - start) * 0.55));
        const started = performance.now();

        function frame(now) {
            const progress = Math.min((now - started) / duration, 1);
            const eased = (1 - Math.cos(Math.PI * progress)) / 2;
            scrollTo({ top: start + (end - start) * eased, behavior: 'instant' });
            animation = progress < 1 ? requestAnimationFrame(frame) : 0;
        }
        animation = requestAnimationFrame(frame);
    });

    scheduleActive();
})();
