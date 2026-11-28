<?php

declare(strict_types=1);

namespace Modules\Payments\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Accounting\Models\Account;
use Modules\Core\Services\TenantContext;
use Modules\Payments\Models\Payment;
use Modules\Payments\Models\PaymentMethod;
use Modules\Payments\Models\Refund;
use Modules\Sales\Models\Invoice;

class PaymentsDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = app(TenantContext::class)->requireId();
        $admin = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->first();
        $cashAccount = Account::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('code', '1010')->first();

        $methods = [
            PaymentMethod::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => 'BANK-WIRE'],
                ['name' => 'Corporate Bank Transfer', 'type' => PaymentMethod::TYPE_BANK_TRANSFER, 'account_id' => $cashAccount?->id, 'is_active' => true]
            ),
            PaymentMethod::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => 'CARD-STRIPE'],
                ['name' => 'Corporate Credit Card', 'type' => PaymentMethod::TYPE_CARD, 'account_id' => $cashAccount?->id, 'is_active' => true]
            ),
            PaymentMethod::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => 'CASH-MAIN'],
                ['name' => 'Cash Drawer', 'type' => PaymentMethod::TYPE_CASH, 'account_id' => $cashAccount?->id, 'is_active' => true]
            ),
            PaymentMethod::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => 'CHECK-CORP'],
                ['name' => 'Corporate Cheque', 'type' => PaymentMethod::TYPE_CHEQUE, 'account_id' => $cashAccount?->id, 'is_active' => true]
            ),
        ];

        if (Payment::withoutGlobalScopes()->where('tenant_id', $tenantId)->count() >= 10) {
            return;
        }

        $invoices = Invoice::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('amount_paid', '>', 0)
            ->orderBy('invoice_date')
            ->get();

        $seq = 1;
        $createdPayments = [];
        foreach ($invoices as $idx => $inv) {
            $method = $methods[$idx % count($methods)];
            $status = match (true) {
                $idx % 13 === 0 => Payment::STATUS_PENDING,
                $idx % 17 === 0 => Payment::STATUS_FAILED,
                default => Payment::STATUS_COMPLETED,
            };

            $payDate = $inv->invoice_date?->copy()->addDays(2)->toDateString() ?? now()->toDateString();

            $payment = Payment::create([
                'tenant_id' => $tenantId,
                'payment_method_id' => $method->id,
                'customer_id' => $inv->customer_id,
                'invoice_id' => $inv->id,
                'payment_number' => sprintf('PAY-2026-%05d', $seq),
                'payment_date' => $payDate,
                'amount' => $inv->amount_paid,
                'currency_code' => 'USD',
                'status' => $status,
                'reference' => 'TXREF-'.(40000 + $seq * 37),
                'notes' => 'Settlement for '.$inv->invoice_number,
                'processed_by' => $admin?->id,
                'processed_at' => $payDate.' 15:30:00',
            ]);

            if ($status === Payment::STATUS_COMPLETED) {
                $createdPayments[] = $payment;
            }
            $seq++;
        }

        // Seed 4 realistic partial refunds for Treasury & Finance analytics
        foreach (array_slice($createdPayments, 0, 4) as $rIdx => $pay) {
            Refund::create([
                'tenant_id' => $tenantId,
                'payment_id' => $pay->id,
                'refund_number' => sprintf('REF-2026-%05d', $rIdx + 1),
                'refund_date' => $pay->payment_date?->copy()->addDays(5)->toDateString() ?? now()->toDateString(),
                'amount' => max(5000, (int) round($pay->amount * 0.12)),
                'reason' => 'Damaged unit credit adjustment',
                'status' => Refund::STATUS_COMPLETED,
                'processed_by' => $admin?->id,
            ]);
        }
    }
}
