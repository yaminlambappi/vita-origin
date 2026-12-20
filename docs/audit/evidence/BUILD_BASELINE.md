# Baseline build / test evidence — 2026-12-20

## Commands

| Command | Result |
| --- | --- |
| `npm run build` | exit 0 — Vite 5.3.1, 67 modules |
| `php artisan test` (pre-cleanup baseline) | 43 failed, 78 passed — legacy studio assertions |
| `php artisan test` (post-cleanup) | **81 passed (440 assertions), exit 0** — `pest-after-cleanup.txt` |
| `vendor/bin/pint --dirty` | PASS — 11 files |
| `vendor/bin/phpstan analyse app/Domain` | 74 pre-existing Eloquent property noise — tracked, not introduced this session |
| Residue `rg -i lamlab` (excl. vendor/node/storage/archive/evidence) | Hits only in AGENTS/docs/tests asserting absence — `residue-search.txt` |
| Public route crawl | `lamlab_hits=0` — `route-crawl.txt` |

## Screenshots

`docs/audit/baseline-screenshots/home-{375,768,1440}.png` plus `post-cleanup-home-1440.png`.

## Visual regression note

Pre-cleanup hero still used LamLab-era abstract ribbon art and “Explore the studio” CTA. Post-cleanup copy is Vita beverage IA (“Explore products”, Products footer). Design system (typography, lime CTA, contour background) preserved. Diffs are intentional content cleanup, not accidental layout breakage.
