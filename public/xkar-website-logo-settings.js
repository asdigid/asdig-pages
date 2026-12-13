document.addEventListener('change', (event) => {
    if (event.target.id !== 'xkar-website-logo') return;
    const settings = event.target.closest('[data-xkar-website-logo]');
    const src = event.target.selectedOptions[0].dataset.src;
    settings.querySelectorAll('img').forEach((image) => { image.src = src; });
});

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-xkar-logo-preview]');
    if (trigger) trigger.closest('[data-xkar-website-logo]').querySelector('dialog').showModal();
});
