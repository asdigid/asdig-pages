(() => {
    const menu = document.getElementById('xkar-public-menu');
    const toggle = document.querySelector('.xkar-public-menu-toggle');
    if (!menu || !toggle) return;
    const mobile = window.matchMedia('(max-width: 760px)');
    let expanded = false;
    function render() {
        toggle.hidden = !mobile.matches;
        menu.hidden = mobile.matches && !expanded;
        toggle.setAttribute('aria-expanded', String(mobile.matches && expanded));
    }
    toggle.addEventListener('click', () => { expanded = !expanded; render(); });
    menu.addEventListener('click', (event) => {
        const link = event.target.closest('a[href^="#"]');
        if (mobile.matches && link && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            expanded = false;
            toggle.focus({ preventScroll: true });
            render();
        }
    });
    menu.parentElement.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobile.matches && expanded) {
            expanded = false;
            toggle.focus();
            render();
        }
    });
    mobile.addEventListener('change', () => { expanded = false; render(); });
    render();
})();
