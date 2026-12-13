(() => {
    for (const editor of document.querySelectorAll('[data-story-images-editor]')) {
        const list = editor.querySelector('[data-story-image-list]');
        const template = editor.querySelector('[data-story-image-template]');
        const add = editor.querySelector('[data-story-image-add]');

        function updateRows() {
            const rows = [...list.children];
            rows.forEach((row, index) => {
                for (const field of row.querySelectorAll('[data-image-field]')) {
                    field.name = `story_images[${index}][${field.dataset.imageField}]`;
                }
                row.querySelector('[data-story-image-buttons]').hidden = false;
                row.querySelector('[data-story-image-action="up"]').disabled = index === 0;
                row.querySelector('[data-story-image-action="down"]').disabled = index === rows.length - 1;
            });
            add.disabled = rows.length >= Number(editor.dataset.imageLimit);
        }

        function focusRow(row) {
            row?.querySelector('select').focus();
        }

        add.hidden = false;
        updateRows();
        add.addEventListener('click', () => {
            list.append(template.content.cloneNode(true));
            updateRows();
            focusRow(list.lastElementChild);
        });

        list.addEventListener('click', event => {
            const button = event.target.closest('[data-story-image-action]');
            if (!button) return;
            const row = button.closest('[data-story-image-row]');
            let focusTarget = row;
            switch (button.dataset.storyImageAction) {
                case 'up':
                    row.previousElementSibling?.before(row);
                    break;
                case 'down':
                    row.nextElementSibling?.after(row);
                    break;
                case 'remove':
                    focusTarget = row.nextElementSibling || row.previousElementSibling;
                    row.remove();
                    break;
            }
            updateRows();
            if (focusTarget) focusRow(focusTarget);
            else add.focus();
        });
    }

    for (const gallery of document.querySelectorAll('[data-story-gallery]')) {
        const track = gallery.querySelector('[data-gallery-track]');
        const slides = [...track.children];
        const controls = gallery.querySelector('[data-gallery-controls]');
        const previous = controls.querySelector('[data-gallery-step="-1"]');
        const next = controls.querySelector('[data-gallery-step="1"]');
        const position = controls.querySelector('[data-gallery-position]');
        let current = 0;
        let pending = null;

        function updatePosition() {
            const first = track.getBoundingClientRect().left;
            const closest = slides.reduce((best, slide, index) =>
                Math.abs(slide.getBoundingClientRect().left - first) <
                Math.abs(slides[best].getBoundingClientRect().left - first) ? index : best, 0);
            current = closest;
            if (pending === closest) pending = null;
            const label = `${current + 1} / ${slides.length}`;
            if (position.textContent !== label) position.textContent = label;
            previous.setAttribute('aria-disabled', String(current === 0));
            next.setAttribute('aria-disabled', String(current === slides.length - 1));
        }

        function move(step) {
            const start = pending ?? current;
            const target = Math.max(0, Math.min(start + step, slides.length - 1));
            if (target === start) return;
            pending = target;
            track.scrollBy({
                left: slides[target].getBoundingClientRect().left - track.getBoundingClientRect().left,
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
            });
        }

        previous.addEventListener('click', () => move(-1));
        next.addEventListener('click', () => move(1));
        track.addEventListener('scroll', updatePosition, { passive: true });
        track.addEventListener('pointerdown', () => { pending = null; }, { passive: true });
        track.addEventListener('wheel', () => { pending = null; }, { passive: true });
        track.addEventListener('scrollend', () => { pending = null; });
        track.addEventListener('keydown', event => {
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
            event.preventDefault();
            move(event.key === 'ArrowLeft' ? -1 : 1);
        });

        controls.hidden = false;
        updatePosition();
    }
})();
