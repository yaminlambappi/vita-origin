import { mountAnalyticsEvents } from '../analytics-events.js';

if (window.gtag || window.plausible || window.__vitaOriginGtm) mountAnalyticsEvents();

const mast = document.querySelector('.mast');
if (mast) {
    const syncStickyMast = () => {
        mast.classList.toggle('stuck', window.scrollY > 24);
    };
    window.addEventListener('scroll', syncStickyMast, { passive: true });
    syncStickyMast();
}

const capsuleNav = document.querySelector('[data-capsule-nav]');
if (capsuleNav) {
    const activePill = capsuleNav.querySelector('[aria-current="page"]');
    if (activePill && capsuleNav.scrollWidth > capsuleNav.clientWidth) {
        const targetLeft = activePill.offsetLeft - (capsuleNav.clientWidth - activePill.offsetWidth) / 2;
        capsuleNav.scrollLeft = Math.max(0, targetLeft);
    }
}

const journey = document.querySelector('[data-journey]');
if (journey) {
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
function bindImageFallbacks(root = document) {
    root.querySelectorAll(
        '.bottle img,.waterline img,.delivery img,.production img,.invitation img,.desk-art,.family-portal-bottle,.moment-panel-bottle,.catalog-trio-bottle,.about-bottle,.detail-media-stage img,.shore-bottle-img',
    ).forEach((image) => {
        if (image.dataset.fallbackBound) return;
        image.dataset.fallbackBound = '1';
        const fallback = () => {
            image.classList.remove('pack');
            image.classList.add('missing');
            image.src = '/img/logo.svg';
        };
        if (image.complete && !image.naturalWidth) fallback();
        else image.addEventListener('error', fallback, { once: true });
    });
}
bindImageFallbacks();

// Global Closing CTA & Editorial Footer — Scroll Parallax, Family Spotlight & Reveal
const shoreFinale = document.querySelector('[data-shore-finale]');
if (shoreFinale) {
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const familyTriggers = [...shoreFinale.querySelectorAll('[data-finale-trigger]')];
    const vessels = [...shoreFinale.querySelectorAll('[data-finale-vessel]')];
    const revealItems = [...shoreFinale.querySelectorAll('[data-shore-reveal]')];
    let pinnedFamily = 'all';

    function setFinaleFamily(family, pin = false) {
        if (pin) pinnedFamily = family;
        const active = family || pinnedFamily || 'all';
        shoreFinale.dataset.activeFamily = active;
        familyTriggers.forEach((btn) => {
            const match = btn.dataset.finaleTrigger === active;
            btn.classList.toggle('is-active', match);
            btn.setAttribute('aria-pressed', String(match));
        });
    }

    familyTriggers.forEach((btn) => {
        btn.addEventListener('click', () => setFinaleFamily(btn.dataset.finaleTrigger, true));
    });

    vessels.forEach((vessel) => {
        const fam = vessel.dataset.finaleVessel;
        vessel.addEventListener('pointerenter', () => setFinaleFamily(fam, false));
        vessel.addEventListener('focus', () => setFinaleFamily(fam, false));
        vessel.addEventListener('pointerleave', () => setFinaleFamily(pinnedFamily, false));
        vessel.addEventListener('blur', () => setFinaleFamily(pinnedFamily, false));
    });

    if (!reducedMotion.matches && 'IntersectionObserver' in window) {
        shoreFinale.classList.add('shore-js-ready');
        const revealObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-revealed');
                        revealObserver.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12, rootMargin: '0px 0px -40px 0px' },
        );
        revealItems.forEach((el) => revealObserver.observe(el));

        let shoreVisible = false;
        let rafId = 0;
        const syncShoreScroll = () => {
            rafId = 0;
            if (!shoreVisible || reducedMotion.matches) return;
            const rect = shoreFinale.getBoundingClientRect();
            const vh = window.innerHeight || 1;
            const raw = (vh - rect.top) / (vh + rect.height * 0.65);
            const progress = Math.max(0, Math.min(1, raw));
            shoreFinale.style.setProperty('--shore-progress', progress.toFixed(3));
        };

        const queueShoreScroll = () => {
            if (!rafId && shoreVisible) rafId = requestAnimationFrame(syncShoreScroll);
        };

        new IntersectionObserver(
            ([entry]) => {
                shoreVisible = entry.isIntersecting;
                if (shoreVisible) queueShoreScroll();
            },
            { rootMargin: '120px 0px' },
        ).observe(shoreFinale);

        window.addEventListener('scroll', queueShoreScroll, { passive: true });
        window.addEventListener('resize', queueShoreScroll, { passive: true });

        shoreFinale.addEventListener(
            'pointermove',
            (e) => {
                if (reducedMotion.matches) return;
                const rect = shoreFinale.getBoundingClientRect();
                const px = ((e.clientX - rect.left) / Math.max(1, rect.width)) * 2 - 1;
                const py = ((e.clientY - rect.top) / Math.max(1, rect.height)) * 2 - 1;
                shoreFinale.style.setProperty('--shore-px', px.toFixed(3));
                shoreFinale.style.setProperty('--shore-py', py.toFixed(3));
            },
            { passive: true },
        );

        shoreFinale.addEventListener('pointerleave', () => {
            shoreFinale.style.setProperty('--shore-px', '0');
            shoreFinale.style.setProperty('--shore-py', '0');
        });
    }
}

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

