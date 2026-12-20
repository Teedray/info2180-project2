const screen = document.querySelector('#screen');
const card = screen.closest('main');
let pendingView;

function showScreenMessage(message, isError = false) {
    const feedback = screen.querySelector('#screen-message');
    if (feedback) {
        feedback.textContent = message;
        feedback.classList.toggle('is-error', isError);
    }
}

async function loadView(destination, { historyMode = 'push', message = '' } = {}) {
    const url = new URL(destination, window.location.href);
    pendingView?.abort();
    const request = new AbortController();
    pendingView = request;

    try {
        const page = await fetch(url, { cache: 'no-store', signal: request.signal });
        const documentFromServer = new DOMParser()
            .parseFromString(await page.text(), 'text/html');
        const nextScreen = documentFromServer.querySelector('#screen');
        const nextCard = nextScreen?.closest('main');
        if (!nextCard) {
            throw new Error('The updated screen is missing.');
        }
        if (request.signal.aborted) {
            return;
        }

        card.classList.toggle('app-card', nextCard.classList.contains('app-card'));
        screen.replaceChildren(...nextScreen.childNodes);
        showScreenMessage(message);

        if (url.href !== window.location.href) {
            if (historyMode === 'push') {
                history.pushState(null, '', url);
            } else if (historyMode === 'replace') {
                history.replaceState(null, '', url);
            }
        }

        const heading = screen.querySelector('#screen-title');
        if (heading) {
            heading.tabIndex = -1;
            heading.focus();
        }
    } finally {
        if (pendingView === request) {
            pendingView = null;
        }
    }
}

function showNavigationError(error) {
    if (error.name !== 'AbortError') {
        showScreenMessage('Could not load the page. Try again.', true);
    }
}

screen.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-view]');
    if (!link || link.origin !== window.location.origin || event.button !== 0
        || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
    }

    event.preventDefault();
    loadView(link.href).catch(showNavigationError);
});

window.addEventListener('popstate', () => {
    loadView(window.location.href, { historyMode: 'none' }).catch(showNavigationError);
});

screen.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.matches('form[data-ajax]')) {
        return;
    }

    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    const feedback = form.querySelector('.form-feedback');
    if (button.disabled) {
        return;
    }
    button.disabled = true;
    feedback.textContent = '';
    let successMessage = '';

    try {
        // A hidden field named "action" can shadow the form's action property.
        const actionUrl = form.getAttribute('action') || window.location.href;
        const response = await fetch(actionUrl, {
            method: 'POST',
            body: new FormData(form),
        });
        const result = await response.json();

        if (!response.ok) {
            feedback.textContent = result.message;
            return;
        }

        successMessage = result.message;
        if (form.matches('[data-contact-action]') && (!form.isConnected || pendingView)) {
            return;
        }
        await loadView(result.location ?? window.location.pathname, {
            historyMode: result.location ? 'push' : 'replace',
            message: result.location ? result.message : '',
        });
    } catch (error) {
        if (error.name !== 'AbortError') {
            feedback.textContent = successMessage
                ? successMessage + ' Refresh to see the updated page.'
                : 'Could not update the page. Try again.';
        }
    } finally {
        button.disabled = false;
    }
});
