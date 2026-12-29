# VITA-ORIGIN — AUTOMATED REGRESSION TEST GUIDE (§24)

**Audit Date:** 2026-12-29  
**Test Framework:** Pest PHP (PHPUnit 11) + Headless Chromium Playwright

---

## 1. One-Command Pre-Launch Regression Execution

Run the complete pre-launch regression suite (Laravel Pint code style check + all Unit, Feature, ERP, Storefront, and QA Benchmark tests + Vite production asset build) using:

```bash
bash scripts/run-prelaunch-qa-suite.sh
```

Or run individual test suites directly:

```bash
# 1. Run the Final Pre-Launch QA Audit & §16 Mathematical Benchmark Suite
./vendor/bin/pest tests/Feature/Qa/FinalPreLaunchQaAuditTest.php

# 2. Run the 25-Point ERP & Page-Specific CMS Acceptance Suite
./vendor/bin/pest tests/Feature/Admin/CompleteErpAcceptanceTest.php

# 3. Run the End-to-End B2C & B2B Commerce Journey Suite
./vendor/bin/pest tests/Feature/Storefront/B2cAndB2bCommerceJourneyTest.php

# 4. Run the Complete Repository Test Suite (110 Tests)
./vendor/bin/pest --colors=never
```

---

## 2. Regression Suite Architecture

| Test Suite File | Coverage Area | Tests | Assertions |
|---|---|---:|---:|
| `tests/Feature/Qa/FinalPreLaunchQaAuditTest.php` | §16 Controlled Mathematical Benchmark (`BDT 0.00` variance across 19 metrics), §15 Report 22 edge-case audit, historical cost immutability, §11 4-component 1,000-bottle water manufacturing with wastage, Scenario D failed delivery return-to-warehouse, Scenario B B2B credit deduplication, RBAC dashboard guard, all 22 ERP reports filtered & exported | `3` | `109` |
| `tests/Feature/Admin/CompleteErpAcceptanceTest.php` | 10-group sidebar hierarchy, top-to-bottom CMS editors, instant media preview, B2C/B2B ordering, FEFO expiry rejection, cancellation reservation release, idempotent dispatch, partial payments, returns, 4-step warehouse transfers, Scenarios A–I, RBAC confidential recipe protection | `5` | `191` |
| `tests/Feature/Storefront/B2cAndB2bCommerceJourneyTest.php` | 5-stage B2C purchasing journey (`Product → Cart → Checkout → Confirmation → Tracking`), AJAX cart updates, dealer application → approval → one-time activation → portal login → MOQ & credit limit enforcement, account isolation | `3` | `89` |
| `tests/Feature/Operations/*.php` | `ProcurementStockLedgerTest`, `ManufacturingQualityTest`, `SalesFulfillmentTest`, `RecallAndJournalTest`, `OperationsRolesSeederTest` | `10` | `78` |
| `tests/Feature/Admin/*.php` & `AccessControlTest.php` | `AdminPagesRenderTest`, `CatalogMediaTest`, `ContentAdminTest`, `HomeHeroImagesTest`, `AccessControlTest` | `22` | `312` |
| `tests/Feature/Storefront/*.php` & `Auth/*.php` & `Api/*.php` | Storefront smoke, 3D liquid journey, language audit (zero agency vocabulary), SEO engine, contact/newsletter, inquiry, authentication, password reset, API auth | `67` | `400+` |
