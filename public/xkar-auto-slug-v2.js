document.addEventListener('xkar-admin-content-ready', () => {
    const title = document.getElementById('title');
    const slug = document.querySelector('[data-xkar-slug]');
    const generate = document.querySelector('[data-xkar-generate-slug]');
    if (!title || !slug) return;

    const fromTitle = (value) => value.normalize('NFKD')
        .replace(/\p{M}/gu, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, slug.maxLength > 0 ? slug.maxLength : 120)
        .replace(/-+$/, '');

    let automatic = slug.dataset.xkarSlug === 'new' &&
        (slug.value === '' || slug.value === fromTitle(title.value));

    const sync = () => {
        if (automatic) slug.value = fromTitle(title.value);
    };

    title.addEventListener('input', sync);
    slug.addEventListener('input', () => { automatic = false; });
    generate?.addEventListener('click', () => {
        const next = fromTitle(title.value);
        if (!next) {
            title.focus();
            return;
        }
        if (slug.dataset.xkarSlug === 'published' && next !== slug.value &&
            !window.confirm('Replace the published slug? The current permalink may stop working after you save.')) {
            return;
        }
        automatic = true;
        sync();
        slug.focus();
    });
    sync();
});
