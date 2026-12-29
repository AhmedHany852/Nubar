<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HrEmployee;
use App\Models\Setting;
use App\Models\TreasuryCustody;
use App\Models\TreasuryCustodySettlement;
use App\Models\TreasuryLine;
use App\Models\TreasuryOption;
use App\Models\TreasurySectorLeader;
use App\Models\TreasurySheet;
use App\Models\User;
use App\Services\TreasuryExcelService;
use App\Services\TreasuryFieldValidator;
use App\Services\UserDirectoryRegistrar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Manages sub-treasury and employee petty-cash custodies (issue, partial/full expense settlement, cash return, and balance ledger).
 */
class TreasuryCustodyController extends Controller
{
    public function index(Request $request)
    {
        $sheets = TreasurySheet::with(['custodian', 'parentSheet', 'sectorHead'])
            ->orderByRaw("CASE WHEN sheet_type = 'main' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();
        $mainSheets = $sheets->where('sheet_type', '!=', TreasurySheet::TYPE_SUB)->values();
        $subSheets = $sheets->where('sheet_type', TreasurySheet::TYPE_SUB)->values();
        $employees = HrEmployee::with('department')->orderBy('name')->get(['id', 'user_id', 'department_id', 'employee_code', 'name', 'name_en', 'status']);
        $hasUserTitle = User::hasJobTitleColumn();
        $userCols = $hasUserTitle ? ['id', 'name', 'job_title', 'email'] : ['id', 'name', 'email'];
        $users = User::with('hrEmployee')->where('is_active', true)->orderBy('name')->get($userCols);

        $sectorLeaders = TreasurySectorLeader::with('headUser')->orderBy('sector_name')->get();
        $leadersByKey = [];
        $sectorLeadersMap = [];
        foreach ($sectorLeaders as $sl) {
            $key = mb_strtolower(trim($sl->sector_name), 'UTF-8');
            $leadersByKey[$key] = $sl;
            $sectorLeadersMap[$key] = [
                'sector'           => $sl->sector_name,
                'head_user_id'     => $sl->head_user_id ? (string) $sl->head_user_id : '',
                'head_name'        => $sl->display_head_name,
                'manager_user_ids' => array_values(array_map('strval', $sl->manager_user_ids ?? [])),
                'managers_text'    => $sl->managers_display,
            ];
        }

        $leaderSectorByUserId = $sectorLeaders
            ->filter(fn ($sl) => $sl->head_user_id)
            ->keyBy(fn ($sl) => (int) $sl->head_user_id);

        $usersMetaMap = [];
        foreach ($users as $u) {
            $title = $u->resolved_job_title;
            $usersMetaMap[(string) $u->id] = [
                'id'       => (string) $u->id,
                'name'     => (string) $u->name,
                'title'    => $title,
                'label'    => $title !== '' ? ($u->name . ' — ' . $title) : (string) $u->name,
                'sector'   => (string) ($leaderSectorByUserId->get((int) $u->id)?->sector_name ?? ''),
                'edit_url' => route('admin.users.edit', $u),
            ];
        }

        $subSheetRoutingMap = [];
        foreach ($sheets as $sh) {
            $routing = $sh->resolveEffectiveSectorRouting($leadersByKey);
            $subSheetRoutingMap[(string) $sh->id] = [
                'sector'           => $routing['sector'],
                'head_user_id'     => $routing['head_user_id'] ? (string) $routing['head_user_id'] : '',
                'head_name'        => $routing['head_name'],
                'manager_user_ids' => array_values(array_map('strval', $routing['manager_user_ids'])),
                'managers_text'    => $routing['managers_text'],
            ];
        }

        $statusFilter = (string) $request->query('status', '');
        $holderTypeFilter = (string) $request->query('holder_type', '');
        $sheetFilter = $request->query('source_sheet_id');
        $sectorFilter = trim((string) $request->query('sector', ''));
        $leaderFilter = trim((string) $request->query('leader', ''));
        $search = trim((string) $request->query('q', ''));
        $tab = (string) $request->query('tab', 'all');
        if ($tab === 'custodies') {
            $tab = 'all';
        }
        if (!in_array($tab, ['all', 'open', 'settled', 'balances', 'sectors'], true)) {
            $tab = 'all';
        }

        $hasAcceptance = TreasuryCustody::hasAcceptanceColumns();
        $acceptanceFilter = (string) $request->query('acceptance', '');

        $query = TreasuryCustody::query()
            ->with(['sourceSheet', 'targetSheet', 'employee.department', 'holderUser', 'sectorHead', 'acceptedBy', 'rejectedBy', 'creator', 'settlements.targetSheet', 'settlements.creator'])
            ->when($holderTypeFilter !== '', fn ($q) => $q->where('holder_type', $holderTypeFilter))
            ->when($sheetFilter, fn ($q) => $q->where(function ($w) use ($sheetFilter) {
                $w->where('source_sheet_id', $sheetFilter)->orWhere('target_sheet_id', $sheetFilter);
            }))
            ->when($sectorFilter !== '', fn ($q) => $q->where('sector', $sectorFilter))
            ->when($leaderFilter !== '', function ($q) use ($leaderFilter) {
                $term = '%' . addcslashes($leaderFilter, '%_\\') . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('sector_head_name', 'like', $term)
                        ->orWhere('sector_managers', 'like', $term);
                });
            })
            ->when($hasAcceptance && in_array($acceptanceFilter, [TreasuryCustody::ACCEPT_PENDING, TreasuryCustody::ACCEPT_ACCEPTED, TreasuryCustody::ACCEPT_REJECTED], true),
                fn ($q) => $q->where('acceptance_status', $acceptanceFilter))
            ->when($tab === 'open', function ($q) use ($hasAcceptance) {
                $q->where('remaining_amount', '>', 0);
                if ($hasAcceptance) {
                    $q->where('acceptance_status', '!=', TreasuryCustody::ACCEPT_REJECTED);
                }
            })
            ->when($tab === 'settled', function ($q) use ($hasAcceptance) {
                $q->where('remaining_amount', '<=', 0);
                if ($hasAcceptance) {
                    $q->where('acceptance_status', '!=', TreasuryCustody::ACCEPT_REJECTED);
                }
            })
            ->when($statusFilter === 'active', function ($q) use ($hasAcceptance) {
                $q->where('remaining_amount', '>', 0);
                if ($hasAcceptance) {
                    $q->where('acceptance_status', '!=', TreasuryCustody::ACCEPT_REJECTED);
                }
            })
            ->when(in_array($statusFilter, [TreasuryCustody::STATUS_OPEN, TreasuryCustody::STATUS_PARTIAL, TreasuryCustody::STATUS_SETTLED, TreasuryCustody::STATUS_REJECTED], true), fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('custody_code', 'like', $term)
                        ->orWhere('holder_name', 'like', $term)
                        ->orWhere('sector', 'like', $term)
                        ->orWhere('sector_head_name', 'like', $term)
                        ->orWhere('sector_managers', 'like', $term)
                        ->orWhere('purpose', 'like', $term)
                        ->orWhere('notes', 'like', $term);
                });
            });

        $custodies = $query->orderByRaw('CASE WHEN remaining_amount > 0 THEN 0 ELSE 1 END')
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        $allRawForStats = TreasuryCustody::with(['sourceSheet', 'targetSheet', 'employee', 'sectorHead'])->get();
        $allForStats = $hasAcceptance
            ? $allRawForStats->filter(fn (TreasuryCustody $c) => !$c->isRejected())->values()
            : $allRawForStats;
        $pendingAcceptanceCount = $hasAcceptance ? $allRawForStats->filter(fn (TreasuryCustody $c) => $c->isPendingAcceptance())->count() : 0;
        $rejectedAcceptanceCount = $hasAcceptance ? $allRawForStats->filter(fn (TreasuryCustody $c) => $c->isRejected())->count() : 0;
        $myPendingCount = TreasuryCustody::pendingCountForUser($request->user());

        $sectorOptions = TreasuryOption::active()->category('sector')->pluck('label')
            ->merge($sectorLeaders->pluck('sector_name'))
            ->merge($sheets->pluck('sector'))
            ->merge($allForStats->pluck('sector'))
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique(fn ($s) => mb_strtolower($s, 'UTF-8'))
            ->values();

        $responsibleOptions = $sectorLeaders->pluck('display_head_name')
            ->merge($sheets->map(fn ($sh) => $sh->sector_head_name ?: $sh->sectorHead?->name))
            ->merge($allForStats->map(fn ($c) => $c->display_sector_head_name))
            ->map(fn ($n) => trim((string) $n))
            ->filter()
            ->unique(fn ($n) => mb_strtolower($n, 'UTF-8'))
            ->sort()
            ->values();

        $toSettlePayload = static fn (TreasuryCustody $c): array => [
            'id'              => $c->id,
            'code'            => $c->custody_code,
            'holder'          => $c->display_holder_name,
            'holder_type'     => $c->holder_type,
            'source_sheet_id' => $c->source_sheet_id,
            'source_sheet'    => $c->sourceSheet?->display_title,
            'issued'          => number_format((float) $c->issued_amount, 2, '.', ''),
            'settled'         => number_format((float) $c->settled_expenses_amount + (float) $c->returned_cash_amount, 2, '.', ''),
            'remaining'       => round((float) $c->remaining_amount, 2),
            'remaining_fmt'   => number_format((float) $c->remaining_amount, 2, '.', ''),
            'action'          => route('treasury.custodies.settle', $c),
        ];

        $allBalances = $allForStats
            ->groupBy(function (TreasuryCustody $c) {
                if ($c->holder_type === TreasuryCustody::HOLDER_SHEET && $c->target_sheet_id) {
                    return 'sheet:' . $c->target_sheet_id;
                }
                if ($c->employee_id) {
                    return 'emp:' . $c->employee_id;
                }
                if ($c->holder_user_id) {
                    return 'usr:' . $c->holder_user_id;
                }
                return 'name:' . mb_strtolower(trim($c->holder_name), 'UTF-8');
            })
            ->map(function ($group) use ($toSettlePayload) {
                /** @var TreasuryCustody $first */
                $first = $group->first();
                $openItems = $group->filter(fn (TreasuryCustody $c) => (float) $c->remaining_amount > 0)->sortByDesc('id')->values();
                $totalExpenses = (float) $group->sum('settled_expenses_amount');
                $totalReturned = (float) $group->sum('returned_cash_amount');

                return (object) [
                    'holder_type'       => $first->holder_type,
                    'holder_name'       => $first->display_holder_name,
                    'sector'            => $first->sector,
                    'sector_head_name'  => $first->display_sector_head_name,
                    'sector_managers'   => $first->sector_managers_text,
                    'custodies_count'   => $group->count(),
                    'open_count'        => $openItems->count(),
                    'settled_count'     => $group->count() - $openItems->count(),
                    'total_issued'      => (float) $group->sum('issued_amount'),
                    'total_expenses'    => $totalExpenses,
                    'total_returned'    => $totalReturned,
                    'total_settled'     => $totalExpenses + $totalReturned,
                    'remaining_balance' => (float) $group->sum('remaining_amount'),
                    'first_open'        => $openItems->isNotEmpty() ? $toSettlePayload($openItems->first()) : null,
                ];
            })
            ->sortByDesc('remaining_balance')
            ->values();

        $activeHolders = $allBalances->filter(fn ($row) => $row->remaining_balance > 0)->values();

        $sectorSummary = $allForStats
            ->filter(fn (TreasuryCustody $c) => $c->routed_through_sector || filled($c->display_sector_head_name) || filled($c->sector))
            ->groupBy(function (TreasuryCustody $c) {
                $head = mb_strtolower($c->display_sector_head_name, 'UTF-8');
                $sector = mb_strtolower(trim((string) $c->sector), 'UTF-8');
                return $head !== '' ? 'head:' . $head : 'sector:' . $sector;
            })
            ->map(function ($group) {
                /** @var TreasuryCustody $first */
                $first = $group->first();
                $sectors = $group->pluck('sector')->map(fn ($s) => trim((string) $s))->filter()->unique()->values()->all();
                $subNames = $group
                    ->filter(fn (TreasuryCustody $c) => $c->holder_type === TreasuryCustody::HOLDER_SHEET)
                    ->map(fn (TreasuryCustody $c) => $c->display_holder_name)
                    ->unique()
                    ->values()
                    ->all();
                $openCount = $group->where('remaining_amount', '>', 0)->count();
                $totalSettled = (float) $group->sum('settled_expenses_amount') + (float) $group->sum('returned_cash_amount');
                $headName = $first->display_sector_head_name;

                return (object) [
                    'sector'            => !empty($sectors) ? implode('، ', $sectors) : __('غير محدد'),
                    'sector_raw'        => (string) ($sectors[0] ?? ''),
                    'head_name'         => $headName,
                    'sub_sheets_count'  => count($subNames),
                    'sub_sheets_text'   => implode('، ', $subNames),
                    'custodies_count'   => $group->count(),
                    'open_count'        => $openCount,
                    'total_issued'      => (float) $group->sum('issued_amount'),
                    'total_settled'     => $totalSettled,
                    'remaining_balance' => (float) $group->sum('remaining_amount'),
                ];
            })
            ->sortByDesc('remaining_balance')
            ->values();

        $kpis = [
            'active_count'     => $allForStats->where('remaining_amount', '>', 0)->count(),
            'active_total'     => (float) $allForStats->where('remaining_amount', '>', 0)->sum('remaining_amount'),
            'holders_count'    => $activeHolders->count(),
            'settled_count'    => $allForStats->where('remaining_amount', '<=', 0)->count(),
            'settled_total'    => (float) $allForStats->sum('settled_expenses_amount') + (float) $allForStats->sum('returned_cash_amount'),
            'pending_count'    => $pendingAcceptanceCount,
            'rejected_count'   => $rejectedAcceptanceCount,
            'my_pending_count' => $myPendingCount,
        ];

        $tabCounts = [
            'all'      => $allRawForStats->count(),
            'open'     => $kpis['active_count'],
            'settled'  => $kpis['settled_count'],
            'balances' => $allBalances->count(),
            'sectors'  => $sectorSummary->count(),
        ];

        $balancesSummary = $allBalances
            ->filter(function ($row) use ($holderTypeFilter, $sectorFilter, $leaderFilter, $search) {
                if ($holderTypeFilter !== '' && $row->holder_type !== $holderTypeFilter) {
                    return false;
                }
                if ($sectorFilter !== '' && (string) ($row->sector ?? '') !== $sectorFilter) {
                    return false;
                }
                if ($leaderFilter !== '') {
                    $hay = ($row->sector_head_name ?? '') . ' ' . ($row->sector_managers ?? '');
                    if (mb_stripos($hay, $leaderFilter, 0, 'UTF-8') === false) {
                        return false;
                    }
                }
                if ($search !== '') {
                    $hay = $row->holder_name . ' ' . ($row->sector ?? '') . ' ' . ($row->sector_head_name ?? '') . ' ' . ($row->sector_managers ?? '');
                    if (mb_stripos($hay, $search, 0, 'UTF-8') === false) {
                        return false;
                    }
                }
                return true;
            })
            ->values();

        $openCustodyOptions = $allForStats
            ->filter(fn (TreasuryCustody $c) => (float) $c->remaining_amount > 0 && (!$hasAcceptance || $c->isAccepted()))
            ->sortByDesc('id')
            ->values()
            ->map($toSettlePayload);

        return view('treasury.custodies', [
            'sheets'             => $sheets,
            'mainSheets'         => $mainSheets,
            'subSheets'          => $subSheets,
            'employees'          => $employees,
            'users'              => $users,
            'usersMetaMap'       => $usersMetaMap,
            'sectorLeaders'      => $sectorLeaders,
            'sectorOptions'      => $sectorOptions,
            'responsibleOptions' => $responsibleOptions,
            'sectorLeadersMap'   => $sectorLeadersMap,
            'subSheetRoutingMap' => $subSheetRoutingMap,
            'sectorSummary'      => $sectorSummary,
            'custodies'          => $custodies,
            'openCustodyOptions' => $openCustodyOptions,
            'activeHolders'      => $activeHolders,
            'kpis'               => $kpis,
            'tabCounts'          => $tabCounts,
            'balancesSummary'    => $balancesSummary,
            'tab'                => $tab,
            'statusFilter'       => $statusFilter,
            'acceptanceFilter'   => $acceptanceFilter,
            'hasAcceptance'      => $hasAcceptance,
            'holderTypeFilter'   => $holderTypeFilter,
            'sheetFilter'        => $sheetFilter,
            'sectorFilter'       => $sectorFilter,
            'leaderFilter'       => $leaderFilter,
            'search'             => $search,
        ]);
    }

    public function responsibleReport(Request $request)
    {
        $selectedLeader = trim((string) $request->query('leader', ''));
        $sectorFilter = trim((string) $request->query('sector', ''));
        $statusFilter = (string) $request->query('status', 'all');
        $dateFrom = trim((string) $request->query('from', ''));
        $dateTo = trim((string) $request->query('to', ''));

        $sectorLeaders = TreasurySectorLeader::with('headUser')->orderBy('sector_name')->get();
        $sheets = TreasurySheet::with('sectorHead')->orderBy('id')->get();
        $allCustodies = TreasuryCustody::with('sectorHead')->get(['id', 'sector', 'sector_head_user_id', 'sector_head_name']);

        $responsibleOptions = $sectorLeaders->pluck('display_head_name')
            ->merge($sheets->map(fn ($sh) => $sh->sector_head_name ?: $sh->sectorHead?->name))
            ->merge($allCustodies->map(fn ($c) => $c->display_sector_head_name))
            ->map(fn ($n) => trim((string) $n))
            ->filter()
            ->unique(fn ($n) => mb_strtolower($n, 'UTF-8'))
            ->sort()
            ->values();

        $sectorOptions = TreasuryOption::active()->category('sector')->pluck('label')
            ->merge($sectorLeaders->pluck('sector_name'))
            ->merge($sheets->pluck('sector'))
            ->merge($allCustodies->pluck('sector'))
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique(fn ($s) => mb_strtolower($s, 'UTF-8'))
            ->values();

        $query = TreasuryCustody::query()
            ->with(['sourceSheet', 'targetSheet', 'employee', 'sectorHead', 'acceptedBy', 'rejectedBy', 'settlements.targetSheet', 'settlements.creator'])
            ->where(function ($w) {
                $w->where('routed_through_sector', true)
                    ->orWhereNotNull('sector_head_name')
                    ->orWhereNotNull('sector_head_user_id')
                    ->orWhereNotNull('sector');
            })
            ->when(TreasuryCustody::hasAcceptanceColumns(), fn ($q) => $q->where('acceptance_status', '!=', TreasuryCustody::ACCEPT_REJECTED))
            ->when($selectedLeader !== '', function ($q) use ($selectedLeader) {
                $term = '%' . addcslashes($selectedLeader, '%_\\') . '%';
                $hasUserTitle = User::hasJobTitleColumn();
                $q->where(function ($w) use ($term, $hasUserTitle) {
                    $w->where('sector_head_name', 'like', $term)
                        ->orWhere('sector_managers', 'like', $term)
                        ->orWhereHas('sectorHead', function ($u) use ($term, $hasUserTitle) {
                            $u->where('name', 'like', $term);
                            if ($hasUserTitle) {
                                $u->orWhere('job_title', 'like', $term);
                            }
                        });
                });
            })
            ->when($sectorFilter !== '', fn ($q) => $q->where('sector', $sectorFilter))
            ->when($statusFilter === 'open', fn ($q) => $q->where('remaining_amount', '>', 0))
            ->when($statusFilter === 'settled', fn ($q) => $q->where('remaining_amount', '<=', 0))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('issued_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('issued_date', '<=', $dateTo))
            ->orderByRaw('CASE WHEN remaining_amount > 0 THEN 0 ELSE 1 END')
            ->orderByDesc('issued_date')
            ->orderByDesc('id');

        $custodies = $query->get();

        $kpis = [
            'count'          => $custodies->count(),
            'open_count'     => $custodies->where('remaining_amount', '>', 0)->count(),
            'settled_count'  => $custodies->where('remaining_amount', '<=', 0)->count(),
            'total_issued'   => (float) $custodies->sum('issued_amount'),
            'total_expenses' => (float) $custodies->sum('settled_expenses_amount'),
            'total_returned' => (float) $custodies->sum('returned_cash_amount'),
            'total_settled'  => (float) $custodies->sum('settled_expenses_amount') + (float) $custodies->sum('returned_cash_amount'),
            'total_remaining'=> (float) $custodies->sum('remaining_amount'),
        ];

        $bySubSheet = $custodies
            ->groupBy(fn (TreasuryCustody $c) => $c->display_holder_name)
            ->map(function ($group, $name) {
                return (object) [
                    'name'      => $name,
                    'count'     => $group->count(),
                    'open'      => $group->where('remaining_amount', '>', 0)->count(),
                    'issued'    => (float) $group->sum('issued_amount'),
                    'settled'   => (float) $group->sum('settled_expenses_amount') + (float) $group->sum('returned_cash_amount'),
                    'remaining' => (float) $group->sum('remaining_amount'),
                ];
            })
            ->sortByDesc('remaining')
            ->values();

        return view('treasury.custody_responsible_report', [
            'selectedLeader'     => $selectedLeader,
            'sectorFilter'       => $sectorFilter,
            'statusFilter'       => $statusFilter,
            'dateFrom'           => $dateFrom,
            'dateTo'             => $dateTo,
            'responsibleOptions' => $responsibleOptions,
            'sectorOptions'      => $sectorOptions,
            'custodies'          => $custodies,
            'kpis'               => $kpis,
            'bySubSheet'         => $bySubSheet,
        ]);
    }

    public function export(Request $request, TreasuryExcelService $excel)
    {
        $statusFilter = (string) $request->query('status', '');
        $holderTypeFilter = (string) $request->query('holder_type', '');
        $sheetFilter = $request->query('source_sheet_id');
        $sectorFilter = trim((string) $request->query('sector', ''));
        $leaderFilter = trim((string) $request->query('leader', ''));
        $dateFrom = trim((string) $request->query('from', ''));
        $dateTo = trim((string) $request->query('to', ''));
        $search = trim((string) $request->query('q', ''));
        $tab = (string) $request->query('tab', 'all');

        $custodies = TreasuryCustody::query()
            ->with(['sourceSheet', 'targetSheet', 'employee', 'sectorHead'])
            ->when($holderTypeFilter !== '', fn ($q) => $q->where('holder_type', $holderTypeFilter))
            ->when($sheetFilter, fn ($q) => $q->where(function ($w) use ($sheetFilter) {
                $w->where('source_sheet_id', $sheetFilter)->orWhere('target_sheet_id', $sheetFilter);
            }))
            ->when($sectorFilter !== '', fn ($q) => $q->where('sector', $sectorFilter))
            ->when($leaderFilter !== '', function ($q) use ($leaderFilter) {
                $term = '%' . addcslashes($leaderFilter, '%_\\') . '%';
                $hasUserTitle = User::hasJobTitleColumn();
                $q->where(function ($w) use ($term, $hasUserTitle) {
                    $w->where('sector_head_name', 'like', $term)
                        ->orWhere('sector_managers', 'like', $term)
                        ->orWhereHas('sectorHead', function ($u) use ($term, $hasUserTitle) {
                            $u->where('name', 'like', $term);
                            if ($hasUserTitle) {
                                $u->orWhere('job_title', 'like', $term);
                            }
                        });
                });
            })
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('issued_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('issued_date', '<=', $dateTo))
            ->when($tab === 'open' || $statusFilter === 'open', fn ($q) => $q->where('remaining_amount', '>', 0))
            ->when($tab === 'settled' || $statusFilter === 'settled', fn ($q) => $q->where('remaining_amount', '<=', 0))
            ->when($statusFilter === 'active', fn ($q) => $q->where('remaining_amount', '>', 0))
            ->when(in_array($statusFilter, [TreasuryCustody::STATUS_PARTIAL], true), fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('custody_code', 'like', $term)
                        ->orWhere('holder_name', 'like', $term)
                        ->orWhere('sector', 'like', $term)
                        ->orWhere('sector_head_name', 'like', $term)
                        ->orWhere('sector_managers', 'like', $term)
                        ->orWhere('purpose', 'like', $term)
                        ->orWhere('notes', 'like', $term);
                });
            })
            ->orderByRaw('CASE WHEN remaining_amount > 0 THEN 0 ELSE 1 END')
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->get();

        $tmp = tempnam(sys_get_temp_dir(), 'custodies_export_') . '.xlsx';
        $excel->exportCustodies($custodies, $tmp);

        ActivityLog::record('treasury_custody_exported', null, ['count' => $custodies->count()]);

        return response()->download($tmp, 'treasury-custodies-' . now()->format('Y-m-d') . '.xlsx')->deleteFileAfterSend(true);
    }

    public function template(TreasuryExcelService $excel)
    {
        $defaultTitle = TreasurySheet::orderByRaw("CASE WHEN sheet_type = 'main' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->value('title');

        $tmp = tempnam(sys_get_temp_dir(), 'custodies_tpl_') . '.xlsx';
        $excel->exportCustodyTemplate($tmp, $defaultTitle);

        return response()->download($tmp, 'custodies-import-template.xlsx')->deleteFileAfterSend(true);
    }

    public function import(
        Request $request,
        TreasuryExcelService $excel,
        TreasuryFieldValidator $validator,
        UserDirectoryRegistrar $userRegistrar
    ) {
        $request->validate([
            'source_sheet_id' => 'nullable|exists:treasury_sheets,id',
            'file'            => 'required|file|extensions:xlsx,csv|max:10240',
        ]);

        $uploaded = $request->file('file');
        $rows = $excel->parseCustodyFile($uploaded->getRealPath(), $uploaded->getClientOriginalExtension());

        if (!$rows) {
            return back()->withErrors(['file' => __('الملف فارغ أو الأعمدة غير مطابقة لنموذج العُهد.')]);
        }

        $parseNum = static function ($raw) use ($validator): float {
            $clean = trim(str_replace([',', ' '], '', $validator->normalizeDigits((string) $raw)));
            return ($clean !== '' && is_numeric($clean)) ? round((float) $clean, 2) : -1.0;
        };

        $parseDate = static function ($raw, ?string $fallback = null) use ($validator): ?string {
            $str = trim($validator->normalizeDigits((string) $raw));
            if ($str === '') {
                return $fallback;
            }
            if (is_numeric($str)) {
                return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $str))->format('Y-m-d');
            }
            return Carbon::parse($str)->format('Y-m-d');
        };

        $prepared = [];
        $errors = [];

        foreach ($rows as $row) {
            $d = $row['data'];
            $rNum = $row['row_number'];

            $holderName = trim((string) ($d['holder_name'] ?? ''));
            if ($holderName === '') {
                $errors[] = __('الصف :row: اسم المستلم / الموظف مطلوب.', ['row' => $rNum]);
                if (count($errors) >= 15) {
                    break;
                }
                continue;
            }

            $amount = $parseNum($d['issued_amount'] ?? '');
            if ($amount <= 0) {
                $errors[] = __('الصف :row: مبلغ العهدة يجب أن يكون أكبر من صفر.', ['row' => $rNum]);
                if (count($errors) >= 15) {
                    break;
                }
                continue;
            }

            try {
                $issuedDate = $parseDate($d['issued_date'] ?? '', now()->toDateString());
                $dueDate = $parseDate($d['due_date'] ?? '', null);
            } catch (\Throwable) {
                $errors[] = __('الصف :row: صيغة التاريخ غير صحيحة.', ['row' => $rNum]);
                if (count($errors) >= 15) {
                    break;
                }
                continue;
            }

            $typeRaw = mb_strtolower(trim((string) ($d['holder_type'] ?? '')), 'UTF-8');
            $typeNorm = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $typeRaw);
            $holderType = in_array($typeNorm, ['sheet', 'sub', 'خزنه فرعيه', 'خزنه', 'فرعيه'], true)
                ? TreasuryCustody::HOLDER_SHEET
                : TreasuryCustody::HOLDER_EMPLOYEE;

            $settledRaw = trim((string) ($d['settled_amount'] ?? ''));
            $settledAmt = $settledRaw === '' ? 0.0 : max(0.0, $parseNum($settledRaw));
            $returnedRaw = trim((string) ($d['returned_amount'] ?? ''));
            $returnedAmt = $returnedRaw === '' ? 0.0 : max(0.0, $parseNum($returnedRaw));

            if ($settledAmt > $amount) {
                $settledAmt = $amount;
            }
            $maxReturn = max(0.0, round($amount - $settledAmt, 2));
            if ($returnedAmt > $maxReturn) {
                $returnedAmt = $maxReturn;
            }

            $prepared[] = [
                'holder_name'     => mb_substr($holderName, 0, 150),
                'holder_type'     => $holderType,
                'source_sheet'    => trim((string) ($d['source_sheet'] ?? '')),
                'sector'          => filled($d['sector'] ?? null) ? mb_substr(trim((string) $d['sector']), 0, 150) : null,
                'sector_head'     => filled($d['sector_head'] ?? null) ? mb_substr(trim((string) $d['sector_head']), 0, 150) : null,
                'sector_managers' => TreasurySectorLeader::parseNamesList($d['sector_managers'] ?? null),
                'issued_date'     => $issuedDate,
                'due_date'        => $dueDate,
                'issued_amount'   => $amount,
                'settled_amount'  => $settledAmt,
                'returned_amount' => $returnedAmt,
                'document_number' => filled($d['document_number'] ?? null) ? mb_substr(trim((string) $d['document_number']), 0, 150) : null,
                'purpose'         => filled($d['purpose'] ?? null) ? mb_substr(trim((string) $d['purpose']), 0, 250) : null,
                'notes'           => filled($d['notes'] ?? null) ? mb_substr(trim((string) $d['notes']), 0, 2000) : null,
            ];
        }

        if ($errors) {
            return back()->withErrors($errors);
        }

        $defaultSheet = $request->filled('source_sheet_id')
            ? TreasurySheet::find($request->input('source_sheet_id'))
            : TreasurySheet::orderByRaw("CASE WHEN sheet_type = 'main' THEN 0 ELSE 1 END")->orderBy('id')->first();

        if (!$defaultSheet) {
            $defaultSheet = TreasurySheet::create([
                'title'           => __('الخزينة الرئيسية'),
                'sheet_type'      => TreasurySheet::TYPE_MAIN,
                'opening_balance' => 0,
                'currency'        => 'EGP',
                'status'          => 'open',
                'created_by'      => $request->user()->id,
            ]);
        }

        $newUsersCount = 0;

        DB::transaction(function () use ($request, $prepared, $defaultSheet, $userRegistrar, &$newUsersCount) {
            $userId = $request->user()->id;
            $actorName = $request->user()->name;
            $userCache = [];
            $sheetCache = [];

            foreach (TreasurySheet::all() as $sh) {
                $sheetCache[mb_strtolower(trim($sh->title), 'UTF-8')] = $sh;
            }

            $resolveSheet = static function (string $title, string $defaultType) use (&$sheetCache, $userId): TreasurySheet {
                $clean = mb_substr(trim($title), 0, 150);
                $key = mb_strtolower($clean, 'UTF-8');
                if (isset($sheetCache[$key])) {
                    return $sheetCache[$key];
                }
                $created = TreasurySheet::create([
                    'title'           => $clean,
                    'sheet_type'      => $defaultType,
                    'opening_balance' => 0,
                    'currency'        => 'EGP',
                    'status'          => 'open',
                    'created_by'      => $userId,
                ]);
                return $sheetCache[$key] = $created;
            };

            foreach ($prepared as $item) {
                $sourceSheet = $item['source_sheet'] !== ''
                    ? $resolveSheet($item['source_sheet'], TreasurySheet::TYPE_MAIN)
                    : $defaultSheet;

                $targetSheet = null;
                $employee = null;
                $holderUserId = null;
                $holderName = $item['holder_name'];

                if ($item['holder_type'] === TreasuryCustody::HOLDER_SHEET) {
                    $targetSheet = $resolveSheet($holderName, TreasurySheet::TYPE_SUB);
                    if ($targetSheet->id === $sourceSheet->id) {
                        $sourceSheet = $defaultSheet->id !== $targetSheet->id ? $defaultSheet : $sourceSheet;
                    }
                    $holderName = $targetSheet->title ?: $targetSheet->display_title;
                    $holderUserId = $targetSheet->custodian_user_id;
                } else {
                    $linkedUser = $userRegistrar->ensureByName($holderName, $userCache, $newUsersCount);
                    $employee = HrEmployee::withTrashed()
                        ->with('department')
                        ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($holderName, 'UTF-8')])
                        ->first();
                    if ($employee && $employee->trashed()) {
                        $employee->restore();
                    }
                    if (!$employee) {
                        $nextCode = 'EMP-' . str_pad((string) ((int) HrEmployee::withTrashed()->max('id') + 1), 4, '0', STR_PAD_LEFT);
                        $employee = HrEmployee::create([
                            'user_id'       => $linkedUser?->id,
                            'employee_code' => $nextCode,
                            'name'          => $holderName,
                            'job_title'     => __('موظف'),
                            'hire_date'     => now()->toDateString(),
                            'contract_type' => 'full_time',
                            'status'        => 'active',
                            'created_by'    => $userId,
                        ]);
                    } elseif ($linkedUser && !$employee->user_id) {
                        $employee->update(['user_id' => $linkedUser->id]);
                    }
                    $holderName = $employee->name;
                    $holderUserId = $employee->user_id ?: $linkedUser?->id;
                }

                $code = TreasuryCustody::generateCode();
                $docNo = $item['document_number'] ?: $code;
                $amount = $item['issued_amount'];

                $sector = $item['sector'];
                $headUserId = null;
                $headName = $item['sector_head'];
                $managerUserIds = [];
                $managersList = $item['sector_managers'];

                if ($item['holder_type'] === TreasuryCustody::HOLDER_SHEET && $targetSheet) {
                    $sheetRouting = $targetSheet->resolveEffectiveSectorRouting();
                    $sector = $sector ?: ($sheetRouting['sector'] ?: null);
                    if (!$headName && $sheetRouting['head_name'] !== '') {
                        $headName = $sheetRouting['head_name'];
                        $headUserId = $sheetRouting['head_user_id'];
                    }
                    if (empty($managersList) && !empty($sheetRouting['managers'])) {
                        $managersList = $sheetRouting['managers'];
                        $managerUserIds = $sheetRouting['manager_user_ids'];
                    }
                }
                if ($sector && (!$headName || empty($managersList))) {
                    $leader = TreasurySectorLeader::findBySector($sector);
                    if ($leader) {
                        if (!$headName && $leader->display_head_name !== '') {
                            $headName = $leader->display_head_name;
                            $headUserId = $leader->head_user_id;
                        }
                        if (empty($managersList) && !empty($leader->managers_list)) {
                            $managersList = $leader->managers_list;
                            $managerUserIds = $leader->manager_user_ids ?? [];
                        }
                    }
                }

                $routedThroughSector = $item['holder_type'] === TreasuryCustody::HOLDER_SHEET
                    && (filled($sector) || filled($headName) || !empty($managersList));

                $custody = TreasuryCustody::create([
                    'custody_code'            => $code,
                    'holder_type'             => $item['holder_type'],
                    'source_sheet_id'         => $sourceSheet->id,
                    'target_sheet_id'         => $targetSheet?->id,
                    'employee_id'             => $employee?->id,
                    'holder_user_id'          => $holderUserId,
                    'holder_name'             => $holderName,
                    'sector'                  => $sector,
                    'sector_head_user_id'     => $headUserId,
                    'sector_head_name'        => $headName,
                    'sector_manager_user_ids' => $managerUserIds ?: null,
                    'sector_managers'         => $managersList ?: null,
                    'routed_through_sector'   => $routedThroughSector,
                    'issued_date'             => $item['issued_date'],
                    'due_date'                => $item['due_date'],
                    'issued_amount'           => $amount,
                    'settled_expenses_amount' => 0,
                    'returned_cash_amount'    => 0,
                    'remaining_amount'        => $amount,
                    'status'                  => TreasuryCustody::STATUS_OPEN,
                    'purpose'                 => $item['purpose'],
                    'notes'                   => $item['notes'],
                    'created_by'              => $userId,
                ]);

                $deptName = $employee?->department?->name ?? __('المالية والخزنة');
                $routingNote = $this->formatRoutingNote($sector, $headName, $managersList);
                $sourceResp = $routedThroughSector && filled($headName) ? $headName : $actorName;

                $sourceLine = $this->createLedgerLine([
                    'sheet_id'         => $sourceSheet->id,
                    'custody_id'       => $custody->id,
                    'entry_date'       => $item['issued_date'],
                    'sector'           => $sector,
                    'department'       => $deptName,
                    'responsible_name' => $sourceResp,
                    'executor_name'    => $actorName,
                    'receiver_name'    => $holderName,
                    'document_number'  => $docNo,
                    'incoming_amount'  => 0,
                    'outgoing_amount'  => $amount,
                    'notes'            => trim(__('صرف عهدة :code إلى :holder', ['code' => $code, 'holder' => $holderName]) . ($routingNote ? ' — ' . $routingNote : '') . ($custody->purpose ? ' — ' . $custody->purpose : '')),
                    'created_by'       => $userId,
                ]);

                $targetLine = null;
                if ($targetSheet && $targetSheet->id !== $sourceSheet->id) {
                    $targetLine = $this->createLedgerLine([
                        'sheet_id'         => $targetSheet->id,
                        'custody_id'       => $custody->id,
                        'entry_date'       => $item['issued_date'],
                        'sector'           => $sector,
                        'department'       => __('المالية والخزنة'),
                        'responsible_name' => $routedThroughSector && filled($headName) ? $headName : ($sourceSheet->title ?: $sourceSheet->display_title),
                        'executor_name'    => $actorName,
                        'receiver_name'    => $holderName,
                        'document_number'  => $docNo,
                        'incoming_amount'  => $amount,
                        'outgoing_amount'  => 0,
                        'notes'            => trim(__('استلام عهدة :code من :source', ['code' => $code, 'source' => $sourceSheet->title ?: $sourceSheet->display_title]) . ($routingNote ? ' — ' . $routingNote : '') . ($custody->purpose ? ' — ' . $custody->purpose : '')),
                        'created_by'       => $userId,
                    ]);
                }

                $custody->update([
                    'issue_source_line_id' => $sourceLine->id,
                    'issue_target_line_id' => $targetLine?->id,
                ]);

                if ($item['settled_amount'] > 0) {
                    TreasuryCustodySettlement::create([
                        'custody_id'      => $custody->id,
                        'settlement_date' => $item['issued_date'],
                        'settlement_type' => TreasuryCustodySettlement::TYPE_EXPENSE,
                        'amount'          => $item['settled_amount'],
                        'document_number' => $docNo,
                        'description'     => __('تسوية مستوردة من Excel'),
                        'created_by'      => $userId,
                    ]);
                }

                if ($item['returned_amount'] > 0) {
                    $retLine = $this->createLedgerLine([
                        'sheet_id'         => $sourceSheet->id,
                        'custody_id'       => $custody->id,
                        'entry_date'       => $item['issued_date'],
                        'department'       => __('المالية والخزنة'),
                        'responsible_name' => $holderName,
                        'executor_name'    => $actorName,
                        'receiver_name'    => $actorName,
                        'document_number'  => $docNo,
                        'incoming_amount'  => $item['returned_amount'],
                        'outgoing_amount'  => 0,
                        'notes'            => __('رد نقدي من عهدة :code (:holder)', ['code' => $code, 'holder' => $holderName]),
                        'created_by'       => $userId,
                    ]);

                    TreasuryCustodySettlement::create([
                        'custody_id'       => $custody->id,
                        'settlement_date'  => $item['issued_date'],
                        'settlement_type'  => TreasuryCustodySettlement::TYPE_CASH_RETURN,
                        'amount'           => $item['returned_amount'],
                        'target_sheet_id'  => $sourceSheet->id,
                        'document_number'  => $docNo,
                        'description'      => __('رد نقدي مستورد من Excel'),
                        'treasury_line_id' => $retLine->id,
                        'created_by'       => $userId,
                    ]);
                }

                if ($item['settled_amount'] > 0 || $item['returned_amount'] > 0) {
                    $custody->recalculateTotals();
                }
            }
        });

        ActivityLog::record('treasury_custody_imported', null, [
            'count'     => count($prepared),
            'new_users' => $newUsersCount,
        ]);

        $msg = __('تم استيراد :count عهدة بنجاح.', ['count' => count($prepared)]);
        if ($newUsersCount > 0) {
            $msg .= ' ' . __('وتم تسجيل :users مستخدم جديد.', ['users' => $newUsersCount]);
        }

        return back()->with('success', $msg);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'holder_type'             => ['required', Rule::in([TreasuryCustody::HOLDER_EMPLOYEE, TreasuryCustody::HOLDER_SHEET])],
            'source_sheet_id'         => 'required|exists:treasury_sheets,id',
            'target_sheet_id'         => 'nullable|exists:treasury_sheets,id|different:source_sheet_id',
            'employee_id'             => 'nullable|exists:hr_employees,id',
            'holder_user_id'          => 'nullable|exists:users,id',
            'holder_name'             => 'nullable|string|max:150',
            'sector'                  => 'nullable|string|max:150',
            'sector_head_user_id'     => 'nullable|exists:users,id',
            'sector_head_name'        => 'nullable|string|max:150',
            'sector_manager_user_ids' => 'nullable|array',
            'sector_manager_user_ids.*' => 'exists:users,id',
            'sector_managers_text'    => 'nullable|string|max:1000',
            'issued_date'             => 'required|date',
            'due_date'                => 'nullable|date|after_or_equal:issued_date',
            'amount'                  => 'required|numeric|min:0.01|max:999999999999.99',
            'document_number'         => 'nullable|string|max:150',
            'purpose'                 => 'nullable|string|max:250',
            'notes'                   => 'nullable|string|max:2000',
        ]);

        $sourceSheet = TreasurySheet::findOrFail($data['source_sheet_id']);
        $targetSheet = null;
        $employee = null;
        $holderUser = null;

        if ($data['holder_type'] === TreasuryCustody::HOLDER_SHEET) {
            if (empty($data['target_sheet_id'])) {
                throw ValidationException::withMessages([
                    'target_sheet_id' => [__('يجب اختيار الخزنة الفرعية المستلمة للعهدة.')],
                ]);
            }
            $targetSheet = TreasurySheet::with('sectorHead')->findOrFail($data['target_sheet_id']);
            $holderName = $targetSheet->title ?: $targetSheet->display_title;
            $holderUserId = $targetSheet->custodian_user_id;
        } else {
            if (!empty($data['employee_id'])) {
                $employee = HrEmployee::with('department')->findOrFail($data['employee_id']);
                $holderName = $employee->name;
                $holderUserId = $employee->user_id;
            } elseif (!empty($data['holder_user_id'])) {
                $holderUser = User::findOrFail($data['holder_user_id']);
                $holderName = $holderUser->name;
                $holderUserId = $holderUser->id;
            } elseif (filled($data['holder_name'] ?? null)) {
                $holderName = trim((string) $data['holder_name']);
                $linkedUser = app(UserDirectoryRegistrar::class)->ensureByName($holderName);
                $employee = HrEmployee::with('department')
                    ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($holderName, 'UTF-8')])
                    ->first();
                if (!$employee) {
                    $nextCode = 'EMP-' . str_pad((string) ((int) HrEmployee::withTrashed()->max('id') + 1), 4, '0', STR_PAD_LEFT);
                    $employee = HrEmployee::create([
                        'user_id'       => $linkedUser?->id,
                        'employee_code' => $nextCode,
                        'name'          => $holderName,
                        'job_title'     => __('موظف'),
                        'hire_date'     => now()->toDateString(),
                        'contract_type' => 'full_time',
                        'status'        => 'active',
                        'created_by'    => $request->user()->id,
                    ]);
                    ActivityLog::record('hr_employee_created', $employee);
                } elseif ($linkedUser && !$employee->user_id) {
                    $employee->update(['user_id' => $linkedUser->id]);
                }
                $holderName = $employee->name;
                $holderUserId = $employee->user_id ?: $linkedUser?->id;
            } else {
                throw ValidationException::withMessages([
                    'employee_id' => [__('يجب اختيار الموظف أو كتابة اسم مستلم العهدة.')],
                ]);
            }
        }

        // Resolve sector head & managers routing (primarily for sub-treasury custodies)
        $sector = filled($data['sector'] ?? null) ? trim((string) $data['sector']) : null;
        $headUserId = !empty($data['sector_head_user_id']) ? (int) $data['sector_head_user_id'] : null;
        $headName = filled($data['sector_head_name'] ?? null) ? trim((string) $data['sector_head_name']) : null;
        if ($headUserId) {
            $headUser = User::with('hrEmployee')->find($headUserId);
            if ($headUser) {
                if (!$headName) {
                    $headName = $headUser->display_label_with_title;
                } else {
                    $extracted = User::extractTitleFromLabel($headName, (string) $headUser->name);
                    if ($extracted !== '' && User::hasJobTitleColumn() && !filled($headUser->job_title)) {
                        $headUser->job_title = mb_substr($extracted, 0, 150);
                        $headUser->save();
                        User::clearDirectoryCache();
                    }
                    if ($extracted !== '' && mb_strtolower($headName, 'UTF-8') === mb_strtolower($extracted, 'UTF-8')) {
                        $headName = $headUser->name . ' — ' . $extracted;
                    }
                }
            }
        }

        $managerUserIds = [];
        $managersList = [];

        if ($data['holder_type'] === TreasuryCustody::HOLDER_SHEET && $targetSheet) {
            $sheetRouting = $targetSheet->resolveEffectiveSectorRouting();
            if (!$sector && $sheetRouting['sector'] !== '') {
                $sector = $sheetRouting['sector'];
            }
            if (!$headUserId && !$headName && $sheetRouting['head_name'] !== '') {
                $headUserId = $sheetRouting['head_user_id'];
                $headName = $sheetRouting['head_name'];
            }
        }

        if ($sector && !$headName) {
            $leader = TreasurySectorLeader::findBySector($sector);
            if ($leader && $leader->display_head_name !== '') {
                $headUserId = $leader->head_user_id;
                $headName = $leader->display_head_name;
            }
        }

        $routedThroughSector = ($data['holder_type'] === TreasuryCustody::HOLDER_SHEET && (filled($sector) || filled($headName)))
            || filled($headName);

        $amount = round((float) $data['amount'], 2);

        $custody = DB::transaction(function () use (
            $request,
            $data,
            $sourceSheet,
            $targetSheet,
            $employee,
            $holderUserId,
            $holderName,
            $amount,
            $sector,
            $headUserId,
            $headName,
            $managerUserIds,
            $managersList,
            $routedThroughSector
        ) {
            $code = TreasuryCustody::generateCode();
            $docNo = filled($data['document_number'] ?? null) ? trim((string) $data['document_number']) : $code;

            $hasAcceptance = TreasuryCustody::hasAcceptanceColumns();

            $createData = [
                'custody_code'            => $code,
                'holder_type'             => $data['holder_type'],
                'source_sheet_id'         => $sourceSheet->id,
                'target_sheet_id'         => $targetSheet?->id,
                'employee_id'             => $employee?->id,
                'holder_user_id'          => $holderUserId,
                'holder_name'             => $holderName,
                'sector'                  => $sector,
                'sector_head_user_id'     => $headUserId,
                'sector_head_name'        => $headName,
                'sector_manager_user_ids' => $managerUserIds ?: null,
                'sector_managers'         => $managersList ?: null,
                'routed_through_sector'   => $routedThroughSector,
                'issued_date'             => $data['issued_date'],
                'due_date'                => $data['due_date'] ?? null,
                'issued_amount'           => $amount,
                'settled_expenses_amount' => 0,
                'returned_cash_amount'    => 0,
                'remaining_amount'        => $amount,
                'status'                  => TreasuryCustody::STATUS_OPEN,
                'purpose'                 => filled($data['purpose'] ?? null) ? trim((string) $data['purpose']) : null,
                'notes'                   => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'created_by'              => $request->user()->id,
            ];

            if ($hasAcceptance) {
                $createData['acceptance_status'] = TreasuryCustody::ACCEPT_PENDING;
            }

            $custody = TreasuryCustody::create($createData);

            $deptName = $employee?->department?->name ?? __('المالية والخزنة');
            $routingNote = $this->formatRoutingNote($sector, $headName, $managersList);
            $sourceResp = $routedThroughSector && filled($headName) ? $headName : $request->user()->name;
            $pendingSuffix = $hasAcceptance ? ' — ' . __('بانتظار قبول واستلام :holder', ['holder' => $holderName]) : '';

            $sourceLine = $this->createLedgerLine([
                'sheet_id'         => $sourceSheet->id,
                'custody_id'       => $custody->id,
                'entry_date'       => $data['issued_date'],
                'sector'           => $sector,
                'department'       => $deptName,
                'responsible_name' => $sourceResp,
                'executor_name'    => $request->user()->name,
                'receiver_name'    => $holderName,
                'document_number'  => $docNo,
                'incoming_amount'  => 0,
                'outgoing_amount'  => $amount,
                'notes'            => trim(__('صرف عهدة :code إلى :holder', ['code' => $code, 'holder' => $holderName]) . ($routingNote ? ' — ' . $routingNote : '') . ($custody->purpose ? ' — ' . $custody->purpose : '') . $pendingSuffix),
                'created_by'       => $request->user()->id,
            ]);

            $targetLine = null;
            // Incoming line on sub-treasury is only created once the receiving employee ACCEPTS the custody
            if ($targetSheet && !$hasAcceptance) {
                $targetLine = $this->createLedgerLine([
                    'sheet_id'         => $targetSheet->id,
                    'custody_id'       => $custody->id,
                    'entry_date'       => $data['issued_date'],
                    'sector'           => $sector,
                    'department'       => __('المالية والخزنة'),
                    'responsible_name' => $routedThroughSector && filled($headName) ? $headName : ($sourceSheet->title ?: $sourceSheet->display_title),
                    'executor_name'    => $request->user()->name,
                    'receiver_name'    => $holderName,
                    'document_number'  => $docNo,
                    'incoming_amount'  => $amount,
                    'outgoing_amount'  => 0,
                    'notes'            => trim(__('استلام عهدة :code من :source', ['code' => $code, 'source' => $sourceSheet->title ?: $sourceSheet->display_title]) . ($routingNote ? ' — ' . $routingNote : '') . ($custody->purpose ? ' — ' . $custody->purpose : '')),
                    'created_by'       => $request->user()->id,
                ]);
            }

            $custody->update([
                'issue_source_line_id' => $sourceLine->id,
                'issue_target_line_id' => $targetLine?->id,
            ]);

            return $custody;
        });

        ActivityLog::record('treasury_custody_issued', $custody, [
            'name'        => $custody->custody_code . ' — ' . $custody->holder_name,
            'amount'      => $amount,
            'sector'      => $sector,
            'sector_head' => $headName,
        ]);

        if (TreasuryCustody::hasAcceptanceColumns()) {
            return back()->with('success', __('تم صرف العهدة :code وهي الآن بانتظار قبول واستلام الموظف/الخزنة الفرعية', ['code' => $custody->custody_code]));
        }

        return back()->with('success', __('تم صرف العهدة :code وتسجيل حركة الخزنة بنجاح', ['code' => $custody->custody_code]));
    }

    public function myCustodies(Request $request)
    {
        $user = $request->user();
        $hasAcceptance = TreasuryCustody::hasAcceptanceColumns();
        $tab = (string) $request->query('tab', '');

        $allMyCustodies = TreasuryCustody::query()
            ->with(['sourceSheet', 'targetSheet.custodian', 'employee', 'holderUser', 'sectorHead', 'acceptedBy', 'rejectedBy', 'creator', 'settlements.targetSheet', 'settlements.creator'])
            ->assignedToUser($user)
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->get();

        $pendingCustodies = $hasAcceptance
            ? $allMyCustodies->filter(fn (TreasuryCustody $c) => $c->isPendingAcceptance())->values()
            : collect();
        $openCustodies = $allMyCustodies
            ->filter(fn (TreasuryCustody $c) => !$c->isPendingAcceptance() && !$c->isRejected() && (float) $c->remaining_amount > 0)
            ->values();
        $settledCustodies = $allMyCustodies
            ->filter(fn (TreasuryCustody $c) => !$c->isPendingAcceptance() && !$c->isRejected() && (float) $c->remaining_amount <= 0)
            ->values();
        $rejectedCustodies = $hasAcceptance
            ? $allMyCustodies->filter(fn (TreasuryCustody $c) => $c->isRejected())->values()
            : collect();

        if (!in_array($tab, ['pending', 'open', 'settled', 'rejected', 'all'], true)) {
            $tab = $pendingCustodies->isNotEmpty() ? 'pending' : ($openCustodies->isNotEmpty() ? 'open' : 'all');
        }

        $displayedCustodies = match ($tab) {
            'pending'  => $pendingCustodies,
            'open'     => $openCustodies,
            'settled'  => $settledCustodies,
            'rejected' => $rejectedCustodies,
            default    => $allMyCustodies,
        };

        $acceptedAll = $allMyCustodies->filter(fn (TreasuryCustody $c) => !$c->isPendingAcceptance() && !$c->isRejected());

        $kpis = [
            'pending_count'  => $pendingCustodies->count(),
            'pending_total'  => (float) $pendingCustodies->sum('issued_amount'),
            'open_count'     => $openCustodies->count(),
            'accepted_total' => (float) $acceptedAll->sum('issued_amount'),
            'settled_total'  => (float) $acceptedAll->sum('settled_expenses_amount') + (float) $acceptedAll->sum('returned_cash_amount'),
            'remaining_total'=> (float) $openCustodies->sum('remaining_amount'),
            'rejected_count' => $rejectedCustodies->count(),
        ];

        $mySubSheets = TreasurySheet::with(['parentSheet', 'custodian', 'sectorHead'])
            ->where('sheet_type', TreasurySheet::TYPE_SUB)
            ->where(function ($w) use ($user) {
                $w->where('custodian_user_id', $user->id)
                    ->orWhere('sector_head_user_id', $user->id);
            })
            ->orderBy('id')
            ->get()
            ->map(function (TreasurySheet $sh) use ($openCustodies, $pendingCustodies) {
                $sh->my_open_balance = (float) $openCustodies->where('target_sheet_id', $sh->id)->sum('remaining_amount');
                $sh->my_pending_count = $pendingCustodies->where('target_sheet_id', $sh->id)->count();
                return $sh;
            });

        return view('treasury.my_custodies', [
            'user'               => $user,
            'hasAcceptance'      => $hasAcceptance,
            'tab'                => $tab,
            'pendingCustodies'   => $pendingCustodies,
            'displayedCustodies' => $displayedCustodies,
            'mySubSheets'        => $mySubSheets,
            'kpis'               => $kpis,
            'counts'             => [
                'pending'  => $pendingCustodies->count(),
                'open'     => $openCustodies->count(),
                'settled'  => $settledCustodies->count(),
                'rejected' => $rejectedCustodies->count(),
                'all'      => $allMyCustodies->count(),
            ],
        ]);
    }

    public function accept(Request $request, TreasuryCustody $custody)
    {
        if (!TreasuryCustody::hasAcceptanceColumns()) {
            return back()->with('error', __('يرجى تشغيل php artisan migrate لتفعيل قبول واستلام العُهد.'));
        }

        $user = $request->user();
        abort_unless($custody->isAssignedToUser($user), 403, __('لا يمكنك قبول عهدة غير موجّهة لك أو لخزنتك الفرعية.'));

        if (!$custody->isPendingAcceptance()) {
            return back()->with('error', __('تم اتخاذ قرار بشأن هذه العهدة مسبقاً.'));
        }

        $data = $request->validate([
            'accept_note' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($custody, $user, $data) {
            $custody->loadMissing(['sourceSheet', 'targetSheet', 'issueSourceLine']);

            $now = now();
            $noteAddition = filled($data['accept_note'] ?? null)
                ? "\n[" . __('ملاحظة الاستلام:') . ' ' . $user->name . ' — ' . $now->format('Y-m-d H:i') . '] ' . trim((string) $data['accept_note'])
                : '';

            $targetLine = $custody->issueTargetLine;
            if ($custody->holder_type === TreasuryCustody::HOLDER_SHEET && $custody->targetSheet && !$targetLine) {
                $routingNote = $this->formatRoutingNote($custody->sector, $custody->display_sector_head_name, $custody->sector_managers_list);
                $sourceTitle = $custody->sourceSheet?->title ?: $custody->sourceSheet?->display_title;
                $docNo = $custody->issueSourceLine?->document_number ?: $custody->custody_code;

                $targetLine = $this->createLedgerLine([
                    'sheet_id'         => $custody->targetSheet->id,
                    'custody_id'       => $custody->id,
                    'entry_date'       => $custody->issued_date?->toDateString() ?? $now->toDateString(),
                    'sector'           => $custody->sector,
                    'department'       => __('المالية والخزنة'),
                    'responsible_name' => $custody->routed_through_sector && filled($custody->display_sector_head_name)
                        ? $custody->display_sector_head_name
                        : $sourceTitle,
                    'executor_name'    => $user->name,
                    'receiver_name'    => $custody->display_holder_name,
                    'document_number'  => $docNo,
                    'incoming_amount'  => (float) $custody->issued_amount,
                    'outgoing_amount'  => 0,
                    'notes'            => trim(__('استلام عهدة :code من :source', ['code' => $custody->custody_code, 'source' => $sourceTitle])
                        . ($routingNote ? ' — ' . $routingNote : '')
                        . ($custody->purpose ? ' — ' . $custody->purpose : '')
                        . ' — ' . __('تم القبول بواسطة :user', ['user' => $user->name])),
                    'created_by'       => $user->id,
                ]);
            }

            if ($custody->issueSourceLine) {
                $cleanNote = preg_replace('/\s*—\s*' . preg_quote(__('بانتظار قبول واستلام :holder', ['holder' => $custody->holder_name]), '/') . '/u', '', (string) $custody->issueSourceLine->notes);
                $custody->issueSourceLine->update([
                    'notes' => trim($cleanNote . ' — ' . __('تم القبول بواسطة :user', ['user' => $user->name]) . ' (' . $now->format('Y-m-d H:i') . ')'),
                ]);
            }

            $custody->update([
                'acceptance_status'    => TreasuryCustody::ACCEPT_ACCEPTED,
                'accepted_by'          => $user->id,
                'accepted_at'          => $now,
                'issue_target_line_id' => $targetLine?->id ?? $custody->issue_target_line_id,
                'notes'                => trim(((string) $custody->notes) . $noteAddition) ?: null,
            ]);
        });

        ActivityLog::record('treasury_custody_accepted', $custody, [
            'name'   => $custody->custody_code . ' — ' . $custody->display_holder_name,
            'amount' => (float) $custody->issued_amount,
            'by'     => $user->name,
        ]);

        return back()->with('success', __('تم قبول واستلام العهدة :code بنجاح وتم ترحيلها إلى رصيدك/خزنتك الفرعية.', ['code' => $custody->custody_code]));
    }

    public function reject(Request $request, TreasuryCustody $custody)
    {
        if (!TreasuryCustody::hasAcceptanceColumns()) {
            return back()->with('error', __('يرجى تشغيل php artisan migrate لتفعيل رفض العُهد.'));
        }

        $user = $request->user();
        abort_unless($custody->isAssignedToUser($user), 403, __('لا يمكنك رفض عهدة غير موجّهة لك أو لخزنتك الفرعية.'));

        if (!$custody->isPendingAcceptance()) {
            return back()->with('error', __('تم اتخاذ قرار بشأن هذه العهدة مسبقاً.'));
        }

        $data = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $reason = trim((string) $data['rejection_reason']);

        DB::transaction(function () use ($custody, $user, $reason) {
            // Reverse the outgoing ledger entry from main treasury so balances stay exact
            if ($custody->issueSourceLine) {
                $custody->issueSourceLine->delete();
            }
            if ($custody->issueTargetLine) {
                $custody->issueTargetLine->delete();
            }

            $custody->update([
                'acceptance_status'    => TreasuryCustody::ACCEPT_REJECTED,
                'rejected_by'          => $user->id,
                'rejected_at'          => now(),
                'rejection_reason'     => $reason,
                'status'               => TreasuryCustody::STATUS_REJECTED,
                'remaining_amount'     => 0,
                'issue_source_line_id' => null,
                'issue_target_line_id' => null,
            ]);
        });

        ActivityLog::record('treasury_custody_rejected', $custody, [
            'name'   => $custody->custody_code . ' — ' . $custody->display_holder_name,
            'amount' => (float) $custody->issued_amount,
            'by'     => $user->name,
            'reason' => $reason,
        ]);

        return back()->with('success', __('تم رفض العهدة :code وعكس قيد الصرف تلقائياً في الخزنة الرئيسية.', ['code' => $custody->custody_code]));
    }

    public function settle(Request $request, TreasuryCustody $custody)
    {
        $maxKb = Setting::maxUploadMb() * 1024;

        $data = $request->validate([
            'settlement_type' => ['required', Rule::in([TreasuryCustodySettlement::TYPE_EXPENSE, TreasuryCustodySettlement::TYPE_CASH_RETURN])],
            'settlement_date' => 'required|date',
            'amount'          => 'required|numeric|min:0.01|max:999999999999.99',
            'target_sheet_id' => 'nullable|exists:treasury_sheets,id',
            'document_number' => 'nullable|string|max:150',
            'description'     => 'nullable|string|max:250',
            'notes'           => 'nullable|string|max:2000',
            'attachment'      => ['nullable', 'file', "max:{$maxKb}", 'mimes:pdf,jpg,jpeg,png,webp,xlsx,xls,csv,doc,docx'],
        ]);

        if (TreasuryCustody::hasAcceptanceColumns() && !$custody->isAccepted()) {
            throw ValidationException::withMessages([
                'amount' => [__('لا يمكن تسوية عهدة لم يتم قبولها واستلامها بعد (أو تم رفضها).')],
            ]);
        }

        $amount = round((float) $data['amount'], 2);
        $remaining = round((float) $custody->remaining_amount, 2);

        if ($remaining <= 0) {
            throw ValidationException::withMessages([
                'amount' => [__('هذه العهدة مسوّاة بالكامل بالفعل.')],
            ]);
        }

        if ($amount > $remaining + 0.009) {
            throw ValidationException::withMessages([
                'amount' => [__('مبلغ التسوية (:amount) أكبر من الرصيد المتبقي على العهدة (:remaining).', [
                    'amount'    => number_format($amount, 2, '.', ''),
                    'remaining' => number_format($remaining, 2, '.', ''),
                ])],
            ]);
        }

        $returnSheet = null;
        if ($data['settlement_type'] === TreasuryCustodySettlement::TYPE_CASH_RETURN) {
            $returnSheetId = $data['target_sheet_id'] ?: $custody->source_sheet_id;
            $returnSheet = TreasurySheet::findOrFail($returnSheetId);
            if ($custody->holder_type === TreasuryCustody::HOLDER_SHEET && $custody->target_sheet_id === $returnSheet->id) {
                throw ValidationException::withMessages([
                    'target_sheet_id' => [__('لا يمكن رد الفائض النقدي لنفس الخزنة الفرعية صاحبة العهدة.')],
                ]);
            }
        }

        DB::transaction(function () use ($request, $custody, $data, $amount, $returnSheet) {
            $attachPath = null;
            $attachName = null;
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $ext = strtolower($file->getClientOriginalExtension());
                $attachName = $file->getClientOriginalName();
                $attachPath = $file->storeAs('treasury_custodies', Str::uuid() . ($ext ? '.' . $ext : ''), 'local');
            }

            $docNo = filled($data['document_number'] ?? null) ? trim((string) $data['document_number']) : $custody->custody_code;
            $desc = filled($data['description'] ?? null) ? trim((string) $data['description']) : null;
            $treasuryLine = null;
            $counterLine = null;

            if ($data['settlement_type'] === TreasuryCustodySettlement::TYPE_CASH_RETURN && $returnSheet) {
                $treasuryLine = $this->createLedgerLine([
                    'sheet_id'         => $returnSheet->id,
                    'custody_id'       => $custody->id,
                    'entry_date'       => $data['settlement_date'],
                    'department'       => __('المالية والخزنة'),
                    'responsible_name' => $custody->display_holder_name,
                    'executor_name'    => $request->user()->name,
                    'receiver_name'    => $request->user()->name,
                    'document_number'  => $docNo,
                    'incoming_amount'  => $amount,
                    'outgoing_amount'  => 0,
                    'notes'            => trim(__('رد نقدي من عهدة :code (:holder)', ['code' => $custody->custody_code, 'holder' => $custody->display_holder_name]) . ($desc ? ' — ' . $desc : '')),
                    'created_by'       => $request->user()->id,
                ]);

                if ($custody->holder_type === TreasuryCustody::HOLDER_SHEET && $custody->target_sheet_id) {
                    $counterLine = $this->createLedgerLine([
                        'sheet_id'         => $custody->target_sheet_id,
                        'custody_id'       => $custody->id,
                        'entry_date'       => $data['settlement_date'],
                        'department'       => __('المالية والخزنة'),
                        'responsible_name' => $request->user()->name,
                        'executor_name'    => $request->user()->name,
                        'receiver_name'    => $returnSheet->title ?: $returnSheet->display_title,
                        'document_number'  => $docNo,
                        'incoming_amount'  => 0,
                        'outgoing_amount'  => $amount,
                        'notes'            => trim(__('رد باقي عهدة :code إلى :sheet', ['code' => $custody->custody_code, 'sheet' => $returnSheet->title ?: $returnSheet->display_title]) . ($desc ? ' — ' . $desc : '')),
                        'created_by'       => $request->user()->id,
                    ]);
                }
            }

            TreasuryCustodySettlement::create([
                'custody_id'      => $custody->id,
                'settlement_date' => $data['settlement_date'],
                'settlement_type' => $data['settlement_type'],
                'amount'          => $amount,
                'target_sheet_id' => $returnSheet?->id,
                'document_number' => $docNo,
                'description'     => $desc,
                'notes'           => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'attachment_path' => $attachPath,
                'attachment_name' => $attachName,
                'treasury_line_id'=> $treasuryLine?->id,
                'counter_line_id' => $counterLine?->id,
                'created_by'      => $request->user()->id,
            ]);

            $custody->recalculateTotals();
        });

        $custody->refresh();
        ActivityLog::record('treasury_custody_settled', $custody, [
            'name'      => $custody->custody_code . ' — ' . $custody->holder_name,
            'type'      => $data['settlement_type'],
            'amount'    => $amount,
            'remaining' => (float) $custody->remaining_amount,
        ]);

        return back()->with('success', $custody->remaining_amount <= 0
            ? __('تمت تسوية العهدة :code بالكامل', ['code' => $custody->custody_code])
            : __('تم تسجيل تسوية بمبلغ :amount — المتبقي على العهدة :remaining', [
                'amount'    => number_format($amount, 2, '.', ''),
                'remaining' => number_format((float) $custody->remaining_amount, 2, '.', ''),
            ]));
    }

    public function downloadAttachment(TreasuryCustodySettlement $settlement)
    {
        abort_unless($settlement->attachment_path && Storage::disk('local')->exists($settlement->attachment_path), 404);

        return Storage::disk('local')->download($settlement->attachment_path, $settlement->attachment_name ?: basename($settlement->attachment_path));
    }

    public function destroySettlement(TreasuryCustodySettlement $settlement)
    {
        $custody = $settlement->custody;

        DB::transaction(function () use ($settlement, $custody) {
            if ($settlement->treasuryLine) {
                $settlement->treasuryLine->delete();
            }
            if ($settlement->counterLine) {
                $settlement->counterLine->delete();
            }
            if ($settlement->attachment_path) {
                Storage::disk('local')->delete($settlement->attachment_path);
            }
            $settlement->delete();
            $custody->recalculateTotals();
        });

        ActivityLog::record('treasury_custody_settled', $custody, ['reversed_settlement' => $settlement->id]);

        return back()->with('success', __('تم إلغاء حركة التسوية وإعادة حساب رصيد العهدة'));
    }

    public function destroy(TreasuryCustody $custody)
    {
        if ($custody->settlements()->exists()) {
            return back()->with('error', __('لا يمكن حذف عهدة عليها حركات تسوية — قم بإلغاء حركات التسوية أولاً.'));
        }

        DB::transaction(function () use ($custody) {
            if ($custody->issueSourceLine) {
                $custody->issueSourceLine->delete();
            }
            if ($custody->issueTargetLine) {
                $custody->issueTargetLine->delete();
            }
            ActivityLog::record('treasury_custody_deleted', $custody, ['name' => $custody->custody_code]);
            $custody->delete();
        });

        return back()->with('success', __('تم حذف العهدة وقيودها المرتبطة'));
    }

    public function quickEmployee(Request $request, UserDirectoryRegistrar $registrar)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
        ]);

        $name = trim($data['name']);
        $linkedUser = $registrar->ensureByName($name);
        $emp = HrEmployee::withTrashed()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name, 'UTF-8')])
            ->first();

        if ($emp && $emp->trashed()) {
            $emp->restore();
        }

        if (!$emp) {
            $nextCode = 'EMP-' . str_pad((string) ((int) HrEmployee::withTrashed()->max('id') + 1), 4, '0', STR_PAD_LEFT);
            $emp = HrEmployee::create([
                'user_id'       => $linkedUser?->id,
                'employee_code' => $nextCode,
                'name'          => $name,
                'job_title'     => __('موظف'),
                'hire_date'     => now()->toDateString(),
                'contract_type' => 'full_time',
                'status'        => 'active',
                'created_by'    => $request->user()->id,
            ]);
            ActivityLog::record('hr_employee_created', $emp);
        } elseif ($linkedUser && !$emp->user_id) {
            $emp->update(['user_id' => $linkedUser->id]);
        }

        return response()->json([
            'id'    => $emp->id,
            'label' => $emp->display_name . ($emp->employee_code ? ' (' . $emp->employee_code . ')' : ''),
        ]);
    }

    public function quickSheet(Request $request)
    {
        $data = $request->validate([
            'title'      => 'required|string|max:150',
            'sheet_type' => ['nullable', Rule::in([TreasurySheet::TYPE_MAIN, TreasurySheet::TYPE_SUB])],
        ]);

        $title = trim($data['title']);
        $type = $data['sheet_type'] ?? TreasurySheet::TYPE_SUB;
        $sheet = TreasurySheet::whereRaw('LOWER(TRIM(title)) = ?', [mb_strtolower($title, 'UTF-8')])->first();

        if (!$sheet) {
            $sheet = TreasurySheet::create([
                'title'           => $title,
                'sheet_type'      => $type,
                'opening_balance' => 0,
                'currency'        => 'EGP',
                'status'          => 'open',
                'created_by'      => $request->user()->id,
            ]);
            ActivityLog::record('treasury_option_saved', $sheet);
        }

        return response()->json([
            'id'    => $sheet->id,
            'label' => $sheet->display_title . ' (' . $sheet->typeLabel() . ')',
        ]);
    }

    private function createLedgerLine(array $payload): TreasuryLine
    {
        $resolveOption = static function (string $category, array $keywords, string $fallbackLabel): array {
            $opts = TreasuryOption::active()->where('category', $category)->orderBy('sort_order')->orderBy('id')->get();
            foreach ($opts as $opt) {
                foreach ($keywords as $kw) {
                    if (mb_stripos($opt->label, $kw, 0, 'UTF-8') !== false) {
                        return [$opt->id, $opt->label];
                    }
                }
            }
            $first = $opts->first();
            if ($first) {
                return [$first->id, $first->label];
            }

            $created = TreasuryOption::create([
                'category'   => $category,
                'label'      => $fallbackLabel,
                'sort_order' => 0,
                'is_active'  => true,
            ]);

            return [$created->id, $created->label];
        };

        [$nubarId, $nubarLabel] = $resolveOption('nubar_party', ['خزنة', 'نوبار', 'إدارة', 'مالية'], __('الخزنة'));
        [$clientId, $clientLabel] = $resolveOption('client_party', ['عهد', 'موظف', 'فرع', 'داخلي'], __('عهدة داخلية'));
        [$accountId, $accountLabel] = $resolveOption('account_name', ['عهد', 'تحويل', 'خزنة'], __('عُهد وتسويات'));
        [$payId, $payLabel] = $resolveOption('payment_method', ['نقد', 'كاش', 'خزنة'], __('نقدي'));
        [$mgmtId, $mgmtLabel] = $resolveOption('management', ['مال', 'خزنة', 'إدار'], __('الإدارة المالية'));

        $sectorPayload = trim((string) ($payload['sector'] ?? ''));
        if ($sectorPayload !== '') {
            $sectorLabel = mb_substr($sectorPayload, 0, 150);
            if (!TreasuryOption::where('category', 'sector')->whereRaw('LOWER(TRIM(label)) = ?', [mb_strtolower($sectorLabel, 'UTF-8')])->exists()) {
                TreasuryOption::create([
                    'category'   => 'sector',
                    'label'      => $sectorLabel,
                    'sort_order' => 0,
                    'is_active'  => true,
                ]);
            }
        } else {
            [, $sectorLabel] = $resolveOption('sector', ['إدار', 'مال', 'عام'], __('الإدارة العامة'));
        }

        $deptLabel = trim((string) ($payload['department'] ?? '')) ?: __('المالية والخزنة');
        if (!TreasuryOption::where('category', 'department')->whereRaw('LOWER(TRIM(label)) = ?', [mb_strtolower($deptLabel, 'UTF-8')])->exists()) {
            TreasuryOption::create([
                'category'   => 'department',
                'label'      => mb_substr($deptLabel, 0, 150),
                'sort_order' => 0,
                'is_active'  => true,
            ]);
        }

        return TreasuryLine::create([
            'sheet_id'             => $payload['sheet_id'],
            'custody_id'           => $payload['custody_id'] ?? null,
            'entry_date'           => $payload['entry_date'],
            'sector'               => $sectorLabel,
            'management'           => $mgmtLabel,
            'department'           => $deptLabel,
            'responsible_name'     => $payload['responsible_name'],
            'executor_name'        => $payload['executor_name'],
            'receiver_name'        => $payload['receiver_name'],
            'document_number'      => $payload['document_number'] ?? null,
            'incoming_amount'      => $payload['incoming_amount'],
            'outgoing_amount'      => $payload['outgoing_amount'],
            'nubar_party_id'       => $nubarId,
            'nubar_party_label'    => $nubarLabel,
            'client_party_id'      => $clientId,
            'client_party_label'   => $clientLabel,
            'account_name_id'      => $accountId,
            'account_name_label'   => $accountLabel,
            'payment_method_id'    => $payId,
            'payment_method_label' => $payLabel,
            'notes'                => $payload['notes'] ?? null,
            'created_by'           => $payload['created_by'],
        ]);
    }

    private function formatRoutingNote(?string $sector, ?string $headName, array $managers = []): string
    {
        $parts = [];
        if (filled($sector)) {
            $parts[] = __('القطاع') . ': ' . $sector;
        }
        if (filled($headName)) {
            $parts[] = __('المسؤول') . ': ' . $headName;
        }

        return empty($parts) ? '' : __('عن طريق') . ' (' . implode(' · ', $parts) . ')';
    }
}
