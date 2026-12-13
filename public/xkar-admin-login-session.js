(() => {
    const form = document.querySelector('[data-admin-login-session]');
    if (!form) return;

    const token = form.querySelector('input[name="_token"]');
    const button = form.querySelector('button[type="submit"]');
    const feedback = document.getElementById('admin-login-session-error');
    if (!token || !button || !feedback) return;

    let submitting = false;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submitting) return;
        submitting = true;
        button.disabled = true;
        feedback.hidden = true;

        try {
            const response = await fetch(form.dataset.adminLoginSession, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('Session unavailable');
            const session = await response.json();
            if (typeof session.token !== 'string' || !session.token.trim()) {
                throw new Error('Missing session token');
            }
            token.value = session.token;
            HTMLFormElement.prototype.submit.call(form);
        } catch {
            submitting = false;
            button.disabled = false;
            feedback.hidden = false;
        }
    });
})();
