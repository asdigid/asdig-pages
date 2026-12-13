(() => {
    const names = new Set([
        'Linen Blue', 'Sage Studio', 'Midnight Indigo', 'Carbon Amber', 'Web Engineering',
        'Emerald & Forest Slate', 'Obsidian & Violet', 'Terracotta & Warm Sand',
        'Nordic Glacier & Teal', 'Midnight Crimson & Graphite',
    ]);

    function controlsFor(card) {
        return Array.from(card.querySelectorAll('button, a[href]')).filter(control =>
            !control.closest('dialog, [role="dialog"]') && /^(Preview|Apply)$/i.test(control.textContent.trim()));
    }

    function update() {
        const headings = Array.from(document.querySelectorAll('h2,h3,h4,h5,strong,b'))
            .filter(heading => names.has(heading.textContent.trim()) &&
                !heading.closest('dialog, [role="dialog"]'));
        for (const heading of headings) {
            let card = heading.closest('.xkar-variant-card, .xkar-engineering-theme-card');
            if (!card) {
                card = heading.parentElement;
                while (card && !controlsFor(card).some(control => /^preview$/i.test(control.textContent.trim()))) {
                    card = card.parentElement;
                }
            }
            if (!card || headings.filter(title => card.contains(title)).length !== 1) continue;
            const controls = controlsFor(card);
            const preview = controls.find(control => /^preview$/i.test(control.textContent.trim()));
            if (!preview) continue;
            const thumbnail = card.querySelector('button.xkar-legacy-theme-thumbnail, button.xkar-variant-thumbnail-button');
            const first = card.firstElementChild;
            if (!thumbnail && (!first || first.contains(heading) || first.contains(preview))) continue;

            if (!thumbnail && !card.querySelector('.xkar-theme-preview-hit')) {
                first.classList.add('xkar-theme-thumbnail-anchor');
                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'xkar-theme-preview-hit';
                trigger.setAttribute('aria-label', 'Preview ' + heading.textContent.trim());
                trigger.addEventListener('click', () => preview.click());
                first.append(trigger);
            }
            for (const control of controls) control.classList.add('xkar-theme-card-action');

            if (card.querySelector('.xkar-theme-active-badge')) continue;
            const status = Array.from(card.querySelectorAll('p, small, span, strong, div'))
                .find(node => /^(Light|Dark)\s*[·•]\s*Active$/i.test(node.textContent.trim()));
            if (!status) continue;
            status.textContent = status.textContent.trim().split(/[·•]/)[0].trim();
            card.classList.add('xkar-theme-card-with-badge');
            const badge = document.createElement('span');
            badge.className = 'xkar-theme-active-badge';
            badge.textContent = 'Active';
            card.append(badge);
        }
    }

    update();
    new MutationObserver(update).observe(document.body, { childList: true, subtree: true });
})();
