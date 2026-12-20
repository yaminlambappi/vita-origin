export function mountHeroInput() {
    const hero = document.querySelector('[data-hero-track]');
    if (!hero) return;
    const toggle = hero.querySelector('[data-hero-lock]');
    const mobile = matchMedia('(width < 992px) and (pointer: coarse)');
    let available = false;

    function lock(enabled) {
        if (enabled) window.scrollTo({top: hero.offsetTop, behavior: 'instant'});
        hero.classList.toggle('hero-locked', enabled);
        document.documentElement.classList.toggle('hero-scroll-lock', enabled);
        toggle.setAttribute('aria-pressed', String(enabled));
        toggle.firstChild.textContent = enabled ? 'Back to scroll ' : 'Tap to lock ';
    }

    function sync() {
        toggle.hidden = !available || !mobile.matches || document.documentElement.classList.contains('motion-off');
        if (toggle.hidden) lock(false);
    }

    hero.addEventListener('threadready', () => {
        available = true;
        sync();
    });
    hero.addEventListener('threadunavailable', () => {
        available = false;
        sync();
    });
    toggle.addEventListener('click', () => lock(toggle.getAttribute('aria-pressed') === 'false'));
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !hero.classList.contains('hero-locked')) return;
        lock(false);
        toggle.focus({preventScroll: true});
    });
    document.querySelector('[data-nav-toggle]')?.addEventListener('click', () => lock(false));
    hero.querySelector('.origin-scroll').addEventListener('click', () => lock(false));
    hero.querySelector('.origin-price')?.addEventListener('click', () => lock(false));
    mobile.addEventListener('change', sync);
    window.addEventListener('pagehide', () => lock(false));
    return sync;
}

export function mountStudioEssay() {
    const essay = document.querySelector('.studio-essay');
    if (!essay || !('ResizeObserver' in window)) return;

    // A pixel of vertical scroll moves the collage one pixel, regardless of study count.
    const track = essay.querySelector('.studio-essay-track');
    const viewport = essay.querySelector('.studio-essay-viewport');
    const mobile = matchMedia('(width < 900px)');
    const observer = new ResizeObserver(() => {
        if (!mobile.matches) return;
        const travel = Math.max(0, track.offsetWidth - viewport.clientWidth);
        essay.style.setProperty('--essay-travel', travel + 'px');
    });
    observer.observe(track);
    observer.observe(viewport);
}

export function mountStudioFans() {
    for (const fan of document.querySelectorAll('[data-studio-fan]')) {
        const cards = [...fan.querySelectorAll('.fan-card')];
        const last = cards.length - 1;
        const center = last / 2;

        function select(index) {
            for (const [position, card] of cards.entries()) {
                const distance = Math.abs(position - index);
                const taper = center ? 1 - Math.abs(position - center) / center : 0;
                const side = Math.sign(position - index);
                const inactive = index < 0;
                const selected = position === index;
                const shift = 8 * taper * (1 + .2 * Math.max(0, 3 - distance));
                card.style.setProperty('--fan-shift', inactive ? 0 : selected ? 0 : side * shift);
                card.style.setProperty('--fan-lift', inactive ? 0 : selected ? -2.5 : side < 0 ? 1 : position === last ? -1 : 0);
                card.style.setProperty('--fan-turn', inactive ? '0deg' : 3 * side / (distance + 1) + 'deg');
                card.style.setProperty('--fan-hover-scale', selected ? 1.08 : 1);
                card.classList.toggle('fan-selected', selected);
            }
        }

        cards.forEach((card, index) => {
            card.addEventListener('pointerenter', (event) => {
                if (event.pointerType === 'mouse') select(index);
            });
            card.addEventListener('focusin', () => select(index));
        });
        fan.addEventListener('pointerleave', (event) => {
            if (event.pointerType === 'mouse') select(-1);
        });
        fan.addEventListener('focusout', (event) => {
            if (!fan.contains(event.relatedTarget)) select(-1);
        });

        // Touch captures the initial card. Scrub across fixed slots so the moving
        // cards never change the hit test, and keep ordinary link taps intact.
        const deck = fan.querySelector('.studio-fan-cards');
        let touch;
        deck.addEventListener('pointerdown', (event) => {
            if (!event.isPrimary || event.pointerType !== 'touch') return;
            const index = cards.indexOf(event.target.closest('.fan-card'));
            if (index < 0) return;
            touch = {id: event.pointerId, x: event.clientX, index, slot: deck.clientWidth / cards.length};
            select(index);
        });
        deck.addEventListener('pointermove', (event) => {
            if (event.pointerId !== touch?.id) return;
            const dx = event.clientX - touch.x;
            if (Math.abs(dx) > 8 && !deck.hasPointerCapture(event.pointerId)) {
                deck.setPointerCapture(event.pointerId);
            }
            const index = Math.max(0, Math.min(last, touch.index + Math.round(dx / touch.slot)));
            if (!cards[index].classList.contains('fan-selected')) select(index);
        });
        function release(event) {
            if (event.pointerId !== touch?.id) return;
            touch = null;
            select(-1);
        }
        deck.addEventListener('pointerup', release);
        deck.addEventListener('pointercancel', release);

        if (!('IntersectionObserver' in window)) continue;
        const observer = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) return;
            fan.classList.add('fan-in-view');
            observer.disconnect();
        }, {rootMargin: '0px 0px -10% 0px'});
        observer.observe(fan);
    }
}

export function mountProcessMap() {
    const map = document.querySelector('[data-process-map]');
    if (!map) return;

    const stages = [...map.querySelectorAll('[data-process-stage]')];
    const rows = [...map.querySelectorAll('[data-process-pick]')];
    const name = map.querySelector('[data-process-name]');
    const controls = map.querySelector('[data-process-controls]');
    let active = 0;

    function show(index) {
        active = (index + stages.length) % stages.length;
        stages.forEach((stage, position) => { stage.hidden = position !== active; });
        rows.forEach((row, position) => {
            if (position === active) row.setAttribute('aria-current', 'step');
            else row.removeAttribute('aria-current');
        });
        name.textContent = stages[active].dataset.processStage;
        map.style.setProperty('--course-offset', -100 * active / stages.length);
    }

    const previous = controls.querySelector('[data-process-prev]');
    const next = controls.querySelector('[data-process-next]');
    previous.addEventListener('click', () => show(active - 1));
    next.addEventListener('click', () => show(active + 1));
    controls.hidden = stages.length < 2;

    for (const [index, row] of rows.entries()) {
        row.href = '#process-heading';
        row.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            show(index);
            const heading = stages[active].querySelector('h3');
            heading.setAttribute('tabindex', '-1');
            heading.focus({preventScroll: true});
            map.scrollIntoView();
        });
    }
    map.classList.add('process-ready');
    show(0);
}
