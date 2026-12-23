import { mountAnalyticsEvents } from '../analytics-events.js';

if (window.gtag || window.plausible || window.__vitaOriginGtm) mountAnalyticsEvents();

const menu = document.querySelector('.menu');
const nav = document.getElementById('navigation');
if (menu) {
    menu.hidden = false;
    function show(open) {
        menu.setAttribute('aria-expanded', String(open));
        nav.classList.toggle('expanded', open);
        if (open) nav.querySelector('a').focus({ preventScroll: true });
    }
    menu.onclick = () => show(!nav.classList.contains('expanded'));
    document.addEventListener('click', (e) => {
        if (!menu.contains(e.target)) show(false);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && nav.classList.contains('expanded')) {
            show(false);
            menu.focus();
        }
    });
}

const journey = document.querySelector('[data-journey]');
if (journey) {
    const mast = document.querySelector('.mast');
    function sticky() {
        mast.classList.toggle('stuck', window.scrollY > 80);
    }
    window.addEventListener('scroll', sticky, { passive: true });
    sticky();
    const motion = document.querySelector('[data-motion]');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const canvas = journey.querySelector('canvas');
    let paused = false,
        dispose,
        version = 0;
    try {
        paused = localStorage.getItem('vita:paused') === 'true';
    } catch {}
    function stop() {
        version++;
        dispose?.();
        dispose = null;
        motion.hidden = true;
    }
    async function start() {
        stop();
        const current = version;
        if (reduced.matches || navigator.connection?.saveData || navigator.deviceMemory < 2) return;
        motion.setAttribute('aria-pressed', String(paused));
        motion.setAttribute('aria-label', paused ? 'Resume motion' : 'Pause motion');
        if (paused) {
            motion.hidden = false;
            return;
        }
        try {
            const context = canvas.getContext('webgl2', { alpha: true, antialias: innerWidth > 800 });
            if (!context || context.isContextLost()) return;
            const { mount } = await import('./stage');
            if (version !== current) return;
            dispose = mount(journey, canvas, context, stop);
            motion.hidden = false;
        } catch {
            stop();
        }
    }
    motion.addEventListener('click', () => {
        paused = !paused;
        try {
            localStorage.setItem('vita:paused', String(paused));
        } catch {}
        start();
    });
    reduced.addEventListener('change', start);
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) start();
    });
    start();
    const partner = document.querySelector('[data-partner]');
    const active = new IntersectionObserver(
        (items) => {
            for (const { target, isIntersecting } of items) {
                if (!isIntersecting) continue;
                const url = new URL(partner.href);
                url.searchParams.set('product', target.dataset.product);
                partner.href = url;
            }
        },
        { threshold: 0.5 },
    );
    if (journey.dataset.product) active.observe(journey);
    journey.querySelectorAll('[data-product]').forEach((item) => active.observe(item));
}
document
    .querySelectorAll('.bottle img,.waterline img,.delivery img,.production img,.invitation img,.desk-art')
    .forEach((image) => {
        const fallback = () => {
            image.classList.remove('pack');
            image.classList.add('missing');
            image.src = '/img/logo.svg';
        };
        if (image.complete && !image.naturalWidth) fallback();
        else image.addEventListener('error', fallback, { once: true });
    });

for (const form of document.querySelectorAll('[data-loading-form]')) {
    const button = form.querySelector('[data-loading-text]');
    if (!button) continue;
    const label = button.querySelector('[data-button-label]') || button;
    const initial = label.textContent;
    form.addEventListener('submit', () => {
        button.disabled = true;
        label.textContent = button.dataset.loadingText;
    });
    window.addEventListener('pageshow', () => {
        button.disabled = false;
        label.textContent = initial;
    });
}
document.querySelector('[aria-invalid=true]')?.focus();
