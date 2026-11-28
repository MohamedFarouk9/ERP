<?php

declare(strict_types=1);

namespace Modules\Finance\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Accounting\Models\Account;
use Modules\Core\Models\Tenant;
use Modules\Core\Services\TenantContext;
use Modules\Finance\Models\Budget;
use Modules\Finance\Models\Expense;
use Modules\Finance\Models\ExpenseCategory;
use Modules\Finance\Models\TaxRate;

class FinanceDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'acme-corp')->first();
        if (! $tenant) {
            return;
        }

        app(TenantContext::class)->set($tenant);
        $tenantId = $tenant->id;
        $admin = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->first();
        $expenseAcc = Account::where('tenant_id', $tenantId)->where('code', '5100')->first()
            ?? Account::where('tenant_id', $tenantId)->where('code', '5000')->first();

        $catDefs = [
            ['EXP-RENT', 'Rent & Facilities', 'HQ & warehouse commercial leases'],
            ['EXP-MKT', 'Marketing & Ads', 'Digital campaigns, events & brand growth'],
            ['EXP-SAAS', 'Software & Cloud', 'AWS, SaaS licenses & observability'],
            ['EXP-UTIL', 'Utilities & Internet', 'Power, HVAC & enterprise fiber'],
            ['EXP-LOG', 'Travel & Logistics', 'Freight insurance & executive travel'],
            ['EXP-OFF', 'Office Supplies', 'Workstation consumables & printing'],
        ];

        $cats = [];
        foreach ($catDefs as [$code, $name, $desc]) {
            $cats[$code] = ExpenseCategory::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $code],
                ['name' => $name, 'account_id' => $expenseAcc?->id, 'description' => $desc]
            );
        }

        $vat15 = TaxRate::firstOrCreate(
            ['tenant_id' => $tenantId, 'code' => 'VAT-15'],
            ['name' => 'Standard VAT (15%)', 'rate_bps' => 1500, 'type' => 'both', 'is_default' => true]
        );
        $tax10 = TaxRate::firstOrCreate(
            ['tenant_id' => $tenantId, 'code' => 'TAX-10'],
            ['name' => 'Sales Tax (10%)', 'rate_bps' => 1000, 'type' => 'sales', 'is_default' => false]
        );
        TaxRate::firstOrCreate(
            ['tenant_id' => $tenantId, 'code' => 'ZERO-0'],
            ['name' => 'Zero-Rated (0%)', 'rate_bps' => 0, 'type' => 'both', 'is_default' => false]
        );

        // Seed 60 Operating Expenses across Jan-Dec 2026 (5 per month)
        if (Expense::withoutGlobalScopes()->where('tenant_id', $tenantId)->count() < 15) {
            $monthlyTemplates = [
                ['EXP-RENT', 'Metro Commercial Properties', 1450000, 'bank_transfer'],
                ['EXP-MKT', 'Google Ads & Meta Business', 820000, 'card'],
                ['EXP-SAAS', 'Amazon Web Services Inc.', 490000, 'card'],
                ['EXP-UTIL', 'City Power & Enterprise Fiber', 280000, 'bank_transfer'],
                ['EXP-LOG', 'Global Express Freight Co.', 360000, 'bank_transfer'],
            ];

            $seq = 1;
            for ($m = 1; $m <= 12; $m++) {
                $seasonal = 0.85 + (($m % 4) * 0.12);
                foreach ($monthlyTemplates as $idx => [$catCode, $payee, $baseAmt, $payMethod]) {
                    $amt = (int) round($baseAmt * $seasonal);
                    $tax = (int) round($amt * ($idx % 2 === 0 ? 0.15 : 0.10));
                    $tot = $amt + $tax;
                    $day = min(28, 4 + $idx * 5);
                    $date = sprintf('2026-%02d-%02d', $m, $day);

                    $status = ($m === 12 && $idx >= 3)
                        ? Expense::STATUS_DRAFT
                        : (($m >= 11 && $idx === 2) ? Expense::STATUS_APPROVED : Expense::STATUS_PAID);

                    Expense::create([
                        'tenant_id' => $tenantId,
                        'expense_category_id' => $cats[$catCode]->id,
                        'tax_rate_id' => $idx % 2 === 0 ? $vat15->id : $tax10->id,
                        'payee' => $payee,
                        'expense_number' => sprintf('EXP-2026-%04d', $seq),
                        'expense_date' => $date,
                        'amount' => $amt,
                        'tax_amount' => $tax,
                        'total_amount' => $tot,
                        'payment_method' => $payMethod,
                        'status' => $status,
                        'reference' => sprintf('REF-%02d-%03d', $m, $seq),
                        'created_by' => $admin?->id,
                        'paid_at' => $status === Expense::STATUS_PAID ? $date.' 15:00:00' : null,
                    ]);
                    $seq++;
                }
            }
        }

        // Seed Annual/Monthly Budgets for all 6 Categories (~68% healthy utilization)
        $ym = now()->format('Y-m');
        $budgetDefs = [
            ['EXP-RENT', 'Facilities & Lease Budget', 22000000],
            ['EXP-MKT', 'Growth & Marketing Budget', 14000000],
            ['EXP-SAAS', 'Cloud & SaaS Budget', 8500000],
            ['EXP-UTIL', 'Utilities & Infrastructure Budget', 5000000],
            ['EXP-LOG', 'Travel & Logistics Budget', 6500000],
            ['EXP-OFF', 'Office & Operations Budget', 2500000],
        ];
        foreach ($budgetDefs as [$catCode, $bName, $bAmt]) {
            Budget::firstOrCreate(
                ['tenant_id' => $tenantId, 'expense_category_id' => $cats[$catCode]->id, 'period_month' => $ym],
                ['name' => $bName, 'budget_amount' => $bAmt]
            );
        }
    }
}
