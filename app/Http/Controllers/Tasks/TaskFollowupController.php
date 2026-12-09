<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\TaskFollowup;
use App\Models\WorkTask;
use Illuminate\Http\Request;

class TaskFollowupController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $staleDays = (int) (Setting::tasksConfig()['stale_days'] ?? 3);

        $openTasks = WorkTask::visibleTo($user)
            ->with(['board', 'assignee', 'creator'])
            ->withCount('followups')
            ->whereNotIn('status', ['done', 'cancelled'])
            ->orderBy('due_date')
            ->limit(200)
            ->get();

        $overdueTasks = $openTasks->filter->is_overdue->values();
        $followupDueTasks = $openTasks->filter->is_followup_due->values();
        $reviewOrBlockedTasks = $openTasks->whereIn('status', ['review', 'blocked'])->values();

        $recentFollowups = TaskFollowup::with(['task.assignee', 'user'])
            ->whereHas('task', fn ($t) => $t->visibleTo($user))
            ->latest('id')
            ->limit(40)
            ->get();

        $escalationsCount = TaskFollowup::whereHas('task', fn ($t) => $t->visibleTo($user)->whereNotIn('status', ['done', 'cancelled']))
            ->where(fn ($q) => $q->where('needs_action', true)->orWhere('type', 'escalation'))
            ->count();

        return view('tasks.followups', compact(
            'openTasks',
            'overdueTasks',
            'followupDueTasks',
            'reviewOrBlockedTasks',
            'recentFollowups',
            'escalationsCount',
            'staleDays'
        ));
    }

    public function store(Request $request, WorkTask $task)
    {
        $user = $request->user();
        abort_unless($task->isAccessibleBy($user), 403, __('مش مسموحلك تتابع المهمة دي.'));

        $data = $request->validate([
            'type'             => 'required|in:' . implode(',', array_keys(TaskFollowup::TYPES)),
            'note'             => 'required|string|max:3000',
            'progress_pct'     => 'nullable|integer|min:0|max:100',
            'hours_spent'      => 'nullable|numeric|min:0|max:500',
            'next_followup_at' => 'nullable|date',
            'needs_action'     => 'nullable|boolean',
            'new_status'       => 'nullable|in:' . implode(',', array_keys(WorkTask::STATUSES)),
        ]);

        $hoursSpent = (float) ($data['hours_spent'] ?? 0);
        $progress = isset($data['progress_pct']) ? (int) $data['progress_pct'] : null;

        TaskFollowup::create([
            'task_id'          => $task->id,
            'user_id'          => $user->id,
            'type'             => $data['type'],
            'note'             => $data['note'],
            'progress_pct'     => $progress,
            'hours_spent'      => $hoursSpent,
            'next_followup_at' => $data['next_followup_at'] ?? null,
            'needs_action'     => $request->boolean('needs_action'),
        ]);

        $task->last_followup_at = now();
        if (array_key_exists('next_followup_at', $data) && filled($data['next_followup_at'])) {
            $task->next_followup_at = $data['next_followup_at'];
        }
        if ($hoursSpent > 0) {
            $task->actual_hours = round(((float) $task->actual_hours) + $hoursSpent, 2);
        }
        if ($progress !== null) {
            $task->progress_pct = $progress;
        }
        if (!empty($data['new_status'])) {
            $task->status = $data['new_status'];
            if ($data['new_status'] === 'done') {
                $task->progress_pct = 100;
                $task->completed_at = now();
            } else {
                $task->completed_at = null;
            }
        }
        $task->save();

        ActivityLog::record('task_followup_logged', $task, ['name' => $task->code . ' - ' . $task->title]);

        return back()->with('success', __('تم تسجيل المتابعة وتحديث المهمة بنجاح'));
    }

    public function destroy(Request $request, WorkTask $task, TaskFollowup $followup)
    {
        $user = $request->user();
        abort_unless((int) $followup->task_id === (int) $task->id, 404);
        abort_unless($user->isSuperAdmin() || (int) $followup->user_id === (int) $user->id, 403);

        if ((float) $followup->hours_spent > 0) {
            $task->actual_hours = max(0, round(((float) $task->actual_hours) - (float) $followup->hours_spent, 2));
            $task->save();
        }
        $followup->delete();

        return back()->with('success', __('تم حذف سجل المتابعة'));
    }
}
