/**
 * Privacy-safe engagement tracking. Never reads form field values or PII.
 * Supports GA4 gtag, GTM dataLayer, and Plausible when present.
 */
const recent = new Map();

const PII_KEYS = /^(phone|email|name|full_name|first_name|last_name|user_email|user_name)$/i;

function dedupe(key, ttlMs = 2000) {
    const now = Date.now();
    if (recent.has(key) && now - recent.get(key) < ttlMs) return false;
    recent.set(key, now);
    if (recent.size > 100) {
        const oldest = recent.keys().next().value;
        recent.delete(oldest);
    }
    return true;
}

function sanitizeLabel(value) {
    if (typeof value !== 'string') return undefined;
    const cleaned = value.replace(/\s+/g, ' ').trim().slice(0, 80);
    return cleaned || undefined;
}

function pathOnly(href) {
    try {
        const url = new URL(href, window.location.origin);
        return url.pathname + url.search;
    } catch {
        return undefined;
    }
}

export function track(eventName, params = {}) {
    if (!eventName || typeof eventName !== 'string') return;
    const payload = {};
    for (const [key, value] of Object.entries(params)) {
        if (value === undefined || value === null || value === '') continue;
        if (PII_KEYS.test(key)) continue;
        if (typeof value === 'string' && value.includes('@')) continue;
        payload[key] = typeof value === 'string' ? value.slice(0, 120) : value;
    }

    const fingerprint = eventName + ':' + JSON.stringify(payload);
    if (!dedupe(fingerprint)) return;

    // Prefer a single transport to avoid duplicate GTM/GA4 hits.
    // GTM: object push only. Standalone GA4: gtag('event') only.
    if (window.__vitaOriginGtm && Array.isArray(window.dataLayer)) {
        window.dataLayer.push({ event: eventName, ...payload });
    } else if (typeof window.gtag === 'function') {
        window.gtag('event', eventName, payload);
    } else if (Array.isArray(window.dataLayer)) {
        window.dataLayer.push({ event: eventName, ...payload });
    }

    if (typeof window.plausible === 'function') {
        window.plausible(eventName, { props: payload });
    }
}

function isOutbound(anchor) {
    if (!anchor?.href) return false;
    const href = anchor.getAttribute('href') || '';
    if (href.startsWith('#') || href.startsWith('javascript:')) return false;
    try {
        const url = new URL(anchor.href, window.location.origin);
        return url.origin !== window.location.origin;
    } catch {
        return false;
    }
}

export function mountAnalyticsEvents() {
    document.addEventListener('click', (event) => {
        const trackable = event.target.closest('[data-track]');
        if (trackable) {
            track(trackable.dataset.track || 'cta_click', {
                link_url: pathOnly(trackable.href || trackable.getAttribute('href') || window.location.pathname),
                link_text: sanitizeLabel(trackable.dataset.trackLabel || trackable.textContent),
                content_type: sanitizeLabel(trackable.dataset.trackType),
                content_id: sanitizeLabel(trackable.dataset.trackId),
            });
        }

        const anchor = event.target.closest('a[href]');
        if (!anchor || trackable) return;

        if (isOutbound(anchor)) {
            track('outbound_click', {
                link_url: anchor.href.slice(0, 120),
                link_text: sanitizeLabel(anchor.textContent),
            });
            return;
        }

        if (anchor.matches('.button-primary, .button-secondary, .catalog-button, .transmit, .offer-ticket-booking, .offer-tier-action, .corner-book, .origin-price, [data-cta]')) {
            track('cta_click', {
                link_url: pathOnly(anchor.href),
                link_text: sanitizeLabel(anchor.textContent),
            });
        }
    }, { capture: true });

    document.querySelectorAll('form[data-track-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            track(form.dataset.trackForm || 'form_submit', {
                form_id: sanitizeLabel(form.id || form.getAttribute('name') || 'storefront_form'),
                form_destination: pathOnly(form.action),
            });
        });
    });

    document.querySelectorAll('[data-track-view]').forEach((element) => {
        if (!('IntersectionObserver' in window)) return;
        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                track(element.dataset.trackView || 'content_view', {
                    content_type: sanitizeLabel(element.dataset.trackType),
                    content_id: sanitizeLabel(element.dataset.trackId),
                    content_name: sanitizeLabel(element.dataset.trackLabel || element.getAttribute('aria-label')),
                });
                obs.unobserve(element);
            });
        }, { threshold: 0.4 });
        observer.observe(element);
    });
}
