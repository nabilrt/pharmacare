# PharmaCare — Pharmacy Management System

A complete, bilingual (English 🇬🇧 / বাংলা 🇧🇩) pharmacy management system built with
**Laravel 13 + MySQL + Tailwind CSS v4 + Alpine.js**, seeded with **21,714 real
Bangladeshi medicines** from the HuggingFace dataset
[`Mahadih534/all-Bangladeshi-medicines`](https://huggingface.co/datasets/Mahadih534/all-Bangladeshi-medicines).

Design language: **“Emerald Apothecary”** — apothecary green + warm parchment, Fraunces
serif display type, Hind Siliguri / Noto Serif Bengali for Bangla. Hand-crafted, not templated.

---

## ✨ Features

| Module | What it does |
|---|---|
| **Dashboard** | Live KPIs, 14-day sales trend chart, top medicines, stock alerts, recent sales |
| **Medicines** | 21,714-item catalog · live search (brand / generic / manufacturer) · filters · CRUD |
| **Inventory** | Batch-based stock with **expiry** & **FEFO** · low-stock / near-expiry / expired views · valuation |
| **Point of Sale** | **Barcode-scanner** (keyboard-wedge) · search · cart · payments · **cash-drawer** kick · thermal receipt |
| **Sales** | Invoice list, printable invoices & receipts, void (admin) with stock restore |
| **Purchases** | Multi-line stock-in from suppliers → auto-creates batches & stock movements |
| **Suppliers / Customers** | Contact records, payables/receivables (dues), history |
| **Reports** | Sales / profit / stock analytics · charts · date presets · **CSV export** |
| **Users & Roles** | Admin · Pharmacist · Cashier — enforced by middleware + Blade directives |
| **Settings** | Pharmacy profile, invoice config, **devices/hardware** (barcode + cash drawer) |
| **Activity Log** | Audit trail of key actions |
| **Bilingual** | Instant EN ⇄ BN switch, per-user default language |

### Role matrix
| | Admin | Pharmacist | Cashier |
|---|:---:|:---:|:---:|
| Dashboard, Medicines (view), Sales (view), Customers | ✅ | ✅ | ✅ |
| POS (sell) | ✅ | — | ✅ |
| Inventory, Purchases, Suppliers, Reports | ✅ | ✅ | — |
| Users, Settings, Activity, void sales | ✅ | — | — |

---

## 🚀 Setup

Requirements: PHP 8.3+, Composer, MySQL 8+/9+, Node 20+.

```bash
# 1. Install dependencies
composer install
npm install

# 2. Environment
cp .env.example .env         # if not already present
php artisan key:generate
#   → set DB_DATABASE=pharmacare, DB_USERNAME, DB_PASSWORD in .env

# 3. Create the database
mysql -u root -e "CREATE DATABASE pharmacare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Migrate + seed (imports all 21,714 medicines + demo stock/sales)
php artisan migrate:fresh --seed

# 5. Build assets
npm run build      # production
# or: npm run dev  # hot-reload during development

# 6. Serve
php artisan serve
```

Open <http://127.0.0.1:8000>.

### Demo accounts (password: `password`)
| Role | Email |
|---|---|
| Administrator | `admin@pharmacare.test` |
| Pharmacist | `pharmacist@pharmacare.test` |
| Cashier | `cashier@pharmacare.test` |

---

## 🔌 Hardware notes

- **Barcode scanner** — any USB/Bluetooth scanner in keyboard-wedge (HID) mode works: the POS
  scan box reads the digits + Enter, looks the medicine up by barcode (EAN-13), and adds it to
  the cart. Seeded medicines already carry generated EAN-13 barcodes; you can also assign your own.
- **Cash drawer** — on a cash sale (and via the *Open Drawer* button) the app sends an ESC/POS
  drawer-kick to a network receipt printer at the IP/port set in
  **Settings → Devices & Hardware** (drawer wired to the printer's RJ11 port). If no IP is set,
  it falls back to the browser print dialog, which kicks the drawer via the printer driver.

---

## 🗃️ Re-importing the dataset

The CSV lives at `database/data/medicine.csv`.

```bash
php artisan pharmacy:import-medicines          # idempotent
php artisan pharmacy:import-medicines --fresh  # wipe & re-import catalog
```

## 🧱 Tech
Laravel 13 · MySQL · Tailwind v4 (`@theme`) · Alpine.js · Chart.js · Bunny Fonts
(Fraunces, Inter, Hind Siliguri, Noto Serif Bengali). Custom session auth + role middleware
(no external auth/permission packages).
