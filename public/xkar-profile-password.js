(() => {
    if (window.xkarProfilePasswordInitialized || !window.HTMLDialogElement?.prototype.showModal) return;
    window.xkarProfilePasswordInitialized = true;

    const dialogSelector = '#profile-password-dialog';
    const passwordFields = dialog => Array.from(dialog.querySelectorAll('input[autocomplete$="-password"]'));

    function initialize() {
        for (const panel of document.querySelectorAll(dialogSelector + ', [data-modal-password-panel]')) {
            initializePanel(panel);
        }
    }

    function initializePanel(dialog) {
        if (dialog.dataset.ready) return;
        dialog.dataset.ready = '1';

        dialog.querySelector('[data-profile-password-show]').hidden = false;
        dialog.querySelector('[data-profile-password-generate]').hidden = !window.crypto?.getRandomValues;
        dialog.addEventListener('close', () => {
            for (const input of passwordFields(dialog)) {
                input.type = 'password';
                input.value = '';
            }
            dialog.querySelector('[data-profile-password-show]').textContent = 'Show passwords';
            const status = dialog.querySelector('[data-profile-password-status]');
            status.hidden = true;
            status.textContent = '';
            document.querySelector('[data-profile-password-open]')?.focus();
        });

        if (dialog.hasAttribute('data-profile-password-auto')) {
            dialog.removeAttribute('open');
            dialog.showModal();
        }
    }

    function generatePassword() {
        const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!_';
        let password;
        do {
            const bytes = window.crypto.getRandomValues(new Uint8Array(24));
            password = Array.from(bytes, byte => alphabet[byte % alphabet.length]).join('');
        } while (!/[A-Z]/.test(password) || !/[a-z]/.test(password) || !/[0-9]/.test(password) || !/[!_]/.test(password));
        return password;
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-profile-password-open], [data-profile-password-close], [data-profile-password-show], [data-profile-password-generate]');
        if (!button) return;
        const dialog = button.closest('[data-modal-password-panel]') || document.querySelector(dialogSelector);
        if (!dialog) return;
        if (button.matches('a') && (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)) return;
        event.preventDefault();
        event.stopPropagation();

        if (button.matches('[data-profile-password-open]')) {
            if (!dialog.open) dialog.showModal();
        } else if (button.matches('[data-profile-password-close]')) {
            dialog.close();
        } else if (button.matches('[data-profile-password-show]')) {
            const fields = passwordFields(dialog);
            const show = fields[0].type === 'password';
            for (const input of fields) input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Hide passwords' : 'Show passwords';
        } else if (window.crypto?.getRandomValues) {
            const password = generatePassword();
            for (const field of dialog.querySelectorAll('input[autocomplete="new-password"]')) {
                field.value = password;
                field.dispatchEvent(new Event('input', { bubbles: true }));
            }
            const status = dialog.querySelector('[data-profile-password-status]');
            status.hidden = false;
            status.textContent = 'Generated password filled in both new-password fields.';
        }
    }, true);

    initialize();
    new MutationObserver(initialize).observe(document.body, { childList: true, subtree: true });
})();
