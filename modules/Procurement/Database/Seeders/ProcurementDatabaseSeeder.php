<?php

declare(strict_types=1);

namespace Modules\Procurement\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\Services\TenantContext;
use Modules\Inventory\Models\Product;
use Modules\Inventory\Models\Warehouse;
use Modules\Procurement\Models\PurchaseOrder;
use Modules\Procurement\Models\PurchaseOrderItem;
use Modules\Procurement\Models\Supplier;
use Modules\Procurement\Models\VendorBill;

class ProcurementDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = app(TenantContext::class)->requireId();
        $admin = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->first();
        $warehouses = Warehouse::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();
        $products = Product::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();

        $supplierDefs = [
            ['SUP-001', 'Alpha Distributors', 'orders@alphadist.com', '+1 (512) 555-0801', '900 Supply Chain Way, Austin, TX', 30, true],
            ['SUP-002', 'Beta Industries', 'sales@betaindustries.com', '+1 (312) 555-0802', '210 Commerce Rd, Chicago, IL', 15, true],
            ['SUP-003', 'Zenith Supplies', 'procurement@zenithsupplies.com', '+1 (408) 555-0803', '1450 Silicon Blvd, San Jose, CA', 30, true],
            ['SUP-004', 'Orion Equipments', 'billing@orionequip.com', '+1 (212) 555-0804', '650 Hudson St, New York, NY', 45, true],
            ['SUP-005', 'Stellar Tools Co', 'orders@stellartools.com', '+1 (206) 555-0805', '880 Harbor Ave, Seattle, WA', 30, true],
            ['SUP-006', 'Metro Office Wholesale', 'sales@metrooffice.com', '+1 (305) 555-0806', '420 Biscayne Blvd, Miami, FL', 15, true],
            ['SUP-007', 'Pacific Silicon Ltd', 'export@pacificsilicon.com', '+1 (415) 555-0807', '300 Embarcadero, San Francisco, CA', 30, false],
            ['SUP-008', 'Nova Logistics Supply', 'desk@novalogistics.com', '+1 (404) 555-0808', '710 Peachtree Pkwy, Atlanta, GA', 30, true],
        ];

        $suppliers = [];
        foreach ($supplierDefs as $idx => [$code, $name, $email, $phone, $addr, $terms, $active]) {
            $suppliers[] = Supplier::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $code],
                [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'tax_number' => 'US-4455'.(1000 + $idx * 111),
                    'address' => $addr,
                    'payment_terms_days' => $terms,
                    'is_active' => $active,
                ]
            );
        }

        if ($products->isEmpty() || PurchaseOrder::withoutGlobalScopes()->where('tenant_id', $tenantId)->count() >= 12) {
            return;
        }

        // Seed 48 Purchase Orders (4 per month across Jan-Dec 2026) + 36 Vendor Bills
        $monthWeights = [1.0, 0.85, 1.25, 0.9, 1.55, 1.15, 1.3, 0.95, 1.2, 1.0, 1.1, 0.9];
        $seq = 1;

        for ($m = 1; $m <= 12; $m++) {
            for ($k = 0; $k < 4; $k++) {
                // Weight top suppliers slightly more for realistic Pareto horizontal bar chart
                $supIdx = ($k === 0) ? ($m % 3) : (($m + $k * 2) % count($suppliers));
                $supplier = $suppliers[$supIdx];
                $wh = $warehouses->isNotEmpty() ? $warehouses[($m + $k) % $warehouses->count()] : null;

                $p1 = $products[($m * 2 + $k * 3) % $products->count()];
                $p2 = $products[($m * 3 + $k * 2 + 7) % $products->count()];

                $qty1 = max(3, (int) round((6 + ($k * 2)) * $monthWeights[$m - 1]));
                $qty2 = max(2, (int) round((4 + $k) * $monthWeights[$m - 1]));

                $sub1 = $p1->cost_price * $qty1;
                $sub2 = $p2->cost_price * $qty2;
                $subtotal = $sub1 + $sub2;
                $tax = (int) round($subtotal * 0.10);
                $total = $subtotal + $tax;

                $day = min(26, 4 + $k * 6);
                $orderDate = sprintf('2026-%02d-%02d', $m, $day);
                $expectedDate = sprintf('2026-%02d-%02d', min(12, $m + ($day > 18 ? 1 : 0)), ($day + 8) % 28 + 1);

                $status = match (true) {
                    $m <= 10 && $k < 3 => PurchaseOrder::STATUS_RECEIVED,
                    $k === 3 && $m % 5 === 0 => PurchaseOrder::STATUS_CANCELLED,
                    $m >= 11 && $k === 2 => PurchaseOrder::STATUS_ORDERED,
                    $m >= 11 && $k === 3 => PurchaseOrder::STATUS_DRAFT,
                    default => PurchaseOrder::STATUS_RECEIVED,
                };

                $po = PurchaseOrder::create([
                    'tenant_id' => $tenantId,
                    'supplier_id' => $supplier->id,
                    'warehouse_id' => $wh?->id,
                    'po_number' => sprintf('PO-2026-%05d', $seq),
                    'order_date' => $orderDate,
                    'expected_date' => $expectedDate,
                    'status' => $status,
                    'subtotal' => $subtotal,
                    'tax_amount' => $tax,
                    'total_amount' => $total,
                    'currency_code' => 'USD',
                    'received_by' => $status === PurchaseOrder::STATUS_RECEIVED ? $admin?->id : null,
                    'received_at' => $status === PurchaseOrder::STATUS_RECEIVED ? $expectedDate.' 14:00:00' : null,
                ]);

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'product_id' => $p1->id,
                    'description' => $p1->name,
                    'quantity' => $qty1,
                    'unit_cost' => $p1->cost_price,
                    'tax_rate' => 1000,
                    'tax_amount' => (int) round($sub1 * 0.10),
                    'line_total' => $sub1 + (int) round($sub1 * 0.10),
                ]);

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'product_id' => $p2->id,
                    'description' => $p2->name,
                    'quantity' => $qty2,
                    'unit_cost' => $p2->cost_price,
                    'tax_rate' => 1000,
                    'tax_amount' => (int) round($sub2 * 0.10),
                    'line_total' => $sub2 + (int) round($sub2 * 0.10),
                ]);

                if ($status === PurchaseOrder::STATUS_RECEIVED) {
                    $billStatus = $m <= 9 ? VendorBill::STATUS_PAID : ($k % 2 === 0 ? VendorBill::STATUS_APPROVED : VendorBill::STATUS_PAID);
                    VendorBill::create([
                        'tenant_id' => $tenantId,
                        'supplier_id' => $supplier->id,
                        'purchase_order_id' => $po->id,
                        'bill_number' => sprintf('BILL-2026-%05d', $seq),
                        'bill_date' => $expectedDate,
                        'due_date' => sprintf('2026-%02d-%02d', min(12, $m + 1), $day),
                        'status' => $billStatus,
                        'subtotal' => $subtotal,
                        'tax_amount' => $tax,
                        'total_amount' => $total,
                        'amount_paid' => $billStatus === VendorBill::STATUS_PAID ? $total : 0,
                        'currency_code' => 'USD',
                        'notes' => 'Restock invoice for '.$po->po_number,
                    ]);
                }

                $seq++;
            }
        }
    }
}
