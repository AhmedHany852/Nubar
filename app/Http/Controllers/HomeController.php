<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CrmAccount;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\Folder;
use App\Models\Group;
use App\Models\HrEmployee;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollRun;
use App\Models\ImportShipment;
use App\Models\ImportSupplier;
use App\Models\Setting;
use App\Models\StoredFile;
use App\Models\TreasuryAttachment;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use App\Models\User;
use App\Models\WorkTask;
use App\Services\AccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index(Request $request, AccessService $access, FolderController $folders)
    {
        if (!$request->user()->canAccessHome()) {
            return $folders->show($request, $access, null);
        }

        return $this->renderHome($request, $access);
    }

    public function page(Request $request, AccessService $access)
    {
        abort_unless($request->user()->canAccessHome(), 403);

        return $this->renderHome($request, $access);
    }

    private function renderHome(Request $request, AccessService $access)
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $canTreasury = $user->canAccessTreasury();
        $canHr = $user->canAccessHr();
        $canCrm = $user->canAccessCrm();
        $canTasks = $user->canAccessTasks();
        $canImports = $user->canAccessImports();

        $canManageRoot = $isAdmin || $user->hasPermission('files.root_manage');

        $accessibleFolderQuery = $canManageRoot ? Folder::query() : Folder::visibleTo($user);
        $accessibleFileQuery = $canManageRoot ? StoredFile::query() : StoredFile::visibleTo($user);

        $foldersCount = (clone $accessibleFolderQuery)->count();
        $filesCount = (clone $accessibleFileQuery)->count();
        $storageHuman = StoredFile::humanSize((int) (clone $accessibleFileQuery)->sum('size'));

        $treasuryFilesCount = Folder::hasModuleColumn()
            ? (clone $accessibleFileQuery)->inModule(StoredFile::MODULE_TREASURY)->count()
            : 0;

        $topFolders = ($canManageRoot
            ? Folder::whereNull('parent_id')
            : $access->topLevelFolders($user))
            ->with('icon')
            ->orderBy('name')
            ->limit(6)
            ->get();

        $recentFiles = (clone $accessibleFileQuery)
            ->with(['icon', 'folder', 'uploader'])
            ->latest('id')
            ->limit(6)
            ->get();

        $treasuryOverview = null;
        $sheetSummaries = collect();
        $recentLines = collect();

        if ($canTreasury) {
            $sheets = TreasurySheet::orderBy('id')->get();
            $opening = (float) $sheets->sum('opening_balance');
            $totalIn = (float) TreasuryLine::sum('incoming_amount');
            $totalOut = (float) TreasuryLine::sum('outgoing_amount');

            $monthStart = now()->startOfMonth()->toDateString();
            $monthEnd = now()->endOfMonth()->toDateString();
            $monthIn = (float) TreasuryLine::whereDate('entry_date', '>=', $monthStart)
                ->whereDate('entry_date', '<=', $monthEnd)
                ->sum('incoming_amount');
            $monthOut = (float) TreasuryLine::whereDate('entry_date', '>=', $monthStart)
                ->whereDate('entry_date', '<=', $monthEnd)
                ->sum('outgoing_amount');

            $treasuryOverview = [
                'sheets_count'      => $sheets->count(),
                'currency'          => $sheets->first()?->currency ?? 'EGP',
                'current_balance'   => $opening + $totalIn - $totalOut,
                'month_in'          => $monthIn,
                'month_out'         => $monthOut,
                'entries_count'     => TreasuryLine::count(),
                'attachments_count' => TreasuryAttachment::count(),
            ];

            $sheetSummaries = $sheets->take(4)->map(function ($sh) {
                $in = (float) TreasuryLine::where('sheet_id', $sh->id)->sum('incoming_amount');
                $out = (float) TreasuryLine::where('sheet_id', $sh->id)->sum('outgoing_amount');

                return [
                    'sheet'   => $sh,
                    'balance' => (float) $sh->opening_balance + $in - $out,
                    'count'   => TreasuryLine::where('sheet_id', $sh->id)->count(),
                ];
            });

            $recentLines = TreasuryLine::with(['sheet', 'accountOption', 'paymentMethod'])
                ->latest('entry_date')
                ->latest('id')
                ->limit(6)
                ->get();
        }

        $adminOverview = null;
        if ($user->hasAnyPermission(['admin.dashboard', 'admin.users', 'admin.groups'])) {
            $adminOverview = [
                'users'        => User::count(),
                'active_users' => User::where('is_active', true)->count(),
                'groups'       => Group::count(),
                'trashed'      => StoredFile::onlyTrashed()->count() + Folder::onlyTrashed()->count(),
            ];
        }

        $hrOverview = null;
        if ($canHr && Schema::hasTable('hr_employees')) {
            $empAgg = HrEmployee::selectRaw("
                COUNT(*) as total_count,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
                COALESCE(SUM(CASE WHEN status = 'active' THEN (
                    CASE WHEN (COALESCE(basic_salary,0) + COALESCE(housing_allowance,0) + COALESCE(transport_allowance,0) + COALESCE(other_allowance,0) - COALESCE(social_insurance,0) - COALESCE(income_tax,0)) > 0
                    THEN (COALESCE(basic_salary,0) + COALESCE(housing_allowance,0) + COALESCE(transport_allowance,0) + COALESCE(other_allowance,0) - COALESCE(social_insurance,0) - COALESCE(income_tax,0))
                    ELSE 0 END
                ) ELSE 0 END), 0) as expected_net_sum
            ")->first();
            $latestPayroll = Schema::hasTable('hr_payroll_runs') ? HrPayrollRun::orderByDesc('payroll_month')->first() : null;
            $hrCurrency = $latestPayroll?->currency ?? (HrEmployee::where('status', 'active')->value('currency') ?? 'EGP');
            $hrOverview = [
                'employees_count' => (int) ($empAgg->total_count ?? 0),
                'active_count'    => (int) ($empAgg->active_count ?? 0),
                'pending_leaves'  => Schema::hasTable('hr_leave_requests') ? HrLeaveRequest::where('status', 'pending')->count() : 0,
                'monthly_payroll' => $latestPayroll ? (float) $latestPayroll->total_net : (float) ($empAgg->expected_net_sum ?? 0),
                'currency'        => $hrCurrency,
            ];
        }

        $crmOverview = null;
        if ($canCrm && Schema::hasTable('crm_deals')) {
            $openPipeline = (float) CrmDeal::visibleTo($user)->whereHas('stage', fn ($q) => $q->where('is_won', false)->where('is_lost', false))->sum('amount');
            $crmOverview = [
                'leads_count'    => Schema::hasTable('crm_leads') ? CrmLead::visibleTo($user)->whereNotIn('status', ['converted', 'lost'])->count() : 0,
                'accounts_count' => Schema::hasTable('crm_accounts') ? CrmAccount::visibleTo($user)->count() : 0,
                'open_pipeline'  => $openPipeline,
                'currency'       => Setting::crmConfig()['default_currency'],
            ];
        }

        $tasksOverview = null;
        if ($canTasks && Schema::hasTable('work_tasks')) {
            $nowStr = now()->toDateTimeString();
            $staleDays = max(1, (int) (Setting::tasksConfig()['stale_days'] ?? 3));
            $staleCutoff = now()->subDays($staleDays)->toDateTimeString();
            $taskAgg = WorkTask::visibleTo($user)
                ->whereNotIn('status', ['done', 'cancelled'])
                ->selectRaw("
                    COUNT(*) as open_count,
                    SUM(CASE WHEN assigned_to = ? THEN 1 ELSE 0 END) as my_open_count,
                    SUM(CASE WHEN due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) as overdue_count,
                    SUM(CASE WHEN (next_followup_at IS NOT NULL AND next_followup_at <= ?) OR COALESCE(last_followup_at, updated_at, created_at) < ? THEN 1 ELSE 0 END) as followup_due
                ", [$user->id, $nowStr, $nowStr, $staleCutoff])
                ->first();

            $tasksOverview = [
                'open_count'    => (int) ($taskAgg->open_count ?? 0),
                'my_open_count' => (int) ($taskAgg->my_open_count ?? 0),
                'overdue_count' => (int) ($taskAgg->overdue_count ?? 0),
                'followup_due'  => (int) ($taskAgg->followup_due ?? 0),
            ];
        }

        $importsOverview = null;
        if ($canImports && Schema::hasTable('import_shipments')) {
            $impAgg = ImportShipment::selectRaw("
                SUM(CASE WHEN stage NOT IN ('received', 'cancelled') THEN 1 ELSE 0 END) as active_count,
                SUM(CASE WHEN stage IN ('arrived_port', 'customs_clearance') THEN 1 ELSE 0 END) as clearance_count,
                COALESCE(SUM(CASE WHEN stage != 'cancelled' THEN landed_cost_local ELSE 0 END), 0) as total_landed_local
            ")->first();

            $importsOverview = [
                'active_count'       => (int) ($impAgg->active_count ?? 0),
                'clearance_count'    => (int) ($impAgg->clearance_count ?? 0),
                'total_landed_local' => (float) ($impAgg->total_landed_local ?? 0),
                'suppliers_count'    => Schema::hasTable('import_suppliers') ? ImportSupplier::count() : 0,
                'local_currency'     => Setting::importsConfig()['local_currency'],
            ];
        }

        $recentActivities = $user->hasPermission('admin.activity')
            ? ActivityLog::with('user')->latest()->limit(6)->get()
            : collect();

        return view('home.index', compact(
            'user',
            'isAdmin',
            'canTreasury',
            'canHr',
            'canCrm',
            'canTasks',
            'canImports',
            'foldersCount',
            'filesCount',
            'storageHuman',
            'treasuryFilesCount',
            'topFolders',
            'recentFiles',
            'treasuryOverview',
            'sheetSummaries',
            'recentLines',
            'adminOverview',
            'hrOverview',
            'crmOverview',
            'tasksOverview',
            'importsOverview',
            'recentActivities'
        ));
    }
}
