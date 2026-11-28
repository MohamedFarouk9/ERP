# Section 02: Sales & Billing (`modules/Sales/`)

## 1. Why Your Business Needs This Section
This section runs your complete **Quote-to-Cash & Fulfillment** engine — from initial price quotes and direct cash sales, through sales orders and warehouse delivery notes, to formal invoices, automated recurring billing, customizable invoice templates, and customer credit notes.

## 2. Complete Sales Lifecycle & Real-World Business Flow
1. **Customers (`/admin/customers`)**: Manage B2B & retail client profiles (`code`, `name`, `email`, `phone`, `tax_number`, `credit_limit`, `billing_address`). *(Also created automatically when CRM converts a Lead!)*
2. **Sales Quotes (`/admin/sales/quotes`)**: Draft and send formal price quotes with expiration dates (`valid_until`). Click **Convert to Order** to automatically create a confirmed `SalesOrder` and mark the quote `converted`.
3. **Sales Orders (`/admin/orders`)**: Multi-item orders linked to Customer and fulfilling Warehouse. Click **Confirm** -> `ConfirmSalesOrderAction` fires `SalesOrderConfirmed` -> **Inventory (`DeductStockOnSalesOrderConfirmed`) automatically deducts stock**.
4. **Delivery Notes (`/admin/sales/delivery-notes`)**: Create warehouse dispatch notes linked to Sales Orders with carrier & tracking numbers, progressing through `preparing` -> `in_transit` -> `delivered`.
5. **Invoices (`/admin/invoices`)**:
   - Filter by status tabs (`All`, `Draft`, `Issued`, `Paid`, `Overdue`, `Cancelled`), generate directly from Confirmed Sales Orders, and print clean PDFs (`/admin/invoices/{id}/print`).
   - Click **Issue** -> `IssueInvoiceAction` fires `InvoiceIssued` -> **Accounting (`RecordInvoiceLedgerEntry`) automatically posts `Dr 1200 AR / Cr 4000 Sales Revenue`**.
   - When Payments completes collection (`PaymentCompleted`), **Sales (`UpdateInvoiceOnPaymentCompleted`)** increments `amount_paid` and flips status to `paid`.
6. **Recurring Invoices (`/admin/sales/recurring-invoices`)**: Automate `weekly`, `monthly`, `quarterly`, or `yearly` retainer/subscription billing with Pause/Resume and one-click **Generate Invoice Now** (creates a real issued `Invoice` and advances `next_run_date`).
7. **Invoice Templates (`/admin/sales/invoice-templates`)**: Design branded invoice layouts (`modern`, `classic`, `minimal`, `corporate`), accent colors, header/footer text, and set the active tenant default with live visual card previews.
8. **Credit Notes (`/admin/sales/credit-notes`)**: Issue customer credit adjustments linked to invoices and click **Apply** to automatically reduce the linked invoice's unpaid balance.
9. **Cash Sales (`/admin/sales/cash-sales`)**: Record fast direct cash/card/transfer sales outside formal B2B invoicing, with void support.
10. **Refunds (`/admin/refunds`) & Sales Analytics (`/admin/sales/dashboard`)**: Quick access to customer refunds and the executive Sales Dashboard (Revenue Trends, Sales Cycle Overview, Top Customers, Top Selling Products, Recent Transactions, and unified Recent Sales Activity).

## 3. Complete Quote-to-Cash Sequence Diagram

```mermaid
sequenceDiagram
    actor Rep as "Sales Manager"
    participant QT as "SalesQuoteController"
    participant SO as "SalesOrder & DeliveryNote"
    participant Inv as "Invoice / Recurring / CreditNote"
    participant Acc as "Accounting & Payments"

    Rep->>QT: "1. Create Quote & Convert to Sales Order"
    QT->>SO: "Create Confirmed SalesOrder -> Inventory Stock OUT"
    Rep->>SO: "2. Dispatch Delivery Note (Preparing -> In Transit -> Delivered)"
    Rep->>Inv: "3. Issue Invoice (or Generate from Recurring Schedule)"
    Inv->>Acc: "Event: InvoiceIssued -> Dr 1200 AR / Cr 4000 Revenue"
    Rep->>Inv: "4. Optional: Apply Credit Note to reduce balance"
    Acc->>Inv: "5. PaymentCompleted -> Invoice status = paid"
```

## 4. Database & Code Connections

| Component | Exact Files | Purpose |
| :--- | :--- | :--- |
| Tables (`000022`–`000026`, `000050`–`000055`) | `customers`, `sales_orders`, `sales_order_items`, `invoices`, `invoice_items`, `sales_quotes`, `recurring_invoices`, `invoice_templates`, `credit_notes`, `cash_sales`, `delivery_notes` | All monetary fields in `bigint` cents; ULIDs & tenant isolation across every table |
| Provider | `modules/Sales/Providers/SalesServiceProvider.php` | Wires `PaymentCompleted -> UpdateInvoiceOnPaymentCompleted` |
| Events & Listener | `Events/SalesOrderConfirmed`, `Events/InvoiceIssued`, `Listeners/UpdateInvoiceOnPaymentCompleted` | Automates Inventory stock deduction, Accounting revenue posting, and Invoice settlement |
| Controllers | `SalesDashboardController`, `CustomerController`, `SalesQuoteController`, `SalesOrderController`, `InvoiceController`, `RecurringInvoiceController`, `InvoiceTemplateController`, `CreditNoteController`, `CashSaleController`, `DeliveryNoteController` | Full Sales lifecycle CRUD, DataTables, conversions, invoice generation, and analytics |
| Blade UI | `resources/views/admin/sales/{dashboard,customers,quotes,invoices,invoice-print,recurring-invoices,invoice-templates,credit-notes,cash-sales,delivery-notes}.blade.php`, `resources/views/admin/orders/index.blade.php` | Complete Rukada dark/light & Arabic RTL views |
| Security | `feature:sales` + `sales.customers.*`, `sales.orders.*`, `sales.invoices.*` | Enforced across all 31+ Sales routes |
