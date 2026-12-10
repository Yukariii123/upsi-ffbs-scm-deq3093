for (const deleteForm of document.querySelectorAll('[data-confirm-delete]')) {
    deleteForm.addEventListener('submit', event => {
        if (!window.confirm('Delete this pending booking?')) event.preventDefault();
    });
}
