(() => {
    const script = document.currentScript;
    if (!script) return;
    const names = new Map([
        ['Linen Blue', 'linen-blue'], ['Sage Studio', 'sage-studio'],
        ['Midnight Indigo', 'midnight-indigo'], ['Carbon Amber', 'carbon-amber'],
    ]);
    function decorate() {
        const headings = Array.from(document.querySelectorAll('h2, h3, h4, h5, strong, b'))
            .filter(node => names.has(node.textContent.trim()));
        if (headings.length < 2) return;
        let grid = headings[0].parentElement;
        while (grid && !headings.every(node => grid.contains(node))) grid = grid.parentElement;
        if (!grid) return;
        for (const heading of headings) {
            const card = Array.from(grid.children).find(child => child.contains(heading));
            if (!card || card.querySelector('.xkar-legacy-theme-thumbnail')) continue;
            const preview = Array.from(card.querySelectorAll('button, a[href]'))
                .find(control => control.textContent.trim().toLowerCase() === 'preview');
            const previous = card.firstElementChild;
            if (!previous || previous.contains(heading) || (preview && previous.contains(preview))) continue;
            const button = document.createElement(preview ? 'button' : 'div');
            button.className = 'xkar-legacy-theme-thumbnail';
            if (preview) {
                button.type = 'button';
                button.setAttribute('aria-label', 'Preview ' + heading.textContent.trim());
                button.addEventListener('click', () => preview.click());
            }
            const image = document.createElement('img');
            image.src = new URL('xkar-theme-thumbnails/' + names.get(heading.textContent.trim()) + '.webp', script.src).href;
            image.alt = preview ? '' : heading.textContent.trim() + ' theme';
            image.addEventListener('error', () => {
                previous.hidden = false;
                button.remove();
            }, { once: true });
            image.addEventListener('load', () => { previous.hidden = true; }, { once: true });
            button.append(image);
            previous.before(button);
        }
    }
    decorate();
})();
