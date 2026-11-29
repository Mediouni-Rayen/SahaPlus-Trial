document.addEventListener('DOMContentLoaded', () => {
    // Confirm destructive actions before submitting their existing POST forms.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.dataset.confirm || 'Are you sure you want to continue?';
            if (!window.confirm(message)) event.preventDefault();
        });
    });

    // Provide a clear, unobtrusive loading state for forms after valid submission.
    document.querySelectorAll('.ht-form').forEach((form) => {
        form.addEventListener('submit', () => {
            if (!form.checkValidity()) return;
            const submit = form.querySelector('[type="submit"]');
            if (submit) {
                submit.dataset.originalText = submit.textContent;
                submit.disabled = true;
                submit.textContent = 'Saving…';
            }
        });
    });

    // Allow keyboard users to activate any element styled as a button.
    document.querySelectorAll('[data-back]').forEach((button) => {
        button.addEventListener('click', () => window.history.length > 1 ? window.history.back() : window.location.assign(button.dataset.back));
    });
});
