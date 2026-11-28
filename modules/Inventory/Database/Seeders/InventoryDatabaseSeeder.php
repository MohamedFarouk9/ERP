<?php

declare(strict_types=1);

namespace Modules\Inventory\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\Services\TenantContext;
use Modules\Inventory\Models\Category;
use Modules\Inventory\Models\Product;
use Modules\Inventory\Models\StockLevel;
use Modules\Inventory\Models\StockMovement;
use Modules\Inventory\Models\Warehouse;

class InventoryDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = app(TenantContext::class)->requireId();
        $admin = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->first();

        $catDefs = [
            ['electronics', 'Electronics', 'Laptops, workstations & smart devices'],
            ['smartphones', 'Smartphones', 'Flagship mobile phones & tablets'],
            ['headphones', 'Headphones & Audio', 'Noise-cancelling audio gear'],
            ['furniture', 'Office Furniture', 'Ergonomic desks & seating'],
            ['networking', 'Networking', 'Enterprise switches, routers & firewalls'],
            ['accessories', 'Accessories', 'Peripherals, hubs & wearables'],
        ];
        $cats = [];
        foreach ($catDefs as [$slug, $name, $desc]) {
            $cats[$slug] = Category::firstOrCreate(
                ['tenant_id' => $tenantId, 'slug' => $slug],
                ['name' => $name, 'description' => $desc]
            );
        }

        $whDefs = [
            ['WRH-001', 'Smart Stock Hub', '450 Logistics Pkwy, New York, NY', true],
            ['WRH-002', 'Flow Grid Storage', '820 Commerce Blvd, Austin, TX', false],
            ['WRH-003', 'Prime Storage Solutions', '1900 Freight Way, Chicago, IL', false],
            ['WRH-004', 'Global Supply Depot', '310 Port Ave, Miami, FL', false],
            ['WRH-005', 'Pacific Fulfillment Hub', '740 Bayfront Dr, San Jose, CA', false],
        ];
        $warehouses = [];
        foreach ($whDefs as [$code, $name, $addr, $isDef]) {
            $warehouses[] = Warehouse::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $code],
                ['name' => $name, 'address' => $addr, 'is_default' => $isDef, 'is_active' => true]
            );
        }

        $productDefs = [
            ['SKU-LAPTOP-01', 'electronics', 'Apple MacBook Pro 16" M3', 'pcs', 185000, 249900, 12],
            ['SKU-DELL-9310', 'electronics', 'Dell XPS 13 9310 Ultra', 'pcs', 98000, 139900, 15],
            ['SKU-THINK-X1', 'electronics', 'Lenovo ThinkPad X1 Carbon', 'pcs', 112000, 159900, 10],
            ['SKU-SURFACE-9', 'electronics', 'Microsoft Surface Pro 9', 'pcs', 79000, 114900, 12],
            ['SKU-IPH-15PRO', 'smartphones', 'Apple iPhone 15 Pro 256GB', 'pcs', 82000, 119900, 20],
            ['SKU-SAM-S24U', 'smartphones', 'Samsung Galaxy S24 Ultra', 'pcs', 86000, 124900, 18],
            ['SKU-ONEPLUS-12', 'smartphones', 'OnePlus 12 5G Flagship', 'pcs', 54000, 79900, 15],
            ['SKU-IPAD-M4', 'smartphones', 'Apple iPad Pro 13" M4', 'pcs', 89000, 129900, 10],
            ['SKU-BOSE-QC45', 'headphones', 'Bose QuietComfort 45 ANC', 'pcs', 18500, 32900, 25],
            ['SKU-SONY-XM5', 'headphones', 'Sony WH-1000XM5 Wireless', 'pcs', 22000, 39900, 20],
            ['SKU-AIRPODS-P2', 'headphones', 'Apple AirPods Pro (2nd Gen)', 'pcs', 14500, 24900, 30],
            ['SKU-JABRA-E85', 'headphones', 'Jabra Evolve2 85 UC Headset', 'pcs', 24000, 44900, 12],
            ['SKU-DESK-01', 'furniture', 'Standing Desk Pro Dual-Motor', 'pcs', 32000, 59900, 8],
            ['SKU-AERON-CH', 'furniture', 'Herman Miller Aeron Ergonomic', 'pcs', 88000, 149500, 6],
            ['SKU-CABINET-04', 'furniture', 'Steel Mobile File Cabinet', 'pcs', 14000, 26900, 10],
            ['SKU-CONF-TBL', 'furniture', 'Executive Conference Table', 'pcs', 95000, 165000, 4],
            ['SKU-CISCO-2960', 'networking', 'Cisco Catalyst 24-Port Switch', 'pcs', 52000, 89900, 8],
            ['SKU-UNIFI-U7', 'networking', 'Ubiquiti UniFi U7 Pro AP', 'pcs', 12500, 21900, 20],
            ['SKU-FORTI-60F', 'networking', 'FortiGate 60F Security Appliance', 'pcs', 44000, 74900, 6],
            ['SKU-NAS-DS923', 'networking', 'Synology DS923+ 4-Bay NAS', 'pcs', 41000, 64900, 8],
            ['SKU-LOGI-MX3S', 'accessories', 'Logitech MX Master 3S Mouse', 'pcs', 5500, 9900, 35],
            ['SKU-KEYCHR-K8', 'accessories', 'Keychron Q1 Pro Mechanical', 'pcs', 11000, 19900, 20],
            ['SKU-ANKER-HUB', 'accessories', 'Anker 14-in-1 Thunderbolt Dock', 'pcs', 13500, 24900, 25],
            ['SKU-SAMSUNG-49', 'accessories', 'Samsung Odyssey 49" Ultrawide', 'pcs', 74000, 119900, 6],
        ];

        $products = [];
        foreach ($productDefs as [$sku, $catSlug, $name, $unit, $cost, $price, $reorder]) {
            $products[] = Product::firstOrCreate(
                ['tenant_id' => $tenantId, 'sku' => $sku],
                [
                    'category_id' => $cats[$catSlug]->id,
                    'name' => $name,
                    'unit' => $unit,
                    'cost_price' => $cost,
                    'selling_price' => $price,
                    'reorder_level' => $reorder,
                    'track_inventory' => true,
                    'is_active' => true,
                ]
            );
        }

        // Distribute stock across 5 warehouses with realistic capacity shares + intentional low/out-of-stock items
        $whWeights = [38, 26, 18, 11, 7];
        $hasMovements = StockMovement::withoutGlobalScopes()->where('tenant_id', $tenantId)->exists();

        foreach ($products as $pIdx => $product) {
            foreach ($warehouses as $wIdx => $wh) {
                // Make 2 products out of stock & 3 low stock for realistic dashboard badges
                if ($pIdx === 23) {
                    $qty = 0;
                } elseif ($pIdx === 19 && $wIdx > 0) {
                    $qty = 0;
                } elseif ($pIdx % 7 === 0 && $wIdx === 0) {
                    $qty = max(2, $product->reorder_level - 2);
                } else {
                    $qty = (int) round(($whWeights[$wIdx] * (1.2 + (($pIdx * 7) % 10) * 0.25)));
                }

                StockLevel::updateOrCreate(
                    ['tenant_id' => $tenantId, 'warehouse_id' => $wh->id, 'product_id' => $product->id],
                    ['quantity_on_hand' => $qty, 'quantity_reserved' => $qty > 10 ? ($pIdx % 4) : 0]
                );
            }
        }

        // Seed 144 stock movements spread evenly across Jan-Dec 2026 for vibrant monthly charts
        if (! $hasMovements) {
            $monthInPattern = [220, 240, 205, 265, 520, 320, 285, 360, 410, 345, 295, 375];
            $monthOutPattern = [65, 85, 55, 95, 45, 115, 78, 128, 155, 108, 88, 125];

            for ($m = 1; $m <= 12; $m++) {
                // 6 IN movements + 6 OUT movements per month
                for ($k = 0; $k < 6; $k++) {
                    $prodIn = $products[($m * 2 + $k) % count($products)];
                    $prodOut = $products[($m * 3 + $k + 5) % count($products)];
                    $wh = $warehouses[($m + $k) % count($warehouses)];
                    $day = min(28, 3 + $k * 4);
                    $ts = sprintf('2026-%02d-%02d 10:%02d:00', $m, $day, ($k * 9) % 60);

                    StockMovement::create([
                        'tenant_id' => $tenantId,
                        'warehouse_id' => $wh->id,
                        'product_id' => $prodIn->id,
                        'type' => StockMovement::TYPE_IN,
                        'quantity' => (int) max(5, round($monthInPattern[$m - 1] / 6)),
                        'unit_cost' => $prodIn->cost_price,
                        'reference_type' => 'PurchaseOrder',
                        'notes' => 'Monthly warehouse replenishment',
                        'created_by' => $admin?->id,
                        'created_at' => $ts,
                        'updated_at' => $ts,
                    ]);

                    StockMovement::create([
                        'tenant_id' => $tenantId,
                        'warehouse_id' => $wh->id,
                        'product_id' => $prodOut->id,
                        'type' => StockMovement::TYPE_OUT,
                        'quantity' => (int) max(2, round($monthOutPattern[$m - 1] / 6)),
                        'unit_cost' => $prodOut->cost_price,
                        'reference_type' => 'SalesOrder',
                        'notes' => 'Customer fulfillment dispatch',
                        'created_by' => $admin?->id,
                        'created_at' => $ts,
                        'updated_at' => $ts,
                    ]);
                }
            }
        }
    }
}
