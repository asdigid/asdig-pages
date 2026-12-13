(() => {
    const modal = document.getElementById('xkar-account-login');
    if (!modal || typeof modal.showModal !== 'function') return;
    const form = modal.querySelector('[data-xkar-account-login]');
    const error = modal.querySelector('[data-xkar-login-error]');
    const submit = form.querySelector('[type="submit"]');
    const login = new URL(form.action);
    let opener;
    let signedIn = false;
    const heading = modal.querySelector('#xkar-account-login-title');
    const success = modal.querySelector('[data-xkar-login-success]');
    const account = modal.querySelector('[data-xkar-login-destination]');
    const stay = modal.querySelector('[data-xkar-login-stay]');

    stay.addEventListener('click', () => modal.close());

    document.addEventListener('click', event => {
        const link = event.target.closest('nav a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || modal.open) return;
        const destination = new URL(link.href);
        if (destination.origin !== login.origin || destination.pathname !== login.pathname || destination.search) return;
        event.preventDefault();
        opener = link;
        error.hidden = true;
        modal.showModal();
    });

    const closeButtons = modal.querySelectorAll('[data-xkar-account-close], [data-xkar-account-dismiss]');
    for (const button of closeButtons) button.addEventListener('click', () => modal.close());
    modal.addEventListener('cancel', event => { if (submit.disabled) event.preventDefault(); });
    modal.addEventListener('close', () => {
        form.elements.password.value = '';
        if (signedIn) {
            location.reload();
            return;
        }
        opener?.focus();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;
        submit.disabled = true;
        for (const button of closeButtons) button.disabled = true;
        error.hidden = true;
        async function readSession() {
            const response = await fetch(form.dataset.sessionUrl, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (response.status === 429) throw new Error('Too many requests. Wait and try again.');
            if (!response.ok || response.redirected) throw new Error('Could not check your session. Refresh this page and try again.');
            return response.json();
        }

        function showSuccess(redirect) {
            if (typeof redirect !== 'string' || !redirect) return false;
            const destination = new URL(redirect, location.href);
            if (destination.origin !== location.origin) return false;
            modal.style.setProperty('--xkar-login-open-height', modal.getBoundingClientRect().height + 'px');
            modal.classList.add('xkar-account-dialog--signed-in');
            modal.setAttribute('aria-describedby', 'xkar-login-success-description');
            signedIn = true;
            form.elements.password.value = '';
            account.href = destination.href;
            heading.textContent = 'You’re signed in';
            form.hidden = true;
            success.hidden = false;
            account.focus();
            return true;
        }

        let attempted = false;
        async function signIn() {
            const session = await readSession();
            if (session.authenticated && showSuccess(session.redirect)) return null;
            if (typeof session.token !== 'string' || !session.token) {
                throw new Error('Could not refresh your session. Refresh this page and try again.');
            }
            const body = new FormData(form);
            body.set('_token', session.token);
            attempted = true;
            return fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-XKAR-Login-Modal': '1' },
                body,
            });
        }

        try {
            let response = await signIn();
            if (response?.status === 419) response = await signIn();
            if (!response) return;
            if (response.redirected) throw new Error('Could not confirm sign-in. Refresh this page and try again.');
            if (response.status === 419) throw new Error('The sign-in session expired. Refresh this page and try again.');
            if (response.status === 429) throw new Error('Too many sign-in attempts. Wait and try again.');
            const result = await response.json();
            if (response.ok && showSuccess(result.redirect)) return;
            throw new Error(result.errors?.email?.[0] || result.errors?.password?.[0] ||
                'Could not confirm sign-in. Refresh this page and try again.');
        } catch (failure) {
            if (attempted) {
                const session = await readSession().catch(() => null);
                if (session?.authenticated && showSuccess(session.redirect)) return;
            }
            error.textContent = failure instanceof SyntaxError
                ? 'Could not confirm sign-in. Refresh this page and try again.'
                : failure.message;
            error.hidden = false;
        } finally {
            submit.disabled = false;
            for (const button of closeButtons) button.disabled = false;
        }
    });
})();
