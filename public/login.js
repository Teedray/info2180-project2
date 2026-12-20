const form = document.querySelector('#login-form');

if (form) {
    const button = form.querySelector('button[type="submit"]');
    const feedback = document.querySelector('#login-message');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        button.disabled = true;
        feedback.textContent = '';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
            });
            const result = await response.json();

            if (!response.ok) {
                feedback.textContent = result.message;
                return;
            }

            form.reset();
            const title = document.createElement('h2');
            title.id = 'screen-title';
            title.textContent = 'Dashboard';
            title.tabIndex = -1;
            const message = document.createElement('p');
            message.className = 'sign-in-status';
            message.textContent = result.message;
            document.querySelector('#screen').replaceChildren(title, message);
            title.focus();
        } catch {
            feedback.textContent = 'Could not reach the sign-in service. Try again.';
        } finally {
            button.disabled = false;
        }
    });
}
