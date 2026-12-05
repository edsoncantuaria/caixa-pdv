export function confirmAction(options) {
    return new Promise((resolve) => {
        window.dispatchEvent(new CustomEvent('pos-confirm', { detail: { ...options, resolve } }));
    });
}

export function registerConfirmSubmitHandler() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (!form.dataset.confirm || form.dataset.confirmed === '1') return;

        event.preventDefault();
        const confirmed = await confirmAction({
            title: form.dataset.confirm,
            text: form.dataset.confirmText,
            confirmLabel: form.dataset.confirmLabel,
            tone: form.dataset.confirmTone,
        });

        if (confirmed) {
            form.dataset.confirmed = '1';
            form.submit();
        }
    });
}
