# Section 1: Dashboards & Executive Analytics

## 1. Why Your Business Needs This Section
Without live dashboards, a business owner flies blind — waiting until the end of the month to discover that cash collection is falling behind invoiced revenue, top-selling products are almost out of stock, or procurement spend spiked. This section puts **8 real-time, dark/light-ready decision cockpits** under one collapsible `Dashboards` menu at the top of the sidebar, all powered by live SQL aggregations and `?year=` filtering.

## 2. What It Helps You Do & Who Uses It
- **CEO / Business Owner (`Executive Overview`)**: Checks total orders, invoiced revenue vs. actual cash collected, procurement spend, fulfillment rate, collection efficiency, and low-stock warnings in 30 seconds every morning.
- **Department Heads**: Each manager gets a modern, visual analytics hub (`Finance`, `Inventory`, `Sales`, `Procurement`, `HRM`, `POS`, `CRM`) with interactive ApexCharts, portrait avatars, print/export support, and one-click drill-downs.

## 3. Every Dashboard Screen & Route

| Dashboard | URL | Controller | Key Visual Widgets & Business Metrics |
| :--- | :--- | :--- | :--- |
| **Executive Overview** | `/admin/dashboard` | `Modules\Core\Http\Controllers\DashboardController` | 6M Revenue vs. Cash vs. Spend, Order Pipeline Donut, Collection/Fulfillment/Stock Health Gauges, Top SKUs |
| **Finance Dashboard** | `/admin/accounting/dashboard` | `Modules\Accounting\Http\Controllers\FinanceDashboardController` | Revenue vs. Expense grouped bars, Recent Invoices, 5 KPIs (Revenue, Expenses, Pending Invoices, Budget Utilization, Net P/L), Revenue & Expenses donuts, Profit Margin vs. Sales spline, Recent Payments |
| **Inventory Dashboard** | `/admin/inventory/dashboard` | `Modules\Inventory\Http\Controllers\InventoryDashboardController` | Stacked sparkline KPIs (Total Stock & Value), Category Distribution bar, Product Stock Levels combo, Suppliers, Warehouses with SVG capacity rings, Inventory Value spline, Products table |
| **Sales Dashboard** | `/admin/sales/dashboard` | `Modules\Sales\Http\Controllers\SalesDashboardController` | Revenue Trends peak-highlighted bars, Sales Cycle Overview (Quotes, Recurring, Credit Notes, Deliveries), 4 KPIs, Top Customers, Top Selling Products, Recent Transactions, Recent Sales Activity |
| **Procurement Dashboard** | `/admin/procurement/dashboard` | `Modules\Procurement\Http\Controllers\ProcurementDashboardController` | 4 sparkline KPIs, Top Suppliers bar, Monthly Spend Trend area, Vendor Bills, Top Orders, Supplier Performance bubble chart, Spend by Category semi-donut, Order Status radial bars |
| **HR Dashboard** | `/admin/hrm/dashboard` | `Modules\Hrm\Http\Controllers\HrmDashboardController` | Personalized greeting, Total Workforce & 2×2 KPIs, Employee Distribution donut, Run Payroll CTA, Attendance Summary & Weekly Trend, Monthly Payroll gradient hero + 6M trend, Workforce Pipeline, Performance Tracking, Recent Payroll Runs |
| **POS Dashboard** | `/admin/pos/dashboard` | `Modules\Pos\Http\Controllers\PosDashboardController` | Top Products, Product Sales gradient bars, 4 colored sparkline KPIs, Sales vs. Returns diverging bars, High Selling Categories radar chart, Recent Orders |
| **CRM Dashboard** | `/admin/crm/dashboard` | `Modules\Crm\Http\Controllers\CrmDashboardController` | 4 gradient top-border KPIs, Recent Leads, Leads Generated gradient bar + trendline, Recent Deals, segmented Deals Pipeline, Contact by Sources donut, Recent Contacts |

## 4. Architecture & Data Flow Diagram

```mermaid
flowchart LR
    USER["Owner / Manager"] --> SB["Sidebar: Collapsible Dashboards Menu"]
    SB --> EXEC["Core: DashboardController"]
    SB --> DEPT["7 Module *DashboardController Classes"]
    EXEC -->|"Aggregates Live SQL (SUM/COUNT)"| DB["MariaDB (Tenant-Scoped via BelongsToTenant)"]
    DEPT -->|"Year-Filtered KPIs & 12-Month Time Series"| DB
    DB --> BLADE["Blade Views + ApexCharts.js + Dark/Light & RTL"]
```

## 5. How the Code Is Connected
- **Layout Shell**: `resources/views/admin/layouts/app.blade.php` loads ApexCharts, DataTables, Lobibox, theme persistence, and RTL/LTR styling.
- **Navigation**: `resources/views/admin/layouts/sidebar.blade.php` checks `$featureManager->isEnabled('<module>')` AND `@can('<permission>')` before showing any dashboard link.
- **No Auto-Expand Noise**: `public/admin/assets/js/app.js` keeps the `Dashboards` dropdown closed on page refresh until you explicitly click it.
- **Big-Data Demo Seeding**: Running `php artisan migrate:fresh --seed` populates all 12 months of `2026` across all 11 modules so every chart, sparkline, radar, bubble, and table is immediately populated for demos and marketing videos.
