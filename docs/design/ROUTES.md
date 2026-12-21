# Route Register — Vita-Origin

**Purpose:** Document every public and admin route for Phase 0 inventory (AGENTS §23 step 0.2).

**Last updated:** 2026-12-20 (Phase 0.4)

---

## Route structure

```
/                   → Public storefront (unauthenticated)
/admin/*            → Admin panel (auth + permissions)
/admin/console/*    → System console (admin_console_access)
API routes in routes/api.php (Sanctum)
Auth routes in routes/auth.php (Breeze-style)
```

---

## Public storefront routes (name: `storefront.*`)

| Path | Method | Controller | Purpose | Notes |
|---|---|---|---|---|
| `/` | GET | Storefront\HomeController@index | Home | Hero, beverage catalog, inquiry CTA |
| `/products` | GET | Storefront\ServiceController@index | Product catalog | Canonical (§2.6); uses `services` table interim |
| `/products/{slug}` | GET | Storefront\ServiceController@show | Product detail | SKU/pack variants, media, inquiry |
| `/services` | GET | — | 301 → `/products` | Redirect legacy URL |
| `/services/{slug}` | GET | — | 301 → `/products/{slug}` | Redirect legacy detail |
| `/offers` | GET | Storefront\OfferController@index | Offers listing | Pricing/packaging (interim table) |
| `/offers/{slug}` | GET | Storefront\OfferController@show | Offer detail | — |
| `/blog` | GET | Storefront\BlogController@index | Blog index | Optional content |
| `/blog/{slug}` | GET | Storefront\BlogController@show | Blog post | — |
| `/start` | GET | Storefront\ProjectInquiryController@show | Distributor inquiry form | "Become a distributor" |
| `/start` | POST | Storefront\ProjectInquiryController@store | Submit inquiry | Throttled: `contact` |
| `/faq` | GET | Storefront\FaqController@index | FAQ listing | — |
| `/contact` | GET | Storefront\ContactController@show | Contact form | — |
| `/contact` | POST | Storefront\ContactController@store | Submit contact | Throttled: `contact` |
| `/newsletter` | POST | Storefront\NewsletterController@store | Subscribe | Throttled: `newsletter` |
| `/newsletter/confirm/{token}` | GET | Storefront\NewsletterController@confirm | Confirm subscription | Noindex |
| `/newsletter/unsubscribe/{token}` | GET/POST | Storefront\NewsletterController | Unsubscribe | Noindex |
| `/pages/{slug}` | GET | Storefront\PageController@show | CMS page | about, support, terms, privacy, etc. |
| `/{slug}` | GET | Storefront\PageController@show | Root slug page | Restricted to `Page::ROOT_SLUGS` |
| `/sitemap.xml` | GET | Storefront\SeoController@sitemap | XML sitemap | — |
| `/robots.txt` | GET | Storefront\SeoController@robots | Robots.txt | — |
| `/llms.txt` | GET | Storefront\SeoController@llms | LLM instructions | — |
| `/studio/mark/{version}.png` | GET | Storefront\StudioMarkController | Logo PNG | Hashed version |

**Retired redirects (removed LamLab commerce):**
- `/categories/{path}` → `/` (301)
- `/tags/{path}` → `/` (301)
- `/collections/{path}` → `/` (301)
- `/bundles` → `/` (301)
- `/checkout/{path}` → `/` (301)
- `/thank-you` → `/` (301)
- `/demos` → `/products` (301)
- `/portfolio` → `/about` (301)
- `/account/{path}` → `/contact?type=support` (308)

---

## Admin routes (prefix: `/admin`, middleware: `auth`, `noindex`)

**Dashboard**

| Path | Method | Controller | Purpose |
|---|---|---|---|
| `/admin` | GET | — | 301 → `/admin/dashboard` |
| `/admin/dashboard` | GET | DashboardController@index | Admin home |

**Content management** (middleware: `role_permission_check`)

