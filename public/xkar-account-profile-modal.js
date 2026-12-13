(() => {
    if (window.xkarAccountProfileModalInitialized || !window.HTMLDialogElement?.prototype.showModal) return;
    window.xkarAccountProfileModalInitialized = true;

    const selector = '#xkar-account-profile-modal';
    let opener;
    let busy = false;
    let changed = false;
    let request;
    let currentTab;
    let renderedTab;

    function elements() {
        const dialog = document.querySelector(selector);
        return { dialog, content: dialog.querySelector('[data-profile-content]'), status: dialog.querySelector('[data-profile-status]') };
    }

    async function load(tab, form) {
        const { dialog, content, status } = elements();
        request?.abort();
        const controller = new AbortController();
        request = controller;
        currentTab = tab;
        busy = Boolean(form);
        content.inert = true;
        content.setAttribute('aria-busy', 'true');
        status.textContent = form ? 'Saving…' : 'Loading…';
        for (const button of dialog.querySelectorAll('[data-profile-tab]')) {
            if (button.dataset.profileTab === tab) button.setAttribute('aria-current', 'true');
            else button.removeAttribute('aria-current');
        }

        const url = new URL(dialog.dataset.profileUrl, location.origin);
        if (tab === 'role') url.searchParams.set('tab', 'role');

        try {
            const options = { signal: controller.signal, cache: 'no-store' };
            if (form) {
                options.method = 'POST';
                options.referrer = url.href;
                options.body = new FormData(form);
            }
            const response = await fetch(form?.action || url, options);
            if (!response.ok) throw new Error('Could not load Profile. Try again.');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const main = page.querySelector('main');
            const original = tab === 'role'
                ? main?.querySelector('[aria-labelledby="profile-responsibilities"]')
                : tab === 'password'
                    ? main?.querySelector('#profile-password-dialog')
                    : main?.querySelector('form:has(#profile-name)');
            if (!original) throw new Error('Profile is unavailable. Open the full Profile page to continue.');
            if (controller.signal.aborted) return;
            const result = main.querySelector('[role="status"]');
            const errors = main.querySelector('[role="alert"]');
            content.replaceChildren();
            renderedTab = tab;
            if (tab === 'password') {
                const panel = document.createElement('section');
                panel.setAttribute('data-modal-password-panel', '');
                panel.append(...original.children);
                panel.querySelector('h2')?.remove();
                panel.querySelector('[data-profile-password-close]')?.remove();
                namespaceFields(panel);
                content.append(panel);
            } else {
                if (form && errors) content.append(errors);
                original.querySelector('[data-profile-password-open]')?.remove();
                namespaceFields(original);
                content.append(original);
            }
            if (form && result) changed = true;
            status.textContent = form && result ? result.textContent : '';
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = error.message;
        } finally {
            if (request === controller) {
                busy = false;
                content.inert = false;
                content.removeAttribute('aria-busy');
            }
        }
    }

    function namespaceFields(panel) {
        for (const input of panel.querySelectorAll('input[id]')) {
            const label = panel.querySelector('label[for="' + input.id + '"]');
            input.id = 'modal-' + input.id;
            label?.setAttribute('for', input.id);
        }
        const toggle = panel.querySelector('[data-profile-password-show]');
        if (toggle) {
            toggle.setAttribute('aria-controls', Array.from(panel.querySelectorAll('input[id]'), input => input.id).join(' '));
        }
    }

    function open(trigger) {
        const { dialog, content } = elements();
        opener = trigger;
        changed = false;
        renderedTab = null;
        content.replaceChildren();
        dialog.showModal();
        load('details');
    }

    document.addEventListener('click', event => {
        const dialog = document.querySelector(selector);
        if (!dialog || !window.HTMLDialogElement?.prototype.showModal) return;
        const row = event.target.closest('[data-xkar-own-account]');
        const control = event.target.closest('a, button, input, select, label, details, form');
        const ownRow = row && (!control || control.matches('[data-user-open]'));
        if (ownRow && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            event.preventDefault();
            event.stopImmediatePropagation();
            open(row.querySelector('[data-user-open]'));
            return;
        }
        const tab = event.target.closest('[data-profile-tab]');
        if (tab && !busy) load(tab.dataset.profileTab);
    }, true);

    document.addEventListener('submit', event => {
        if (!event.target.closest(selector + ' [data-profile-content]')) return;
        event.preventDefault();
        event.stopPropagation();
        if (!busy && currentTab === renderedTab) load(renderedTab, event.target);
    }, true);

    document.addEventListener('cancel', event => {
        if (event.target.matches(selector) && busy) event.preventDefault();
    }, true);

    document.addEventListener('close', event => {
        if (!event.target.matches(selector)) return;
        request?.abort();
        busy = false;
        event.target.querySelector('[data-profile-content]').replaceChildren();
        if (changed) location.reload();
        else opener?.focus();
    }, true);

    document.addEventListener('click', event => {
        if (busy && event.target.closest(selector + ' [data-profile-close]')) event.preventDefault();
    }, true);
})();
