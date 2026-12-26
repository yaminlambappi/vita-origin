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

const commerceStepper = document.querySelector('.commerce-stepper');
if (commerceStepper) {
    const activeStep = commerceStepper.querySelector('.commerce-step--active');
    if (activeStep && commerceStepper.scrollWidth > commerceStepper.clientWidth) {
        const targetLeft = activeStep.offsetLeft - (commerceStepper.clientWidth - activeStep.offsetWidth) / 2;
        commerceStepper.scrollLeft = Math.max(0, targetLeft);
    }
}
document.querySelector('[data-cart-page]')?.classList.add('js-cart-ready');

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

// Homepage Opening Stage — Coordinated In-Place Category Choreography
const editorialJourney = document.querySelector('.journey--editorial-stage');
if (editorialJourney) {
    const chapters = [...editorialJourney.querySelectorAll('[data-chapter-panel]')];
    const switchChapter = (targetFamily) => {
        if (!targetFamily) return;
        const applySwitch = () => {
            editorialJourney.dataset.activeFamily = targetFamily;
            chapters.forEach((ch) => {
                const active = ch.dataset.chapterPanel === targetFamily;
                ch.classList.toggle('is-active', active);
            });
        };
        if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.startViewTransition(applySwitch);
        } else {
            applySwitch();
        }
    };

    editorialJourney.querySelectorAll('[data-chapter-trigger]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            const fam = btn.dataset.chapterTrigger;
            if (!fam) return;
            e.preventDefault();
            switchChapter(fam);
        });
    });
}

