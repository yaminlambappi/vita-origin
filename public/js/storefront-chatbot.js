const form = document.querySelector('[data-offer-chat]');

if (form) {
    const input = form.elements.message;
    const button = form.querySelector('button');
    const status = form.querySelector('[data-chat-status]');
    const transcript = form.querySelector('[data-chat-log]');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const message = input.value.trim();
        if (!message || button.disabled) {
            return;
        }

        button.disabled = true;
        status.textContent = 'Finding an answer…';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ message, _token: form.elements._token.value }),
            });
            const result = await response.json();

            if (!response.ok) {
                status.textContent = response.status === 419 ? 'Reload the page and try again.' : result.message;
                return;
            }

            const exchange = document.createElement('li');
            const question = document.createElement('strong');
            const reply = document.createElement('p');
            question.textContent = message;
            reply.textContent = result.message;
            exchange.append(question, reply);
            transcript.hidden = false;
            transcript.append(exchange);

            if (input.value.trim() === message) {
                input.value = '';
            }

            status.textContent = '';
        } catch {
            status.textContent = 'The demo is unavailable right now. You can still start a project below.';
        } finally {
            button.disabled = false;
        }
    });

    form.hidden = false;
}
