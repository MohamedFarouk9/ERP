<?php

declare(strict_types=1);

namespace Modules\Crm\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\Models\Tenant;
use Modules\Core\Services\TenantContext;
use Modules\Crm\Models\CrmActivity;
use Modules\Crm\Models\CrmDeal;
use Modules\Crm\Models\CrmLead;
use Modules\Sales\Models\Customer;

class CrmDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'acme-corp')->first();
        if (! $tenant) {
            return;
        }

        app(TenantContext::class)->set($tenant);
        $tenantId = $tenant->id;

        if (CrmLead::withoutGlobalScopes()->where('tenant_id', $tenantId)->count() >= 20) {
            return;
        }

        $users = User::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();
        $customers = Customer::withoutGlobalScopes()->where('tenant_id', $tenantId)->get();

        $leadNames = [
            ['Robert Cosper', 'Apex Tech Group'], ['Helen Nelson', 'CloudScale Corp'], ['Thomas Neal', 'Horizon Logistics'],
            ['Sarah Spivey', 'Vertex Retail'], ['Jared Griffin', 'Nordic Freight'], ['Elena Rostova', 'Baltic Supply Co'],
            ['Marcus Vance', 'Metro Outlets'], ['Sophia Chen', 'Pacific Wholesale'], ['Liam Brooks', 'Summit Holdings'],
            ['Olivia Reed', 'Vanguard Media'], ['Noah Carter', 'Atlas Industrial'], ['Emma Foster', 'Pinnacle Systems'],
            ['Ava Mitchell', 'Solstice Energy'], ['Lucas Perez', 'Meridian Retail'], ['Mia Rivera', 'Skyline Hospitality'],
            ['Ethan Bell', 'Quantum Labs'], ['Isabella Ross', 'Emerald Health'], ['Mason Cooper', 'Prime Logistics'],
            ['Charlotte Ward', 'Beacon Finance'], ['Amelia Cox', 'Cobalt Digital'],
        ];

        $sources = ['website', 'website', 'referral', 'social', 'event', 'cold_call', 'website', 'event', 'referral', 'social'];
        $statuses = [
            CrmLead::STATUS_NEW,
            CrmLead::STATUS_CONTACTED,
            CrmLead::STATUS_QUALIFIED,
            CrmLead::STATUS_CONVERTED,
            CrmLead::STATUS_LOST,
        ];

        // Seed 60 Leads across Jan-Dec 2026 (growing monthly curve!)
        $leadsPerMonth = [3, 4, 4, 4, 5, 5, 6, 5, 6, 7, 5, 6];
        $createdLeads = [];
        $leadSeq = 1;

        for ($m = 1; $m <= 12; $m++) {
            $count = $leadsPerMonth[$m - 1];
            for ($k = 0; $k < $count; $k++) {
                [$name, $company] = $leadNames[($leadSeq - 1) % count($leadNames)];
                $owner = $users->isNotEmpty() ? $users[$leadSeq % $users->count()] : null;
                $status = $statuses[($m + $k) % count($statuses)];
                $cust = $status === CrmLead::STATUS_CONVERTED && $customers->isNotEmpty()
                    ? $customers[$leadSeq % $customers->count()]
                    : null;

                $ts = sprintf('2026-%02d-%02d 10:15:00', $m, min(28, 3 + $k * 3));

                $createdLeads[] = CrmLead::create([
                    'tenant_id' => $tenantId,
                    'lead_code' => sprintf('LD-2026-%04d', $leadSeq),
                    'name' => $name,
                    'company' => $company,
                    'email' => strtolower(str_replace(' ', '.', $name)).$leadSeq.'@example.com',
                    'phone' => sprintf('+1 (415) 555-%04d', 1000 + $leadSeq),
                    'source' => $sources[($leadSeq + $m) % count($sources)],
                    'status' => $status,
                    'estimated_value' => (45 + (($leadSeq * 17) % 210)) * 10000,
                    'owner_id' => $owner?->id,
                    'converted_customer_id' => $cust?->id,
                    'converted_at' => $status === CrmLead::STATUS_CONVERTED ? $ts : null,
                    'notes' => 'Enterprise ERP & retail automation inquiry.',
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]);
                $leadSeq++;
            }
        }

        // Seed 30 Deals across all 5 Pipeline Stages
        $dealTitles = [
            'Enterprise ERP Rollout', 'Cloud Migration Suite', 'Multi-Branch POS Bundle', 'Cybersecurity Upgrade',
            'SaaS Annual Renewal', 'Warehouse Automation License', 'Global Supply Chain Sync', 'CRM Analytics Expansion',
            'Treasury & Finance Module', 'HRM Payroll Modernization', 'Hardware & Barcode Fleet', 'B2B Portal Integration',
        ];
        $stageDefs = [
            [CrmDeal::STAGE_QUALIFIED, 35],
            [CrmDeal::STAGE_PROPOSAL, 55],
            [CrmDeal::STAGE_NEGOTIATION, 75],
            [CrmDeal::STAGE_WON, 100],
            [CrmDeal::STAGE_LOST, 15],
        ];

        $createdDeals = [];
        for ($d = 1; $d <= 30; $d++) {
            [$stage, $prob] = $stageDefs[($d - 1) % count($stageDefs)];
            $owner = $users->isNotEmpty() ? $users[$d % $users->count()] : null;
            $cust = $customers->isNotEmpty() ? $customers[$d % $customers->count()] : null;
            $lead = $createdLeads[($d - 1) % count($createdLeads)];
            $month = (($d - 1) % 12) + 1;
            $closeDate = sprintf('2026-%02d-%02d', $month, min(28, 8 + ($d % 18)));

            $createdDeals[] = CrmDeal::create([
                'tenant_id' => $tenantId,
                'deal_code' => sprintf('DL-2026-%04d', $d),
                'title' => $dealTitles[($d - 1) % count($dealTitles)].' — '.($cust?->name ?? 'Enterprise'),
                'customer_id' => $cust?->id,
                'lead_id' => $lead->id,
                'owner_id' => $owner?->id,
                'stage' => $stage,
                'value_amount' => (85 + (($d * 37) % 380)) * 10000,
                'probability' => $prob,
                'expected_close_date' => $closeDate,
                'closed_at' => in_array($stage, [CrmDeal::STAGE_WON, CrmDeal::STAGE_LOST], true) ? $closeDate.' 16:00:00' : null,
                'notes' => 'Commercial proposal tracked in CRM pipeline.',
            ]);
        }

        // Seed 20 Activities
        $actTypes = [CrmActivity::TYPE_CALL, CrmActivity::TYPE_MEETING, CrmActivity::TYPE_EMAIL, CrmActivity::TYPE_TASK];
        $actSubjects = [
            'Executive pricing review call', 'Live ERP product walkthrough', 'Send final SLA contract',
            'POS hardware compatibility check', 'Quarterly renewal follow-up',
        ];
        for ($a = 0; $a < 20; $a++) {
            $owner = $users->isNotEmpty() ? $users[$a % $users->count()] : null;
            $deal = $createdDeals[$a % count($createdDeals)];
            $lead = $createdLeads[$a % count($createdLeads)];

            CrmActivity::create([
                'tenant_id' => $tenantId,
                'type' => $actTypes[$a % count($actTypes)],
                'subject' => $actSubjects[$a % count($actSubjects)].' (#'.($a + 1).')',
                'lead_id' => $lead->id,
                'deal_id' => $deal->id,
                'assigned_to' => $owner?->id,
                'due_at' => now()->addDays(($a % 14) - 4),
                'status' => $a % 3 === 0 ? CrmActivity::STATUS_COMPLETED : CrmActivity::STATUS_OPEN,
                'notes' => 'Logged automatically for sales pipeline tracking.',
            ]);
        }
    }
}