// Homepage Section 03 — Dynamic Category Filtering
const homeShowcase = document.querySelector('[data-home-showcase]');
if (homeShowcase) {
    const tabs = [...homeShowcase.querySelectorAll('[data-home-filter]')];
    const cards = [...homeShowcase.querySelectorAll('[data-product-card]')];
    const catalogLink = homeShowcase.querySelector('[data-home-catalog-link]');
    const baseCatalogUrl = catalogLink?.getAttribute('href') || '/products';

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const family = tab.dataset.homeFilter;
            tabs.forEach((t) => {
                const active = t === tab;
                t.setAttribute('aria-pressed', String(active));
                if (active) t.setAttribute('aria-current', 'true');
                else t.removeAttribute('aria-current');
            });
            let visibleIndex = 0;
            cards.forEach((card) => {
                const match = family === 'all' || card.dataset.family === family;
                card.hidden = !match;
                if (match) card.style.setProperty('--card-index', String(visibleIndex++));
            });
            if (catalogLink) {
                catalogLink.href = family === 'all' ? baseCatalogUrl : `${baseCatalogUrl}?family=${encodeURIComponent(family)}`;
            }
        });
    });
}

// Products Page — Asynchronous Category Switching & Browser History
const catalogStage = document.querySelector('[data-catalog-stage]');
const catalogHero = document.querySelector('[data-catalog-hero]');
if (catalogStage && catalogHero) {
    const navLinks = [...document.querySelectorAll('[data-catalog-nav] a[data-async-family]')];
    const loadingEl = document.querySelector('[data-catalog-loading]');
    const errorEl = document.querySelector('[data-catalog-error]');
    const statusEl = document.querySelector('[data-catalog-status]');
    const headlineEl = document.querySelector('[data-catalog-headline]');
    const leadEl = document.querySelector('[data-catalog-lead]');
    const bottles = [...document.querySelectorAll('[data-hero-bottle]')];
    let lastRequestedUrl = window.location.href;
    let activeController = null;

    function syncHeroState(family, sourceLink) {
        catalogHero.dataset.family = family || 'water';
        if (sourceLink && headlineEl && sourceLink.dataset.familyTitle) {
            headlineEl.innerHTML = sourceLink.dataset.familyTitle;
        }
        if (sourceLink && leadEl && sourceLink.dataset.familyLead) {
            leadEl.textContent = sourceLink.dataset.familyLead;
        }
        navLinks.forEach((link) => {
            if ((link.dataset.asyncFamily || '') === (family || '')) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
        bottles.forEach((bottle) => {
            const active = !family || bottle.dataset.heroBottle === family;
            bottle.classList.toggle('is-active', active);
            bottle.classList.toggle('is-muted', !active);
        });
    }

    async function loadCatalog(url, pushHistory = true) {
        lastRequestedUrl = url;
        activeController?.abort();
        activeController = new AbortController();
        const parsed = new URL(url, window.location.origin);
        const family = parsed.searchParams.get('family') || '';
        const matchingNav = navLinks.find((l) => (l.dataset.asyncFamily || '') === family);
        syncHeroState(family, matchingNav);

        if (errorEl) errorEl.hidden = true;
        const timer = setTimeout(() => {
            if (loadingEl) loadingEl.hidden = false;
        }, 120);

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeController.signal,
            });
            clearTimeout(timer);
            if (!response.ok) throw new Error('Network error');
            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextStage = doc.querySelector('[data-catalog-stage]');
            const nextStatus = doc.querySelector('[data-catalog-status]');
            if (nextStage) {
                catalogStage.innerHTML = nextStage.innerHTML;
                bindImageFallbacks(catalogStage);
            }
            if (nextStatus && statusEl) statusEl.innerHTML = nextStatus.innerHTML;
            if (loadingEl) loadingEl.hidden = true;
            if (pushHistory) window.history.pushState({ family }, '', url);
        } catch (err) {
            clearTimeout(timer);
            if (err.name === 'AbortError') return;
            if (loadingEl) loadingEl.hidden = true;
            if (errorEl) errorEl.hidden = false;
        }
    }

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('a[data-async-family]');
        if (!trigger || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        loadCatalog(trigger.href, true);
    });

    document.querySelector('[data-catalog-retry]')?.addEventListener('click', () => {
        loadCatalog(lastRequestedUrl, false);
    });

    window.addEventListener('popstate', () => {
        loadCatalog(window.location.href, false);
    });
}

