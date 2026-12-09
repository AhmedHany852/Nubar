<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\TaskBoard;
use App\Models\WorkTask;
use Illuminate\Http\Request;

class TaskAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $nowStr = now()->toDateTimeString();
        $staleDays = max(1, (int) (Setting::tasksConfig()['stale_days'] ?? 3));
        $staleCutoff = now()->subDays($staleDays)->toDateTimeString();

        $agg = WorkTask::visibleTo($user)->selectRaw("
            COUNT(*) as total_cnt,
            SUM(CASE WHEN status NOT IN ('done', 'cancelled') THEN 1 ELSE 0 END) as open_cnt,
            SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as done_cnt,
            SUM(CASE WHEN status NOT IN ('done', 'cancelled') AND due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) as overdue_cnt,
            SUM(CASE WHEN status NOT IN ('done', 'cancelled') AND ((next_followup_at IS NOT NULL AND next_followup_at <= ?) OR COALESCE(last_followup_at, updated_at, created_at) < ?) THEN 1 ELSE 0 END) as followup_due_cnt,
            SUM(CASE WHEN status = 'done' AND (due_date IS NULL OR completed_at IS NULL OR completed_at <= due_date) THEN 1 ELSE 0 END) as on_time_done_cnt,
            COALESCE(SUM(estimated_hours), 0) as est_hours_sum,
            COALESCE(SUM(actual_hours), 0) as actual_hours_sum
        ", [$nowStr, $nowStr, $staleCutoff])->first();

        $total = (int) ($agg->total_cnt ?? 0);
        $doneCount = (int) ($agg->done_cnt ?? 0);
        $onTimeDone = (int) ($agg->on_time_done_cnt ?? 0);

        $kpis = [
            'total'          => $total,
            'open'           => (int) ($agg->open_cnt ?? 0),
            'done'           => $doneCount,
            'overdue'        => (int) ($agg->overdue_cnt ?? 0),
            'followup_due'   => (int) ($agg->followup_due_cnt ?? 0),
            'completion_pct' => $total > 0 ? round(($doneCount / $total) * 100, 1) : 0,
            'on_time_pct'    => $doneCount > 0 ? round(($onTimeDone / $doneCount) * 100, 1) : 100,
            'est_hours'      => round((float) ($agg->est_hours_sum ?? 0), 1),
            'actual_hours'   => round((float) ($agg->actual_hours_sum ?? 0), 1),
        ];

        $statusCounts = WorkTask::visibleTo($user)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $statusBreakdown = [];
        foreach (WorkTask::STATUSES as $key => $label) {
            $statusBreakdown[] = [
                'key'   => $key,
                'label' => __($label),
                'count' => (int) ($statusCounts[$key] ?? 0),
            ];
        }

        $priorityCounts = WorkTask::visibleTo($user)
            ->whereNotIn('status', ['done', 'cancelled'])
            ->selectRaw('priority, COUNT(*) as cnt')
            ->groupBy('priority')
            ->pluck('cnt', 'priority');

        $priorityBreakdown = [];
        foreach (WorkTask::PRIORITIES as $key => $label) {
            $priorityBreakdown[] = [
                'key'   => $key,
                'label' => __($label),
                'count' => (int) ($priorityCounts[$key] ?? 0),
            ];
        }

        $boardCounts = WorkTask::visibleTo($user)
            ->whereNotNull('board_id')
            ->selectRaw("
                board_id,
                SUM(CASE WHEN status NOT IN ('done', 'cancelled') THEN 1 ELSE 0 END) as open_cnt,
                SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as done_cnt
            ")
            ->groupBy('board_id')
            ->get()
            ->keyBy('board_id');

        $boardBreakdown = TaskBoard::orderBy('sort_order')->get()->map(function ($b) use ($boardCounts) {
            $row = $boardCounts->get($b->id);
            return [
                'name' => $b->display_name,
                'open' => (int) ($row->open_cnt ?? 0),
                'done' => (int) ($row->done_cnt ?? 0),
            ];
        });

        $since14 = now()->subDays(13)->startOfDay()->toDateTimeString();
        $createdByDay = WorkTask::visibleTo($user)
            ->where('created_at', '>=', $since14)
            ->selectRaw('SUBSTR(created_at, 1, 10) as d, COUNT(*) as cnt')
            ->groupBy('d')
            ->pluck('cnt', 'd');

        $doneByDay = WorkTask::visibleTo($user)
            ->where('status', 'done')
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', $since14)
            ->selectRaw('SUBSTR(completed_at, 1, 10) as d, COUNT(*) as cnt')
            ->groupBy('d')
            ->pluck('cnt', 'd');

        $trendLabels = [];
        $trendCreated = [];
        $trendDone = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i)->toDateString();
            $trendLabels[] = now()->subDays($i)->format('m-d');
            $trendCreated[] = (int) ($createdByDay[$day] ?? 0);
            $trendDone[] = (int) ($doneByDay[$day] ?? 0);
        }

        $leaderboard = WorkTask::visibleTo($user)
            ->join('users', 'users.id', '=', 'work_tasks.assigned_to')
            ->whereNotNull('work_tasks.assigned_to')
            ->selectRaw("
                work_tasks.assigned_to,
                users.name as assignee_name,
                COUNT(*) as total_cnt,
                SUM(CASE WHEN work_tasks.status = 'done' THEN 1 ELSE 0 END) as done_cnt,
                SUM(CASE WHEN work_tasks.status NOT IN ('done', 'cancelled') THEN 1 ELSE 0 END) as open_cnt,
                SUM(CASE WHEN work_tasks.status NOT IN ('done', 'cancelled') AND work_tasks.due_date IS NOT NULL AND work_tasks.due_date < ? THEN 1 ELSE 0 END) as overdue_cnt,
                COALESCE(AVG(work_tasks.progress_pct), 0) as avg_prog,
                COALESCE(SUM(work_tasks.actual_hours), 0) as hours_sum
            ", [$nowStr])
            ->groupBy('work_tasks.assigned_to', 'users.name')
            ->orderByDesc('done_cnt')
            ->orderByDesc('total_cnt')
            ->limit(20)
            ->get()
            ->map(function ($row) {
                $totalUser = (int) $row->total_cnt;
                $doneUser = (int) $row->done_cnt;

                return [
                    'name'         => $row->assignee_name ?: __('غير محدد'),
                    'total'        => $totalUser,
                    'done'         => $doneUser,
                    'open'         => (int) $row->open_cnt,
                    'overdue'      => (int) $row->overdue_cnt,
                    'avg_progress' => round((float) $row->avg_prog, 0),
                    'hours'        => round((float) $row->hours_sum, 1),
                    'rate'         => $totalUser > 0 ? round(($doneUser / $totalUser) * 100, 1) : 0,
                ];
            })
            ->values();

        return view('tasks.analytics', compact(
            'kpis',
            'statusBreakdown',
            'priorityBreakdown',
            'boardBreakdown',
            'trendLabels',
            'trendCreated',
            'trendDone',
            'leaderboard'
        ));
    }
}
