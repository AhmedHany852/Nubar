<?php

namespace App\Http\Controllers\Imports;

use App\Http\Controllers\Controller;
use App\Models\ImportShipment;
use App\Models\ImportShipmentCost;
use App\Models\ImportSupplier;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class ImportAnalyticsController extends Controller
{
    public function index()
    {
        $config = Setting::importsConfig();
        $todayStr = now()->toDateString();

        $agg = ImportShipment::where('stage', '!=', 'cancelled')->selectRaw("
            COUNT(*) as total_shipments,
            SUM(CASE WHEN stage NOT IN ('received', 'cancelled') THEN 1 ELSE 0 END) as active_shipments,
            SUM(CASE WHEN stage IN ('arrived_port', 'customs_clearance') THEN 1 ELSE 0 END) as in_clearance,
            SUM(CASE WHEN stage = 'received' THEN 1 ELSE 0 END) as received_count,
            SUM(CASE WHEN stage NOT IN ('received', 'cancelled') AND expected_arrival_date IS NOT NULL AND expected_arrival_date < ? AND actual_arrival_date IS NULL THEN 1 ELSE 0 END) as delayed_count,
            COALESCE(SUM(goods_amount_fx * exchange_rate), 0) as total_goods_local,
            COALESCE(SUM(freight_amount_local), 0) as total_freight,
            COALESCE(SUM(insurance_amount_local), 0) as total_insurance,
            COALESCE(SUM(customs_duty_amount), 0) as total_customs,
            COALESCE(SUM(clearance_fees_amount), 0) as total_clearance,
            COALESCE(SUM(inland_transport_amount + other_costs_amount), 0) as total_inland_other,
            COALESCE(SUM(landed_cost_local), 0) as total_landed_local
        ", [$todayStr])->first();

        $totalLanded = (float) ($agg->total_landed_local ?? 0);
        $totalGoods = (float) ($agg->total_goods_local ?? 0);
        $extraCosts = max(0, $totalLanded - $totalGoods);

        $kpis = [
            'total_shipments'    => (int) ($agg->total_shipments ?? 0),
            'active_shipments'   => (int) ($agg->active_shipments ?? 0),
            'in_clearance'       => (int) ($agg->in_clearance ?? 0),
            'received_count'     => (int) ($agg->received_count ?? 0),
            'delayed_count'      => (int) ($agg->delayed_count ?? 0),
            'suppliers_count'    => ImportSupplier::count(),
            'total_goods_local'  => round($totalGoods, 2),
            'total_landed_local' => round($totalLanded, 2),
            'extra_costs_local'  => round($extraCosts, 2),
            'overhead_pct'       => $totalGoods > 0 ? round(($extraCosts / $totalGoods) * 100, 1) : 0,
            'posted_treasury'    => round((float) ImportShipmentCost::whereNotNull('treasury_line_id')->sum('amount_local'), 2),
            'local_currency'     => $config['local_currency'],
        ];

        $byStageRaw = ImportShipment::select('stage', DB::raw('COUNT(*) as cnt'), DB::raw('COALESCE(SUM(landed_cost_local), 0) as total_val'))
            ->groupBy('stage')
            ->get()
            ->keyBy('stage');

        $stageLabels = [];
        $stageCounts = [];
        $stageAmounts = [];
        foreach (ImportShipment::STAGES as $sk => $sl) {
            $stageLabels[] = __($sl);
            $stageCounts[] = (int) ($byStageRaw[$sk]->cnt ?? 0);
            $stageAmounts[] = round((float) ($byStageRaw[$sk]->total_val ?? 0), 2);
        }

        $costBreakdown = [
            'labels' => [
                __('قيمة البضاعة'),
                __('الشحن الدولي'),
                __('الجمارك والرسوم'),
                __('التخليص والأرضيات'),
                __('التأمين'),
                __('النقل الداخلي وأخرى'),
            ],
            'values' => [
                round((float) ($agg->total_goods_local ?? 0), 2),
                round((float) ($agg->total_freight ?? 0), 2),
                round((float) ($agg->total_customs ?? 0), 2),
                round((float) ($agg->total_clearance ?? 0), 2),
                round((float) ($agg->total_insurance ?? 0), 2),
                round((float) ($agg->total_inland_other ?? 0), 2),
            ],
        ];

        $currencyTotals = ImportShipment::where('stage', '!=', 'cancelled')
            ->select('currency', DB::raw('COUNT(*) as cnt'), DB::raw('COALESCE(SUM(goods_amount_fx), 0) as sum_fx'), DB::raw('COALESCE(SUM(landed_cost_local), 0) as sum_local'))
            ->groupBy('currency')
            ->orderByDesc('sum_local')
            ->get();

        $topSuppliers = ImportSupplier::withCount(['shipments as active_or_done_count' => fn ($q) => $q->where('stage', '!=', 'cancelled')])
            ->withSum(['shipments as landed_sum' => fn ($q) => $q->where('stage', '!=', 'cancelled')], 'landed_cost_local')
            ->orderByDesc('landed_sum')
            ->limit(8)
            ->get();

        $monthlyLabels = [];
        $monthlyValues = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $monthlyLabels[] = $m->format('Y-m');
            $monthlyValues[] = round((float) ImportShipment::where('stage', '!=', 'cancelled')
                ->whereYear('created_at', $m->year)
                ->whereMonth('created_at', $m->month)
                ->sum('landed_cost_local'), 2);
        }

        return view('imports.analytics', compact(
            'kpis',
            'stageLabels',
            'stageCounts',
            'stageAmounts',
            'costBreakdown',
            'currencyTotals',
            'topSuppliers',
            'monthlyLabels',
            'monthlyValues'
        ));
    }
}
