let dialog;
let queue = Promise.resolve();

function createDialog() {
    const element = document.createElement('dialog');
    element.className = 'app-dialog';
    element.setAttribute('role', 'alertdialog');
    element.setAttribute('aria-labelledby', 'app-dialog-title');
    element.setAttribute('aria-describedby', 'app-dialog-message');
    element.innerHTML = `
        <div class="app-dialog-content">
            <span class="app-dialog-icon" aria-hidden="true">!</span>
            <div>
                <h2 id="app-dialog-title"></h2>
                <p id="app-dialog-message"></p>
            </div>
        </div>
        <form method="dialog" class="app-dialog-actions">
            <button value="cancel" class="app-dialog-cancel theme-focus-primary">Cancelar</button>
            <button value="accept" class="app-dialog-accept theme-focus-primary"></button>
        </form>`;
    document.body.append(element);
    return element;
}

function showDialog(message, { title, confirmLabel, cancelable, danger }) {
    const result = queue.then(() => new Promise((resolve) => {
        dialog ??= createDialog();
        const previousFocus = document.activeElement;
        const cancel = dialog.querySelector('.app-dialog-cancel');
        const accept = dialog.querySelector('.app-dialog-accept');

        dialog.dataset.danger = String(danger);
        dialog.querySelector('#app-dialog-title').textContent = title;
        dialog.querySelector('#app-dialog-message').textContent = message;
        accept.textContent = confirmLabel;
        cancel.hidden = !cancelable;
        dialog.returnValue = 'cancel';
        dialog.addEventListener('close', () => {
            if (previousFocus instanceof HTMLElement && previousFocus.isConnected) {
                previousFocus.focus({ preventScroll: true });
            }
            resolve(dialog.returnValue === 'accept');
        }, { once: true });

        dialog.showModal();
        (cancelable ? cancel : accept).focus();
    }));
    queue = result.catch(() => {});
    return result;
}

export const appDialogs = {
    alert(message, { title = 'Aviso' } = {}) {
        return showDialog(message, { title, confirmLabel: 'Aceptar', cancelable: false, danger: false });
    },

    confirm(message, { title = 'Confirmar acción', confirmLabel = 'Confirmar', danger = false } = {}) {
        return showDialog(message, { title, confirmLabel, cancelable: true, danger });
    },
};

export function initializeFormConfirmations() {
    const pending = new WeakSet();
    const confirmed = new WeakSet();

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (event.defaultPrevented || confirmed.has(form)) return;

        const submitter = event.submitter;
        const source = submitter?.hasAttribute('data-confirm') ? submitter : form;
        if (!source.hasAttribute('data-confirm')) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        if (pending.has(form)) return;

        pending.add(form);
        try {
            const danger = source.hasAttribute('data-confirm-danger');
            const accepted = await appDialogs.confirm(source.dataset.confirm, {
                title: source.dataset.confirmTitle || (danger ? 'Confirmar eliminación' : undefined),
                confirmLabel: source.dataset.confirmLabel || (danger ? 'Eliminar' : undefined),
                danger,
            });
            if (!accepted || !form.isConnected) return;

            confirmed.add(form);
            form.requestSubmit(submitter?.form === form ? submitter : undefined);
        } finally {
            confirmed.delete(form);
            pending.delete(form);
        }
    }, true);
}
