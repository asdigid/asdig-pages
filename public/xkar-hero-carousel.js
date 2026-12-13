(() => {
    const carousel = document.querySelector('[data-xkar-hero-carousel]');
    const controls = carousel?.querySelector('[data-hero-controls]');
    if (!controls) return;

    const slides = [...carousel.querySelectorAll('[data-hero-slide]')];
    const count = controls.querySelector('[data-hero-count]');
    const play = controls.querySelector('[data-hero-play]');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let index = 0;
    let timer;
    let playing = !motion.matches;
    let hovered = false;

    function show(next) {
        slides[index].hidden = true;
        index = (next + slides.length) % slides.length;
        slides[index].hidden = false;
        count.textContent = (index + 1) + ' / ' + slides.length;
    }

    function schedule() {
        clearTimeout(timer);
        play.textContent = playing ? 'Pause' : 'Play';
        if (playing && !hovered && !document.hidden && !carousel.contains(document.activeElement)) {
            timer = setTimeout(() => {
                show(index + 1);
                schedule();
            }, 6500);
        }
    }

    controls.querySelector('[data-hero-prev]').addEventListener('click', () => { show(index - 1); schedule(); });
    controls.querySelector('[data-hero-next]').addEventListener('click', () => { show(index + 1); schedule(); });
    play.addEventListener('click', () => { playing = !playing; schedule(); });
    carousel.addEventListener('mouseenter', () => { hovered = true; schedule(); });
    carousel.addEventListener('mouseleave', () => { hovered = false; schedule(); });
    carousel.addEventListener('focusin', schedule);
    carousel.addEventListener('focusout', () => setTimeout(schedule, 0));
    document.addEventListener('visibilitychange', schedule);
    motion.addEventListener('change', () => { if (motion.matches) playing = false; schedule(); });
    controls.hidden = false;
    schedule();
})();