// Homepage Section 02 — Dynamic Category Filtering & Background Word Choreography
const homeShowcase = document.querySelector('[data-home-showcase]');
if (homeShowcase) {
    const tabs = [...homeShowcase.querySelectorAll('[data-home-filter]')];
    const cards = [...homeShowcase.querySelectorAll('[data-product-card]')];
    const catalogLink = homeShowcase.querySelector('[data-home-catalog-link]');
    const canvasWordEl = homeShowcase.querySelector('[data-canvas-bg-word]');
    const baseCatalogUrl = catalogLink?.getAttribute('href') || '/products';

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const family = tab.dataset.homeFilter;
            const nextWord = tab.dataset.filterWord || 'REFRESH';
            const updateShowcase = () => {
                tabs.forEach((t) => {
                    const active = t === tab;
                    t.setAttribute('aria-pressed', String(active));
                    if (active) t.setAttribute('aria-current', 'true');
                    else t.removeAttribute('aria-current');
                });
                if (canvasWordEl) canvasWordEl.textContent = nextWord;
                let visibleIndex = 0;
                cards.forEach((card) => {
                    const match = family === 'all' || card.dataset.family === family;
                    card.hidden = !match;
                    if (match) card.style.setProperty('--card-index', String(visibleIndex++));
                });
                if (catalogLink) {
                    catalogLink.href = family === 'all' ? baseCatalogUrl : `${baseCatalogUrl}?family=${encodeURIComponent(family)}`;
                }
            };
            if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.startViewTransition(updateShowcase);
            } else {
                updateShowcase();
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
        const heroBgWord = catalogHero.querySelector('[data-catalog-bg-word]');
        if (heroBgWord) {
            heroBgWord.textContent = family === 'water' ? 'PURE' : (family === 'electrolyte' ? 'HYDRATE' : (family === 'juice' ? 'FRESH' : 'REFRESH'));
        }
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

// Individual Product Page — Pack Format Variant Selector, Stepper & Live B2C Pricing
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
    const qtyInput = variantPicker.querySelector('[data-detail-qty-input]');
    const skuEl = variantPicker.querySelector('[data-detail-sku]');
    const baseSku = skuEl ? skuEl.textContent.trim() : 'FG-SKU';

    const updateDetailPricing = () => {
        const vCode = varInput ? varInput.value : '500ml';
        const factor = vCode === '250ml' ? 0.75 : (vCode === '330ml' ? 0.80 : (vCode === '1000ml' ? 1.75 : (vCode === '1500ml' ? 2.25 : 1.0)));
        const pack = packSelect ? packSelect.value : 'bottle';
        const mult = pack === 'carton' ? cartonUnits : (pack === 'case' ? caseUnits : 1);
        const disc = pack === 'case' ? 0.95 : 1.0;
        const qty = Math.max(1, parseInt(qtyInput?.value || '1', 10));
        const unitPrice = Math.round(basePrice * factor * disc * 100) / 100;
        const packPrice = unitPrice * mult;
        const totalLine = (packPrice * qty).toFixed(2);
        if (priceEl) priceEl.textContent = 'BDT ' + totalLine;
        if (unitEl) {
            const baseUnitText = pack === 'bottle' ? `${vCode} bottle` : `${pack} (${mult} × ${vCode})`;
            unitEl.textContent = qty > 1 ? ` / ${qty} × ${baseUnitText}` : ` / ${baseUnitText}`;
        }
        if (skuEl) skuEl.textContent = baseSku + '-' + vCode.toUpperCase();
        const stickyPrice = document.querySelector('[data-sticky-price]');
        if (stickyPrice && priceEl) stickyPrice.textContent = priceEl.textContent;
    };

    pills.forEach((pill) => {
        pill.addEventListener('click', () => {
            pills.forEach((p) => p.setAttribute('aria-checked', String(p === pill)));
            if (note) note.textContent = pill.dataset.variantPack || '';
            if (varInput) varInput.value = pill.dataset.variantCode || '500ml';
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

    variantPicker.querySelectorAll('[data-detail-qty-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!qtyInput) return;
            const delta = parseInt(btn.dataset.detailQtyStep || '0', 10);
            const next = Math.max(1, Math.min(500, (parseInt(qtyInput.value || '1', 10) || 1) + delta));
            qtyInput.value = String(next);
            updateDetailPricing();
        });
    });

    packSelect?.addEventListener('change', updateDetailPricing);
    qtyInput?.addEventListener('input', updateDetailPricing);
}

// Storefront Quick-Cart Drawer & Live AJAX Cart Synchronization
const cartDrawer = document.querySelector('[data-cart-drawer]');
const cartBackdrop = document.querySelector('[data-cart-drawer-backdrop]');
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

function openCartDrawer() {
    if (!cartDrawer) return;
    cartDrawer.removeAttribute('hidden');
    cartBackdrop?.removeAttribute('hidden');
}

function closeCartDrawer() {
    if (!cartDrawer) return;
    cartDrawer.setAttribute('hidden', 'hidden');
    cartBackdrop?.setAttribute('hidden', 'hidden');
}

if (cartDrawer) {
    document.querySelectorAll('[data-cart-drawer-toggle]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            const path = window.location.pathname;
            if (e.metaKey || e.ctrlKey || e.shiftKey || path === '/order' || path === '/cart' || path === '/checkout') return;
            e.preventDefault();
            if (cartDrawer.hasAttribute('hidden')) openCartDrawer();
            else closeCartDrawer();
        });
    });
    cartDrawer.querySelector('[data-cart-drawer-close]')?.addEventListener('click', closeCartDrawer);
    cartBackdrop?.addEventListener('click', closeCartDrawer);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !cartDrawer.hasAttribute('hidden')) closeCartDrawer();
    });
}
function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = String(str ?? '');
    return div.innerHTML;
}

