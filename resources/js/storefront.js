import {mountStudioAssistant} from './studio-assistant.js';
// Storefront interactions. Everything degrades gracefully without JavaScript.
import {mountAnalyticsEvents} from './analytics-events.js';
import {mountContours, mountResolve} from './graphics.js';
import {mountArrivals} from './arrive.js';
import {mountThreadStudies} from './thread-study.js';
import {mountHeroInput, mountProcessMap, mountStudioEssay, mountStudioFans} from './studio-interactions.js';

const onReady = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());

const scrollBehavior = () => document.documentElement.classList.contains('motion-off') ? 'instant' : 'smooth';

function mountMotion() {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    let paused = false;
    try { paused = localStorage.getItem('vita-origin:motion') === 'off'; } catch {}
    let motionOn = !reduced.matches && !paused;
    const syncHero = mountHeroInput();
    const updateStudies = mountThreadStudies(motionOn);
    const video = navigator.connection?.saveData ? null : document.querySelector('[data-hero-video]');

    let visible = false;
    const syncVideo = () => {
        if (!video) return;
        if (motionOn && visible && !document.hidden) {
            if (!video.hasAttribute('src')) video.src = video.dataset.heroVideo;
            video.play().catch(() => {});
        } else {
            video.pause();
        }
    };
    if (video && 'IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            syncVideo();
        }).observe(video);
        document.addEventListener('visibilitychange', syncVideo);
    }

    const toggles = [...document.querySelectorAll('[data-motion-toggle]')];
    const syncToggles = () => {
        document.documentElement.classList.toggle('motion-off', !motionOn);
        syncHero?.();
        toggles.forEach((button) => {
            button.hidden = reduced.matches;
            button.setAttribute('aria-pressed', String(!motionOn));
            button.setAttribute('aria-label', motionOn ? 'Pause motion' : 'Play motion');
            const label = button.querySelector('[data-motion-label]');
            if (label) label.textContent = motionOn ? 'Motion on' : 'Motion off';
        });
    };
    const updateMotion = () => {
        motionOn = !reduced.matches && !paused;
        updateStudies(motionOn);
        syncVideo();
        syncToggles();
    };
    toggles.forEach((button) => button.addEventListener('click', () => {
        paused = motionOn;
        try { localStorage.setItem('vita-origin:motion', paused ? 'off' : 'on'); } catch {}
        updateMotion();
    }));
    reduced.addEventListener('change', updateMotion);
    syncToggles();
}

function mountNavigation() {
    const toggle = document.querySelector('[data-nav-toggle]');
    const menu = document.querySelector('[data-nav-menu]');
    if (!toggle || !menu) return;

    const header = toggle.closest('header');
    const label = toggle.querySelector('[data-nav-label]');
    const background = document.querySelectorAll('#main, .studio-footer, .studio-agent, .studio-announcement, .skip-link');

    function setMenuOpen(open, restoreFocus = false) {
        toggle.setAttribute('aria-expanded', String(open));
        label.textContent = open ? 'Close' : 'Menu';
        menu.hidden = !open;
        document.documentElement.classList.toggle('menu-open', open);
        background.forEach((element) => { element.inert = open; });
        if (open) menu.querySelector('a')?.focus({preventScroll: true});
        else if (restoreFocus) toggle.focus();
    }

    toggle.hidden = false;
    toggle.addEventListener('click', () => setMenuOpen(menu.hidden, true));
    header.addEventListener('keydown', (event) => {
        if (menu.hidden || event.key !== 'Escape') return;
        event.preventDefault();
        setMenuOpen(false, true);
    });
    menu.addEventListener('click', (event) => {
        if (event.target.closest('a')) setMenuOpen(false);
    });
    window.addEventListener('pageshow', () => setMenuOpen(false));
}

function mountGallery(gallery) {
    const track = gallery.querySelector('[data-gallery-track]');
    const slides = [...track.querySelectorAll('[data-gallery-slide]')];
    const filters = [...gallery.querySelectorAll('[data-gallery-filter]')];
    const previous = gallery.querySelector('[data-gallery-prev]');
    const next = gallery.querySelector('[data-gallery-next]');
    const position = gallery.querySelector('[data-gallery-position]');
    const picks = gallery.querySelector('[data-gallery-picks]');
    const pickButtons = [...(picks?.querySelectorAll('[data-gallery-pick]') ?? [])];
    let visible = slides;
    let active = slides.find(slide => slide.classList.contains('is-active')) || slides[0];

    function select(slide, behavior = scrollBehavior()) {
        active = slide;
        const index = visible.indexOf(slide);
        for (const item of slides) {
            item.classList.toggle('is-active', item === slide);
            item.inert = item !== slide;
            if (item !== slide) item.querySelector('video')?.pause();
        }
        for (const button of pickButtons) {
            const item = slides[Number(button.dataset.galleryPick)];
            button.setAttribute('aria-pressed', String(item === slide));
            button.hidden = item.hidden;
        }
        if (picks) {
            picks.hidden = visible.length < 2;
            const selected = picks.querySelector('[aria-pressed="true"]');
            if (!picks.hidden && selected) {
                const left = selected.offsetLeft;
                const right = left + selected.offsetWidth - picks.clientWidth;
                if (left < picks.scrollLeft || right > picks.scrollLeft) {
                    picks.scrollTo({left: Math.max(right, Math.min(left, picks.scrollLeft)), behavior});
                }
            }
        }
        position.textContent = [index + 1, visible.length].map(n => String(n).padStart(2, '0')).join(' / ');
        gallery.style.setProperty('--gallery-progress', (index + 1) / visible.length);
        previous.disabled = next.disabled = visible.length < 2;
    }

    function go(slide, behavior = scrollBehavior()) {
        select(slide, behavior);
        track.scrollTo({left: slide.offsetLeft, behavior});
    }

    function step(direction) {
        go(visible[(visible.indexOf(active) + direction + visible.length) % visible.length]);
    }

    previous.addEventListener('click', () => step(-1));
    next.addEventListener('click', () => step(1));
    for (const button of pickButtons) {
        button.addEventListener('click', () => go(slides[Number(button.dataset.galleryPick)]));
    }
    for (const button of filters) {
        button.addEventListener('click', () => {
            for (const filter of filters) filter.setAttribute('aria-pressed', String(filter === button));
            const category = button.dataset.offerFilter ?? button.dataset.serviceFilter;
            visible = slides.filter(slide => category === 'all' || slide.dataset.category === category);
            for (const slide of slides) slide.hidden = !visible.includes(slide);
            go(visible[0], 'instant');
        });
    }

    // Native scroll snapping handles touch and trackpads. Update the controls when it settles.
    let settle;
    track.addEventListener('scroll', () => {
        clearTimeout(settle);
        settle = setTimeout(() => {
            const nearest = visible.reduce((best, slide) =>
                Math.abs(slide.offsetLeft - track.scrollLeft) < Math.abs(best.offsetLeft - track.scrollLeft) ? slide : best);
            if (nearest !== active) select(nearest);
        }, 120);
    }, {passive: true});
    new ResizeObserver(() => go(active, 'instant')).observe(track);
    gallery.dataset.ready = '';
    go(active, 'instant');
}

