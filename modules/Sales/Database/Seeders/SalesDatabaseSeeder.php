<?php

declare(strict_types=1);

namespace Modules\Sales\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\Services\TenantContext;
use Modules\Inventory\Models\Product;
use Modules\Inventory\Models\Warehouse;
use Modules\Sales\Models\Customer;
use Modules\Sales\Models\Invoice;
use Modules\Sales\Models\InvoiceItem;
use Modules\Sales\Models\SalesOrder;
use Modules\Sales\Models\SalesOrderItem;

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
    }
}
