# Visual Diffs Documentation

**Purpose:** Track and review visual changes against baseline (AGENTS §2.2, §20.1, §27).

**Baseline:** Screenshots captured at Phase 0 cleanup in `docs/audit/baseline-screenshots/`

---

## Overview

This directory contains visual regression documentation comparing rendered pages against the baseline after each phase. The goal is to preserve the inherited design system while verifying that content and cleanup changes don't break layouts, responsive behavior, or accessibility.

---

## Baseline Screenshots (Phase 0)

**Location:** `docs/audit/baseline-screenshots/`

**Captured:**
- `home-375.png` — Home page at 375px width (mobile)
- `home-768.png` — Home page at 768px width (tablet)
- `home-1440.png` — Home page at 1440px width (desktop)
- `post-cleanup-home-1440.png` — Home page after cleanup (desktop)

**Date:** 2026-12-20

**Browser:** (Document browser/OS used for consistency)

**Conditions:**
- Fresh database with DEMO seed data
- Dev environment (`npm run dev`, `php artisan serve`)
- No authentication (public storefront)

---

## Visual Diff Process (AGENTS §2.2)

After each phase or significant change:

1. **Capture new screenshots** at same breakpoints (375, 768, 1440)
2. **Compare visually** against baseline:
   - Layout preservation
   - Typography and spacing
   - Color accuracy
   - Component states
   - Responsive behavior
   - Motion/animation (if changed)
3. **Document differences:**
   - Intentional (content, branding, cleanup)
   - Unintentional (regressions, breaks)
4. **Review and approve** intentional changes
5. **Fix** any regressions before proceeding
6. **Update baseline** only after approval (not blindly)

---

## Phase 0 → Phase 0 Cleanup Diff

**Comparison:** `home-1440.png` → `post-cleanup-home-1440.png`

**Intentional changes:**
- LamLab portfolio section removed
- Agency vocabulary → beverage terminology ("services" → "products")
- Studio video/media replaced with beverage illustrations
- Generic cube 3D → isometric beverage symbols (water, electrolyte, juice)
- Hero copy updated (DEMO beverage copy, no claims)

**Preserved:**
- Color palette (ink, cream, lime accent)
- Typography (Inter, display sizing, spacing)
- Layout grid and responsive behavior
- Navigation structure
- Button styles
- Form styles
- Card shadows and borders
- Motion behavior

**Regressions:** None identified

**Status:** ✅ Approved (Phase 0 cleanup)

---

## Phase 1+ Diffs

**To be captured after each phase:**

### Phase 1
- Admin dashboard with ERP operations menus
- Items list page
- Partners list page
- Purchase order form
- Lot detail page
- Compare against Phase 0 admin baseline

### Phase 2
- Production planning board
- Work order console
- Batch execution tablet view
- Compare responsive behavior on mobile/tablet

### Phase 3
- Sales order form
- Shipment/delivery screens
- Compare against Phase 1 operational screens

### Phases 4–6
- Finance reports
- Portal screens
- Compare full end-to-end flows

---

## Tools

**Manual comparison:**
- Side-by-side screenshots in image viewer
- Document differences in this directory (e.g., `phase-1-diffs.md`)

**Automated options (future):**
- Percy, Chromatic, BackstopJS, or similar visual regression tools
- Integrate into CI if adopted
- For now: manual review is sufficient for Phase 0

---

## Responsive Verification Checklist

For each captured screenshot, verify:

- [ ] Mobile (375px): Single-column layout, readable text, touch targets ≥44px
- [ ] Tablet (768px): Appropriate column count, navigation usable, images scale
- [ ] Desktop (1440px): Full layout, optimal reading width, no clipping
- [ ] Typography: Readable at all sizes, no overflow
- [ ] Colors: Correct palette, sufficient contrast
- [ ] Spacing: Consistent with baseline
- [ ] Images: Load correctly, no missing media
- [ ] Buttons: Correct size, hover/focus states work
- [ ] Forms: Input height, focus states, error states
- [ ] Navigation: Mobile menu, keyboard accessible
- [ ] Motion: Respects `prefers-reduced-motion`

---

## Accessibility Verification

Include in visual review:

- [ ] Focus indicators visible
- [ ] Touch targets meet minimum size
- [ ] Color contrast meets WCAG AA
- [ ] Text scales to 200% without breaking
- [ ] No horizontal scroll (except intentional data grids)
- [ ] Keyboard navigation works (Tab, Enter, Escape)

---

## Phase 0 Status

**Baseline established:** ✅

Screenshots captured at 375/768/1440px for:
- Home page (before cleanup)
- Home page (after cleanup)

**Visual diff reviewed:** ✅

Intentional changes approved, no regressions identified.

**Next phase:** Capture Phase 1 admin screens after implementation.

---

## File Naming Convention

```
<phase>-<page>-<width>.png
<phase>-<page>-<width>-<state>.png

Examples:
phase0-home-375.png
phase0-home-1440-after-cleanup.png
phase1-admin-dashboard-1440.png
phase1-items-list-768.png
phase2-work-order-375-mobile.png
```

---

**Last updated:** 2026-12-20 (Phase 0 baseline)