function renderCartState(payload) {
    if (!payload || !payload.ok) return;

    document.querySelectorAll('[data-cart-count], [data-drawer-count]').forEach((el) => {
        el.textContent = String(payload.cart_count ?? 0);
    });

    const drawerBody = document.querySelector('[data-drawer-body]');
    if (drawerBody) {
        if (!payload.items || payload.items.length === 0) {
            drawerBody.innerHTML = `
                <div class="quencher-drawer-empty" data-drawer-empty>
                    <p style="color:#374151;margin-bottom:1.25rem">Your beverage cart is currently empty. Select bottle sizes or case packs from our catalogue.</p>
                    <a href="/products" class="pill" style="justify-content:center;width:100%">Browse Products</a>
                </div>`;
        } else {
            const listHtml = payload.items
                .map(
                    (it) => `
                <li class="quencher-drawer-item" data-drawer-item="${escapeHtml(it.key)}">
                    <img src="${escapeHtml(it.thumb)}" alt="" width="34" height="50" class="commerce-thumb">
                    <div class="quencher-drawer-item-info">
                        <strong>${escapeHtml(it.name)}</strong>
                        <small>${escapeHtml(it.pack_unit.toUpperCase())} (${escapeHtml(it.variant_code)})</small>
                        <span class="mono quencher-drawer-item-price">BDT ${escapeHtml(it.line_total_fmt)}</span>
                    </div>
                    <div class="quencher-drawer-item-controls">
                        <div class="qty-stepper qty-stepper--sm">
                            <button type="button" class="qty-stepper-btn" data-drawer-qty-step="-1" data-cart-key="${escapeHtml(it.key)}" aria-label="Decrease quantity">−</button>
                            <span class="qty-stepper-val" data-drawer-item-qty>${it.pack_qty}</span>
                            <button type="button" class="qty-stepper-btn" data-drawer-qty-step="1" data-cart-key="${escapeHtml(it.key)}" aria-label="Increase quantity">+</button>
                        </div>
                        <button type="button" class="cart-remove-link" data-drawer-remove-key="${escapeHtml(it.key)}">Remove</button>
                    </div>
                </li>`,
                )
                .join('');
            drawerBody.innerHTML = `
                <ul class="quencher-drawer-list" data-drawer-list>${listHtml}</ul>
                <div class="quencher-drawer-foot" data-drawer-foot>
                    <div class="quencher-drawer-subtotal">
                        <span>Subtotal</span>
                        <strong class="mono" data-drawer-subtotal>BDT ${escapeHtml(payload.subtotal_fmt)}</strong>
                    </div>
                    <a href="${escapeHtml(payload.checkout_url || '/checkout')}" class="pill" style="justify-content:center;width:100%">Proceed to Checkout →</a>
                    <a href="${escapeHtml(payload.cart_url || '/order')}" class="pill pill-ghost" style="justify-content:center;width:100%">View Shopping Cart</a>
                </div>`;
        }
    }
    syncCartPageDom(payload);
}
function syncCartPageDom(payload) {
    const cartPage = document.querySelector('[data-cart-page]');
    if (!cartPage) return;

    const filledView = cartPage.querySelector('[data-cart-filled-view]');
    const emptyView = cartPage.querySelector('[data-cart-empty-view]');
    const clearForm = cartPage.querySelector('[data-cart-clear-form]');
    const headerSummary = cartPage.querySelector('[data-cart-header-summary]');

    if (!payload.items || payload.items.length === 0) {
        if (filledView) filledView.hidden = true;
        if (emptyView) emptyView.hidden = false;
        if (clearForm) clearForm.hidden = true;
        if (headerSummary) headerSummary.textContent = 'Your shopping cart is currently empty.';
        return;
    }

    if (filledView) filledView.hidden = false;
    if (emptyView) emptyView.hidden = true;
    if (headerSummary) {
        const pWord = payload.cart_count === 1 ? 'pack' : 'packs';
        const bWord = payload.total_bottles === 1 ? 'bottle' : 'bottles';
        headerSummary.textContent = `Review your selected beverages (${payload.cart_count} ${pWord} · ${payload.total_bottles} ${bWord}) before proceeding to checkout.`;
    }

    const itemMap = new Map(payload.items.map((i) => [i.key, i]));
    cartPage.querySelectorAll('[data-cart-row]').forEach((row) => {
        const k = row.dataset.cartRow;
        const it = itemMap.get(k);
        if (!it) {
            row.remove();
        } else {
            const qInput = row.querySelector('[data-cart-qty-input]');
            if (qInput) qInput.value = String(it.pack_qty);
            const bSpan = row.querySelector('[data-cart-row-bottles]');
            if (bSpan) bSpan.textContent = String(it.base_qty);
            const totEl = row.querySelector('[data-cart-line-total]');
            if (totEl) totEl.textContent = 'BDT ' + it.line_total_fmt;
        }
    });

    const subEl = cartPage.querySelector('[data-cart-subtotal]');
    if (subEl) subEl.textContent = 'BDT ' + payload.subtotal_fmt;
    const packsEl = cartPage.querySelector('[data-cart-summary-packs]');
    if (packsEl) packsEl.textContent = String(payload.cart_count);
    const discRow = cartPage.querySelector('[data-cart-discount-row]');
    const discEl = cartPage.querySelector('[data-cart-discount]');
    if (discRow && discEl) {
        discRow.hidden = !(payload.discount_total > 0);
        discEl.textContent = '−BDT ' + payload.discount_total_fmt;
    }
    const delivEl = cartPage.querySelector('[data-cart-delivery]');
    if (delivEl) delivEl.textContent = payload.est_delivery_fmt;
    const totEl = cartPage.querySelector('[data-cart-total]');
    if (totEl) totEl.textContent = 'BDT ' + payload.est_total_fmt;

    const freeBox = cartPage.querySelector('[data-free-delivery-box]');
    if (freeBox && payload.free_delivery_min > 0) {
        const freeText = freeBox.querySelector('[data-free-delivery-text]');
        const freeFill = freeBox.querySelector('[data-free-delivery-fill]');
        const pct = Math.min(100, Math.round((payload.subtotal / payload.free_delivery_min) * 100));
        if (freeFill) freeFill.style.width = `${pct}%`;
        if (freeText) {
            freeText.innerHTML =
                payload.free_delivery_remaining > 0
                    ? `Add <strong>BDT ${payload.free_delivery_remaining.toFixed(2)}</strong> more for <strong>FREE delivery</strong>`
                    : `✓ Qualifies for <strong>FREE standard delivery</strong>!`;
        }
    }
}
async function postCartAction(url, bodyObj) {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify(bodyObj),
    });
    if (!res.ok) throw new Error('Cart request failed');
    return res.json();
}