| Path | Method | Controller | Resource | Notes |
|---|---|---|---|---|
| `/admin/pages` | GET/POST | Content\PageController | pages | CMS pages |
| `/admin/pages/create` | GET | Content\PageController | — | — |
| `/admin/pages/{page}/edit` | GET | Content\PageController | — | — |
| `/admin/pages/{page}` | PUT/DELETE | Content\PageController | — | — |
| `/admin/faqs` | GET/POST | Content\FaqController | faqs | FAQ admin |
| `/admin/faqs/{faq}` | GET/PUT/DELETE | Content\FaqController | — | — |
| `/admin/posts` | GET/POST | Content\PostController | posts | Blog admin |
| `/admin/posts/{post}` | GET/PUT/DELETE | Content\PostController | — | — |
| `/admin/testimonials` | GET/POST | Content\TestimonialController | testimonials | — |
| `/admin/testimonials/{testimonial}` | GET/PUT/DELETE | Content\TestimonialController | — | — |
| `/admin/enquiries` | GET | Content\EnquiryController | enquiries.index | Contact inquiries |
| `/admin/enquiries/{enquiry}` | GET/PUT | Content\EnquiryController | enquiries.show/update | — |
| `/admin/enquiries/{enquiry}/reply` | POST | Content\EnquiryController | enquiries.reply | — |
| `/admin/newsletter-subscribers` | GET | Content\NewsletterSubscriberController | — | — |
| `/admin/newsletter-subscribers/export` | GET | Content\NewsletterSubscriberController | — | CSV export |
| `/admin/newsletter-subscribers/{subscriber}` | DELETE | Content\NewsletterSubscriberController | — | — |
| `/admin/settings` | GET | Content\StoreSettingsController | settings.edit | Store config |
| `/admin/settings/{group}` | PUT | Content\StoreSettingsController | settings.update | — |

**Catalog admin (interim: beverage products via services/offers tables)**

| Path | Method | Controller | Resource | Notes |
|---|---|---|---|---|
| `/admin/studio-settings` | GET/PUT | Agency\StudioSettingController | — | Homepage hero |
| `/admin/offers` | GET/POST | Agency\StudioOfferController | offers | Pricing/packs |
| `/admin/offers/{offer}` | GET/PUT/DELETE | Agency\StudioOfferController | — | — |
| `/admin/service-categories` | GET/POST | Agency\ServiceCategoryController | — | Product categories |
| `/admin/service-categories/{category}` | GET/PUT/DELETE | Agency\ServiceCategoryController | — | — |
| `/admin/services` | GET/POST | Agency\ServiceController | services | Product items |
| `/admin/services/{service}` | GET/PUT/DELETE | Agency\ServiceController | — | — |
| `/admin/project-leads` | GET | Agency\ProjectLeadController | — | Distributor inquiries |
| `/admin/project-leads/{lead}` | GET/PUT | Agency\ProjectLeadController | — | — |

**Operations (beverage ERP; middleware: `role_permission_check`)**

| Path | Method | Controller | Resource | Notes |
|---|---|---|---|---|
| `/admin/items` | GET/POST | Operations\ItemController | items | Master item list |
| `/admin/items/create` | GET | Operations\ItemController | — | — |
| `/admin/items/{item}/edit` | GET | Operations\ItemController | — | — |
| `/admin/items/{item}` | PUT | Operations\ItemController | — | No delete |
| `/admin/partners` | GET/POST | Operations\PartnerController | partners | Suppliers/customers |
| `/admin/partners/create` | GET | Operations\PartnerController | — | — |
| `/admin/partners/{partner}/edit` | GET | Operations\PartnerController | — | — |
| `/admin/partners/{partner}` | PUT | Operations\PartnerController | — | No delete |
| `/admin/purchase-orders` | GET | Operations\PurchaseOrderController | — | PO list |
| `/admin/purchase-orders/create` | GET | Operations\PurchaseOrderController | — | — |
| `/admin/purchase-orders` | POST | Operations\PurchaseOrderController | — | Create PO |
| `/admin/purchase-orders/{po}` | GET | Operations\PurchaseOrderController | — | PO detail |
| `/admin/purchase-orders/{po}/submit` | POST | Operations\PurchaseOrderController | — | Submit for approval |
| `/admin/purchase-orders/{po}/approve` | POST | Operations\PurchaseOrderController | — | Approve PO |
| `/admin/purchase-orders/{po}/receive` | POST | Operations\PurchaseOrderController | — | Receive goods (GRN) |
| `/admin/stock-balances` | GET | Operations\StockBalanceController | — | Inventory balances |
| `/admin/lots` | GET | Operations\LotController | — | Lot list |
| `/admin/lots/{lot}` | GET | Operations\LotController | — | Lot detail + genealogy |
| `/admin/lots/{lot}/release` | POST | Operations\LotController | — | QA release |
| `/admin/lots/{lot}/block` | POST | Operations\LotController | — | QA hold |
| `/admin/recalls` | GET | Operations\RecallController | — | Recall list |
| `/admin/recalls/trace` | GET | Operations\RecallController | — | Trace explorer |

**Users**

| Path | Method | Controller | Notes |
|---|---|---|---|
| `/admin/users` | GET/POST | UserController | — |
| `/admin/users/{user}` | GET/PUT/DELETE | UserController | — |
| `/admin/users/update-status/{id}` | POST | UserController | — |
| `/admin/users/{user}/password-reset` | GET | UserController | — |
| `/admin/users-bulk-upload` | POST | UserController | — |

**Admin console** (prefix: `/admin/console`, middleware: `admin_console_access`)

