# Initialize the launch storefront

For the first production administrator, set `SUPERADMIN_EMAIL` and `SUPERADMIN_PASSWORD`. Run the launch setup from the migrated release directory.

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan optimize
```

`DatabaseSeeder` installs roles, permissions, menus, the initial superadmin, and the storefront content in `database/content/vita-origin.content.json`. The launch content includes seven services, four offers with five tiers, five booking FAQs, eight CMS pages, the engineer profile, skills, and studio artwork.

The seeder fills a fresh database or the earlier empty storefront. It preserves existing administrator credentials and authored records. Each launch version is applied once so subsequent seed runs respect Admin edits and removals.

Manage the gallery cards under **Studio → Studio Studies**, other storefront copy and media under **Studio → Homepage**, pricing under **Studio → Services** and **Studio → Offers**, and pages and FAQs under **Content**.
