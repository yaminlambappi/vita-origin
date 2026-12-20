// The greeting is local. Only an intentional message requests a model response.
export function mountStudioAssistant() {
    const root = document.querySelector('[data-studio-agent]');
    if (!root) return;
    const panel = root.querySelector('.agent-panel');
    const launch = root.querySelector('[data-agent-launch]');
    const nudge = root.querySelector('[data-agent-nudge]');
    const input = root.querySelector('#agent-message');
    const log = root.querySelector('.agent-log');
    const status = root.querySelector('[data-agent-status]');
    const prompts = root.querySelector('.agent-prompts');
    const form = root.querySelector('form');
    const scroller = root.querySelector('.agent-scroll');
    const greetingKey = 'vita-origin:studio-assistant:greeted';
    const footerLegal = document.querySelector('.reference-footer-legal');
    if (footerLegal && 'IntersectionObserver' in window) {
        let frame = 0;
        let visible = false;
        function updateFooterOffset() {
            frame = 0;
            if (!visible) return;
            const offset = Math.max(0, innerHeight - footerLegal.getBoundingClientRect().top + 8);
            root.style.setProperty('--assistant-footer-offset', offset + 'px');
        }
        function scheduleFooterOffset() {
            if (visible && !frame) frame = requestAnimationFrame(updateFooterOffset);
        }
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            root.classList.toggle('assistant-above-footer', visible);
            scheduleFooterOffset();
        }).observe(footerLegal);
        if ('ResizeObserver' in window) new ResizeObserver(scheduleFooterOffset).observe(footerLegal);
        window.addEventListener('scroll', scheduleFooterOffset, {passive: true});
        window.addEventListener('resize', scheduleFooterOffset);
    }
    let loaded = false;
    let loading = false;
    let busy = false;
    let opener = launch;

    function dismissNudge() {
        nudge.hidden = true;
        try { localStorage.setItem(greetingKey, '1'); } catch { /* Storage may be disabled. */ }
    }
    function bubble(text, sender) {
        const element = document.createElement('p');
        element.className = 'agent-bubble ' + sender;
        element.textContent = text;
        log.append(element);
        return element;
    }
    function actionLink(container, label, path) {
        const url = new URL(path, location.origin);
        if (url.origin !== location.origin) return;
        const link = document.createElement('a');
        link.href = url.href;
        link.textContent = label;
        container.append(link);
    }
    function answer(turn) {
        const reply = bubble(turn.message, 'agent-reply');
        if (turn.action) actionLink(reply, turn.action.label, turn.action.url);
    }
    function syncControls() {
        form.querySelector('button').disabled = busy || loading;
        prompts.querySelectorAll('button').forEach(button => { button.disabled = busy || loading; });
    }
    async function open(trigger) {
        opener = trigger.closest('[data-agent-nudge]') ? launch : trigger;
        dismissNudge();
        panel.hidden = false;
        launch.setAttribute('aria-expanded', 'true');
        input.focus();
        if (loaded || loading) return;
        loading = true;
        syncControls();
        try {
            const response = await fetch(root.dataset.conversation, {headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error();
            const {turns} = await response.json();
            for (const turn of turns) { bubble(turn.question, 'agent-user'); answer(turn); }
            prompts.hidden = turns.length > 0;
            loaded = true;
            scroller.scrollTop = scroller.scrollHeight;
        } catch {
            status.textContent = 'Previous messages could not be loaded.';
        } finally { loading = false; syncControls(); }
    }
    function close() {
        panel.hidden = true;
        launch.setAttribute('aria-expanded', 'false');
        opener.focus();
    }
    async function send(message) {
        if (!message || busy || loading) return;
        busy = true;
        loaded = true;
        syncControls();
        prompts.hidden = true;
        bubble(message, 'agent-user');
        input.value = '';
        status.textContent = 'Preparing your reply…';
        scroller.scrollTop = scroller.scrollHeight;
        try {
            const response = await fetch(root.dataset.endpoint, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body: JSON.stringify({message, page: location.pathname.slice(0, 160)}),
            });
            const turn = await response.json();
            if (!response.ok) throw new Error(response.status === 419 ? 'Refresh the page to continue this conversation.' : turn.message || 'Please try again.');
            answer(turn);
            status.textContent = '';
        } catch (error) {
            status.textContent = error instanceof TypeError || error instanceof SyntaxError ? 'Connection interrupted. Please try again.' : error.message;
            actionLink(status, 'Start a project', root.dataset.inquiry);
            if (!input.value) input.value = message;
        } finally {
            busy = false;
            syncControls();
            scroller.scrollTop = scroller.scrollHeight;
        }
    }
    root.hidden = false;
    let greeted = false;
    try { greeted = localStorage.getItem(greetingKey) === '1'; } catch { /* Keep the greeting available this visit. */ }
    if (!greeted && !document.querySelector('.offer-booking')) setTimeout(() => {
        if (!panel.hidden) return;
        try { if (localStorage.getItem(greetingKey)) return; localStorage.setItem(greetingKey, '1'); } catch { /* Optional persistence. */ }
        nudge.hidden = false;
    }, 1800);
    launch.addEventListener('click', () => panel.hidden ? open(launch) : close());
    document.querySelectorAll('[data-open-assistant]').forEach(button => button.addEventListener('click', () => open(button)));
    root.querySelector('[data-agent-close]').addEventListener('click', close);
    root.querySelector('[data-dismiss-nudge]').addEventListener('click', () => { dismissNudge(); launch.focus(); });
    panel.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
    form.addEventListener('submit', event => { event.preventDefault(); send(input.value.trim()); });
    prompts.querySelectorAll('button').forEach(button => button.addEventListener('click', () => send(button.textContent.trim())));
}