// Individual Product Page — Pack Format Variant Selector & Live B2C Pricing
const variantPicker = document.querySelector('[data-variant-picker]');
if (variantPicker) {
    const pills = [...variantPicker.querySelectorAll('.variant-pill')];
    const note = variantPicker.querySelector('[data-variant-note]');
    const ctas = [...document.querySelectorAll('[data-variant-cta]')];
    const baseUrl = variantPicker.dataset.baseUrl;
    const basePrice = parseFloat(variantPicker.dataset.basePrice || '20');
    const cartonUnits = parseInt(variantPicker.dataset.cartonUnits || '12', 10);
    const caseUnits = parseInt(variantPicker.dataset.caseUnits || '24', 10);
    const priceEl = variantPicker.querySelector('[data-detail-price]');
    const unitEl = variantPicker.querySelector('[data-detail-price-unit]');
    const varInput = variantPicker.querySelector('[data-detail-variant-input]');
    const packSelect = variantPicker.querySelector('[data-detail-pack-select]');
    const skuEl = variantPicker.querySelector('[data-detail-sku]');
    const baseSku = skuEl ? skuEl.textContent.trim() : 'FG-SKU';

    const updateDetailPricing = () => {
        const vCode = varInput ? varInput.value : '500ml';
        const factor = vCode === '250ml' ? 0.75 : (vCode === '330ml' ? 0.80 : (vCode === '1000ml' ? 1.75 : (vCode === '1500ml' ? 2.25 : 1.0)));
        const pack = packSelect ? packSelect.value : 'bottle';
        const mult = pack === 'carton' ? cartonUnits : (pack === 'case' ? caseUnits : 1);
        const disc = pack === 'case' ? 0.95 : 1.0;
        const unitPrice = Math.round(basePrice * factor * disc * 100) / 100;
        const packPrice = (unitPrice * mult).toFixed(2);
        if (priceEl) priceEl.textContent = 'BDT ' + packPrice;
        if (unitEl) unitEl.textContent = pack === 'bottle' ? (' / ' + vCode + ' bottle') : (' / ' + pack + ' (' + mult + ' × ' + vCode + ')');
        if (skuEl) skuEl.textContent = baseSku + '-' + vCode.toUpperCase();
    };

    pills.forEach((pill) => {
        pill.addEventListener('click', () => {
            pills.forEach((p) => p.setAttribute('aria-checked', String(p === pill)));
            if (note) note.textContent = pill.dataset.variantPack || '';
            if (varInput) varInput.value = pill.dataset.variantCode || '500ml';
            if (pill.dataset.variantCode === 'pallet' && packSelect) packSelect.value = 'case';
            updateDetailPricing();
            if (baseUrl) {
                const url = new URL(baseUrl, window.location.origin);
                url.searchParams.set('pack', pill.dataset.variantCode || '');
                ctas.forEach((cta) => {
                    cta.href = url.toString();
                });
            }
        });
    });

    packSelect?.addEventListener('change', updateDetailPricing);
}

// Storefront Quick-Cart Drawer Toggle
const cartDrawer = document.querySelector('[data-cart-drawer]');
if (cartDrawer) {
    document.querySelectorAll('[data-cart-drawer-toggle]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey || window.location.pathname === '/order') return;
            if (cartDrawer.hasAttribute('hidden')) {
                e.preventDefault();
                cartDrawer.removeAttribute('hidden');
            }
        });
    });
    cartDrawer.querySelector('[data-cart-drawer-close]')?.addEventListener('click', () => {
        cartDrawer.setAttribute('hidden', 'hidden');
    });
}
