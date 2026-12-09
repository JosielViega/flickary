(() => {
    let opener = null;

    const closeSheet = (sheet) => {
        if (!(sheet instanceof HTMLDialogElement)) return;
        sheet.close();
        if (opener instanceof HTMLElement && document.contains(opener)) opener.focus();
        opener = null;
    };

    document.addEventListener('click', (event) => {
        const openButton = event.target.closest('[data-action-sheet-open]');
        if (openButton) {
            const sheet = document.getElementById(openButton.dataset.actionSheetOpen);
            if (!(sheet instanceof HTMLDialogElement)) return;
            document.querySelectorAll('dialog.media-action-sheet[open]').forEach((current) => current.close());
            opener = openButton;
            sheet.showModal();
            sheet.querySelector('[data-action-sheet-close], input:not([type="hidden"]), button, a')?.focus();
            return;
        }

        const closeButton = event.target.closest('[data-action-sheet-close]');
        if (closeButton) {
            closeSheet(closeButton.closest('dialog'));
            return;
        }

        if (event.target instanceof HTMLDialogElement && event.target.matches('.media-action-sheet')) {
            const box = event.target.getBoundingClientRect();
            const outside = event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;
            if (outside) closeSheet(event.target);
        }
    });

    document.addEventListener('close', (event) => {
        if (event.target instanceof HTMLDialogElement && event.target.matches('.media-action-sheet') && opener) {
            if (document.contains(opener)) opener.focus();
            opener = null;
        }
    }, true);

    document.addEventListener('flickary:navigated', () => {
        opener = null;
    });
})();
