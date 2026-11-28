# Enterprise ERP Platform (Laravel 11 Modular Monolith)

A full-featured, multi-tenant **Enterprise Resource Planning (ERP)** platform built with **Laravel 11**, **Static Modular Monolith architecture**, **Bootstrap 5 + Rukada Dark/Light UI**, **ApexCharts**, **DataTables**, and full **English / Arabic (RTL)** localization.

---

## Core Architecture & Engineering Standards

- **11 Active Business Modules** (`modules/*`) — `Core`, `Users`, `Accounting`, `Finance`, `Inventory`, `Sales`, `Payments`, `Procurement`, `Hrm`, `Pos`, `Crm`.
- **Multi-Tenancy (`BelongsToTenant`)** — Automatic tenant isolation with per-tenant feature flags (`feature:<module>`).
- **Financial Precision** — All monetary values stored as integer cents (`bigint`) and tax rates in basis points (`rate_bps`).
- **ULIDs & Immutable Audit Trail** — Globally unique ULID primary keys (`HasUlids`) and automatic before/after audit logging (`Auditable`).
- **Bilingual EN / العربية (RTL)** — Instant locale switching across every dashboard, sidebar, modal, DataTable, form, and AJAX toast.

---

## Complete Module & Feature Matrix

### 1. Executive & Department Dashboards (8 Modern Analytics Cockpits)
- **Executive Overview** (`/admin/dashboard`)
- **Inventory Dashboard** (`/admin/inventory/dashboard`) — Stacked sparkline KPIs, Category Distribution horizontal bar, Product Stock Levels combo chart, Suppliers list, Warehouses with SVG circular capacity rings, full-year Inventory Value spline chart, and Inventory Products table.
- **HR Dashboard** (`/admin/hrm/dashboard`) — Personalized greeting, Total Workforce & 2×2 KPIs, Employee Distribution donut, emerald Run Payroll CTA, Attendance Summary & Weekly Trend bar chart, royal-blue Monthly Payroll hero + 6-Month Payroll Trend, Workforce & Leave Pipeline, Performance Tracking, and Recent Payroll Runs.
- **CRM Dashboard** (`/admin/crm/dashboard`) — 4 gradient top-border KPIs, Recent Leads, Leads Generated gradient bar + trendline, Recent Deals, multi-color segmented Deals Pipeline, Contact by Sources donut, and Recent Contacts.
- **POS Dashboard** (`/admin/pos/dashboard`) — Top Products, emerald Product Sales bar chart, 4 colored sparkline KPIs, Sales vs. Returns diverging bar chart, High Selling Categories radar chart, and Recent Orders.
- **Sales Dashboard** (`/admin/sales/dashboard`) — Revenue Trends peak-highlighted bar chart, Sales Cycle Overview (Quotes, Recurring, Credit Notes, Deliveries + collection progress), 4 KPIs, Top Customers, Top Selling Products, Recent Transactions, and unified Recent Sales Activity.
- **Procurement Dashboard** (`/admin/procurement/dashboard`) — 4 sparkline KPIs, Top Suppliers bar chart, Monthly Spend Trend area chart, Vendor Bills, Top Orders, Supplier Performance bubble chart, Spend by Category semi-donut, and Order Status concentric radial bars.
- **Finance Dashboard** (`/admin/accounting/dashboard`) — Revenue vs. Expense grouped bars, Recent Invoices, 5 compact KPIs (Revenue, Expenses, Pending Invoices, Budget Utilization, Net Profit/Loss), Revenue & Expenses donuts, Profit Margin vs. Sales dual spline, and Recent Payments.

### 2. Business Modules
| Module | Key Capabilities |
| :--- | :--- |
| **Sales & Billing** (`modules/Sales`) | Customers, **Sales Quotes** (1-click convert to Order), Sales Orders, Invoices, **Recurring Invoices** (Generate Invoice Now), **Invoice Templates** (visual preview + default), **Credit Notes** (apply to invoice), **Cash Sales**, **Delivery Notes** (Preparing -> In Transit -> Delivered), Refunds link, and Sales Analytics. |
| **Point of Sale** (`modules/Pos`) | Live POS Terminal, Cash Drawer Shifts & Reconciliation, **POS Orders**, **Barcode Print** (`JsBarcode` SVG sheets), **QR Code Print** (`QRCode.js` sheets), **Print Settings** (`58mm` / `80mm` / `A4` thermal config + live receipt preview), and settings-driven Receipts. |
| **Finance Operations** (`modules/Finance`) | Expenses, Expense Categories, Cashflow Timeline, Budgeting (allocated vs. actual utilization), Tax Rates (`rate_bps`), and 5 print-ready Financial Reports (**Expense Summary**, **Income Summary**, **Profit & Loss**, **Income vs. Expense**, **Tax Summary**). |
| **Accounting & GL** (`modules/Accounting`) | Chart of Accounts, Fiscal Years & Periods, Double-Entry Journal Transactions (`Dr === Cr`), auto-posting listeners for Invoices, Payments, and Approved Expenses. |
| **Inventory & Stock** (`modules/Inventory`) | Categories, Warehouses, Products Catalog, real-time Stock Levels, immutable Stock Movements Ledger (auto-deducted on Sales Orders & POS Sales, auto-credited on Purchase Order receipts). |
| **Procurement & AP** (`modules/Procurement`) | Suppliers, Purchase Orders (with Goods Receipt -> Stock IN), Vendor Bills. |
| **Payments & Treasury** (`modules/Payments`) | Payment Methods, Customer Payments (auto-settles Invoices & posts GL), Concurrency-safe Refunds. |
| **Organization & HRM** (`modules/Hrm`) | Employees, Attendance Tracking, Leave Requests (Approve/Reject), Monthly Payroll Runs & Items, Departments & Teams. |
| **CRM** (`modules/Crm`) | Leads (1-click Convert to Customer), Deals Pipeline, Follow-up Activities. |
| **Core & Security** (`modules/Core`, `modules/Users`) | Multi-Tenancy, Tenant Feature Flags, RBAC Roles & Permissions, TOTP MFA, Active Sessions, Login/Password History, Audit Logs. |

---

## Documentation

- **[Section-by-Section Business & Code Encyclopedia (`docs/sections/README.md`)](docs/sections/README.md)** — Complete business workflows, Mermaid diagrams, and exact file/table mappings for all 11 sections.
- **[Phase Build Logs (`docs/phases/README.md`)](docs/phases/README.md)** — Chronological technical architecture logs.

---

## Quick Start & Demo Big-Data Seeding

```bash
# Install dependencies
composer install

# Run all 58 migrations and seed realistic full-year (Jan-Dec 2026) demo data across all 11 modules
php artisan migrate:fresh --seed

# Start local server
php artisan serve
```

### Default Demo Accounts (`Password123!`)
- **Super Admin**: `admin@acme.test`
- **Accountant**: `accountant@acme.test`
- **Sales Manager**: `sales@acme.test`