document.addEventListener('submit', async (e) => {
    const form = e.target.closest('[data-card-shop-form], [data-detail-purchase-form]');
    if (!form) return;
    const submitter = e.submitter;
    if (submitter && submitter.name === 'buy_now') return;

    e.preventDefault();
    const labelEl = form.querySelector('[data-add-label]');
    const origText = labelEl ? labelEl.textContent : 'Add to Cart';
    if (labelEl) labelEl.textContent = 'Adding…';

    try {
        const fd = new FormData(form);
        const res = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: fd,
        });
        if (!res.ok) {
            form.submit();
            return;
        }
        const data = await res.json();
        renderCartState(data);
        if (labelEl) {
            labelEl.textContent = '✓ Added';
            setTimeout(() => {
                labelEl.textContent = origText;
            }, 1300);
        }
        openCartDrawer();
    } catch {
        form.submit();
    }
});
document.addEventListener('click', async (e) => {
    const cartStepBtn = e.target.closest('[data-cart-qty-step]');
    if (cartStepBtn) {
        const key = cartStepBtn.dataset.cartKey;
        const delta = parseInt(cartStepBtn.dataset.cartQtyStep || '0', 10);
        const row = cartStepBtn.closest('[data-cart-row]');
        const input = row?.querySelector('[data-cart-qty-input]');
        if (!key || !input) return;
        const nextQty = Math.max(0, (parseInt(input.value || '1', 10) || 1) + delta);
        input.value = String(nextQty);
        try {
            const data = await postCartAction('/order/cart/update', { cart_key: key, quantity: nextQty });
            renderCartState(data);
        } catch {}
        return;
    }

    const cartRemoveBtn = e.target.closest('[data-cart-remove-btn]');
    if (cartRemoveBtn) {
        const key = cartRemoveBtn.dataset.cartRemoveBtn;
        if (!key) return;
        try {
            const data = await postCartAction('/order/cart/remove', { cart_key: key });
            renderCartState(data);
        } catch {
            const fallbackForm = document.getElementById('cart-single-remove-form');
            const fallbackInput = document.getElementById('cart-single-remove-key');
            if (fallbackForm && fallbackInput) {
                fallbackInput.value = key;
                fallbackForm.submit();
            }
        }
        return;
    }

    const drawerStepBtn = e.target.closest('[data-drawer-qty-step]');
    if (drawerStepBtn) {
        const key = drawerStepBtn.dataset.cartKey;
        const delta = parseInt(drawerStepBtn.dataset.drawerQtyStep || '0', 10);
        const itemEl = drawerStepBtn.closest('[data-drawer-item]');
        const qtySpan = itemEl?.querySelector('[data-drawer-item-qty]');
        if (!key || !qtySpan) return;
        const nextQty = Math.max(0, (parseInt(qtySpan.textContent || '1', 10) || 1) + delta);
        try {
            const data = await postCartAction('/order/cart/update', { cart_key: key, quantity: nextQty });
            renderCartState(data);
        } catch {}
        return;
    }

    const drawerRemoveBtn = e.target.closest('[data-drawer-remove-key]');
    if (drawerRemoveBtn) {
        const key = drawerRemoveBtn.dataset.drawerRemoveKey;
        if (!key) return;
        try {
            const data = await postCartAction('/order/cart/remove', { cart_key: key });
            renderCartState(data);
        } catch {}
    }
});

