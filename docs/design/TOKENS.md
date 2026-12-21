# Design Tokens — Vita-Origin

**Purpose:** Document the inherited design system for preservation and reuse (AGENTS §2.2, §2.6.2).

**Source:** LamLab website codebase; adapted for beverage manufacturer visual identity.

**Maintained in:** `tailwind.config.js`, `resources/css/storefront.css`, component CSS custom properties.

---

## Color palette

### Primary palette (preserved from baseline)

| Token | Value | Usage |
|---|---|---|
| `--ink` / `ink.DEFAULT` | `#19191d` | Dark background, primary text on light surfaces |
| `--ink-soft` / `ink.soft` | `#39383e` | Secondary dark text |
| `--ink-2` | `#1c2016` | Dark background variant (forms, sections) |
| `--cream` | `#e4e8da` | Light text on dark backgrounds, hover states |
| `--canvas` / `canvas.DEFAULT` | `#f8f8f4` | Light background |
| `--canvas-soft` / `canvas.soft` | `#fcfbf8` | Softer light background |
| `--canvas-deep` / `canvas.deep` | `#ecece7` | Deeper light background |
| `--muted` / `muted.DEFAULT` | `#626169` | Muted text, placeholders (varies by context: `#5f5866`, `#a3ab96`) |
| `--line` / `line.DEFAULT` | `#d8d8d0` | Borders, dividers |
| `--line-soft` / `line.soft` | `#e9e9e4` | Soft borders |
| `--line-strong` / `line.strong` | `#bdbdb7` | Strong borders |
| `--rule-strong` | `#a39b90` | Form input underlines |

### Accent (§2.6.2 requirement: lime)

| Token | Value | Usage |
|---|---|---|
| `--lime` | `#c9ee19` | Primary accent, CTAs, highlights, active states |

**Note:** Tailwind config also defines a `brand` violet scale (`brand.50` through `brand.900`, `#865ce0` at 500) for legacy compatibility. Focus states on forms use `--violet` (`#5b34a8`). Public beverage surfaces prioritize **lime** as the signature accent per §2.6.2.

### Semantic

| Token | Value | Usage |
|---|---|---|
| Error | `#a32d2a` | Validation errors, destructive actions |
| Success background | `#2a3318` | Success notices |
| Info background | `var(--ink-2)` | Info notices with lime border |

---

## Typography

### Font families

| Token | Value | Usage |
|---|---|---|
| `font-sans` | `Inter, system-ui, sans-serif` | Body text, UI |
| `font-display` | `Inter, system-ui, sans-serif` | Display headings |
| `--sans` | `Inter` | CSS custom property |
| `Archivo Black` | Archivo Black | Bold display (optional) |
| `Instrument Serif` | Instrument Serif | Editorial headings, emphasis |
| `--mono` | (implicit) | Small labels, metadata |

**Weights:** 400 (regular), 500 (medium), 600–800 (semibold/bold via Inter)

**Loading:** `@font-face` with `font-display: swap` for performance.

### Scale and spacing

| Element | Size | Line height | Letter spacing | Notes |
|---|---|---|---|---|
| Body | `1rem` (16px default) | `1.5–1.65` | `0` | Readable base |
| Small label `.label` | `0.72rem` | `1.4` | `0.1em` | Uppercase, medium weight |
| Form input `.input` | `1.05rem` | `1.5` | `0` | Comfortable entry |
| Lead `.lead` | `clamp(1.02rem, 1.2vw, 1.15rem)` | `1.65` | `0` | Intro paragraphs |
| Operational labels | `14px` minimum | — | — | §20.1 ERP target |
| Display headings | Fluid | — | `-0.035em` (`tightest`) | Large hero titles |

---

## Spacing and layout

### Gutter

```css
--gutter: clamp(1.25rem, 4.5vw, 4.5rem)
```

Applied via `.container-page` padding-inline.

### Grid (§20.1)

| Breakpoint | Columns | Gutter | Max width | Notes |
|---|---|---|---|---|
| ≥1200px | 12 | 24px | 1440px content, 1600px container | Desktop |
| 768–1199px | 8 | 20px | — | Tablet |
| 320–767px | 4 | 16px outer | — | Mobile, single reading order |

**Admin ERP:** 240px collapsible nav, 64px top bar, fluid workspace (§20.1).

### Component spacing

- Touch targets: `44×44px` minimum (§20.1)
- Scan controls: `48px` (§20.1)
- Button height `.btn`: `2.9rem` minimum
- Form input height `.input`: `3rem` minimum

