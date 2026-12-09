<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\CrmAccount;
use App\Models\CrmActivity;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\CrmQuote;
use App\Models\CrmStage;
use App\Models\CrmTicket;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

class CrmAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $crmConfig = Setting::crmConfig();
        $stages = CrmStage::orderBy('sort_order')->get();
        $monthStartStr = now()->startOfMonth()->toDateTimeString();

        $dealAgg = CrmDeal::visibleTo($user)
            ->join('crm_stages', 'crm_stages.id', '=', 'crm_deals.stage_id')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN crm_stages.is_won = 0 AND crm_stages.is_lost = 0 THEN crm_deals.amount ELSE 0 END), 0) as open_pipeline,
                COALESCE(SUM(CASE WHEN crm_stages.is_won = 0 AND crm_stages.is_lost = 0 THEN (crm_deals.amount * (crm_deals.probability / 100.0)) ELSE 0 END), 0) as weighted_pipeline,
                COALESCE(SUM(CASE WHEN crm_stages.is_won = 1 THEN crm_deals.amount ELSE 0 END), 0) as won_revenue,
                SUM(CASE WHEN crm_stages.is_won = 1 THEN 1 ELSE 0 END) as won_count,
                SUM(CASE WHEN crm_stages.is_lost = 1 THEN 1 ELSE 0 END) as lost_count,
                COALESCE(SUM(CASE WHEN crm_stages.is_won = 1 AND COALESCE(crm_deals.closed_at, crm_deals.updated_at) >= ? THEN crm_deals.amount ELSE 0 END), 0) as won_this_month
            ", [$monthStartStr])
            ->first();

        $wonCount = (int) ($dealAgg->won_count ?? 0);
        $lostCount = (int) ($dealAgg->lost_count ?? 0);
        $closedCount = $wonCount + $lostCount;
        $winRate = $closedCount > 0 ? round(($wonCount / $closedCount) * 100, 1) : 0.0;

        $wonThisMonth = (float) ($dealAgg->won_this_month ?? 0);
        $target = max(1.0, (float) $crmConfig['monthly_target']);
        $targetAchievement = round(($wonThisMonth / $target) * 100, 1);

        $leadsCount = CrmLead::visibleTo($user)->count();

        $kpis = [
            'accounts_count'     => CrmAccount::visibleTo($user)->count(),
            'leads_count'        => $leadsCount,
            'open_pipeline'      => (float) ($dealAgg->open_pipeline ?? 0),
            'weighted_pipeline'  => round((float) ($dealAgg->weighted_pipeline ?? 0), 2),
            'won_revenue'        => (float) ($dealAgg->won_revenue ?? 0),
            'won_this_month'     => $wonThisMonth,
            'monthly_target'     => (float) $crmConfig['monthly_target'],
            'target_achievement' => $targetAchievement,
            'win_rate'           => $winRate,
            'quotes_accepted'    => (float) CrmQuote::visibleTo($user)->where('status', 'accepted')->sum('total_amount'),
            'overdue_tasks'      => CrmActivity::visibleTo($user)->where('status', 'planned')->whereNotNull('due_at')->where('due_at', '<', now())->count(),
            'open_tickets'       => CrmTicket::visibleTo($user)->whereIn('status', ['open', 'in_progress', 'waiting_customer'])->count(),
            'currency'           => $crmConfig['default_currency'],
        ];

        $stageAggs = CrmDeal::visibleTo($user)
            ->selectRaw('stage_id, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as amt')
            ->groupBy('stage_id')
            ->get()
            ->keyBy('stage_id');

        $stageChart = [
            'labels'  => $stages->map(fn ($s) => $s->display_name)->values()->all(),
            'amounts' => $stages->map(fn ($s) => round((float) ($stageAggs->get($s->id)->amt ?? 0), 2))->values()->all(),
            'counts'  => $stages->map(fn ($s) => (int) ($stageAggs->get($s->id)->cnt ?? 0))->values()->all(),
        ];

        $sourceAggs = CrmLead::visibleTo($user)
            ->selectRaw('source, COUNT(*) as cnt')
            ->groupBy('source')
            ->pluck('cnt', 'source');

        $sourceChart = [
            'labels' => collect(CrmLead::SOURCES)->map(fn ($l) => __($l))->values()->all(),
            'counts' => collect(array_keys(CrmLead::SOURCES))->map(fn ($k) => (int) ($sourceAggs[$k] ?? 0))->values()->all(),
        ];

        $sixMonthsStart = now()->subMonths(5)->startOfMonth()->toDateTimeString();
        $monthlyAggs = CrmDeal::visibleTo($user)
            ->join('crm_stages', 'crm_stages.id', '=', 'crm_deals.stage_id')
            ->where('crm_stages.is_won', true)
            ->whereRaw('COALESCE(crm_deals.closed_at, crm_deals.updated_at) >= ?', [$sixMonthsStart])
            ->selectRaw('SUBSTR(COALESCE(crm_deals.closed_at, crm_deals.updated_at), 1, 7) as ym, COALESCE(SUM(crm_deals.amount), 0) as amt')
            ->groupBy('ym')
            ->pluck('amt', 'ym');

        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->format('Y-m'));
        $monthlyChart = [
            'labels' => $months->values()->all(),
            'won'    => $months->map(fn ($ym) => round((float) ($monthlyAggs[$ym] ?? 0), 2))->values()->all(),
        ];

        $repDealRows = CrmDeal::visibleTo($user)
            ->join('crm_stages', 'crm_stages.id', '=', 'crm_deals.stage_id')
            ->join('users', 'users.id', '=', 'crm_deals.owner_id')
            ->whereNotNull('crm_deals.owner_id')
            ->when(!$user->isSuperAdmin(), fn ($q) => $q->where('crm_deals.owner_id', $user->id))
            ->selectRaw("
                crm_deals.owner_id,
                users.name as owner_name,
                COALESCE(SUM(CASE WHEN crm_stages.is_won = 1 THEN crm_deals.amount ELSE 0 END), 0) as won_amount,
                SUM(CASE WHEN crm_stages.is_won = 1 THEN 1 ELSE 0 END) as won_count,
                COALESCE(SUM(CASE WHEN crm_stages.is_won = 0 AND crm_stages.is_lost = 0 THEN crm_deals.amount ELSE 0 END), 0) as pipeline
            ")
            ->groupBy('crm_deals.owner_id', 'users.name')
            ->orderByDesc('won_amount')
            ->orderByDesc('pipeline')
            ->limit(20)
            ->get();

        $repIds = $repDealRows->pluck('owner_id')->all();
        $repActivityCounts = !empty($repIds)
            ? CrmActivity::visibleTo($user)
                ->whereIn('assigned_to', $repIds)
                ->where('status', 'completed')
                ->selectRaw('assigned_to, COUNT(*) as cnt')
                ->groupBy('assigned_to')
                ->pluck('cnt', 'assigned_to')
            : collect();

        $repLeaderboard = $repDealRows->map(fn ($row) => [
            'name'       => $row->owner_name,
            'won_amount' => (float) $row->won_amount,
            'won_count'  => (int) $row->won_count,
            'pipeline'   => (float) $row->pipeline,
            'activities' => (int) ($repActivityCounts[$row->owner_id] ?? 0),
        ])->values();

        return view('crm.analytics', compact('kpis', 'stageChart', 'sourceChart', 'monthlyChart', 'repLeaderboard'));
    }
}
