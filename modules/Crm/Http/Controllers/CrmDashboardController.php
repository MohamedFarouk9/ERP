<?php

declare(strict_types=1);

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Crm\Models\CrmActivity;
use Modules\Crm\Models\CrmDeal;
use Modules\Crm\Models\CrmLead;
use Modules\Sales\Models\Customer;

class CrmDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->integer('year', (int) now()->year);
        if ($year < 2020 || $year > 2100) {
            $year = (int) now()->year;
        }

        $totalLeads = CrmLead::count();
        $totalLeadsValue = (int) CrmLead::sum('estimated_value');
        $convertedLeads = CrmLead::where('status', CrmLead::STATUS_CONVERTED)->count();

        $openDealsQuery = CrmDeal::whereIn('stage', [
            CrmDeal::STAGE_QUALIFIED,
            CrmDeal::STAGE_PROPOSAL,
            CrmDeal::STAGE_NEGOTIATION,
        ]);
        $openPipelineValue = (int) (clone $openDealsQuery)->sum('value_amount');
        $openDealsCount = (clone $openDealsQuery)->count();

        $wonRevenue = (int) CrmDeal::where('stage', CrmDeal::STAGE_WON)->sum('value_amount');
        $wonCount = CrmDeal::where('stage', CrmDeal::STAGE_WON)->count();

        $closedDealsValue = (int) CrmDeal::whereIn('stage', [CrmDeal::STAGE_WON, CrmDeal::STAGE_LOST])->sum('value_amount');
        $closedCount = CrmDeal::whereIn('stage', [CrmDeal::STAGE_WON, CrmDeal::STAGE_LOST])->count();

        $stats = [
            'total_leads' => $totalLeads,
            'total_leads_value' => $totalLeadsValue,
            'conversion_rate' => $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0.0,
            'closed_deals_value' => $closedDealsValue,
            'closed_deals_count' => $closedCount,
            'open_pipeline_value' => $openPipelineValue,
            'open_deals_count' => $openDealsCount,
            'won_revenue' => $wonRevenue,
            'won_deals_count' => $wonCount,
            'win_rate' => $closedCount > 0 ? round(($wonCount / $closedCount) * 100, 1) : 0.0,
            'open_activities' => CrmActivity::where('status', CrmActivity::STATUS_OPEN)->count(),
        ];

        // Monthly Leads Generated vs Converted (Jan-Dec)
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlyLeads = array_fill(0, 12, 0);
        $monthlyExpected = array_fill(0, 12, 0);

        $yearLeads = CrmLead::whereYear('created_at', $year)->get(['created_at', 'status']);
        foreach ($yearLeads as $lead) {
            $mIdx = (int) Carbon::parse($lead->created_at)->month - 1;
            $monthlyLeads[$mIdx]++;
            if (in_array($lead->status, [CrmLead::STATUS_QUALIFIED, CrmLead::STATUS_CONVERTED], true)) {
                $monthlyExpected[$mIdx]++;
            }
        }

        // Deals Pipeline Breakdown
        $stageMeta = [
            CrmDeal::STAGE_QUALIFIED => ['label' => 'Qualified', 'color' => '#0ea572'],
            CrmDeal::STAGE_PROPOSAL => ['label' => 'Proposal', 'color' => '#f97316'],
            CrmDeal::STAGE_NEGOTIATION => ['label' => 'Negotiation', 'color' => '#f59e0b'],
            CrmDeal::STAGE_WON => ['label' => 'Won', 'color' => '#3b82f6'],
            CrmDeal::STAGE_LOST => ['label' => 'Lost', 'color' => '#ef4444'],
        ];

        $pipelineStages = [];
        $totalStageCount = 0;
        foreach ($stageMeta as $key => $meta) {
            $count = CrmDeal::where('stage', $key)->count();
            $value = (int) CrmDeal::where('stage', $key)->sum('value_amount');
            $totalStageCount += $count;
            $pipelineStages[] = [
                'key' => $key,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'count' => $count,
                'value' => $value,
            ];
        }
        foreach ($pipelineStages as &$st) {
            $st['percent'] = $totalStageCount > 0 ? round(($st['count'] / $totalStageCount) * 100, 1) : 20.0;
        }
        unset($st);

        // Contact / Lead Sources Breakdown
        $sourceMeta = [
            'website' => ['label' => 'Website', 'color' => '#0ea5e9'],
            'referral' => ['label' => 'Referral', 'color' => '#0ea572'],
            'cold_call' => ['label' => 'Cold Call', 'color' => '#f97316'],
            'social' => ['label' => 'Social', 'color' => '#d946ef'],
            'event' => ['label' => 'Events', 'color' => '#f59e0b'],
        ];

        $sourceBreakdown = [];
        $totalSourceLeads = 0;
        foreach ($sourceMeta as $key => $meta) {
            $count = CrmLead::where('source', $key)->count();
            $totalSourceLeads += $count;
            $sourceBreakdown[] = [
                'label' => $meta['label'],
                'color' => $meta['color'],
                'count' => $count,
            ];
        }
        foreach ($sourceBreakdown as &$src) {
            $src['percent'] = $totalSourceLeads > 0 ? (int) round(($src['count'] / $totalSourceLeads) * 100) : 0;
        }
        unset($src);

        $topSource = collect($sourceBreakdown)->sortByDesc('count')->first() ?? ['label' => 'Website', 'percent' => 0];

        $chartData = [
            'months' => $months,
            'monthly_leads' => $monthlyLeads,
            'monthly_expected' => $monthlyExpected,
            'source_labels' => array_column($sourceBreakdown, 'label'),
            'source_counts' => array_column($sourceBreakdown, 'count'),
            'source_colors' => array_column($sourceBreakdown, 'color'),
        ];

        $recentLeads = CrmLead::with('owner:id,name')->latest()->take(5)->get();
        $recentDeals = CrmDeal::with(['customer:id,name', 'owner:id,name'])->latest()->take(5)->get();
        $recentContacts = Customer::latest()->take(5)->get();

        return view('admin.crm.dashboard', compact(
            'year',
            'stats',
            'chartData',
            'pipelineStages',
            'sourceBreakdown',
            'topSource',
            'recentLeads',
            'recentDeals',
            'recentContacts'
        ));
    }
}
