<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CrmAccount;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\CrmProduct;
use App\Models\CrmStage;
use App\Models\Setting;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CrmDealController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $viewMode = $request->query('view', 'kanban') === 'list' ? 'list' : 'kanban';
        $q = trim((string) $request->query('q', ''));
        $ownerId = $request->query('owner_id');
        $priority = $request->query('priority');

        $stages = CrmStage::orderBy('sort_order')->get();
        $baseFilter = CrmDeal::visibleTo($user)
            ->when($q !== '', fn ($qry) => $qry->where(function ($sub) use ($q) {
                $sub->where('crm_deals.title', 'like', "%{$q}%")
                    ->orWhere('crm_deals.code', 'like', "%{$q}%")
                    ->orWhereHas('account', fn ($a) => $a->where('name', 'like', "%{$q}%"));
            }))
            ->when(filled($ownerId), fn ($qry) => $qry->where('crm_deals.owner_id', $ownerId))
            ->when(filled($priority), fn ($qry) => $qry->where('crm_deals.priority', $priority));

        $dealsQuery = (clone $baseFilter)
            ->with(['account', 'contact', 'stage', 'owner'])
            ->latest('crm_deals.id');

        if ($viewMode === 'list') {
            $deals = $dealsQuery->paginate(40)->withQueryString();
            $dealsByStage = collect();
        } else {
            $deals = $dealsQuery->limit(250)->get();
            $dealsByStage = $deals->groupBy('stage_id');
        }

        $nowStr = now()->toDateTimeString();
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $rottingExpr = $isSqlite
            ? "(julianday(?) - julianday(COALESCE(crm_deals.last_activity_at, crm_deals.updated_at, crm_deals.created_at))) >= crm_stages.rotting_days"
            : "TIMESTAMPDIFF(DAY, COALESCE(crm_deals.last_activity_at, crm_deals.updated_at, crm_deals.created_at), ?) >= crm_stages.rotting_days";

        $dealAgg = (clone $baseFilter)
            ->join('crm_stages', 'crm_stages.id', '=', 'crm_deals.stage_id')
            ->selectRaw("
                COUNT(*) as total_deals,
                COALESCE(SUM(CASE WHEN crm_stages.is_won = 0 AND crm_stages.is_lost = 0 THEN crm_deals.amount ELSE 0 END), 0) as open_pipeline,
                COALESCE(SUM(CASE WHEN crm_stages.is_won = 0 AND crm_stages.is_lost = 0 THEN (crm_deals.amount * (crm_deals.probability / 100.0)) ELSE 0 END), 0) as weighted_pipeline,
                COALESCE(SUM(CASE WHEN crm_stages.is_won = 1 THEN crm_deals.amount ELSE 0 END), 0) as won_revenue,
                SUM(CASE WHEN crm_stages.is_won = 1 THEN 1 ELSE 0 END) as won_count,
                SUM(CASE WHEN crm_stages.is_won = 0 AND crm_stages.is_lost = 0 AND crm_stages.rotting_days > 0 AND {$rottingExpr} THEN 1 ELSE 0 END) as rotting_count
            ", [$nowStr])
            ->first();

        $summary = [
            'total_deals'   => (int) ($dealAgg->total_deals ?? 0),
            'open_pipeline' => (float) ($dealAgg->open_pipeline ?? 0),
            'weighted'      => round((float) ($dealAgg->weighted_pipeline ?? 0), 2),
            'won_revenue'   => (float) ($dealAgg->won_revenue ?? 0),
            'won_count'     => (int) ($dealAgg->won_count ?? 0),
            'rotting_count' => (int) ($dealAgg->rotting_count ?? 0),
        ];

        $accounts = CrmAccount::visibleTo($user)->orderBy('name')->limit(100)->get();
        $owners = User::activeChoices(60, array_filter([$user->id, $ownerId]));
        $crmConfig = Setting::crmConfig();

        return view('crm.deals.index', compact(
            'viewMode', 'stages', 'deals', 'dealsByStage', 'summary', 'accounts', 'owners', 'crmConfig'
        ));
    }

    public function show(Request $request, CrmDeal $deal)
    {
        $user = $request->user();
        abort_unless($deal->isAccessibleBy($user), 403, __('مش مسموحلك تشوف الصفقة دي.'));

        $deal->load([
            'account.contacts',
            'contact',
            'stage',
            'owner',
            'treasurySheet',
            'treasuryLine',
            'quotes'     => fn ($q) => $q->visibleTo($user)->with('items')->latest('id'),
            'activities' => fn ($q) => $q->visibleTo($user)->with('assignee')->latest('id'),
            'tickets'    => fn ($q) => $q->visibleTo($user)->with('assignee')->latest('id'),
        ]);

        $stages = CrmStage::orderBy('sort_order')->get();
        $owners = User::activeChoices(60, array_filter([$user->id, $deal->owner_id]));
        $products = CrmProduct::where('is_active', true)->orderBy('name')->get();
        $sheets = $request->user()->canAccessTreasury() ? TreasurySheet::orderBy('id')->get() : collect();
        $crmConfig = Setting::crmConfig();

        return view('crm.deals.show', compact('deal', 'stages', 'owners', 'products', 'sheets', 'crmConfig'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'               => 'required|string|max:200',
            'account_id'          => 'nullable|exists:crm_accounts,id',
            'stage_id'            => 'required|exists:crm_stages,id',
            'amount'              => 'required|numeric|min:0|max:999999999.99',
            'currency'            => 'nullable|string|max:12',
            'expected_close_date' => 'nullable|date',
            'source'              => 'nullable|in:' . implode(',', array_keys(CrmLead::SOURCES)),
            'priority'            => 'required|in:' . implode(',', array_keys(CrmDeal::PRIORITIES)),
            'next_step'           => 'nullable|string|max:255',
            'owner_id'            => 'nullable|exists:users,id',
            'notes'               => 'nullable|string|max:2000',
        ]);

        if (!empty($data['account_id'])) {
            $acc = CrmAccount::findOrFail($data['account_id']);
            abort_unless($acc->isAccessibleBy($request->user()), 403);
        }

        $stage = CrmStage::findOrFail($data['stage_id']);
        $crmConfig = Setting::crmConfig();

        $deal = CrmDeal::create([
            'code'                => CrmDeal::nextCode(),
            'title'               => $data['title'],
            'account_id'          => $data['account_id'] ?? null,
            'stage_id'            => $stage->id,
            'owner_id'            => $data['owner_id'] ?? $request->user()->id,
            'amount'              => (float) $data['amount'],
            'currency'            => strtoupper((string) ($data['currency'] ?? $crmConfig['default_currency'])),
            'probability'         => $stage->probability,
            'expected_close_date' => $data['expected_close_date'] ?? null,
            'closed_at'           => ($stage->is_won || $stage->is_lost) ? now() : null,
            'source'              => $data['source'] ?? 'website',
            'priority'            => $data['priority'],
            'next_step'           => $data['next_step'] ?? null,
            'last_activity_at'    => now(),
            'notes'               => $data['notes'] ?? null,
            'created_by'          => $request->user()->id,
        ]);

        ActivityLog::record('crm_deal_saved', null, ['name' => $deal->title]);

        return redirect()->route('crm.deals.show', $deal)
            ->with('success', __('تم إنشاء الصفقة بنجاح'));
    }

    public function update(Request $request, CrmDeal $deal)
    {
        abort_unless($deal->isAccessibleBy($request->user()), 403, __('مش مسموحلك تعدل الصفقة دي.'));

        $data = $request->validate([
            'title'               => 'required|string|max:200',
            'account_id'          => 'nullable|exists:crm_accounts,id',
            'stage_id'            => 'required|exists:crm_stages,id',
            'amount'              => 'required|numeric|min:0|max:999999999.99',
            'probability'         => 'required|integer|min:0|max:100',
            'expected_close_date' => 'nullable|date',
            'priority'            => 'required|in:' . implode(',', array_keys(CrmDeal::PRIORITIES)),
            'lost_reason'         => 'nullable|string|max:255',
            'next_step'           => 'nullable|string|max:255',
            'owner_id'            => 'nullable|exists:users,id',
            'notes'               => 'nullable|string|max:2000',
        ]);

        if (!empty($data['account_id']) && (int) $data['account_id'] !== (int) ($deal->account_id ?? 0)) {
            $acc = CrmAccount::findOrFail($data['account_id']);
            abort_unless($acc->isAccessibleBy($request->user()), 403);
        }

        $stage = CrmStage::findOrFail($data['stage_id']);
        $closedAt = ($stage->is_won || $stage->is_lost) ? ($deal->closed_at ?? now()) : null;

        $deal->update([
            'title'               => $data['title'],
            'account_id'          => $data['account_id'] ?? null,
            'stage_id'            => $stage->id,
            'amount'              => (float) $data['amount'],
            'probability'         => $stage->is_won ? 100 : ($stage->is_lost ? 0 : (int) $data['probability']),
            'expected_close_date' => $data['expected_close_date'] ?? null,
            'closed_at'           => $closedAt,
            'priority'            => $data['priority'],
            'lost_reason'         => $data['lost_reason'] ?? null,
            'next_step'           => $data['next_step'] ?? null,
            'owner_id'            => $data['owner_id'] ?? $deal->owner_id,
            'notes'               => $data['notes'] ?? null,
        ]);

        if ($stage->is_won && $deal->account && $deal->account->account_type === 'prospect') {
            $deal->account->update(['account_type' => 'customer']);
        }

        ActivityLog::record('crm_deal_saved', null, ['name' => $deal->title]);

        return back()->with('success', __('تم تحديث بيانات الصفقة'));
    }

    public function moveStage(Request $request, CrmDeal $deal)
    {
        abort_unless($deal->isAccessibleBy($request->user()), 403, __('مش مسموحلك تعدل الصفقة دي.'));

        $data = $request->validate([
            'stage_id'    => 'required|exists:crm_stages,id',
            'lost_reason' => 'nullable|string|max:255',
        ]);

        $stage = CrmStage::findOrFail($data['stage_id']);

        $deal->update([
            'stage_id'         => $stage->id,
            'probability'      => $stage->probability,
            'closed_at'        => ($stage->is_won || $stage->is_lost) ? now() : null,
            'lost_reason'      => $stage->is_lost ? ($data['lost_reason'] ?? $deal->lost_reason) : $deal->lost_reason,
            'last_activity_at' => now(),
        ]);

        if ($stage->is_won && $deal->account && $deal->account->account_type === 'prospect') {
            $deal->account->update(['account_type' => 'customer']);
        }

        ActivityLog::record('crm_deal_stage_moved', null, ['name' => $deal->title . ' -> ' . $stage->name]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok'          => true,
                'stage_id'    => $stage->id,
                'probability' => $deal->probability,
            ]);
        }

        return back()->with('success', __('تم نقل الصفقة إلى مرحلة: :stage', ['stage' => $stage->display_name]));
    }

    public function postToTreasury(Request $request, CrmDeal $deal)
    {
        abort_unless($deal->isAccessibleBy($request->user()), 403, __('مش مسموحلك تحصل الصفقة دي.'));
        abort_unless($request->user()->canAccessTreasury(), 403);
        abort_if($deal->treasury_line_id !== null, 422, __('تم ترحيل هذه الصفقة للخزنة مسبقاً.'));

        $data = $request->validate([
            'treasury_sheet_id' => 'required|exists:treasury_sheets,id',
            'collected_amount'  => 'required|numeric|min:0.01|max:999999999.99',
            'entry_date'        => 'required|date',
            'notes'             => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request, $deal, $data) {
            $line = TreasuryLine::create([
                'sheet_id'             => $data['treasury_sheet_id'],
                'entry_date'           => $data['entry_date'],
                'sector'               => __('المبيعات والعملاء CRM'),
                'management'           => __('إدارة المبيعات'),
                'department'           => __('تحصيل الصفقات'),
                'responsible_name'     => $deal->owner?->name ?? $request->user()->name,
                'executor_name'        => $request->user()->name,
                'receiver_name'        => __('خزنة الشركة'),
                'document_number'      => $deal->code,
                'incoming_amount'      => round((float) $data['collected_amount'], 2),
                'outgoing_amount'      => 0,
                'nubar_party_label'    => __('إدارة المبيعات CRM'),
                'client_party_label'   => $deal->account?->display_name ?? $deal->title,
                'account_name_label'   => __('تحصيل صفقة') . ': ' . $deal->title,
                'payment_method_label' => __('تحصيل CRM'),
                'notes'                => $data['notes'] ?? $deal->title,
                'created_by'           => $request->user()->id,
            ]);

            $wonStage = CrmStage::where('is_won', true)->first();
            $updateData = [
                'treasury_sheet_id' => $data['treasury_sheet_id'],
                'treasury_line_id'  => $line->id,
                'last_activity_at'  => now(),
            ];
            if ($wonStage && !$deal->stage?->is_won) {
                $updateData['stage_id'] = $wonStage->id;
                $updateData['probability'] = 100;
                $updateData['closed_at'] = now();
            }

            $deal->update($updateData);

            if ($deal->account && $deal->account->account_type === 'prospect') {
                $deal->account->update(['account_type' => 'customer']);
            }
        });

        ActivityLog::record('crm_deal_treasury', null, ['name' => $deal->code]);

        return back()->with('success', __('تم تحصيل الصفقة وترحيل الإيراد إلى يومية الخزنة بنجاح'));
    }

    public function destroy(Request $request, CrmDeal $deal)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || (int) $deal->created_by === (int) $user->id, 403, __('مش مسموحلك تحذف الصفقة دي.'));

        $deal->delete();
        return redirect()->route('crm.deals.index')->with('success', __('تم حذف الصفقة'));
    }

    public function exportCsv(Request $request)
    {
        $user = $request->user();
        return response()->streamDownload(function () use ($user) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Code', 'Title', 'Account', 'Stage', 'Amount', 'Currency', 'Probability %', 'Weighted Amount', 'Expected Close', 'Owner']);
            CrmDeal::visibleTo($user)->with(['account', 'stage', 'owner'])->orderByDesc('id')->chunk(500, function ($deals) use ($out) {
                foreach ($deals as $d) {
                    fputcsv($out, [
                        $d->code, $d->title, $d->account?->display_name, $d->stage?->display_name,
                        $d->amount, $d->currency, $d->probability, $d->weighted_amount,
                        $d->expected_close_date?->format('Y-m-d'), $d->owner?->name,
                    ]);
                }
            });
            fclose($out);
        }, 'crm-deals-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
