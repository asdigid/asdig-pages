(() => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let animation = 0;

    function cancel() {
        cancelAnimationFrame(animation);
        animation = 0;
    }

    window.addEventListener('wheel', cancel, { passive: true });
    window.addEventListener('touchstart', cancel, { passive: true });
    window.addEventListener('popstate', cancel);
    window.addEventListener('keydown', (event) => {
        if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].includes(event.key)) {
            cancel();
        }
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('header nav a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        const url = new URL(link.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname ||
            url.search !== location.search || !url.hash) return;

        const section = document.getElementById(url.hash.slice(1));
        if (!section) return;

        event.preventDefault();
        cancel();

        const start = window.scrollY;
        const root = document.documentElement;
        const padding = parseFloat(getComputedStyle(root).scrollPaddingTop) || 0;
        const end = Math.max(0, Math.min(
            root.scrollHeight - window.innerHeight,
            start + section.getBoundingClientRect().top - padding
        ));

        if (location.hash !== url.hash) {
            history.pushState(history.state, '', url.hash);
            window.dispatchEvent(new HashChangeEvent('hashchange'));
        }

        if (reducedMotion.matches || Math.abs(end - start) < 2) {
            window.scrollTo({ top: end, behavior: 'instant' });
            return;
        }

        const duration = Math.min(1100, Math.max(650, Math.abs(end - start) * 0.55));
        const started = performance.now();

        function frame(now) {
            const progress = Math.min((now - started) / duration, 1);
            const eased = (1 - Math.cos(Math.PI * progress)) / 2;
            window.scrollTo({ top: start + (end - start) * eased, behavior: 'instant' });
            animation = progress < 1 ? requestAnimationFrame(frame) : 0;
        }

        animation = requestAnimationFrame(frame);
    });
})();
