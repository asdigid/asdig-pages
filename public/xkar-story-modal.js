document.addEventListener('xkar-admin-content-ready', () => {
    const dialog = document.querySelector('[data-story-modal]');
    const opener = document.querySelector('[data-story-modal-open]');
    if (!dialog || !opener || typeof dialog.showModal !== 'function') return;
    const form = dialog.querySelector('form');
    const fields = () => new URLSearchParams(new FormData(form)).toString();
    const initial = dialog.hasAttribute('data-reopen') ? '' : fields();
    function close() {
        if (fields() !== initial && !window.confirm('Close without saving this draft?')) return;
        dialog.close();
    }
    opener.addEventListener('click', (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        dialog.showModal();
    });
    dialog.querySelector('[data-story-modal-close]').addEventListener('click', close);
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        close();
    });
    if (dialog.hasAttribute('data-reopen')) dialog.showModal();
});
