# Phase 0 — Requirements

**Phase:** 0 — Audit, isolation, cleanup, reusable core, discovery register  
**Gate (AGENTS.md §23):** No LamLab data/branding at runtime (search + crawl evidence); existing reusable features pass tests; visual regression reviewed; ledger/register/decision log exist.  
**State:** assumed (LamLab ownership mode)

## Functional requirements

| ID | Requirement | Acceptance |
| --- | --- | --- |
| P0-R01 | Inspect repository and write `docs/audit/REPO_AUDIT.md` | File exists with stack, routes, models, migrations, env, residue findings |
| P0-R02 | Recoverable baseline | Branch `vita-origin/main-work` and tag `baseline-lamlab-copy` exist |
| P0-R03 | Isolated environment | Dedicated DB name, cache prefix, sanitized `.env.example`; outbound mail/AI/payment/SMS disabled by default |
| P0-R04 | Baseline evidence | Test/build results saved; screenshots at 375/768/1440 for public and admin routes |
| P0-R05 | KEEP/REMOVE/REFACTOR plan | `docs/audit/KEEP_REMOVE_REFACTOR.md` with decision, reason, risk, rollback per module |
| P0-R06 | Cleanup executed | LamLab-specific content/branding/assets/integrations removed or replaced in small commits |
| P0-R07 | Residue proof | Case-insensitive search + route crawl show zero LamLab branding/customer data; commands/output saved |
| P0-R08 | Discovery pack | `docs/ledger/{IMPLEMENTATION_LEDGER,REQUIREMENTS_REGISTER,DECISIONS}.md` and `docs/discovery/CLIENT_QUESTIONNAIRE.md` |
| P0-R09 | Core vs client boundary | Scaffold `core/` + `client/vita-origin/` strategy docs/config; no Vita recipes/prices in core |
| P0-R10 | Quality gate | Lint, static analysis, tests, build; visual regression vs baseline reviewed |

## Non-goals (Phase 0)

- New ERP domain features (Phase 1+)
- Production deploy, LamLab production access, external spend
- Inventing recipes, QC limits, tax rates, certifications, health claims

## Client-data-required (logged, not invented)

Tax rates, legal entity details, shelf life, QC specs, prices, certifications — see requirements register.
