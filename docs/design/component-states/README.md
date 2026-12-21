# Component States Documentation

**Purpose:** Document interaction states for all reusable UI components (AGENTS §20, §27).

**Phase 0 baseline:** Component library inherited from LamLab baseline; states preserved and documented here.

---

## Overview

This directory contains documentation and screenshots of component states across the design system. Each component should document its visual states, behavior, accessibility requirements, and responsive behavior.

---

## Storefront Components

### Product Symbol (Beverage Illustrations)

**Component:** `<x-storefront.product-symbol category="water" />`

**States:**
- Default: Rendered at specified size with `currentColor` stroke
- Categories: water, electrolyte, juice, droplet, crate, pallet, tank, flask, truck
- Responsive: SVG scales to container; viewBox 48×48 maintains aspect ratio
- Accessibility: `aria-hidden="true"` (decorative), stroke remains visible at any size

**Variants:** 9 beverage families (see `docs/design/TOKENS.md` 3D illustration registry)

**Files:**
- Component: `resources/views/components/storefront/product-symbol.blade.php`
- Preview: `/admin/console/component-preview` (authenticated)

---

### Buttons

**Classes:** `.btn`, `.btn-primary`, `.btn-secondary`, `.btn-accent`

**States:**
1. **Default (primary):**
   - Background: `--lime` (#c9ee19)
   - Border: `--lime`
   - Text: `--ink-2` (#1c2016)
   - Min height: 2.9rem
   - Padding: 0 1.25rem

2. **Hover:**
   - Background: `--cream` (#e4e8da)
   - Border: `--cream`
   - Text: `--ink-2`
   - Transition: 250ms

3. **Focus:**
   - Outline: browser default or custom focus ring
   - Keyboard accessible

4. **Disabled:**
   - Opacity: 0.6
   - Pointer-events: none
   - No hover/focus states

5. **Secondary:**
   - Background: transparent
   - Border: 1px currentColor
   - Text: inherit
   - Hover: lime background + ink-2 text

**Files:**
- Styles: `resources/css/storefront.css` `.btn-*`
- Preview: `/admin/console/component-preview`

---

### Form Inputs

**Classes:** `.input`, `.label`, `.field-error`

**States:**
1. **Default:**
   - Border-bottom: 1px solid `--rule-strong` (#a39b90)
   - Background: transparent
   - Color: `--cream` (#e4e8da)
   - Min height: 3rem
   - Padding: 0.7rem 0.1rem

2. **Focus:**
   - Border-bottom-color: `--violet` (#5b34a8)
   - Box-shadow: 0 1px 0 `--violet`
   - Outline: none

3. **Error (`aria-invalid="true"`):**
   - Border-bottom-color: #a32d2a (error red)
   - Box-shadow: 0 1px 0 #a32d2a
   - Associated `.field-error` message shown

4. **Placeholder:**
   - Color: `--muted` (#a3ab96)

**Files:**
- Styles: `resources/css/storefront.css` `.input`, `.label`, `.field-error`

---

### Cards and Containers

**Classes:** `.container-page`, `.card`, `.plate`

**States:**
- Default: `shadow-card`, rounded-card (0.25rem)
- Hover: `shadow-card-hover` (elevated)
- Mobile: Full-width with 16px padding
- Tablet: 768–1199px, 20px gutters
- Desktop: ≥1200px, 24px gutters, 1600px max container

**Responsive breakpoints:**
- Mobile: 320–767px
- Tablet: 768–1199px
- Desktop: ≥1200px

**Files:**
- Styles: `resources/css/storefront.css` `.container-page`
- Config: `tailwind.config.js` shadow tokens

---

### Navigation

**States:**
1. **Default:** Visible header with logo, nav links
2. **Mobile (≤767px):** Drawer/menu button, stacked navigation
3. **Tablet (768–1199px):** Horizontal nav, collapsed if needed
4. **Desktop (≥1200px):** Full horizontal nav
5. **Sticky/Fixed:** (if implemented) maintains position on scroll

**Accessibility:**
- Keyboard navigation: Tab through all links
- Focus visible: underline or outline
- Mobile menu: Focus trap when open, Escape to close

**Files:**
- Layout: `resources/views/storefront/layouts/app.blade.php`
- Partials: `resources/views/storefront/partials/`

---

### Notices and Alerts

**Classes:** `.notice`, `.notice-success`, `.notice-error`, `.notice-info`

**States:**
1. **Success:**
   - Background: #2a3318
   - Text: `--cream`
   - Border-left: 2px solid `--lime`

2. **Error:**
   - Background: #f8ece8
   - Text: #4a1d1a
   - Border-left: 2px solid #a32d2a

3. **Info:**
   - Background: `--ink-2`
   - Text: `--cream`
   - Border-left: 2px solid `--lime`

**Files:**
- Styles: `resources/css/storefront.css` `.notice-*`

---

## Admin Components (Metronic)

**Separate design system:** Admin uses Metronic theme under `public/theme/`, does not load `storefront.css`.

**Reuse principle:** New ERP operational screens may reuse storefront tokens where Metronic patterns don't fit (dense grids, scan UIs).

**Reference:** Metronic documentation, `public/theme/`

---

## Motion States

**Timing:** See `docs/design/TOKENS.md` motion section

**Reduced motion:**
- All transitions → 0.01ms
- No parallax, no continuous animation
- Applied via `@media (prefers-reduced-motion: reduce)` and `.motion-off` class

**Files:**
- CSS: `resources/css/storefront.css` `@media (prefers-reduced-motion)`
- JS: `resources/js/storefront.js` motion toggle

---

## Documentation Standards

For each new component added:

1. **Create file:** `docs/design/component-states/<component-name>.md`
2. **Document:**
   - Component name and location
   - All visual states (default, hover, focus, active, disabled, error)
   - Responsive behavior (mobile, tablet, desktop)
   - Accessibility (ARIA, keyboard, screen reader)
   - Props/variants
   - Code location
3. **Capture screenshots** (optional): Save to this directory
4. **Link from:** `docs/design/TOKENS.md` or component preview

---

## Phase 0 Status

**Baseline inherited components documented:**
- Product symbols (9 beverage families)
- Buttons (primary, secondary, accent, disabled)
- Form inputs (default, focus, error)
- Cards and containers (responsive)
- Notices (success, error, info)

**Phase 1+ additions:** Document new ERP components (data grids, scan inputs, approval widgets) as they're built.

---

**Last updated:** 2026-12-20 (Phase 0 baseline)

