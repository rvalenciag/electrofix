document.querySelectorAll('[data-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialogId = button.dataset.dialogOpen;
        const dialog = document.getElementById(dialogId);

        if (dialog instanceof HTMLDialogElement) {
            dialog.showModal();
        }
    });
});

document.querySelectorAll('[data-dialog-close]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialog = button.closest('dialog');

        if (dialog instanceof HTMLDialogElement) {
            dialog.close();
        }
    });
});

document.querySelectorAll('dialog[data-open-on-load="true"]').forEach((dialog) => {
    if (dialog instanceof HTMLDialogElement) {
        if (dialog.open) {
            dialog.close();
        }

        dialog.showModal();
    }
});
