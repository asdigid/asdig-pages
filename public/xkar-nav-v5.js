const navigationLinks = Array.from(document.querySelectorAll('header nav a[href^="#"]'));

function syncActiveLink() {
    const activeLink = navigationLinks.find((link) => link.hash === window.location.hash)
        ?? navigationLinks.find((link) => link.hash === '#home');

    for (const link of navigationLinks) {
        if (link === activeLink) {
            link.setAttribute('aria-current', 'location');
        } else {
            link.removeAttribute('aria-current');
        }
    }
}

window.addEventListener('hashchange', syncActiveLink);
window.addEventListener('pageshow', syncActiveLink);
syncActiveLink();