document.addEventListener('change', async (e) => {
    const qtyInput = e.target.closest('[data-cart-qty-input]');
    if (qtyInput) {
        const key = qtyInput.dataset.cartQtyInput;
        const nextQty = Math.max(0, parseInt(qtyInput.value || '0', 10) || 0);
        try {
            const data = await postCartAction('/order/cart/update', { cart_key: key, quantity: nextQty });
            renderCartState(data);
        } catch {}
    }
});

const checkoutPage = document.querySelector('[data-checkout-page]');
if (checkoutPage) {
    const zoneSelect = checkoutPage.querySelector('[data-checkout-zone-select]');
    const delivEl = checkoutPage.querySelector('[data-checkout-delivery]');
    const totalEl = checkoutPage.querySelector('[data-checkout-total]');
    const btnTotalEl = checkoutPage.querySelector('[data-checkout-btn-total]');
    const subtotal = parseFloat(checkoutPage.dataset.subtotal || '0');
    const tax = parseFloat(checkoutPage.dataset.tax || '0');

    zoneSelect?.addEventListener('change', () => {
        const opt = zoneSelect.options[zoneSelect.selectedIndex];
        if (!opt) return;
        let charge = parseFloat(opt.dataset.charge || '0');
        const freeMin = parseFloat(opt.dataset.freeMin || '0');
        if (freeMin > 0 && subtotal >= freeMin) {
            charge = 0;
        }
        const grand = (subtotal + tax + charge).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (delivEl) delivEl.textContent = charge > 0 ? 'BDT ' + charge.toFixed(2) : 'FREE';
        if (totalEl) totalEl.textContent = 'BDT ' + grand;
        if (btnTotalEl) btnTotalEl.textContent = grand;
    });
}

