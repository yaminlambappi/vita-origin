# VITA-ORIGIN — QA MASTER PLAN & EXECUTION STRATEGY

**Platform:** Vita-Origin Beverage Manufacturing & Distribution ERP, Page-Specific CMS, B2C E-Commerce & B2B Wholesale Portal  
**Audit Date:** 2026-12-29  
**Stack:** PHP 8.4.28, Laravel 12, MySQL 8.0 (`vita_origin_testing` / isolated QA schema), Three.js WebGL2, Metronic Admin  
**Currency / Timezone:** `BDT` (`৳`) / `Asia/Dhaka`

---

## 1. Audit Scope & Objectives

This master plan governs the final pre-launch end-to-end quality assurance audit of the Vita-Origin application across all 10 ERP modules, 22 analytical reports, page-specific CMS, public 3D liquid storefront, B2C customer ordering, and B2B dealer/distributor wholesale portal:

1. **Complete Feature Discovery (`FEATURE_COVERAGE_MATRIX.csv`):** Inventory every public route, customer account route, wholesale dealer route, admin CMS route, and ERP operational route across 12 functional modules and 140+ distinct test cases.
2. **Independent Mathematical & Financial Audit (`FINANCIAL_RECONCILIATION.md`):** Execute the §16 Controlled Mathematical Benchmark from zero opening inventory through supplier credit purchase, partial payment, batch beverage production with cash overhead, B2C/B2B sales, customer return with restocking, and operating expenses, verifying `Assets = Liabilities + Equity` (`BDT 119,500.00 = BDT 10,000.00 + BDT 109,500.00`) to `BDT 0.00` variance.
3. **Special Audit of Report 22 (`REPORTS_AUDIT.md`):** Independently verify all reconciliation metrics on Report 22 (*Gross & Operating Profitability Report*) plus all 21 other ERP reports across date, warehouse, partner, item, and status filters and CSV, Excel (`.xlsx`), and Printable PDF exports.
4. **Inventory & Production Cost Audit (`INVENTORY_RECONCILIATION.md`, `PRODUCTION_COST_AUDIT.md`):** Verify immutable stock movements (`StockLedger`), FEFO batch reservation, quarantine-to-release QA gates, multi-step warehouse transfers (`Requested → Approved → In Transit → Completed`), and weighted-average batch manufacturing cost capitalization.
5. **Cross-Module Business Simulation (`BUSINESS_WORKFLOWS.md`):** Execute Scenarios A through H end-to-end across procurement, manufacturing, QC, warehousing, website checkout, dealer credit ordering, failed delivery return-to-warehouse, and period-end closing.
6. **Real Browser & Multi-Viewport Verification (`PERFORMANCE_REPORT.md`, `docs/qa/evidence/`):** Verify rendered pages, interactive forms, 3D liquid WebGL stage, cart drawer, checkout, and admin ERP screens across desktop, tablet, and mobile viewports (`360×800`, `390×844`, `768×1024`, `1024×768`, `1366×768`, `1440×900`, `1920×1080`).

---

## 2. Test Environment & Isolation Controls

- **Database Isolation:** All automated and synthetic QA simulations execute against the isolated `vita_origin_testing` MySQL database (`RefreshDatabase`) or disposable QA database instances. No production records are touched.
- **Outbound Driver Isolation:** `MAIL_MAILER=array`/`log`, `QUEUE_CONNECTION=sync`/`database`, `STUDIO_ASSISTANT_ENABLED=false`, `CHATBOT_ENABLED=false`, and live payment/SMS gateways disabled.
- **Strict ORM Discipline:** `Model::preventLazyLoading(! app()->isProduction())` is active throughout all test executions to catch any N+1 query regressions immediately.
