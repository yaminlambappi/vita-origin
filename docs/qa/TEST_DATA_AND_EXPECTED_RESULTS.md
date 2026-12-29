# VITA-ORIGIN — SYNTHETIC TEST DATA & INDEPENDENT EXPECTED RESULTS LEDGER (§03 & §16)

**Audit Date:** 2026-12-29  
**Seeders:** `DatabaseSeeder`, `VitaOriginCatalogSeeder`, `OperationsRolesSeeder`, `OperationsDemoSeeder`  
**Controlled Benchmark Suite:** `tests/Feature/Qa/FinalPreLaunchQaAuditTest.php`

---

## 1. Synthetic Master Dataset Inventory

1. **Product Families & Finished SKUs (`items` & `services`):**
   - **Drinking Water:** `FG-WATER-500` (*Drinking water 500ml*, Retail `BDT 20.00`, Wholesale `BDT 16.00`, Distributor `BDT 14.00`, Demo Cost `BDT 9.50`; Benchmark SKU `BM-FG-WATER-500` @ Retail `BDT 50.00`, Manufactured Cost `BDT 25.00`).
   - **Electrolyte Drinks:** `FG-ELEC-500` (*Electrolyte drink 500ml*, Retail `BDT 45.00`, Wholesale `BDT 36.00`, Distributor `BDT 32.00`, Demo Cost `BDT 21.00`).
   - **Fruit Juices:** `FG-JUICE-500` (*Fruit juice 500ml*, Retail `BDT 55.00`, Wholesale `BDT 44.00`, Distributor `BDT 39.00`, Demo Cost `BDT 26.00`).
   - **Packaging Configurations:** Single Bottle (`1×`), Carton (`12×`), Case (`24×`), and Bottle Size Variants (`250ml`, `330ml`, `500ml`, `1000ml`, `1500ml`).
2. **Raw Materials & Packaging (`items`):**
   - `ING-WATER-SRC` / `BM-RAW-WATER` (Treated Source Water in Litres `L`)
   - `ING-ELECTROLYTE` (Electrolyte Mineral Blend in `KG`)
   - `PKG-BOTTLE-500` / `BM-PKG-SET` (500ml PET Bottle, Cap & Label Set in `EA`)
3. **Warehouses (`warehouses`):**
   - `RAW` — Raw Materials Warehouse
   - `FG` — Finished Goods Warehouse
   - `DIST-DHK` — Dhaka Distribution Hub
4. **Partners (`partners`):**
   - Suppliers: `SUP-DEMO-01`, `SUP-BM-01`
   - Wholesale Dealers: `DLR-DEMO-01` (`BDT 150,000` credit limit, MOQ `24` bottles), `Chattogram Metro Beverage Agency`, `Rajshahi Beverage Trade House`
   - Regional Distributors: `CUS-DEMO-01` (`BDT 500,000` credit limit, MOQ `120` bottles)
   - Direct Customers: `CUS-BM-01`, `Nusrat Jahan`, `Tanvir Hasan`

---

## 2. Independent Expected-Results Running Ledger (§16 Benchmark)

All expected values below were calculated independently of the application's services:

| Event # | Event Description | Physical Raw Stock (BDT) | Physical FG Stock (Units / BDT) | Cash Balance (BDT) | Accounts Receivable (BDT) | Accounts Payable (BDT) | Net Sales (BDT) | Net COGS (BDT) | Operating Expenses (BDT) | Operating Profit (BDT) | Total Assets (BDT) | Liabilities + Equity (BDT) |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| **0** | Opening Balance | `0.00` | `0 / 0.00` | `100,000.00` | `0.00` | `0.00` | `0.00` | `0.00` | `0.00` | `0.00` | `100,000.00` | `0 + 100,000 = 100,000.00` |
| **1** | Purchase Raw & Pkg on Credit (`30,000`) | `30,000.00` | `0 / 0.00` | `100,000.00` | `0.00` | `30,000.00` | `0.00` | `0.00` | `0.00` | `0.00` | `130,000.00` | `30,000 + 100,000 = 130,000.00` |
| **2** | Pay Supplier (`20,000`) | `30,000.00` | `0 / 0.00` | `80,000.00` | `0.00` | `10,000.00` | `0.00` | `0.00` | `0.00` | `0.00` | `110,000.00` | `10,000 + 100,000 = 110,000.00` |
| **3** | Consume `20,000` Raw + `5,000` Cash Overhead → Produce `1,000` Bottles (`@ 25.00`) | `10,000.00` | `1,000 / 25,000.00` | `75,000.00` | `0.00` | `10,000.00` | `0.00` | `0.00` | `0.00` | `0.00` | `110,000.00` | `10,000 + 100,000 = 110,000.00` |
| **4** | Sell & Deliver `600` Bottles `@ 50.00` (`30,000`), Collect `20,000` Cash | `10,000.00` | `400 / 10,000.00` | `95,000.00` | `10,000.00` | `10,000.00` | `30,000.00` | `15,000.00` | `0.00` | `15,000.00` | `125,000.00` | `10,000 + 115,000 = 125,000.00` |
| **5** | Return & Restock `100` Good Bottles (`5,000` Credit Note, `-2,500` COGS) | `10,000.00` | `500 / 12,500.00` | `95,000.00` | `5,000.00` | `10,000.00` | `25,000.00` | `12,500.00` | `0.00` | `12,500.00` | `122,500.00` | `10,000 + 112,500 = 122,500.00` |
| **6** | Pay Operating Expenses (`3,000` Cash) | `10,000.00` | `500 / 12,500.00` | **`92,000.00`** | **`5,000.00`** | **`10,000.00`** | **`25,000.00`** | **`12,500.00`** | **`3,000.00`** | **`9,500.00`** | **`119,500.00`** | **`10,000 + 109,500 = 119,500.00`** |