// Product Card Live Pack-Price Feedback, Segmented Pack Pills & Quantity Stepper
function syncProductCardPrice(card) {
    if (!card) return;
    const basePrice = parseFloat(card.dataset.basePrice || '20');
    const cartonUnits = parseInt(card.dataset.cartonUnits || '12', 10);
    const caseUnits = parseInt(card.dataset.caseUnits || '24', 10);
    const packSelect = card.querySelector('[data-card-pack-select]');
    const qtyInput = card.querySelector('[data-card-qty-input]');
    const priceEl = card.querySelector('[data-card-price]');
    const unitEl = card.querySelector('[data-card-unit]');
    const captionEl = card.querySelector('[data-card-pack-caption]');

    const pack = packSelect ? packSelect.value : 'bottle';
    const mult = pack === 'carton' ? cartonUnits : (pack === 'case' ? caseUnits : 1);
    const qty = Math.max(1, Math.min(500, parseInt(qtyInput?.value || '1', 10) || 1));
    const total = basePrice * mult * qty;

    if (priceEl) priceEl.textContent = 'BDT ' + total.toFixed(2);
    if (unitEl) {
        if (qty > 1) {
            unitEl.textContent = pack === 'bottle' ? `/ ${qty} bottles` : `/ ${qty} × ${pack} (${mult * qty}×)`;
        } else {
            unitEl.textContent = pack === 'bottle' ? '/ bottle' : `/ ${pack} (${mult}×)`;
        }
    }
    if (captionEl) {
        captionEl.textContent =
            pack === 'carton'
                ? `Carton (${cartonUnits} Bottles)`
                : pack === 'case'
                  ? `Case (${caseUnits} Bottles)`
                  : 'Single Bottle';
    }
    card.querySelectorAll('[data-card-pack-pill]').forEach((pill) => {
        const active = pill.dataset.cardPackPill === pack;
        pill.classList.toggle('is-active', active);
        pill.setAttribute('aria-pressed', String(active));
    });
}

document.addEventListener('click', (e) => {
    const packPill = e.target.closest('[data-card-pack-pill]');
    if (packPill) {
        const card = packPill.closest('[data-product-card]');
        const select = card?.querySelector('[data-card-pack-select]');
        if (card && select) {
            select.value = packPill.dataset.cardPackPill || 'bottle';
            syncProductCardPrice(card);
        }
        return;
    }

    const qtyBtn = e.target.closest('[data-card-qty-step]');
    if (qtyBtn) {
        const card = qtyBtn.closest('[data-product-card]');
        const input = card?.querySelector('[data-card-qty-input]');
        if (card && input) {
            const delta = parseInt(qtyBtn.dataset.cardQtyStep || '0', 10);
            const next = Math.max(1, Math.min(500, (parseInt(input.value || '1', 10) || 1) + delta));
            input.value = String(next);
            syncProductCardPrice(card);
        }
    }
});

document.addEventListener('change', (e) => {
    const select = e.target.closest('[data-card-pack-select]');
    if (select) {
        syncProductCardPrice(select.closest('[data-product-card]'));
    }
});

document.addEventListener('input', (e) => {
    const qtyInput = e.target.closest('[data-card-qty-input]');
    if (qtyInput) {
        syncProductCardPrice(qtyInput.closest('[data-product-card]'));
    }
});

const stickyBuyBar = document.querySelector('[data-sticky-buy-bar]');
const detailForm = document.querySelector('[data-detail-purchase-form]');
if (stickyBuyBar && detailForm && 'IntersectionObserver' in window) {
    const stickyPrice = stickyBuyBar.querySelector('[data-sticky-price]');
    const detailPrice = document.querySelector('[data-detail-price]');
    new IntersectionObserver(
        ([entry]) => {
            stickyBuyBar.hidden = entry.isIntersecting;
            if (stickyPrice && detailPrice) stickyPrice.textContent = detailPrice.textContent;
        },
        { threshold: 0.1 },
    ).observe(detailForm);
}

// Global Editorial Background Typography Parallax & Instant Purchase Feedback (§8)
if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const bgWords = [...document.querySelectorAll('.editorial-bg-word')];
    if (bgWords.length) {
        let bgRaf = 0;
        const syncBgParallax = () => {
            bgRaf = 0;
            const vh = window.innerHeight || 1;
            for (const word of bgWords) {
                const parent = word.parentElement;
                if (!parent) continue;
                const rect = parent.getBoundingClientRect();
                if (rect.bottom < -100 || rect.top > vh + 100) continue;
                const centerOffset = (rect.top + rect.height * 0.5 - vh * 0.5) / vh;
                const shift = Math.max(-28, Math.min(28, centerOffset * -36));
                word.style.setProperty('--bg-word-shift', `${shift.toFixed(1)}px`);
            }
        };
        window.addEventListener(
            'scroll',
            () => {
                if (!bgRaf) bgRaf = requestAnimationFrame(syncBgParallax);
            },
            { passive: true },
        );
        syncBgParallax();
    }
}