---

## Borders and shadows

### Radius

| Token | Value | Usage |
|---|---|---|
| `border-radius-card` / `rounded-card` | `0.25rem` (4px) | Cards, buttons |
| Default | `0` or minimal | Clean, architectural |

### Shadows

| Token | Value | Usage |
|---|---|---|
| `shadow-card` | `0 1px 2px rgba(30,28,25,0.04), 0 10px 28px -14px rgba(30,28,25,0.14)` | Resting card |
| `shadow-card-hover` | `0 2px 4px rgba(30,28,25,0.05), 0 22px 44px -18px rgba(30,28,25,0.24)` | Elevated card on hover |
| `shadow-soft` | `0 1px 2px rgba(30,28,25,0.05)` | Subtle lift |

Soft, subtle depth; avoid heavy drop shadows.

---

## Motion and transitions

### Timing (§20.3)

| Use case | Duration | Easing |
|---|---|---|
| Hover, focus feedback | `160ms` | `cubic-bezier(0.22,1,0.36,1)` (`transition-soft`) |
| State transitions (tabs, filters) | `320ms` | Soft easing |
| Form validation | `0.25s` (`250ms`) | Standard |

**Reduced motion:** All animations → `0.01ms`, single iteration, `scroll-behavior: auto`. Applied via `@media (prefers-reduced-motion: reduce)` and `.motion-off` class.

### Interactive depth

Pointer hover may apply up to `6px` transform depth on fine pointers (preserved from baseline). Avoid parallax or scroll effects that break accessibility.

---

## 3D illustration language (§2.6.2)

**Style:** Isometric line art, `1.2px` stroke at 48×48 viewBox, layered construction, lime offset shadow on decorative use.

**Geometry:** Parallel verticals, ±30° ground axes, consistent camera. Front-to-back: contours → offset silhouette → ground shadow → rear/side faces → front planes → edges → highlights.

**Beverage families (required set):**

| Key | Description | Usage |
|---|---|---|
| `water` | Ridged bottle, droplet detail | Packaged water products |
| `electrolyte` | Sports bottle with grip rings | Electrolyte drinks |
| `juice` | Carton/bottle + fruit slice | Fruit juice products |
| `droplet` | Water droplet | Quality, purity, icons |
| `crate` | Stacked case | Distribution, logistics |
| `pallet` | Pallet + boxes | Warehouse, shipping |
| `tank` | Cylindrical tank | Production, filling |
| `flask` | Laboratory flask | Quality control, testing |
| `truck` | Delivery truck | Distribution, delivery |

**Component:** `<x-storefront.product-symbol category="water" />` (see `resources/views/components/storefront/product-symbol.blade.php`).

**Colors:** Current stroke (`currentColor`), aria-hidden decorative. No scripts, no external loads.

**Responsive:** Reserve space with stable aspect ratio (default 5:4 hero, 1:1 card). Lazy-load below fold.

---

## Accessibility

- **Contrast:** WCAG AA minimum; test ink on canvas, cream on ink-2, lime on ink.
- **Focus states:** Visible outline or underline; forms use lime or violet bottom border + box-shadow.
- **Keyboard:** All interactive elements reachable, operable, with visible focus. Dialogs trap focus.
- **Motion:** Respect `prefers-reduced-motion`; provide pause for continuous animation.
- **ARIA:** Illustrations `aria-hidden="true"` (decorative); meaningful content in HTML.
- **Touch:** 44px minimum targets; 48px for scan/warehouse (§20.1).

---

## Admin design system (Metronic)

**Separate from storefront.** Admin uses Metronic theme under `public/theme/`, does not load `storefront.css`.

**Reuse principle:** Keep storefront tokens for new ERP operational screens where Metronic patterns don't fit (dense grids, scan UIs, ledgers). Record departures with evidence (§20.1).

---

## Preservation and variance

**Baseline:** Screenshots at 375, 768, 1440px in `docs/audit/baseline-screenshots/`.

**Visual regression:** Compare after cleanup and each phase. Review diffs; do not blindly update snapshots (AGENTS §2.2).

**Changes permitted:** Brand tokens (after client approval), content, IA, domain-specific screens. New ERP screens reuse existing components and patterns.

**Prohibited:** Rewriting framework, introducing second CSS framework, breaking responsive/accessibility/motion behavior, forcing dense workflows into marketing layouts.

---

**Last updated:** 2026-12-20 (Phase 0.4)
