# Client layer — Vita-Origin

Client-specific branding, content seeds, and feature configuration for the Vita-Origin deployment.

**Rules**
- No secrets.
- No proprietary recipes or real QC limits presented as facts — DEMO seeds only, clearly labeled.
- Prefer config and content files here over hardcoding in reusable `app/` / future `core/`.

## Contents (initial)

| Path | Purpose |
| --- | --- |
| `config/brand.php` | Brand display tokens (placeholder until client approval) |
| `../database/content/vita-origin.content.json` | CMS/storefront content (tracked in database/ until move) |
| `../config/vita.php` | Feature flags and operational defaults |

Physical moves of content JSON into this folder happen in a later reversible commit once seeders are updated.
