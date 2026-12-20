# Implementation Ledger — Vita-Origin

**Branch:** `vita-origin/main-work`  
**Baseline tag:** `baseline-lamlab-copy`  
**Last updated:** 2026-12-20 (Phase 0 gate met; Phase 1 starting)

## How to use

After each reversible step, append: what changed, commands, exit codes, evidence paths, open risks, next action.

---

## Phase 0 — Audit, isolation, cleanup

### 2026-12-20 — Baseline + isolation

**What changed**
- Re-initialized git (`git init -b main`); hardened `.gitignore`
- Created audit/ledger/discovery/template docs, `.kiro/specs/phase-0/*`, `client/vita-origin/`, `core/`
- Baseline commit `32502a5`; tag `baseline-lamlab-copy`; branch `vita-origin/main-work`
- Screenshots `home-{375,768,1440}.png`; `npm run build` exit 0

**Commands**
| Command | Exit |
| --- | --- |
| `git init -b main` + baseline commit/tag/branch | 0 |
| `npm run build` | 0 |
| `php artisan test` (baseline, pre-cleanup) | 43 failed / 78 passed (legacy studio tests) |

### 2026-12-20 — Cleanup + gate evidence

**What changed**
- Removed portfolio / studio-studies admin routes; archived studio launch docs
- Removed LamLab hero video + `_lab` prototypes from tree (recoverable via baseline tag)
- Neutralized public “studio” copy → Vita beverage IA; footer/company labels
- Retired LamLab-era Pest suites; added `VitaOriginStorefrontSmokeTest`
- Phase 1 Kiro specs drafted under `.kiro/specs/phase-1/`

**Commands**
| Command | Exit / result |
| --- | --- |
| `php artisan test` (post-cleanup) | **81 passed (440 assertions), exit 0** |
| `vendor/bin/pint --dirty` | PASS |
| `vendor/bin/phpstan analyse app/Domain` | 74 pre-existing Eloquent property findings |
| Residue search + public crawl | Runtime `lamlab_hits=0` — see `docs/audit/evidence/` |

**Evidence**
- `docs/audit/REPO_AUDIT.md`, `KEEP_REMOVE_REFACTOR.md`
- `docs/audit/evidence/{pest-after-cleanup,residue-search,route-crawl,BUILD_BASELINE}.txt|md`
- `docs/audit/baseline-screenshots/` including `post-cleanup-home-1440.png`

**Open risks**
- Agency/commerce PHP classes still on disk (unrouted / quarantined) — delete in follow-up commits
- Interim catalog still uses `services`/`studio_offers` tables (D-003)
- Local `log-viewer` API paths responded 200 unauthenticated in crawl — harden in Phase 1 security pass
- PHPStan Domain noise not yet cleaned
- Admin ops UI still thin vs Domain services (Phase 1)

### 2026-12-20 — AGENTS §2.6 language + beverage 3D symbols

**What changed**
- Public catalogue canonical URL `/products` (301 from `/services`); removed legacy commerce redirect that hijacked `/products`
- UI copy: Full product catalogue / All products / View product; removed admin-panel placeholders from DEMO catalogue copy
- Added `x-storefront.product-symbol` isometric beverage set (water, electrolyte, juice, droplet, crate, pallet, tank, flask, truck); `specialism-art` keyed to beverage categories
- `LanguageAuditTest` + evidence under `docs/audit/evidence/language-audit-*.txt` and `language-crawl.txt`

**Commands**
| Command | Result |
| --- | --- |
| Language audit before | `language-audit-before.txt` (20 hits) |
| Language audit after (public surfaces) | 3 residual non-public hits (admin comment, retired JS, Gumroad mail) |
| Public crawl | `lamlab`/agency phrase hits=`[]` on `/`, `/products`, product detail, contact, faq, start |
| `php artisan test tests/Feature/Storefront …` | **27 passed**, exit 0 |

**Next action**
- Phase 1: approval engine + SoD on PO approve; audit viewer; receiving UX; keep Operations Pest green
- Follow-up: rename admin `Service` model/table when safe; delete retired `studio-assistant.js` / Gumroad mail copy

---

## Phase 1 — Identity, permissions, master data, approvals, procurement, stock

### 2026-12-20 — Ops roles bootstrap

**What changed**
- `OperationsRolesSeeder` + wired into `DatabaseSeeder`
- `docs/security/PERMISSION_MATRIX.md` (assumed)
- Decisions D-009 (weighted average valuation), D-010 (ops roles)
- Pest: `OperationsRolesSeederTest` pass

**Commands**
| Command | Exit |
| --- | --- |
| `php artisan test tests/Feature/Operations/OperationsRolesSeederTest.php` | 0 (1 passed) |

**Evidence**
- `docs/audit/evidence/pest-phase1-roles.txt`

---

## Phase status snapshot

| Phase | Gate | Status |
| --- | --- | --- |
| 0 | No LamLab residue at runtime; ledger; baseline; tests/visual | **Met (this session)** |
| 1 | Master data, approvals, procurement, stock ledger | **In progress** (roles/matrix done) |
| 2–6 | Per AGENTS §23 | Not started as gated phases |
