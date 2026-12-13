const topButton = document.querySelector('.xkar-back-to-top');

function syncTopButton() {
    topButton.hidden = window.scrollY < 320 && document.activeElement !== topButton;
}

window.addEventListener('scroll', syncTopButton, { passive: true });
window.addEventListener('pageshow', syncTopButton);
topButton.addEventListener('blur', syncTopButton);
topButton.addEventListener('click', () => {
    document.querySelector('header .logo').focus({ preventScroll: true });
    if (document.querySelector('header nav a[href="#home"]') && location.hash && location.hash !== '#home') {
        history.replaceState(history.state, '', '#home');
        window.dispatchEvent(new Event('hashchange'));
    }
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, behavior: reducedMotion ? 'instant' : 'smooth' });
});
syncTopButton();
