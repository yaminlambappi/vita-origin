# Permission Matrix — Vita-Origin (Phase 1 draft)

**Status:** assumed  
**Generated:** 2026-12-20 (manual from `OperationsRolesSeeder` + route sync)  
**Rule:** Default deny. Server-side `role_permission_check` middleware. Superuser bypasses.

## Platform roles

| Role slug | Purpose |
| --- | --- |
| `admin` | Full admin (seeded; all permissions) |
| `user` | Minimal staff (dashboard) |
| `procurement` | Items, partners, PO lifecycle |
| `warehouse` | Stock balances, lot view, PO receive |
| `qa_analyst` | Lot/stock view, recall trace (no release) |
| `qa_approver` | Lot release/block + recall |
| `sales` | Partners + item browse |
| `finance` | PO/partner read |
| `auditor` | Read-only ops surfaces |

## Operations capability matrix (assumed)

| Capability | procurement | warehouse | qa_analyst | qa_approver | sales | finance | auditor |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Items CRUD | Y | | | | view | | view |
| Partners CRUD | Y | | | | Y | view | view |
| PO create/submit | Y | | | | | | view |
| PO approve | Y* | | | | | | |
| PO receive | Y | Y | | | | | |
| Stock balances | | Y | Y | Y | | | Y |
| Lot release/block | | | | Y | | | |
| Recall trace | | | Y | Y | | | Y |

\* SoD: creator ≠ approver to be enforced in Approval engine (P1-T05). Today approve is permission-gated only.

## Segregation of duties (planned)

- PO approve: not same user as creator when `require_po_authorization` is true  
- Lot release: `qa_approver` only; production completion never releases  
- Stock adjustment: approval required (Phase 1)

## Regeneration

After changing routes: `php artisan permissions:sync` then re-seed `OperationsRolesSeeder`. Automate markdown export in a later commit.
