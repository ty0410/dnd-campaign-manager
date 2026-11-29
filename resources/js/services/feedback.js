import { reactive } from 'vue';

// Estado compartido de confirmaciones y avisos (sustituye a window.confirm/alert).
export const feedback = reactive({ confirm: null, toasts: [] });

let toastId = 0;

export function confirmDialog(message, { title = 'Confirmar', confirmLabel = 'Aceptar', danger = true } = {}) {
    return new Promise((resolve) => {
        feedback.confirm = { message, title, confirmLabel, danger, resolve };
    });
}

export function answerConfirm(value) {
    const current = feedback.confirm;
    feedback.confirm = null;
    current?.resolve(value);
}

export function dismissToast(id) {
    feedback.toasts = feedback.toasts.filter((toast) => toast.id !== id);
}

export function notify(message, type = 'info', timeout = 5000) {
    const id = ++toastId;
    feedback.toasts.push({ id, message, type });
    if (timeout) setTimeout(() => dismissToast(id), timeout);
}

export const notifyError = (message) => notify(message, 'error', 7000);
