const screen = document.querySelector('#screen');

screen.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.matches('#login-form, #logout-form')) {
        return;
    }

    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    const feedback = form.querySelector('.form-feedback');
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

        const page = await fetch('index.php', { cache: 'no-store' });
        if (!page.ok) {
            throw new Error('Could not load the updated screen.');
        }

        const documentFromServer = new DOMParser()
            .parseFromString(await page.text(), 'text/html');
        const nextScreen = documentFromServer.querySelector('#screen');
        if (!nextScreen) {
            throw new Error('The updated screen is missing.');
        }

        screen.replaceChildren(...nextScreen.childNodes);
        const heading = screen.querySelector('#screen-title');
        if (heading) {
            heading.tabIndex = -1;
            heading.focus();
        }
    } catch {
        feedback.textContent = 'Could not update the page. Try again.';
    } finally {
        button.disabled = false;
    }
});
