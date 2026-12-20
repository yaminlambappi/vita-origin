# KEEP / REMOVE / REFACTOR — Phase 0

**Date:** 2026-12-20  
**Rule:** Small reversible commits. Each row: decision, reason, risk, rollback.

| Module / path group | Decision | Reason | Risk | Rollback |
| --- | --- | --- | --- | --- |
| Auth (users, roles, permissions, menus, Sanctum, Breeze routes) | **KEEP** | Reusable core | Low | Revert commit |
| Admin shell (Metronic `public/theme`, layouts, datatables) | **KEEP** | ERP UI foundation | Low | Revert |
| CMS (pages, FAQs, posts, testimonials, enquiries, newsletter, settings) | **KEEP** | Public site + onboarding content | Medium if content wrong | Re-seed from `client/vita-origin` content |
| Media library / activity log / settings packages | **KEEP** | Cross-cutting platform | Low | Revert |
| `app/Domain/*` + Operations controllers/views/migrations | **KEEP** | Vita ERP vertical slice already valuable | Medium if incomplete UI | Tests guard invariants |
| `config/vita.php`, `.env.example` Vita flags | **KEEP / HARDEN** | Client isolation | Low | Revert |
| Agency portfolio (skills, experience, education, projects, profile) | **REMOVE** (routes/menus/nav first) | LamLab engineer portfolio | Broken bookmarks → 404/redirect | Restore routes from baseline tag |
| Studio studies + Hyperdimension marketing assets | **REMOVE** | LamLab design showcase | Missing images on old URLs | Baseline tag |
| Studio assistant / chatbot / Gemini hooks | **REMOVE / DISABLE** | AI off by default; confidential formula risk later | Tests referencing chatbot | Flags already false; delete classes after test rewrite |
| Gumroad webhook + commerce order stack | **QUARANTINE** then remove | Digital-goods leftover; checkout off | Dead code noise | Baseline; flags keep inert |
| `Service` / `StudioOffer` public catalog | **REFACTOR** | Interim beverage catalog via existing tables | Cleanup may break storefront | Keep tables until product module; rename IA labels |
| Project leads /start inquiry | **REFACTOR** | Becomes distributor/product inquiry | Form field mismatch | Map enquiry types in content config |
| LamLab video `intelligence-engineered.mp4`, `_lab/`, `demos/` | **REMOVE** | Brand residue / unused prototypes | Broken hero if still referenced | Baseline; replace with placeholder |
| Docs: `AUDIT.md`, `ASSUMPTIONS.md`, `OWNER_TODO.md`, `hyperdimension.md`, `DEPLOY_CONTENT.md` | **REMOVE or archive** | Studio-launch narrative conflicts with ERP directive | Lost history | Move to `docs/audit/archive/` |
| Flat `PROJECT_LEDGER.md` / `REQUIREMENTS_REGISTER.md` | **REFACTOR** | Move under `docs/ledger/` per AGENTS §27 | Link breakage | Keep stubs that point to new paths |
| `core/` vs `client/vita-origin/` | **ADD** | Future client reuse | Incomplete extract | Docs-first; physical move incremental |
| Seed DEMO data | **KEEP** (labeled) | Dev/demo only; never production facts | Misread as real recipes | Prefix DEMO; register client-data-required |

## Cleanup commit sequence (planned)

1. Docs ledger + audit scaffolding (non-runtime)
2. Disable/remove agency portfolio & studio-studies from routes and admin menus
3. Remove/replace LamLab media; fix storefront references
4. Quarantine Gumroad/commerce entrypoints; confirm flags off
5. Archive obsolete docs; add template stubs
6. Rewrite failing legacy tests; residue search + crawl