function mountWriteSlide(link) {
    const thumb = link.querySelector('.write-slide-thumb');
    const field = document.querySelector(link.hash);
    const focusField = () => field.focus();
    let startX = null;
    let travel = 0;

    link.addEventListener('dragstart', event => event.preventDefault());
    link.addEventListener('click', event => {
        event.preventDefault();
        focusField();
    });
    link.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0) return;
        startX = event.clientX;
        travel = link.clientWidth - thumb.offsetWidth - 8;
        link.setPointerCapture(event.pointerId);
    });
    link.addEventListener('pointermove', event => {
        if (startX === null || !event.isPrimary) return;
        const distance = Math.max(0, Math.min(travel, event.clientX - startX));
        link.style.setProperty('--slide-distance', distance + 'px');
    });
    link.addEventListener('pointerup', event => {
        if (startX !== null && event.isPrimary && event.clientX - startX >= travel * .8) focusField();
    });
    link.addEventListener('lostpointercapture', () => {
        startX = null;
        link.style.removeProperty('--slide-distance');
    });
}

onReady(() => {
    mountNavigation();
    mountMotion();
    mountAnalyticsEvents();
    mountStudioEssay();
    mountStudioAssistant();
    document.querySelectorAll('[data-write-slide]').forEach(mountWriteSlide);
    mountArrivals();
    mountStudioFans();
    mountProcessMap();

    document.querySelectorAll('.offer-demo').forEach(demo => {
        const replies = demo.querySelectorAll('.demo-reply');
        const showReply = () => {
            const selected = demo.querySelector('input:checked')?.getAttribute('aria-controls');
            replies.forEach(reply => { reply.hidden = reply.id !== selected; });
        };
        demo.querySelector('.demo-prompts').hidden = false;
        demo.addEventListener('change', showReply);
        showReply();
    });

    document.querySelectorAll('[data-gallery]').forEach(mountGallery);

    // Prevent double submits and show a busy label on submit buttons.
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-loading-text]');
            if (!button) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            const label = button.querySelector('[data-button-label]') || button;
            label.textContent = button.dataset.loadingText;
        });
    });

    const openHashedDisclosure = () => {
        let id;
        try { id = decodeURIComponent(location.hash.slice(1)); } catch { return; }
        const details = id ? document.getElementById(id) : null;
        if (details instanceof HTMLDetailsElement) details.open = true;
    };
    openHashedDisclosure();
    window.addEventListener('hashchange', openHashedDisclosure);

    const gallery = document.querySelector('[data-case-gallery]');
    const dialog = gallery?.querySelector('dialog');
    if (dialog && typeof dialog.showModal === 'function') {
        gallery.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', (event) => {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                const image = dialog.querySelector('img');
                image.src = link.href;
                image.alt = link.getAttribute('aria-label').replace(/^Enlarge /, '');
                dialog.showModal();
            });
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    }

    mountContours();
    mountResolve();

    // Follow the palette of the section beneath the header.
    const header = document.querySelector('.studio-header');
    const navbar = header?.querySelector('.studio-navbar');
    const palettes = [...document.querySelectorAll('[data-palette]')];
    if (!navbar || !palettes.length) return;
    const opening = document.querySelector('[data-hero-track]');
    const heroWindow = opening?.querySelector('.origin-window');
    const wordmark = navbar.querySelector('.corner-wordmark');
    let queued = false;
    const tone = () => {
        queued = false;
        const probe = navbar.getBoundingClientRect().bottom;
        let light = false;
        for (const el of palettes) {
            const r = el.getBoundingClientRect();
            if (r.top > probe || r.bottom <= probe) continue;
            light = el.dataset.palette === 'daylight';
            if (light && el === opening && heroWindow && wordmark) {
                const windowBox = heroWindow.getBoundingClientRect();
                const mark = wordmark.getBoundingClientRect();
                light = windowBox.left <= mark.left && windowBox.top <= mark.top;
            }
        }
        header.classList.toggle('header-light', light);
    };
    tone();
    window.addEventListener('scroll', () => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(tone);
    }, {passive: true});
    window.addEventListener('resize', tone);
    if (opening && 'ResizeObserver' in window) new ResizeObserver(tone).observe(opening);
});
