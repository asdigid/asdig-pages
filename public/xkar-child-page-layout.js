document.querySelectorAll('[data-xkar-child-layout]').forEach((layout) => {
    const controls = layout.querySelector('[data-child-controls]');
    if (!controls) return;
    const track = layout.querySelector('[data-child-track]');
    const items = [...track.children];
    const previous = controls.querySelector('[data-child-prev]');
    const next = controls.querySelector('[data-child-next]');
    const play = controls.querySelector('[data-child-play]');
    const hero = Boolean(layout.closest('#home.hero'));
    const loop = hero && layout.classList.contains('xkar-child-layout--slider') && items.length > 1;
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let playing = Boolean(play) && !motion.matches;
    let hovered = false;
    let touching = false;
    let timer;
    let settleTimer;
    let pendingIndex = null;

    const stepWidth = () => items[1].getBoundingClientRect().left - items[0].getBoundingClientRect().left;

    if (loop) {
        function copy(item) {
            const clone = item.cloneNode(true);
            clone.inert = true;
            clone.setAttribute('aria-hidden', 'true');
            return clone;
        }

        track.prepend(copy(items.at(-1)));
        track.append(copy(items[0]));
        track.scrollLeft = stepWidth();

        function normalizeBoundary() {
            const step = stepWidth();
            if (step <= 0) return false;
            const end = track.scrollWidth - track.clientWidth;
            let target;
            if (track.scrollLeft <= 2) target = items.length * step;
            else if (track.scrollLeft >= end - 2) target = step;
            else return false;

            track.scrollTo({ left: target, behavior: 'instant' });
            pendingIndex = null;
            return true;
        }

        function settle() {
            clearTimeout(settleTimer);
            if (!touching) normalizeBoundary();
            pendingIndex = null;
        }

        const hasScrollEnd = 'onscrollend' in track;
        if (hasScrollEnd) track.addEventListener('scrollend', settle);
        track.addEventListener('scroll', () => {
            if (!touching && normalizeBoundary()) return;
            if (!hasScrollEnd) {
                clearTimeout(settleTimer);
                settleTimer = setTimeout(settle, 160);
            }
        }, { passive: true });

        track.addEventListener('pointerdown', () => {
            normalizeBoundary();
            pendingIndex = null;
        }, { passive: true });
        for (const eventName of ['touchend', 'touchcancel']) {
            track.addEventListener(eventName, () => {
                requestAnimationFrame(() => { if (!touching) normalizeBoundary(); });
            }, { passive: true });
        }
    }

    function moves() {
        return track.scrollWidth > track.clientWidth + 2;
    }

    function move(direction) {
        const step = stepWidth();
        const behavior = motion.matches ? 'instant' : 'smooth';
        if (loop && step) {
            let current = pendingIndex ?? Math.round(track.scrollLeft / step);
            if (current === 0 || current === items.length + 1) {
                if (pendingIndex !== null) return;
                current = current === 0 ? items.length : 1;
                track.scrollTo({ left: current * step, behavior: 'instant' });
            }
            pendingIndex = current + direction;
            track.scrollTo({ left: pendingIndex * step, behavior });
            return;
        }
        const end = track.scrollWidth - track.clientWidth;
        const target = direction > 0 && track.scrollLeft >= end - 2 ? 0
            : direction < 0 && track.scrollLeft < 2 ? end
                : track.scrollLeft + direction * step;
        track.scrollTo({ left: target, behavior });
    }

    function schedule() {
        clearTimeout(timer);
        if (play) play.textContent = playing ? 'Pause' : 'Play';
        if (playing && moves() && (!hovered || hero) && !touching && !document.hidden &&
            (!layout.contains(document.activeElement) || (hero && document.activeElement === track))) {
            timer = setTimeout(() => { move(1); schedule(); }, 6500);
        }
    }

    function refresh() {
        // Keep the track width stable once the controls have reserved space.
        previous.disabled = next.disabled = !moves();
        schedule();
    }

    previous.addEventListener('click', () => { move(-1); schedule(); });
    next.addEventListener('click', () => { move(1); schedule(); });
    play?.addEventListener('click', () => { playing = !playing; schedule(); });
    if (hero && play) {
        const status = document.createElement('span');
        status.className = 'xkar-hero-play-status';
        status.setAttribute('role', 'status');
        layout.append(status);
        track.setAttribute('aria-label', 'Featured slides. Press Enter or Space to pause or resume autoplay.');

        function toggleAutoplay() {
            playing = !playing;
            status.textContent = playing ? 'Hero autoplay resumed' : 'Hero autoplay paused';
            schedule();
        }

        let startX;
        let startY;
        let scrollStart;
        track.addEventListener('pointerdown', (event) => {
            startX = event.clientX;
            startY = event.clientY;
            scrollStart = track.scrollLeft;
        }, { passive: true });

        track.addEventListener('click', (event) => {
            if (event.target.closest('a, button, input, select, textarea, label')) return;
            if (Math.abs(event.clientX - startX) > 8 || Math.abs(event.clientY - startY) > 8 ||
                Math.abs(track.scrollLeft - scrollStart) > 8 || window.getSelection()?.toString()) return;
            toggleAutoplay();
        });

        track.addEventListener('keydown', (event) => {
            if (event.target !== track || !['Enter', ' '].includes(event.key) || event.repeat) return;
            event.preventDefault();
            toggleAutoplay();
        });
    }

    layout.addEventListener('pointerenter', (event) => { if (event.pointerType === 'mouse') hovered = true; schedule(); });
    layout.addEventListener('pointerleave', (event) => { if (event.pointerType === 'mouse') hovered = false; schedule(); });
    layout.addEventListener('touchstart', () => { touching = true; schedule(); }, { passive: true });
    for (const name of ['touchend', 'touchcancel']) {
        layout.addEventListener(name, () => { touching = false; schedule(); }, { passive: true });
    }
    layout.addEventListener('focusin', schedule);
    layout.addEventListener('focusout', () => setTimeout(schedule, 0));
    document.addEventListener('visibilitychange', schedule);
    motion.addEventListener('change', () => { if (motion.matches) playing = false; schedule(); });
    controls.hidden = false;
    new ResizeObserver(refresh).observe(track);
    refresh();
});
