# Core (reusable LamLab foundation)

Reusable, client-neutral platform capabilities:

- Authentication, roles, permissions, menus
- CMS primitives, media, settings, notifications, activity log
- Admin shell and shared UI patterns
- Deployment tooling

**Boundary:** No Vita-Origin recipes, prices, supplier/customer data, or proprietary formulas.

Today the implementation still lives under `app/` (modular monolith). This directory documents the extract boundary; code moves here incrementally without breaking the running app.
