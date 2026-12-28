<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\HrAdvance;
use App\Models\HrEmployee;
use App\Models\HrLeaveRequest;
use App\Models\TreasuryCustody;
use App\Models\TreasurySectorLeader;
use App\Models\TreasurySheet;
use App\Models\User;
use App\Models\WorkTask;
use App\Services\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Personal employee dashboard strictly scoped to the authenticated user's own
 * permissions, custodies, sub-treasuries, tasks, HR details, and activity.
 */
class MyDashboardController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing(['groups', 'hrEmployee.department']);

        // 1) Resolve linked HR employee record (by user_id, email, or exact name)
        $hrEmployee = $this->resolveHrEmployee($user);

        // 2) Resolve permitted modules & shortcuts
        $moduleShortcuts = $this->buildPermittedShortcuts($user);
        $permissionSummary = $user->isSuperAdmin()
            ? PermissionCatalog::summarizeModules(PermissionCatalog::allKeys($user))
            : PermissionCatalog::summarizeModules($user->allPermissions());

        // 3) Personal custodies & pending acceptance inbox
        $hasAcceptance = TreasuryCustody::hasAcceptanceColumns();
        $myCustodies = Schema::hasTable('treasury_custodies')
            ? TreasuryCustody::query()
                ->with(['sourceSheet', 'targetSheet', 'employee', 'sectorHead', 'creator'])
                ->assignedToUser($user)
                ->orderByDesc('issued_date')
                ->orderByDesc('id')
                ->get()
            : collect();

        $pendingCustodies = $hasAcceptance
            ? $myCustodies->filter(fn (TreasuryCustody $c) => $c->isPendingAcceptance())->values()
            : collect();
        $openCustodies = $myCustodies
            ->filter(fn (TreasuryCustody $c) => !$c->isPendingAcceptance() && !$c->isRejected() && (float) $c->remaining_amount > 0)
            ->values();
        $settledCustodies = $myCustodies
            ->filter(fn (TreasuryCustody $c) => !$c->isPendingAcceptance() && !$c->isRejected() && (float) $c->remaining_amount <= 0)
            ->values();

        $custodyKpis = [
            'pending_count'   => $pendingCustodies->count(),
            'pending_total'   => (float) $pendingCustodies->sum('issued_amount'),
            'open_count'      => $openCustodies->count(),
            'remaining_total' => (float) $openCustodies->sum('remaining_amount'),
            'settled_count'   => $settledCustodies->count(),
            'settled_total'   => (float) $myCustodies
                ->filter(fn (TreasuryCustody $c) => !$c->isRejected())
                ->sum(fn (TreasuryCustody $c) => (float) $c->settled_expenses_amount + (float) $c->returned_cash_amount),
        ];

        // 4) Sub-treasuries owned/managed by this user
        $mySubSheets = Schema::hasTable('treasury_sheets')
            ? TreasurySheet::with(['parentSheet'])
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
                })
            : collect();

        // 5) Sectors where this user is the single responsible person
        $managedSectors = Schema::hasTable('treasury_sector_leaders')
            ? TreasurySectorLeader::where('head_user_id', $user->id)->orderBy('sector_name')->get()
            : collect();

        $managedCustodies = Schema::hasTable('treasury_custodies')
            ? TreasuryCustody::query()
                ->where('sector_head_user_id', $user->id)
                ->when($hasAcceptance, fn ($q) => $q->where('acceptance_status', '!=', TreasuryCustody::ACCEPT_REJECTED))
                ->get(['id', 'sector', 'issued_amount', 'settled_expenses_amount', 'returned_cash_amount', 'remaining_amount'])
            : collect();

        $managedSummary = null;
        if ($managedSectors->isNotEmpty() || $managedCustodies->isNotEmpty()) {
            $managedSummary = [
                'sectors'         => $managedSectors->pluck('sector_name')->values()->all(),
                'count'           => $managedCustodies->count(),
                'open_count'      => $managedCustodies->where('remaining_amount', '>', 0)->count(),
                'total_issued'    => (float) $managedCustodies->sum('issued_amount'),
                'total_remaining' => (float) $managedCustodies->sum('remaining_amount'),
            ];
        }

        // 6) Tasks strictly assigned to this user
        $myTasks = collect();
        $tasksOverdue = 0;
        if (Schema::hasTable('work_tasks')) {
            $myTasks = WorkTask::query()
                ->where('assigned_to', $user->id)
                ->whereNotIn('status', ['done', 'cancelled'])
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date')
                ->orderByDesc('id')
                ->limit(8)
                ->get();

            $tasksOverdue = WorkTask::query()
                ->where('assigned_to', $user->id)
                ->whereNotIn('status', ['done', 'cancelled'])
                ->whereNotNull('due_date')
                ->where('due_date', '<', now())
                ->count();
        }

        // 7) HR leaves & advances strictly for this employee
        $myLeaves = collect();
        $myAdvances = collect();
        if ($hrEmployee) {
            if (Schema::hasTable('hr_leave_requests')) {
                $myLeaves = HrLeaveRequest::where('employee_id', $hrEmployee->id)
                    ->orderByDesc('start_date')
                    ->limit(5)
                    ->get();
            }
            if (Schema::hasTable('hr_advances')) {
                $myAdvances = HrAdvance::where('employee_id', $hrEmployee->id)
                    ->orderByDesc('request_date')
                    ->limit(5)
                    ->get();
            }
        }

        // 8) Recent personal activity log
        $myActivities = Schema::hasTable('activity_logs')
            ? ActivityLog::where('user_id', $user->id)
                ->latest()
                ->limit(6)
                ->get()
            : collect();

        return view('my-dashboard', [
            'user'              => $user,
            'hrEmployee'        => $hrEmployee,
            'moduleShortcuts'   => $moduleShortcuts,
            'permissionSummary' => $permissionSummary,
            'hasAcceptance'     => $hasAcceptance,
            'pendingCustodies'  => $pendingCustodies,
            'openCustodies'     => $openCustodies,
            'custodyKpis'       => $custodyKpis,
            'mySubSheets'       => $mySubSheets,
            'managedSummary'    => $managedSummary,
            'myTasks'           => $myTasks,
            'tasksOverdue'      => $tasksOverdue,
            'myLeaves'          => $myLeaves,
            'myAdvances'        => $myAdvances,
            'myActivities'      => $myActivities,
        ]);
    }

    /**
     * Responsible report strictly scoped to custodies where the logged-in user is sector_head_user_id.
     */
    public function responsibleReport(Request $request)
    {
        $user = $request->user();
        $sectorFilter = trim((string) $request->query('sector', ''));
        $statusFilter = (string) $request->query('status', 'all');
        $dateFrom = trim((string) $request->query('from', ''));
        $dateTo = trim((string) $request->query('to', ''));

        $custodies = TreasuryCustody::query()
            ->with(['sourceSheet', 'targetSheet', 'employee', 'sectorHead', 'acceptedBy', 'rejectedBy', 'settlements.targetSheet', 'settlements.creator'])
            ->where('sector_head_user_id', $user->id)
            ->when(TreasuryCustody::hasAcceptanceColumns(), fn ($q) => $q->where('acceptance_status', '!=', TreasuryCustody::ACCEPT_REJECTED))
            ->when($sectorFilter !== '', fn ($q) => $q->where('sector', $sectorFilter))
            ->when($statusFilter === 'open', fn ($q) => $q->where('remaining_amount', '>', 0))
            ->when($statusFilter === 'settled', fn ($q) => $q->where('remaining_amount', '<=', 0))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('issued_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('issued_date', '<=', $dateTo))
            ->orderByRaw('CASE WHEN remaining_amount > 0 THEN 0 ELSE 1 END')
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->get();

        $sectorOptions = $custodies->pluck('sector')->map(fn ($s) => trim((string) $s))->filter()->unique()->values();

        $kpis = [
            'count'           => $custodies->count(),
            'open_count'      => $custodies->where('remaining_amount', '>', 0)->count(),
            'settled_count'   => $custodies->where('remaining_amount', '<=', 0)->count(),
            'total_issued'    => (float) $custodies->sum('issued_amount'),
            'total_expenses'  => (float) $custodies->sum('settled_expenses_amount'),
            'total_returned'  => (float) $custodies->sum('returned_cash_amount'),
            'total_settled'   => (float) $custodies->sum('settled_expenses_amount') + (float) $custodies->sum('returned_cash_amount'),
            'total_remaining' => (float) $custodies->sum('remaining_amount'),
        ];

        $bySubSheet = $custodies
            ->groupBy(fn (TreasuryCustody $c) => $c->display_holder_name)
            ->map(fn ($group, $name) => (object) [
                'name'      => $name,
                'count'     => $group->count(),
                'open'      => $group->where('remaining_amount', '>', 0)->count(),
                'issued'    => (float) $group->sum('issued_amount'),
                'settled'   => (float) $group->sum('settled_expenses_amount') + (float) $group->sum('returned_cash_amount'),
                'remaining' => (float) $group->sum('remaining_amount'),
            ])
            ->sortByDesc('remaining')
            ->values();

        return view('treasury.custody_responsible_report', [
            'selectedLeader'     => $user->display_label_with_title,
            'sectorFilter'       => $sectorFilter,
            'statusFilter'       => $statusFilter,
            'dateFrom'           => $dateFrom,
            'dateTo'             => $dateTo,
            'responsibleOptions' => collect([$user->display_label_with_title]),
            'sectorOptions'      => $sectorOptions,
            'custodies'          => $custodies,
            'kpis'               => $kpis,
            'bySubSheet'         => $bySubSheet,
        ]);
    }

    private function resolveHrEmployee(User $user): ?HrEmployee
    {
        if (!Schema::hasTable('hr_employees')) {
            return null;
        }

        if ($user->relationLoaded('hrEmployee') && $user->hrEmployee) {
            return $user->hrEmployee;
        }

        $emp = HrEmployee::with('department')->where('user_id', $user->id)->first();
        if ($emp) {
            return $emp;
        }

        if (filled($user->email)) {
            $emp = HrEmployee::with('department')
                ->whereRaw('LOWER(TRIM(email)) = ?', [mb_strtolower(trim($user->email), 'UTF-8')])
                ->first();
            if ($emp) {
                return $emp;
            }
        }

        $lowerName = mb_strtolower(trim((string) $user->name), 'UTF-8');
        if ($lowerName !== '') {
            return HrEmployee::with('department')
                ->where(function ($w) use ($lowerName) {
                    $w->whereRaw('LOWER(TRIM(name)) = ?', [$lowerName])
                        ->orWhereRaw('LOWER(TRIM(name_en)) = ?', [$lowerName]);
                })
                ->first();
        }

        return null;
    }

    private function buildPermittedShortcuts(User $user): array
    {
        $items = [
            [
                'show'  => true,
                'icon'  => '🙋',
                'label' => 'عُهدي والاستلام',
                'desc'  => 'قبول ورفض ومتابعة عُهدك الخاصة',
                'url'   => route('my_custodies.index'),
            ],
            [
                'show'  => true,
                'icon'  => '📁',
                'label' => 'ملفاتي والمشاركة',
                'desc'  => 'الملفات والمجلدات المسموح لك بها',
                'url'   => route('folders.show'),
            ],
            [
                'show'  => $user->hasPermission('treasury.view'),
                'icon'  => '📒',
                'label' => 'يومية الخزنة',
                'desc'  => 'تسجيل ومراجعة حركات الخزنة',
                'url'   => route('treasury.index'),
            ],
            [
                'show'  => $user->hasPermission('treasury.custodies'),
                'icon'  => '🧾',
                'label' => 'إدارة العُهد والتسويات',
                'desc'  => 'صرف وتسوية جميع العُهد',
                'url'   => route('treasury.custodies.index'),
            ],
            [
                'show'  => $user->hasPermission('treasury.custodies') || $user->hasPermission('treasury.responsible_report'),
                'icon'  => '📊',
                'label' => 'تقرير عُهد المسؤولين',
                'desc'  => 'تقرير قابل للطباعة والتصدير',
                'url'   => route('treasury.custodies.responsible_report'),
            ],
            [
                'show'  => $user->hasPermission('treasury.settings'),
                'icon'  => '⚙️',
                'label' => 'إعدادات الخزنة والمسؤولين',
                'desc'  => 'تحديد مسؤولي القطاعات والخزن',
                'url'   => route('treasury.settings.index'),
            ],
            [
                'show'  => $user->hasPermission('hr.employees'),
                'icon'  => '👥',
                'label' => 'الموارد البشرية',
                'desc'  => 'الموظفون والأقسام والرواتب',
                'url'   => route('hr.employees.index'),
            ],
            [
                'show'  => $user->hasPermission('crm.deals'),
                'icon'  => '💼',
                'label' => 'المبيعات والـ CRM',
                'desc'  => 'الصفقات والعملاء وعروض الأسعار',
                'url'   => route('crm.deals.index'),
            ],
            [
                'show'  => $user->hasPermission('tasks.board'),
                'icon'  => '📋',
                'label' => 'لوحة المهام',
                'desc'  => 'متابعة التاسكات والتنفيذ',
                'url'   => route('tasks.index'),
            ],
            [
                'show'  => $user->hasPermission('imports.shipments'),
                'icon'  => '🚢',
                'label' => 'الاستيراد والشحن',
                'desc'  => 'الشحنات ومستندات البنك والتكاليف',
                'url'   => route('imports.shipments.index'),
            ],
            [
                'show'  => $user->hasPermission('admin.users'),
                'icon'  => '🛡️',
                'label' => 'إدارة المستخدمين والصلاحيات',
                'desc'  => 'تحديد صلاحية كل موظف ومنصبه',
                'url'   => route('admin.users.index'),
            ],
        ];

        return array_values(array_filter($items, fn (array $i) => $i['show']));
    }
}
