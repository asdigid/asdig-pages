(() => {
    const root = document.documentElement;
    const device = matchMedia('(prefers-color-scheme: dark)');
    const key = 'xkar-admin-theme';
    const choices = ['system', 'light', 'dark', 'teal-light', 'teal-dark'];

    function read() {
        try {
            const saved = localStorage.getItem(key);
            if (choices.includes(saved)) return saved;
        } catch {}
        return 'system';
    }

    let preference = read();

    function apply() {
        root.dataset.xkarTheme = preference === 'system'
            ? (device.matches ? 'dark' : 'light')
            : (preference.endsWith('dark') ? 'dark' : 'light');
        root.dataset.xkarAdminChoice = preference;
    }

    function syncCards() {
        document.querySelectorAll('[data-xkar-admin-active]').forEach((label) => {
            label.hidden = label.dataset.xkarAdminActive !== preference;
        });
        document.querySelectorAll('[data-xkar-admin-option]').forEach((button) => {
            button.hidden = button.dataset.xkarAdminOption === preference;
        });
    }

    apply();
    device.addEventListener('change', apply);
    window.addEventListener('storage', (event) => {
        if (event.key !== null && event.key !== key) return;
        preference = read();
        apply();
        syncCards();
    });
    document.addEventListener('DOMContentLoaded', syncCards);
    document.addEventListener('xkar-admin-content-ready', syncCards);

    function selectTab(tab) {
        tab.parentElement.querySelectorAll('[role="tab"]').forEach((item) => {
            const selected = item === tab;
            item.setAttribute('aria-selected', String(selected));
            item.tabIndex = selected ? 0 : -1;
            document.getElementById(item.getAttribute('aria-controls')).hidden = !selected;
        });
        tab.focus();
    }

    document.addEventListener('click', (event) => {
        const preview = event.target.closest('[data-xkar-website-preview]');
        if (preview && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            const dialog = document.querySelector('[data-xkar-theme-preview]');
            const frame = dialog.querySelector('iframe');
            event.preventDefault();
            dialog.querySelector('h2').textContent = preview.dataset.xkarWebsitePreview + ' preview';
            const applyForm = dialog.querySelector('[data-xkar-preview-apply]');
            if (applyForm) {
                applyForm.hidden = preview.dataset.xkarThemeCurrent !== '0';
                applyForm.dataset.xkarThemeApply = preview.dataset.xkarWebsitePreview;
                applyForm.elements.namedItem('theme').value = preview.dataset.xkarThemeKey || '';
            }
            frame.src = preview.href;
            dialog.addEventListener('close', () => frame.removeAttribute('src'), { once: true });
            dialog.showModal();
            return;
        }
        const tab = event.target.closest('.xkar-appearance-tabs [role="tab"]');
        if (tab) selectTab(tab);

        const button = event.target.closest('[data-xkar-admin-option]');
        if (!button) return;
        confirmChange('Set the Admin theme to ' + button.dataset.xkarAdminLabel + ' in this browser?', () => {
            preference = button.dataset.xkarAdminOption;
            try { localStorage.setItem(key, preference); } catch {}
            apply();
            syncCards();
            document.getElementById('xkar-admin-tab').focus();
        });
    });

    document.addEventListener('keydown', (event) => {
        const tab = event.target.closest('.xkar-appearance-tabs [role="tab"]');
        if (!tab || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const tabs = tab.parentElement.querySelectorAll('[role="tab"]');
        const next = event.key === 'Home' ? tabs[0] : event.key === 'End' ? tabs[1] : tabs[0] === tab ? tabs[1] : tabs[0];
        selectTab(next);
    });

    function confirmChange(message, applyChange) {
        const dialog = document.querySelector('[data-xkar-theme-confirm]');
        dialog.querySelector('[data-xkar-theme-message]').textContent = message;
        dialog.returnValue = 'cancel';
        dialog.addEventListener('close', () => {
            if (dialog.returnValue === 'apply') applyChange();
        }, { once: true });
        dialog.showModal();
    }

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('[data-xkar-theme-apply]');
        if (!form || form.dataset.confirmed === 'true' || !event.submitter) return;
        event.preventDefault();
        const submitter = event.submitter;
        confirmChange('Apply ' + form.dataset.xkarThemeApply + ' to the public website for all visitors?', () => {
            form.dataset.confirmed = 'true';
            form.requestSubmit(submitter);
            delete form.dataset.confirmed;
        });
    });

    document.addEventListener('change', (event) => {
        const filter = event.target.closest('[data-xkar-theme-filter]');
        if (filter) {
            filter.closest('[data-xkar-theme-gallery]').querySelectorAll('[data-theme-mode]').forEach((card) => {
                card.hidden = filter.value !== 'all' && card.dataset.themeMode !== filter.value;
            });
            return;
        }
    });
})();
