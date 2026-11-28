<?php

declare(strict_types=1);

namespace Modules\Sales\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\Services\TenantContext;
use Modules\Inventory\Models\Product;
use Modules\Inventory\Models\Warehouse;
use Modules\Sales\Models\CashSale;
use Modules\Sales\Models\CreditNote;
use Modules\Sales\Models\Customer;
use Modules\Sales\Models\DeliveryNote;
use Modules\Sales\Models\Invoice;
use Modules\Sales\Models\InvoiceItem;
use Modules\Sales\Models\InvoiceTemplate;
use Modules\Sales\Models\RecurringInvoice;
use Modules\Sales\Models\SalesOrder;
use Modules\Sales\Models\SalesOrderItem;
use Modules\Sales\Models\SalesQuote;

class SalesDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = app(TenantContext::class)->requireId();
        $admin = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->first();
        $warehouse = Warehouse::withoutGlobalScopes()->where('tenant_id', $tenantId)->first();
        $products = Product::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();

        $customerDefs = [
            ['CUS-0001', 'Global Tech Ltd', 'procurement@globaltech.com', '+1 (212) 555-0101', '450 Market St, San Francisco, CA', true],
            ['CUS-0002', 'Apex Computers Corp', 'orders@apexcomputers.com', '+1 (312) 555-0148', '780 5th Ave, New York, NY', true],
            ['CUS-0003', 'Summit Retail Group', 'ap@summitretail.com', '+1 (415) 555-0123', '210 Mission St, San Francisco, CA', true],
            ['CUS-0004', 'Nordic Logistics Group', 'supply@nordiclogistics.eu', '+1 (305) 555-0189', '900 Brickell Ave, Miami, FL', true],
            ['CUS-0005', 'Pacific Wholesale Supply', 'billing@pacificwholesale.com', '+1 (206) 555-0174', '1200 Pine St, Seattle, WA', true],
            ['CUS-0006', 'Orion Enterprise Systems', 'finance@orionenterprise.com', '+1 (512) 555-0192', '500 Congress Ave, Austin, TX', true],
            ['CUS-0007', 'Vertex Cloud Solutions', 'accounts@vertexcloud.io', '+1 (617) 555-0133', '100 Federal St, Boston, MA', true],
            ['CUS-0008', 'Quantum Dynamics Inc', 'purchasing@quantumdynamics.com', '+1 (404) 555-0165', '191 Peachtree St, Atlanta, GA', true],
            ['CUS-0009', 'Horizon Media Networks', 'vendor@horizonmedia.tv', '+1 (310) 555-0118', '9800 Wilshire Blvd, Los Angeles, CA', true],
            ['CUS-0010', 'Skyline Hospitality Group', 'procurement@skylinehotels.com', '+1 (702) 555-0154', '3600 Las Vegas Blvd, Las Vegas, NV', true],
            ['CUS-0011', 'Beats Audio Retail', 'buyers@beatsretail.com', '+1 (214) 555-0177', '1700 Pacific Ave, Dallas, TX', false],
            ['CUS-0012', 'Dazzle Footwear Chain', 'ops@dazzlechain.com', '+1 (303) 555-0181', '1550 Wewatta St, Denver, CO', true],
            ['CUS-0013', 'Best Accessories Outlet', 'orders@bestaccessories.com', '+1 (602) 555-0144', '201 E Washington St, Phoenix, AZ', true],
            ['CUS-0014', 'A-Z Electronics Store', 'supply@azelectronics.com', '+1 (215) 555-0129', '1735 Market St, Philadelphia, PA', true],
            ['CUS-0015', 'Emerald Healthcare IT', 'it@emeraldhealth.org', '+1 (612) 555-0160', '800 Nicollet Mall, Minneapolis, MN', true],
            ['CUS-0016', 'Vanguard Financial Tech', 'ops@vanguardfintech.com', '+1 (704) 555-0198', '100 N Tryon St, Charlotte, NC', true],
            ['CUS-0017', 'Atlas Construction Supply', 'billing@atlasbuild.com', '+1 (713) 555-0137', '1000 Main St, Houston, TX', true],
            ['CUS-0018', 'Pinnacle Telecom Corp', 'vendors@pinnacletelecom.com', '+1 (202) 555-0151', '1400 K St NW, Washington, DC', false],
            ['CUS-0019', 'Solstice Energy Systems', 'procurement@solsticeenergy.com', '+1 (503) 555-0183', '1120 NW Couch St, Portland, OR', true],
            ['CUS-0020', 'Meridian Global Retail', 'ap@meridianglobal.com', '+1 (858) 555-0112', '4350 La Jolla Village Dr, San Diego, CA', true],
        ];

        $customers = [];
        foreach ($customerDefs as $idx => [$code, $name, $email, $phone, $addr, $active]) {
            $customers[] = Customer::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $code],
                [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'tax_number' => 'US-'.(88001000 + $idx * 137),
                    'billing_address' => $addr,
                    'credit_limit' => (25 + ($idx % 8) * 15) * 100000,
                    'is_active' => $active,
                ]
            );
        }

        if ($products->isEmpty() || SalesOrder::withoutGlobalScopes()->where('tenant_id', $tenantId)->count() >= 20) {
            return;
        }

        // Seed 60 Sales Orders + 60 Invoices across Jan-Dec 2026 (5 per month, realistic peak in Jun & Oct-Dec)
        $monthMultipliers = [1.0, 1.2, 1.4, 1.6, 2.0, 3.1, 1.8, 2.2, 1.9, 2.6, 2.4, 2.1];
        $seq = 1;

        for ($m = 1; $m <= 12; $m++) {
            for ($k = 0; $k < 5; $k++) {
                $cust = $customers[($m * 3 + $k * 2) % count($customers)];
                $p1 = $products[($m + $k * 3) % $products->count()];
                $p2 = $products[($m * 2 + $k * 5 + 4) % $products->count()];

                $qty1 = max(1, (int) round((2 + ($k % 4)) * $monthMultipliers[$m - 1]));
                $qty2 = max(1, (int) round((1 + (($m + $k) % 3)) * $monthMultipliers[$m - 1]));

                $sub1 = $p1->selling_price * $qty1;
                $sub2 = $p2->selling_price * $qty2;
                $subtotal = $sub1 + $sub2;
                $tax = (int) round($subtotal * 0.10);
                $total = $subtotal + $tax;

                $day = min(28, 3 + $k * 5);
                $orderDate = sprintf('2026-%02d-%02d', $m, $day);
                $dueDate = sprintf('2026-%02d-%02d', min(12, $m + 1), $day);

                $orderStatus = match (true) {
                    $m <= 10 && $k < 4 => SalesOrder::STATUS_FULFILLED,
                    $k === 4 && $m % 4 === 0 => SalesOrder::STATUS_CANCELLED,
                    $m >= 11 && $k === 4 => SalesOrder::STATUS_DRAFT,
                    default => SalesOrder::STATUS_CONFIRMED,
                };

                $order = SalesOrder::create([
                    'tenant_id' => $tenantId,
                    'customer_id' => $cust->id,
                    'warehouse_id' => $warehouse?->id,
                    'order_number' => sprintf('SO-2026-%05d', $seq),
                    'order_date' => $orderDate,
                    'status' => $orderStatus,
                    'subtotal' => $subtotal,
                    'tax_amount' => $tax,
                    'discount_amount' => 0,
                    'total_amount' => $total,
                    'currency_code' => 'USD',
                    'confirmed_by' => $admin?->id,
                    'confirmed_at' => $orderDate.' 11:00:00',
                ]);

                SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'product_id' => $p1->id,
                    'description' => $p1->name,
                    'quantity' => $qty1,
                    'unit_price' => $p1->selling_price,
                    'tax_rate' => 1000,
                    'tax_amount' => (int) round($sub1 * 0.10),
                    'line_total' => $sub1 + (int) round($sub1 * 0.10),
                ]);

                SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'product_id' => $p2->id,
                    'description' => $p2->name,
                    'quantity' => $qty2,
                    'unit_price' => $p2->selling_price,
                    'tax_rate' => 1000,
                    'tax_amount' => (int) round($sub2 * 0.10),
                    'line_total' => $sub2 + (int) round($sub2 * 0.10),
                ]);

                if ($orderStatus !== SalesOrder::STATUS_CANCELLED) {
                    $invStatus = match (true) {
                        $m <= 9 && $k < 4 => Invoice::STATUS_PAID,
                        $m <= 10 && $k === 4 => Invoice::STATUS_OVERDUE,
                        $m >= 11 && $k < 3 => Invoice::STATUS_PAID,
                        $m >= 11 && $k === 3 => Invoice::STATUS_ISSUED,
                        default => Invoice::STATUS_DRAFT,
                    };

                    $amountPaid = $invStatus === Invoice::STATUS_PAID ? $total : ($invStatus === Invoice::STATUS_ISSUED ? (int) round($total * 0.4) : 0);

                    $invoice = Invoice::create([
                        'tenant_id' => $tenantId,
                        'customer_id' => $cust->id,
                        'sales_order_id' => $order->id,
                        'invoice_number' => sprintf('INV-2026-%05d', $seq),
                        'invoice_date' => $orderDate,
                        'due_date' => $dueDate,
                        'status' => $invStatus,
                        'subtotal' => $subtotal,
                        'tax_amount' => $tax,
                        'total_amount' => $total,
                        'amount_paid' => $amountPaid,
                        'currency_code' => 'USD',
                        'issued_by' => $admin?->id,
                        'issued_at' => $orderDate.' 14:00:00',
                    ]);

                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'product_id' => $p1->id,
                        'description' => $p1->name,
                        'quantity' => $qty1,
                        'unit_price' => $p1->selling_price,
                        'tax_amount' => (int) round($sub1 * 0.10),
                        'line_total' => $sub1 + (int) round($sub1 * 0.10),
                    ]);

                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'product_id' => $p2->id,
                        'description' => $p2->name,
                        'quantity' => $qty2,
                        'unit_price' => $p2->selling_price,
                        'tax_amount' => (int) round($sub2 * 0.10),
                        'line_total' => $sub2 + (int) round($sub2 * 0.10),
                    ]);
                }

                $seq++;
            }
        }

        // 1. Seed 4 Invoice Templates
        $tplDefs = [
            ['Modern Emerald Corporate', 'modern', '#0ea572', 'TAX INVOICE', 'Thank you for your business! Payment due within 30 days.', true],
            ['Executive Royal Blue', 'corporate', '#2563eb', 'COMMERCIAL INVOICE', 'Wire transfers accepted. Please quote invoice number.', false],
            ['Minimalist Monochrome', 'minimal', '#64748b', 'INVOICE', 'Questions? Contact billing@acme.test', false],
            ['Retail Warm Orange', 'classic', '#ea580c', 'SALES INVOICE', 'Returns accepted within 14 days with original receipt.', false],
        ];
        foreach ($tplDefs as [$name, $style, $color, $header, $footer, $isDef]) {
            InvoiceTemplate::firstOrCreate(
                ['tenant_id' => $tenantId, 'name' => $name],
                [
                    'layout_style' => $style,
                    'primary_color' => $color,
                    'header_text' => $header,
                    'footer_text' => $footer,
                    'show_logo' => true,
                    'show_tax_number' => true,
                    'is_default' => $isDef,
                ]
            );
        }

        // 2. Seed 18 Sales Quotes
        $ordersList = SalesOrder::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();
        $quoteStatuses = [SalesQuote::STATUS_SENT, SalesQuote::STATUS_ACCEPTED, SalesQuote::STATUS_CONVERTED, SalesQuote::STATUS_DRAFT, SalesQuote::STATUS_DECLINED];
        for ($q = 1; $q <= 18; $q++) {
            $cust = $customers[$q % count($customers)];
            $st = $quoteStatuses[$q % count($quoteStatuses)];
            $sub = (180 + ($q * 45)) * 1000;
            $tax = (int) round($sub * 0.10);
            $month = (($q - 1) % 12) + 1;
            $qDate = sprintf('2026-%02d-%02d', $month, min(25, 4 + $q));

            SalesQuote::firstOrCreate(
                ['tenant_id' => $tenantId, 'quote_number' => sprintf('QT-2026-%05d', $q)],
                [
                    'customer_id' => $cust->id,
                    'quote_date' => $qDate,
                    'valid_until' => sprintf('2026-%02d-%02d', min(12, $month + 1), min(28, 4 + $q)),
                    'status' => $st,
                    'subtotal' => $sub,
                    'tax_amount' => $tax,
                    'total_amount' => $sub + $tax,
                    'converted_order_id' => $st === SalesQuote::STATUS_CONVERTED && $ordersList->isNotEmpty() ? $ordersList[$q % $ordersList->count()]->id : null,
                    'notes' => 'Commercial hardware & enterprise service proposal.',
                    'created_by' => $admin?->id,
                ]
            );
        }

        // 3. Seed 10 Recurring Invoice Schedules
        $recDefs = [
            ['Monthly Cloud ERP Retainer', 'monthly', 240000, 10, RecurringInvoice::STATUS_ACTIVE],
            ['Quarterly Managed Support SLA', 'quarterly', 650000, 4, RecurringInvoice::STATUS_ACTIVE],
            ['Weekly Logistics Fleet Sync', 'weekly', 85000, 22, RecurringInvoice::STATUS_ACTIVE],
            ['Annual Enterprise License', 'yearly', 1800000, 2, RecurringInvoice::STATUS_ACTIVE],
            ['Monthly POS Terminal Hosting', 'monthly', 150000, 8, RecurringInvoice::STATUS_ACTIVE],
            ['Monthly Security Audit Retainer', 'monthly', 320000, 6, RecurringInvoice::STATUS_ACTIVE],
            ['Quarterly Hardware Maintenance', 'quarterly', 480000, 3, RecurringInvoice::STATUS_PAUSED],
            ['Monthly Dedicated Account Mgmt', 'monthly', 195000, 9, RecurringInvoice::STATUS_ACTIVE],
            ['Weekly Priority Fulfillment Fee', 'weekly', 62000, 14, RecurringInvoice::STATUS_ACTIVE],
            ['Monthly Analytics Add-On', 'monthly', 110000, 5, RecurringInvoice::STATUS_PAUSED],
        ];
        foreach ($recDefs as $idx => [$title, $freq, $amt, $occ, $st]) {
            $cust = $customers[$idx % count($customers)];
            $tax = (int) round($amt * 0.10);
            RecurringInvoice::firstOrCreate(
                ['tenant_id' => $tenantId, 'profile_code' => sprintf('REC-2026-%04d', $idx + 1)],
                [
                    'customer_id' => $cust->id,
                    'title' => $title,
                    'frequency' => $freq,
                    'start_date' => '2026-01-01',
                    'next_run_date' => now()->addDays(3 + $idx * 2)->toDateString(),
                    'amount' => $amt,
                    'tax_amount' => $tax,
                    'total_amount' => $amt + $tax,
                    'status' => $st,
                    'occurrences_count' => $occ,
                ]
            );
        }

        // 4. Seed 12 Credit Notes
        $invoicesList = Invoice::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();
        $cnReasons = ['Damaged unit credit', 'Volume rebate adjustment', 'Returned accessories', 'Billing overcharge correction'];
        for ($c = 1; $c <= 12; $c++) {
            $inv = $invoicesList->isNotEmpty() ? $invoicesList[$c % $invoicesList->count()] : null;
            $cust = $inv ? Customer::withoutGlobalScopes()->find($inv->customer_id) : $customers[$c % count($customers)];
            $st = $c <= 7 ? CreditNote::STATUS_APPLIED : ($c <= 10 ? CreditNote::STATUS_ISSUED : CreditNote::STATUS_DRAFT);

            CreditNote::firstOrCreate(
                ['tenant_id' => $tenantId, 'credit_note_number' => sprintf('CN-2026-%05d', $c)],
                [
                    'customer_id' => $cust->id,
                    'invoice_id' => $inv?->id,
                    'issue_date' => sprintf('2026-%02d-%02d', (($c - 1) % 12) + 1, min(26, 6 + $c)),
                    'amount' => (12 + ($c * 7)) * 1000,
                    'reason' => $cnReasons[$c % count($cnReasons)],
                    'status' => $st,
                    'issued_by' => $admin?->id,
                ]
            );
        }

        // 5. Seed 24 Direct Cash Sales across Jan-Dec 2026
        $cashPayMethods = ['cash', 'card', 'transfer'];
        for ($cs = 1; $cs <= 24; $cs++) {
            $prod = $products[$cs % $products->count()];
            $cust = $customers[$cs % count($customers)];
            $qty = 1 + ($cs % 4);
            $sub = $prod->selling_price * $qty;
            $tax = (int) round($sub * 0.10);
            $month = (($cs - 1) % 12) + 1;

            CashSale::firstOrCreate(
                ['tenant_id' => $tenantId, 'sale_number' => sprintf('CS-2026-%05d', $cs)],
                [
                    'customer_id' => $cs % 3 === 0 ? null : $cust->id,
                    'product_id' => $prod->id,
                    'sale_date' => sprintf('2026-%02d-%02d', $month, min(28, 5 + ($cs % 20))),
                    'customer_name' => $cs % 3 === 0 ? 'Walk-in Retail Client' : $cust->name,
                    'item_description' => $prod->name,
                    'quantity' => $qty,
                    'unit_price' => $prod->selling_price,
                    'tax_amount' => $tax,
                    'total_amount' => $sub + $tax,
                    'payment_method' => $cashPayMethods[$cs % count($cashPayMethods)],
                    'status' => $cs === 24 ? CashSale::STATUS_VOIDED : CashSale::STATUS_COMPLETED,
                    'created_by' => $admin?->id,
                ]
            );
        }

        // 6. Seed 20 Delivery Notes linked to Sales Orders
        $carriers = ['FedEx Freight', 'DHL Express', 'UPS Logistics', 'Internal Fleet'];
        $dnStatuses = [DeliveryNote::STATUS_DELIVERED, DeliveryNote::STATUS_DELIVERED, DeliveryNote::STATUS_IN_TRANSIT, DeliveryNote::STATUS_PREPARING];
        for ($d = 1; $d <= 20; $d++) {
            $ord = $ordersList->isNotEmpty() ? $ordersList[$d % $ordersList->count()] : null;
            $cust = $ord ? Customer::withoutGlobalScopes()->find($ord->customer_id) : $customers[$d % count($customers)];
            $st = $dnStatuses[$d % count($dnStatuses)];
            $dDate = sprintf('2026-%02d-%02d', (($d - 1) % 12) + 1, min(27, 4 + $d));

            DeliveryNote::firstOrCreate(
                ['tenant_id' => $tenantId, 'delivery_number' => sprintf('DN-2026-%05d', $d)],
                [
                    'customer_id' => $cust->id,
                    'sales_order_id' => $ord?->id,
                    'warehouse_id' => $warehouse?->id,
                    'delivery_date' => $dDate,
                    'shipping_address' => $cust->billing_address ?? '450 Market St, San Francisco, CA',
                    'carrier' => $carriers[$d % count($carriers)],
                    'tracking_number' => sprintf('TRK-26%06d', 100400 + $d * 57),
                    'items_count' => 2 + ($d % 8),
                    'status' => $st,
                    'delivered_at' => $st === DeliveryNote::STATUS_DELIVERED ? $dDate.' 16:30:00' : null,
                ]
            );
        }
    }
}
