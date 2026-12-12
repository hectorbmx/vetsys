async function fetchList(url) {
    const response = await fetch(url, { headers: { 'X-Row-Removal-Fragment': '1' } });
    if (!response.ok) throw new Error('No se pudo actualizar el listado.');

    const html = await response.text();
    const document = new DOMParser().parseFromString(html, 'text/html');
    const content = document.querySelector('[data-row-delete-content]');
    if (!content) throw new Error('No se pudo actualizar el listado.');
    return { content, notificationMenu: document.querySelector('[data-row-delete-notification-menu]') };
}

export async function animateRowExit(row, fill = 'forwards') {
    if (!row?.animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    await row.animate(
        [{ opacity: 1, transform: 'scaleY(1)' }, { opacity: 0, transform: 'scaleY(0.65)' }],
        { duration: 180, easing: 'ease-in', fill },
    ).finished.catch(() => {});
}

export async function removeDraftRow(button, remove) {
    const form = button.form;
    if (form.dataset.removingDraftRow) return;

    form.dataset.removingDraftRow = 'true';
    button.disabled = true;
    try {
        await animateRowExit(button.closest('tr'), 'none');
        remove();
    } finally {
        button.disabled = false;
        delete form.dataset.removingDraftRow;
        if (button.isConnected) {
            const next = button.closest('tr')?.nextElementSibling?.querySelector('[data-remove-draft-row]');
            next?.focus({ preventScroll: true });
        }
    }
}

export function initializeRowRemoval() {
    const busy = new WeakSet();

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (event.defaultPrevented || !form.matches('form[data-async-row-delete]')) return;

        const list = form.closest('[data-row-delete-list]');
        const row = form.closest('[data-row-key]');
        if (!list || !row) return;

        event.preventDefault();
        if (busy.has(list)) return;

        const status = list.querySelector('[data-row-delete-status]');
        const button = event.submitter;
        const content = list.querySelector('[data-row-delete-content]');
        busy.add(list);
        if (button) button.disabled = true;
        status.hidden = false;
        status.textContent = 'Eliminando…';

        let result;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();
            if (!response.ok || payload.deleted !== true) throw new Error();
            result = payload;
        } catch {
            status.textContent = 'No se pudo confirmar la eliminación. Actualiza el listado para verificar el estado.';
            status.focus({ preventScroll: true });
            if (button) button.disabled = false;
            busy.delete(list);
            return;
        }

        let url = window.location.href;
        try {
            let refreshed = await fetchList(url);
            if (refreshed.content.dataset.rowDeletePage) {
                url = refreshed.content.dataset.rowDeletePage;
                refreshed = await fetchList(url);
            }

            const updated = refreshed.content;
            await animateRowExit(row);
            const positions = new Map(Array.from(content.querySelectorAll('[data-row-key]'), (item) => [
                item.dataset.rowKey, item.getBoundingClientRect().top,
            ]));
            content.replaceWith(updated);
            if (refreshed.notificationMenu) {
                document.querySelector('[data-row-delete-notification-menu]')?.replaceWith(refreshed.notificationMenu);
            }
            if (url !== window.location.href) history.replaceState(history.state, '', url);

            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                updated.querySelectorAll('[data-row-key]').forEach((item) => {
                    const previous = positions.get(item.dataset.rowKey);
                    const offset = previous - item.getBoundingClientRect().top;
                    if (offset && item.animate) {
                        item.animate([{ transform: `translateY(${offset}px)` }, { transform: 'translateY(0)' }], {
                            duration: 180,
                            easing: 'ease-out',
                        });
                    }
                });
            }
            status.textContent = result.warning || result.message;
        } catch {
            await animateRowExit(row);
            row.remove();
            status.textContent = [result.warning || result.message, 'No se pudo actualizar el listado completo.'].join(' ');
        } finally {
            status.focus({ preventScroll: true });
            busy.delete(list);
        }
    });
}
