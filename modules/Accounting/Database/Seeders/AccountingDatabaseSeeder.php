<?php

declare(strict_types=1);

namespace Modules\Accounting\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Accounting\Models\Account;
use Modules\Accounting\Models\AccountingTransaction;
use Modules\Accounting\Models\AccountingTransactionLine;
use Modules\Accounting\Models\Currency;
use Modules\Accounting\Models\FinancialPeriod;
use Modules\Accounting\Models\FinancialYear;
use Modules\Core\Services\TenantContext;

class AccountingDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = app(TenantContext::class)->requireId();

        $currencies = [
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'decimal_places' => 2],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'decimal_places' => 2],
            ['code' => 'EGP', 'name' => 'Egyptian Pound', 'symbol' => 'E£', 'decimal_places' => 2],
            ['code' => 'SAR', 'name' => 'Saudi Riyal', 'symbol' => 'SAR', 'decimal_places' => 2],
        ];
        foreach ($currencies as $currency) {
            Currency::firstOrCreate(['code' => $currency['code']], $currency);
        }

        $fy = FinancialYear::firstOrCreate(
            ['tenant_id' => $tenantId, 'name' => 'FY 2026'],
            ['start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_closed' => false]
        );

        $periods = [];
        $quarterDefs = [
            ['Q1 2026', '2026-01-01', '2026-03-31'],
            ['Q2 2026', '2026-04-01', '2026-06-30'],
            ['Q3 2026', '2026-07-01', '2026-09-30'],
            ['Q4 2026', '2026-10-01', '2026-12-31'],
        ];
        foreach ($quarterDefs as $idx => [$qName, $start, $end]) {
            $periods[$idx] = FinancialPeriod::firstOrCreate(
                ['tenant_id' => $tenantId, 'financial_year_id' => $fy->id, 'name' => $qName],
                ['start_date' => $start, 'end_date' => $end, 'is_closed' => false]
            );
        }

        $accountDefs = [
            ['1010', 'Cash at Bank', Account::TYPE_ASSET, Account::BALANCE_DEBIT],
            ['1020', 'Petty Cash Register', Account::TYPE_ASSET, Account::BALANCE_DEBIT],
            ['1200', 'Accounts Receivable', Account::TYPE_ASSET, Account::BALANCE_DEBIT],
            ['1300', 'Merchandise Inventory', Account::TYPE_ASSET, Account::BALANCE_DEBIT],
            ['2000', 'Accounts Payable', Account::TYPE_LIABILITY, Account::BALANCE_CREDIT],
            ['2100', 'VAT & Sales Tax Payable', Account::TYPE_LIABILITY, Account::BALANCE_CREDIT],
            ['3000', 'Owner Equity', Account::TYPE_EQUITY, Account::BALANCE_CREDIT],
            ['3100', 'Retained Earnings', Account::TYPE_EQUITY, Account::BALANCE_CREDIT],
            ['4000', 'B2B Sales Revenue', Account::TYPE_REVENUE, Account::BALANCE_CREDIT],
            ['4100', 'POS Retail Revenue', Account::TYPE_REVENUE, Account::BALANCE_CREDIT],
            ['5000', 'Cost of Goods Sold', Account::TYPE_EXPENSE, Account::BALANCE_DEBIT],
            ['5100', 'Operating Expenses', Account::TYPE_EXPENSE, Account::BALANCE_DEBIT],
            ['5200', 'Payroll & Salaries Expense', Account::TYPE_EXPENSE, Account::BALANCE_DEBIT],
        ];

        $accounts = [];
        foreach ($accountDefs as [$code, $name, $type, $balance]) {
            $accounts[$code] = Account::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $code],
                ['name' => $name, 'type' => $type, 'normal_balance' => $balance, 'currency_code' => 'USD']
            );
        }

        $admin = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->first();

        // Seed 24 balanced double-entry journal entries across Jan-Dec 2026
        $monthlySeeds = [
            [1, 35000000, '1010', '3000', 'Opening capital & working liquidity'],
            [1, 4800000, '1200', '4000', 'January enterprise invoicing'],
            [2, 6200000, '1010', '4000', 'February B2B & retail revenue settlement'],
            [2, 2400000, '5100', '1010', 'February facilities & marketing spend'],
            [3, 5100000, '1200', '4000', 'March commercial billing'],
            [3, 2100000, '5200', '1010', 'March staff payroll disbursement'],
            [4, 5800000, '1010', '4100', 'April retail counter settlements'],
            [4, 2600000, '5000', '1300', 'April inventory COGS recognition'],
            [5, 7400000, '1200', '4000', 'May peak enterprise contracts'],
            [5, 3100000, '5200', '1010', 'May payroll & bonuses'],
            [6, 8900000, '1010', '4000', 'June H1 closing collections'],
            [6, 2900000, '5100', '1010', 'June cloud & operations'],
            [7, 5400000, '1200', '4000', 'July recurring renewals'],
            [7, 2300000, '5000', '1300', 'July goods sold cost'],
            [8, 6600000, '1010', '4100', 'August POS retail sales'],
            [8, 2800000, '5200', '1010', 'August payroll disbursement'],
            [9, 6100000, '1200', '4000', 'September Q3 enterprise deals'],
            [9, 2500000, '5100', '1010', 'September vendor settlements'],
            [10, 7800000, '1010', '4000', 'October Q4 launch sales'],
            [10, 3200000, '5000', '1300', 'October warehouse restock COGS'],
            [11, 7200000, '1200', '4000', 'November seasonal wholesale'],
            [11, 3000000, '5200', '1010', 'November payroll settlement'],
            [12, 8400000, '1010', '4000', 'December year-end collections'],
            [12, 2700000, '5100', '1010', 'December operating expenses'],
        ];

        foreach ($monthlySeeds as $idx => [$month, $amount, $drCode, $crCode, $note]) {
            $num = sprintf('TXN-2026-%05d', $idx + 1);
            $qIdx = (int) floor(($month - 1) / 3);
            $date = sprintf('2026-%02d-%02d', $month, min(25, 5 + ($idx % 20)));

            $txn = AccountingTransaction::firstOrCreate(
                ['tenant_id' => $tenantId, 'transaction_number' => $num],
                [
                    'financial_period_id' => $periods[$qIdx]->id,
                    'transaction_date' => $date,
                    'status' => $idx === 23 ? AccountingTransaction::STATUS_DRAFT : AccountingTransaction::STATUS_POSTED,
                    'reference_type' => 'JournalEntry',
                    'notes' => $note,
                    'posted_by' => $admin?->id,
                    'posted_at' => $idx === 23 ? null : $date.' 12:00:00',
                ]
            );

            if ($txn->lines()->count() === 0) {
                AccountingTransactionLine::create([
                    'transaction_id' => $txn->id,
                    'account_id' => $accounts[$drCode]->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'description' => $note,
                ]);
                AccountingTransactionLine::create([
                    'transaction_id' => $txn->id,
                    'account_id' => $accounts[$crCode]->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'description' => $note,
                ]);
            }
        }
    }
}