| Path | Method | Controller | Resource | Notes |
|---|---|---|---|---|
| `/admin/console/menus` | GET/POST | AdminConsole\MenuController | menus | — |
| `/admin/console/menus/{menu}` | PUT/DELETE | AdminConsole\MenuController | — | — |
| `/admin/console/permissions` | GET/POST | AdminConsole\PermissionController | permissions | — |
| `/admin/console/permissions/{permission}` | PUT/DELETE | AdminConsole\PermissionController | — | — |
| `/admin/console/permissions/{permission}/destroy-not-exists` | DELETE | AdminConsole\PermissionController | — | — |
| `/admin/console/sync-permissions` | GET | AdminConsole\PermissionController | — | — |
| `/admin/console/sync-controller-permissions/{permission}` | GET | AdminConsole\PermissionController | — | — |
| `/admin/console/user-roles` | GET/POST | AdminConsole\UserRoleController | user-roles | — |
| `/admin/console/user-roles/{role}` | PUT/DELETE | AdminConsole\UserRoleController | — | — |
| `/admin/console/user-roles/{role}/config` | GET | AdminConsole\UserRoleController | — | — |
| `/admin/console/user-roles/{role}/update-menus` | PUT | AdminConsole\UserRoleController | — | — |
| `/admin/console/user-roles/{role}/update-permissions` | PUT | AdminConsole\UserRoleController | — | — |
| `/admin/console/system-info` | GET | AdminConsole\UserRoleController | — | PHP/server info |

**Legacy admin redirects:**
- `/dashboard` → `/admin/dashboard` (301)
- `/users/{path}` → `/admin/users/{path}` (301)
- `/admin-console/{path}` → `/admin/console/{path}` (301)

---

## Auth routes (routes/auth.php, Breeze-style)

| Path | Method | Purpose |
|---|---|---|
| `/login` | GET | Login form |
| `/login` | POST | Authenticate |
| `/logout` | POST | Logout |
| `/register` | GET/POST | Registration (if enabled) |
| `/forgot-password` | GET/POST | Password reset request |
| `/reset-password/{token}` | GET/POST | Password reset |
| `/verify-email` | GET | Email verification |
| `/email/verification-notification` | POST | Resend verification |
| `/confirm-password` | GET/POST | Password confirmation |
| `/fake-login` | GET/POST | Dev login bypass (dev only) |

---

## API routes (routes/api.php, Sanctum)

| Path | Method | Purpose | Middleware |
|---|---|---|---|
| `/api/login` | POST | Issue token | — |
| `/api/user` | GET | Authenticated user | auth:sanctum |

---

## Schedule (routes/console.php)

| Command | Schedule | Purpose |
|---|---|---|
| `permissions:sync` | — | Sync controller permissions |
| `catalog:publish-scheduled` | — | Publish scheduled CMS content |
| `queue:prune-batches` | — | Prune old queue batches |
| `sanctum:prune-expired` | — | Prune expired tokens |
| `activitylog:clean` | — | Prune old audit logs |

---

## Phase 0 route coverage (baseline captured 2026-12-20)

| Surface | Routes captured | Access failures | Notes |
|---|---|---|---|
| Public storefront | /, /products, product detail, /contact, /faq, /start, /blog | None | Screenshots at 375/768/1440 |
| Admin dashboard | /admin/dashboard | Captured behind auth | — |
| Operations admin | items, partners, POs, lots, recalls | Captured behind auth + permission | — |
| Legacy commerce | Redirected to / | Expected | — |
| API | /api/login, /api/user | Expected auth requirement | — |

**Unrouted or quarantined admin surfaces (pending removal or refactor):**
- Agency studio-studies (removed in cleanup)
- Gumroad/commerce webhooks/order processing (disabled)
- Chatbot/assistant routes (disabled)

**Browser test coverage:** Storefront smoke test, operations Pest suites. See `tests/Feature/Storefront/` and `tests/Feature/Operations/`.

---

## Route naming conventions

- **Public:** `storefront.{resource}.{action}`
- **Admin resources:** `{resource}.{action}` (e.g., `items.index`, `lots.show`)
- **Custom actions:** `{resource}.{custom}` (e.g., `lots.release`, `purchase-orders.approve`)
- **Admin console:** `{resource}.{action}` under console prefix

All admin routes enforce `auth` + `noindex`. Permission-checked routes also enforce `role_permission_check`. Console routes require `admin_console_access`.

---

**Next steps (Phase 1+):**
- Approval inbox / workflow routes (1.1)
- Document viewer / print routes (1.1)
- Receiving console / scan routes (1.4)
- Production / batch execution routes (2.3)
- Shipment / delivery routes (3.2)
- Portal routes (5.3)

