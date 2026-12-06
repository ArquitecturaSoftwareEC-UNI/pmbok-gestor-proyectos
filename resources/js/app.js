// Diálogo modal nativo accesible para confirmación de acciones críticas (Modern Web Guidance)
function initAccessibleConfirmDialogs() {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    const dialog = document.getElementById('confirm-dialog');
    const messageNode = document.getElementById('confirm-dialog-message');

    if (!(dialog instanceof HTMLDialogElement) || !messageNode) {
        return;
    }

    let pendingForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const promptMessage = form.dataset.confirm;
        if (!promptMessage || form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;
            return;
        }

        if (typeof dialog.showModal !== 'function') {
            if (!window.confirm(promptMessage)) {
                event.preventDefault();
            }
            return;
        }

        event.preventDefault();
        pendingForm = form;
        messageNode.textContent = promptMessage;
        dialog.returnValue = '';
        dialog.showModal();
    });

    dialog.addEventListener('close', () => {
        const decision = dialog.returnValue;
        dialog.returnValue = '';

        if (decision === 'confirm' && pendingForm instanceof HTMLFormElement) {
            const targetForm = pendingForm;
            pendingForm = null;
            targetForm.dataset.confirmed = 'true';
            targetForm.requestSubmit();
            return;
        }

        pendingForm = null;
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAccessibleConfirmDialogs);
} else {
    initAccessibleConfirmDialogs();
}
