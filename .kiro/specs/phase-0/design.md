# Phase 0 — Design

## Approach

1. **Freeze** the current LamLab-copy + partial Vita ERP tree as `baseline-lamlab-copy`.
2. **Document** what stays (auth, CMS, admin shell, Domain ERP services already built) vs what goes (agency portfolio, Gumroad, AI assistant, LamLab media).
3. **Isolate** runtime: Vita DB/prefix, log mailer, feature flags off for outbound integrations.
4. **Boundary:** introduce `client/vita-origin/` for brand/content/config seeds; keep reusable code in `app/` (documented as core until physical extract). Prefer config/extension points over forks.
5. **Cleanup** in small commits: routes → controllers/views → assets → tests → docs. Prefer soft-disable (routes/menus off) before deleting tables still used by interim catalog.
6. **Prove** with residue search, crawl, tests, screenshots.

## Decisions (assumed)

| Decision | Choice | Rationale |
| --- | --- | --- |
| Stack | Keep Laravel 12 / Blade / Metronic admin | AGENTS §2.4 — no novelty rewrite |
| Catalog interim | Keep `services`/`offers` tables as public product presentation until dedicated product CMS | Avoid breaking storefront while cleaning LamLab copy |
| Agency admin | Remove from nav and routes; quarantine controllers | Portfolio/engineer bios are LamLab-specific |
| Gumroad/commerce | Keep code unrouted; flags off; schedule removal after catalog cutover | Lower risk than big-bang delete |
| AI/chatbot | Disabled; routes already removed; classes quarantined | AGENTS default AI off |
| Multi-tenancy | Not introduced | AGENTS §2.4 |
| Accounting | Journal export path; native ledger flag off | AGENTS §3 defaults |

## Risks

- Storefront tests coupled to studio copy will fail during cleanup — rewrite in same phase.
- Physical `core/` package extract deferred; documentation + `client/vita-origin/` config is first step.
