<?php

declare(strict_types=1);

namespace Modules\Pos\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\Services\TenantContext;
use Modules\Inventory\Models\Product;
use Modules\Inventory\Models\Warehouse;
use Modules\Pos\Models\PosPrintSetting;
use Modules\Pos\Models\PosSale;
use Modules\Pos\Models\PosSaleItem;
use Modules\Pos\Models\PosShift;
use Modules\Sales\Models\Customer;

class PosDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = app(TenantContext::class)->requireId();
        $admin = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->first();
        $warehouses = Warehouse::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();
        $products = Product::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();
        $customers = Customer::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();

        if (! $admin || $products->isEmpty()) {
            return;
        }

        // Seed realistic default POS Print Settings
        PosPrintSetting::firstOrCreate(
            ['tenant_id' => $tenantId],
            [
                'printer_type' => 'thermal_80mm',
                'store_name' => 'Acme Flagship Retail Store',
                'store_address' => '450 Market St, Suite 100, San Francisco, CA',
                'store_phone' => '+1 (415) 555-0199',
                'tax_number' => 'TAX-US-9928172',
                'footer_message' => 'Thank you for shopping with Acme! Returns accepted within 30 days.',
                'show_logo' => true,
                'show_cashier' => true,
                'show_customer' => true,
                'show_tax_breakdown' => true,
                'show_barcode_on_receipt' => true,
                'auto_print_receipt' => false,
                'barcode_type' => 'CODE128',
                'label_paper_size' => 'A4',
            ]
        );

        // Seed 12 Shifts (11 closed historical shifts + 1 active open shift today)
        $shifts = [];
        for ($s = 1; $s <= 12; $s++) {
            $isOpen = $s === 12;
            $wh = $warehouses->isNotEmpty() ? $warehouses[($s - 1) % $warehouses->count()] : null;
            $openedAt = $isOpen ? now()->startOfDay() : sprintf('2026-%02d-15 08:30:00', $s);
            $closedAt = $isOpen ? null : sprintf('2026-%02d-15 20:30:00', $s);
            $expected = 50000 + ($s * 24500);

            $shifts[$s] = PosShift::firstOrCreate(
                ['tenant_id' => $tenantId, 'shift_number' => sprintf('SHIFT-2026-%03d', $s)],
                [
                    'user_id' => $admin->id,
                    'warehouse_id' => $wh?->id,
                    'opened_at' => $openedAt,
                    'closed_at' => $closedAt,
                    'opening_cash' => 50000,
                    'expected_cash' => $expected,
                    'counted_cash' => $isOpen ? null : $expected,
                    'status' => $isOpen ? PosShift::STATUS_OPEN : PosShift::STATUS_CLOSED,
                ]
            );
        }

        if (PosSale::withoutGlobalScopes()->where('tenant_id', $tenantId)->count() >= 20) {
            return;
        }

        // Seed 120 POS Sales (10 per month across Jan-Dec 2026: 9 completed + 1 voided return per month)
        $payTypes = ['cash', 'card', 'card', 'split', 'cash'];
        $seq = 1;

        for ($m = 1; $m <= 12; $m++) {
            $shift = $shifts[$m];

            for ($k = 0; $k < 10; $k++) {
                $isReturn = $k === 9;
                $day = min(28, 2 + $k * 2);
                $saleDate = sprintf('2026-%02d-%02d', $m, $day);

                // Reuse first 8 customers frequently to produce realistic ~45%+ Repeat Customers metric
                $customer = $customers->isNotEmpty() && $k % 3 !== 0
                    ? $customers[($m + $k) % min(8, $customers->count())]
                    : null;

                $p1 = $products[($m * 2 + $k) % $products->count()];
                $p2 = $products[($m * 3 + $k + 4) % $products->count()];

                $qty1 = 1 + (($m + $k) % 3);
                $qty2 = ($k % 2 === 0) ? (1 + ($k % 2)) : 0;

                $sub1 = $p1->selling_price * $qty1;
                $sub2 = $qty2 > 0 ? $p2->selling_price * $qty2 : 0;
                $subtotal = $sub1 + $sub2;
                $tax = (int) round($subtotal * 0.10);
                $total = $subtotal + $tax;

                $sale = PosSale::create([
                    'tenant_id' => $tenantId,
                    'pos_shift_id' => $shift->id,
                    'customer_id' => $customer?->id,
                    'user_id' => $admin->id,
                    'receipt_number' => sprintf('RCP-2026-%05d', $seq),
                    'sale_date' => $saleDate,
                    'subtotal' => $subtotal,
                    'tax_amount' => $tax,
                    'discount_amount' => 0,
                    'total_amount' => $total,
                    'amount_tendered' => $total,
                    'change_due' => 0,
                    'payment_type' => $payTypes[$k % count($payTypes)],
                    'status' => $isReturn ? PosSale::STATUS_VOIDED : PosSale::STATUS_COMPLETED,
                ]);

                PosSaleItem::create([
                    'pos_sale_id' => $sale->id,
                    'product_id' => $p1->id,
                    'sku' => $p1->sku,
                    'product_name' => $p1->name,
                    'quantity' => $qty1,
                    'unit_price' => $p1->selling_price,
                    'tax_amount' => (int) round($sub1 * 0.10),
                    'line_total' => $sub1 + (int) round($sub1 * 0.10),
                ]);

                if ($qty2 > 0) {
                    PosSaleItem::create([
                        'pos_sale_id' => $sale->id,
                        'product_id' => $p2->id,
                        'sku' => $p2->sku,
                        'product_name' => $p2->name,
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
