<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CrmAccount;
use App\Models\CrmDeal;
use App\Models\Folder;
use App\Models\HrDepartment;
use App\Models\Setting;
use App\Models\TaskAttachment;
use App\Models\TaskBoard;
use App\Models\TaskChecklist;
use App\Models\TaskFollowup;
use App\Models\User;
use App\Models\WorkTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $viewMode = $request->query('view', 'kanban') === 'list' ? 'list' : 'kanban';
        $q = trim((string) $request->query('q', ''));
        $boardId = $request->query('board_id');
        $assigneeId = $request->query('assignee_id');
        $priority = $request->query('priority');
        $category = $request->query('category');
        $scope = $request->query('scope', 'all');

        $tasksQuery = WorkTask::visibleTo($user)
            ->with(['board', 'assignee', 'creator', 'watchers', 'folder'])
            ->withCount([
                'checklists',
                'checklists as done_checklists_count' => fn ($c) => $c->where('is_done', true),
                'followups',
                'attachments',
            ])
            ->when($q !== '', fn ($qry) => $qry->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('tags', 'like', "%{$q}%");
            }))
            ->when(filled($boardId), fn ($qry) => $qry->where('board_id', $boardId))
            ->when(filled($assigneeId), fn ($qry) => $qry->where('assigned_to', $assigneeId))
            ->when(filled($priority), fn ($qry) => $qry->where('priority', $priority))
            ->when(filled($category), fn ($qry) => $qry->where('category', $category))
            ->when($scope === 'mine', fn ($qry) => $qry->where('assigned_to', $user->id))
            ->when($scope === 'created', fn ($qry) => $qry->where('created_by', $user->id))
            ->when($scope === 'overdue', fn ($qry) => $qry->whereNotIn('status', ['done', 'cancelled'])->whereNotNull('due_date')->where('due_date', '<', now()))
            ->when($scope === 'today', fn ($qry) => $qry->whereNotIn('status', ['done', 'cancelled'])->whereDate('due_date', today()))
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->orderByRaw("CASE WHEN due_date IS NULL THEN 1 ELSE 0 END, due_date ASC")
            ->latest('id');

        if ($viewMode === 'list') {
            $tasks = $tasksQuery->paginate(40)->withQueryString();
            $tasksByStatus = collect();
        } else {
            $tasks = $tasksQuery->limit(250)->get();
            $tasksByStatus = $tasks->groupBy('status');
        }
        $kanbanStatuses = ['todo', 'in_progress', 'review', 'blocked', 'done'];

        $nowStr = now()->toDateTimeString();
        $todayStr = now()->toDateString();
        $staleDays = max(1, (int) (Setting::tasksConfig()['stale_days'] ?? 3));
        $staleCutoff = now()->subDays($staleDays)->toDateTimeString();

        $taskAgg = WorkTask::visibleTo($user)->selectRaw("
            COUNT(*) as total_cnt,
            SUM(CASE WHEN status NOT IN ('done', 'cancelled') THEN 1 ELSE 0 END) as open_cnt,
            SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as done_cnt,
            SUM(CASE WHEN status = 'review' THEN 1 ELSE 0 END) as in_review_cnt,
            SUM(CASE WHEN status NOT IN ('done', 'cancelled') AND due_date IS NOT NULL AND SUBSTR(due_date, 1, 10) = ? THEN 1 ELSE 0 END) as due_today_cnt,
            SUM(CASE WHEN status NOT IN ('done', 'cancelled') AND due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) as overdue_cnt,
            SUM(CASE WHEN status NOT IN ('done', 'cancelled') AND ((next_followup_at IS NOT NULL AND next_followup_at <= ?) OR COALESCE(last_followup_at, updated_at, created_at) < ?) THEN 1 ELSE 0 END) as followup_due_cnt
        ", [$todayStr, $nowStr, $nowStr, $staleCutoff])->first();

        $totalCount = (int) ($taskAgg->total_cnt ?? 0);
        $doneCount = (int) ($taskAgg->done_cnt ?? 0);

        $summary = [
            'total'          => $totalCount,
            'open'           => (int) ($taskAgg->open_cnt ?? 0),
            'due_today'      => (int) ($taskAgg->due_today_cnt ?? 0),
            'overdue'        => (int) ($taskAgg->overdue_cnt ?? 0),
            'followup_due'   => (int) ($taskAgg->followup_due_cnt ?? 0),
            'in_review'      => (int) ($taskAgg->in_review_cnt ?? 0),
            'completion_pct' => $totalCount > 0 ? round(($doneCount / $totalCount) * 100, 1) : 0,
        ];

        $boards = TaskBoard::orderBy('sort_order')->orderBy('name')->get();
        $users = User::activeChoices(60, array_filter([$user->id, $assigneeId]));
        $departments = Schema::hasTable('hr_departments') ? HrDepartment::orderBy('name')->get() : collect();
        $folders = ($user->isAdmin() ? Folder::query() : Folder::visibleTo($user))->orderBy('name')->limit(80)->get();
        $crmAccounts = ($user->canAccessCrm() && Schema::hasTable('crm_accounts')) ? CrmAccount::visibleTo($user)->orderBy('name')->limit(100)->get() : collect();
        $crmDeals = ($user->canAccessCrm() && Schema::hasTable('crm_deals')) ? CrmDeal::visibleTo($user)->orderByDesc('id')->limit(100)->get() : collect();

        return view('tasks.index', compact(
            'viewMode', 'tasks', 'tasksByStatus', 'kanbanStatuses', 'summary',
            'boards', 'users', 'departments', 'folders', 'crmAccounts', 'crmDeals'
        ));
    }

    public function show(Request $request, WorkTask $task)
    {
        $user = $request->user();
        $this->authorizeTask($user, $task);

        $task->load([
            'board',
            'assignee',
            'creator',
            'watchers',
            'folder',
            'checklists.assignee',
            'followups.user',
            'attachments.uploader',
        ]);

        $boards = TaskBoard::orderBy('sort_order')->orderBy('name')->get();
        $users = User::activeChoices(60, array_filter([$user->id, $task->assigned_to, $task->created_by]));
        $departments = Schema::hasTable('hr_departments') ? HrDepartment::orderBy('name')->get() : collect();
        $folders = ($user->isAdmin() ? Folder::query() : Folder::visibleTo($user))->orderBy('name')->limit(80)->get();
        $crmAccounts = ($user->canAccessCrm() && Schema::hasTable('crm_accounts')) ? CrmAccount::visibleTo($user)->orderBy('name')->limit(100)->get() : collect();
        $crmDeals = ($user->canAccessCrm() && Schema::hasTable('crm_deals')) ? CrmDeal::visibleTo($user)->orderByDesc('id')->limit(100)->get() : collect();

        return view('tasks.show', compact(
            'task', 'boards', 'users', 'departments', 'folders', 'crmAccounts', 'crmDeals'
        ));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validateTask($request);
        $this->authorizeLinkedCrm($user, $data);

        $task = DB::transaction(function () use ($request, $user, $data) {
            $status = $data['status'] ?? 'todo';
            $progress = $status === 'done' ? 100 : (int) ($data['progress_pct'] ?? 0);

            $task = WorkTask::create([
                'board_id'         => $data['board_id'] ?? null,
                'title'            => $data['title'],
                'description'      => $data['description'] ?? null,
                'status'           => $status,
                'priority'         => $data['priority'],
                'category'         => $data['category'],
                'progress_pct'     => $progress,
                'start_date'       => $data['start_date'] ?? now()->toDateString(),
                'due_date'         => $data['due_date'] ?? null,
                'completed_at'     => $status === 'done' ? now() : null,
                'estimated_hours'  => (float) ($data['estimated_hours'] ?? 0),
                'recurrence'       => $data['recurrence'] ?? 'none',
                'assigned_to'      => $data['assigned_to'] ?? $user->id,
                'created_by'       => $user->id,
                'hr_department_id' => $data['hr_department_id'] ?? null,
                'folder_id'        => $data['folder_id'] ?? null,
                'crm_account_id'   => $data['crm_account_id'] ?? null,
                'crm_deal_id'      => $data['crm_deal_id'] ?? null,
                'next_followup_at' => $data['next_followup_at'] ?? null,
                'last_followup_at' => now(),
                'tags'             => $data['tags'] ?? null,
            ]);

            $watcherIds = collect($request->input('watchers', []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();
            if (!empty($watcherIds)) {
                $task->watchers()->sync($watcherIds);
            }

            $checklistLines = preg_split('/\r\n|\r|\n/', (string) $request->input('checklist_lines', ''));
            $order = 1;
            foreach ($checklistLines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                TaskChecklist::create([
                    'task_id'    => $task->id,
                    'title'      => mb_substr($line, 0, 250),
                    'sort_order' => $order++,
                ]);
            }

            TaskFollowup::create([
                'task_id'      => $task->id,
                'user_id'      => $user->id,
                'type'         => 'status_change',
                'note'         => __('تم إنشاء المهمة وتعيينها للتنفيذ'),
                'progress_pct' => $task->progress_pct,
            ]);

            return $task;
        });

        ActivityLog::record('task_created', $task, ['name' => $task->code . ' - ' . $task->title]);

        return redirect()->route('tasks.show', $task)->with('success', __('تم إنشاء المهمة بنجاح'));
    }

    public function update(Request $request, WorkTask $task)
    {
        $user = $request->user();
        $this->authorizeTask($user, $task);

        $data = $this->validateTask($request);
        $this->authorizeLinkedCrm($user, $data, $task);
        $oldStatus = $task->status;
        $newStatus = $data['status'] ?? $task->status;

        $task->update([
            'board_id'         => $data['board_id'] ?? null,
            'title'            => $data['title'],
            'description'      => $data['description'] ?? null,
            'status'           => $newStatus,
            'priority'         => $data['priority'],
            'category'         => $data['category'],
            'progress_pct'     => $newStatus === 'done' ? 100 : (int) ($data['progress_pct'] ?? $task->progress_pct),
            'start_date'       => $data['start_date'] ?? null,
            'due_date'         => $data['due_date'] ?? null,
            'completed_at'     => $newStatus === 'done' ? ($task->completed_at ?? now()) : null,
            'estimated_hours'  => (float) ($data['estimated_hours'] ?? 0),
            'recurrence'       => $data['recurrence'] ?? 'none',
            'assigned_to'      => $data['assigned_to'] ?? null,
            'hr_department_id' => $data['hr_department_id'] ?? null,
            'folder_id'        => $data['folder_id'] ?? null,
            'crm_account_id'   => $data['crm_account_id'] ?? null,
            'crm_deal_id'      => $data['crm_deal_id'] ?? null,
            'next_followup_at' => $data['next_followup_at'] ?? null,
            'tags'             => $data['tags'] ?? null,
        ]);

        if ($request->has('watchers_submitted')) {
            $watcherIds = collect($request->input('watchers', []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();
            $task->watchers()->sync($watcherIds);
        }

        if ($oldStatus !== $newStatus) {
            $this->handleStatusTransitionEffects($task, $user, $newStatus);
        }

        ActivityLog::record('task_updated', $task, ['name' => $task->code . ' - ' . $task->title]);

        return back()->with('success', __('تم تحديث بيانات المهمة بنجاح'));
    }

    public function moveStatus(Request $request, WorkTask $task)
    {
        $user = $request->user();
        $this->authorizeTask($user, $task);

        $data = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(WorkTask::STATUSES)),
        ]);

        $newStatus = $data['status'];
        if ($task->status !== $newStatus) {
            $task->status = $newStatus;
            if ($newStatus === 'done') {
                $task->progress_pct = 100;
                $task->completed_at = now();
            } else {
                $task->completed_at = null;
            }
            $task->save();

            $this->handleStatusTransitionEffects($task, $user, $newStatus);
            ActivityLog::record('task_status_changed', $task, [
                'name'   => $task->code,
                'status' => $newStatus,
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => $task->status, 'progress_pct' => $task->progress_pct]);
        }

        return back()->with('success', __('تم تحديث حالة المهمة إلى: :status', [
            'status' => __(WorkTask::STATUSES[$newStatus] ?? $newStatus),
        ]));
    }

    public function storeChecklist(Request $request, WorkTask $task)
    {
        $this->authorizeTask($request->user(), $task);

        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'assigned_to' => 'nullable|exists:users,id',
            'due_date'    => 'nullable|date',
        ]);

        $nextOrder = ((int) $task->checklists()->max('sort_order')) + 1;
        TaskChecklist::create([
            'task_id'     => $task->id,
            'title'       => $data['title'],
            'assigned_to' => $data['assigned_to'] ?? null,
            'due_date'    => $data['due_date'] ?? null,
            'sort_order'  => $nextOrder,
        ]);

        $task->syncChecklistProgress();

        return back()->with('success', __('تم إضافة البند الفرعي للمهمة'));
    }

    public function toggleChecklist(Request $request, WorkTask $task, TaskChecklist $checklist)
    {
        $this->authorizeTask($request->user(), $task);
        abort_unless((int) $checklist->task_id === (int) $task->id, 404);

        $checklist->is_done = !$checklist->is_done;
        $checklist->completed_at = $checklist->is_done ? now() : null;
        $checklist->save();

        $task->syncChecklistProgress();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'is_done' => $checklist->is_done, 'progress_pct' => $task->progress_pct]);
        }

        return back()->with('success', __('تم تحديث قائمة التحقق'));
    }

    public function destroyChecklist(Request $request, WorkTask $task, TaskChecklist $checklist)
    {
        $this->authorizeTask($request->user(), $task);
        abort_unless((int) $checklist->task_id === (int) $task->id, 404);

        $checklist->delete();
        $task->syncChecklistProgress();

        return back()->with('success', __('تم حذف البند الفرعي'));
    }

    public function uploadAttachment(Request $request, WorkTask $task)
    {
        $user = $request->user();
        $this->authorizeTask($user, $task);

        $request->validate([
            'file' => 'required|file|max:' . (Setting::maxUploadMb() * 1024),
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $allowed = Setting::allowedExtensions();
        if (in_array($ext, Setting::FORBIDDEN_EXTENSIONS, true) || (!empty($allowed) && !in_array($ext, $allowed, true))) {
            return back()->withErrors(['file' => __('امتداد الملف غير مسموح به أمنياً.')]);
        }

        $storedPath = Storage::disk('local')->putFile("tasks/{$task->id}", $file);

        TaskAttachment::create([
            'task_id'       => $task->id,
            'uploaded_by'   => $user->id,
            'original_name' => $file->getClientOriginalName(),
            'stored_path'   => $storedPath,
            'mime_type'     => $file->getClientMimeType(),
            'size'          => (int) $file->getSize(),
        ]);

        return back()->with('success', __('تم إرفاق الملف بالمهمة بنجاح'));
    }

    public function downloadAttachment(Request $request, WorkTask $task, TaskAttachment $attachment)
    {
        $this->authorizeTask($request->user(), $task);
        abort_unless((int) $attachment->task_id === (int) $task->id, 404);

        $clean = ltrim(str_replace('\\', '/', $attachment->stored_path), '/');
        abort_if(str_contains($clean, '..') || !Storage::disk('local')->exists($clean), 404);

        $safeName = str_replace(["\r", "\n", '"', '/'], '_', $attachment->original_name);

        return response()->download(Storage::disk('local')->path($clean), $safeName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroyAttachment(Request $request, WorkTask $task, TaskAttachment $attachment)
    {
        $this->authorizeTask($request->user(), $task);
        abort_unless((int) $attachment->task_id === (int) $task->id, 404);

        $clean = ltrim(str_replace('\\', '/', $attachment->stored_path), '/');
        if (!str_contains($clean, '..') && Storage::disk('local')->exists($clean)) {
            Storage::disk('local')->delete($clean);
        }
        $attachment->delete();

        return back()->with('success', __('تم حذف المرفق'));
    }

    public function destroy(Request $request, WorkTask $task)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || (int) $task->created_by === (int) $user->id, 403, __('مش مسموحلك تحذف المهمة دي.'));

        ActivityLog::record('task_deleted', $task, ['name' => $task->code . ' - ' . $task->title]);
        $task->delete();

        return redirect()->route('tasks.index')->with('success', __('تم حذف المهمة'));
    }

    public function exportCsv(Request $request)
    {
        $user = $request->user();
        $filename = 'nubar-tasks-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($user) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Code', 'Title', 'Board', 'Status', 'Priority', 'Category', 'Progress %', 'Assignee', 'Due Date', 'Est Hours', 'Actual Hours', 'Last Follow-up']);
            WorkTask::visibleTo($user)
                ->with(['board', 'assignee', 'creator'])
                ->orderByDesc('id')
                ->chunk(500, function ($tasks) use ($out) {
                    foreach ($tasks as $t) {
                        fputcsv($out, [
                            $t->code,
                            $t->title,
                            $t->board?->display_name ?? '-',
                            __(WorkTask::STATUSES[$t->status] ?? $t->status),
                            __(WorkTask::PRIORITIES[$t->priority] ?? $t->priority),
                            __(WorkTask::CATEGORIES[$t->category] ?? $t->category),
                            $t->progress_pct,
                            $t->assignee?->name ?? '-',
                            $t->due_date?->format('Y-m-d H:i') ?? '-',
                            $t->estimated_hours,
                            $t->actual_hours,
                            $t->last_followup_at?->format('Y-m-d H:i') ?? '-',
                        ]);
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validateTask(Request $request): array
    {
        return $request->validate([
            'board_id'         => 'nullable|exists:task_boards,id',
            'title'            => 'required|string|max:220',
            'description'      => 'nullable|string|max:5000',
            'status'           => 'nullable|in:' . implode(',', array_keys(WorkTask::STATUSES)),
            'priority'         => 'required|in:' . implode(',', array_keys(WorkTask::PRIORITIES)),
            'category'         => 'required|in:' . implode(',', array_keys(WorkTask::CATEGORIES)),
            'progress_pct'     => 'nullable|integer|min:0|max:100',
            'start_date'       => 'nullable|date',
            'due_date'         => 'nullable|date',
            'estimated_hours'  => 'nullable|numeric|min:0|max:9999',
            'recurrence'       => 'nullable|in:' . implode(',', array_keys(WorkTask::RECURRENCES)),
            'assigned_to'      => 'nullable|exists:users,id',
            'hr_department_id' => 'nullable|integer',
            'folder_id'        => 'nullable|exists:folders,id',
            'crm_account_id'   => 'nullable|integer',
            'crm_deal_id'      => 'nullable|integer',
            'next_followup_at' => 'nullable|date',
            'tags'             => 'nullable|string|max:250',
        ]);
    }

    private function authorizeTask(User $user, WorkTask $task): void
    {
        abort_unless($task->isAccessibleBy($user), 403, __('مش مسموحلك تشوف أو تعدل المهمة دي.'));
    }

    private function authorizeLinkedCrm(User $user, array $data, ?WorkTask $existing = null): void
    {
        $accountId = $data['crm_account_id'] ?? null;
        if ($accountId && (int) $accountId !== (int) ($existing?->crm_account_id ?? 0)) {
            $acc = Schema::hasTable('crm_accounts') ? CrmAccount::find($accountId) : null;
            abort_unless($acc && $acc->isAccessibleBy($user), 403);
        }

        $dealId = $data['crm_deal_id'] ?? null;
        if ($dealId && (int) $dealId !== (int) ($existing?->crm_deal_id ?? 0)) {
            $deal = Schema::hasTable('crm_deals') ? CrmDeal::find($dealId) : null;
            abort_unless($deal && $deal->isAccessibleBy($user), 403);
        }
    }

    private function handleStatusTransitionEffects(WorkTask $task, User $actor, string $newStatus): void
    {
        TaskFollowup::create([
            'task_id'      => $task->id,
            'user_id'      => $actor->id,
            'type'         => 'status_change',
            'note'         => __('تم تغيير حالة المهمة إلى: :status', [
                'status' => __(WorkTask::STATUSES[$newStatus] ?? $newStatus),
            ]),
            'progress_pct' => $task->progress_pct,
        ]);

        $task->last_followup_at = now();
        $task->save();

        if ($newStatus === 'done' && $task->recurrence !== 'none') {
            $this->spawnNextRecurringTask($task, $actor);
        }
    }

    private function spawnNextRecurringTask(WorkTask $task, User $actor): void
    {
        $shift = fn ($dt) => match ($task->recurrence) {
            'daily'   => $dt?->copy()->addDay(),
            'weekly'  => $dt?->copy()->addWeek(),
            'monthly' => $dt?->copy()->addMonth(),
            default   => $dt,
        };

        $clone = WorkTask::create([
            'board_id'         => $task->board_id,
            'title'            => $task->title,
            'description'      => $task->description,
            'status'           => 'todo',
            'priority'         => $task->priority,
            'category'         => $task->category,
            'progress_pct'     => 0,
            'start_date'       => $shift($task->start_date) ?? now()->toDateString(),
            'due_date'         => $shift($task->due_date),
            'estimated_hours'  => $task->estimated_hours,
            'recurrence'       => $task->recurrence,
            'assigned_to'      => $task->assigned_to,
            'created_by'       => $task->created_by ?? $actor->id,
            'hr_department_id' => $task->hr_department_id,
            'folder_id'        => $task->folder_id,
            'crm_account_id'   => $task->crm_account_id,
            'crm_deal_id'      => $task->crm_deal_id,
            'next_followup_at' => $shift($task->next_followup_at),
            'last_followup_at' => now(),
            'tags'             => $task->tags,
        ]);

        $watcherIds = $task->watchers()->pluck('users.id')->all();
        if (!empty($watcherIds)) {
            $clone->watchers()->sync($watcherIds);
        }

        foreach ($task->checklists as $item) {
            TaskChecklist::create([
                'task_id'     => $clone->id,
                'title'       => $item->title,
                'assigned_to' => $item->assigned_to,
                'sort_order'  => $item->sort_order,
            ]);
        }

        TaskFollowup::create([
            'task_id'      => $clone->id,
            'user_id'      => $actor->id,
            'type'         => 'followup',
            'note'         => __('مهمة متكررة مولدة تلقائياً من :code', ['code' => $task->code]),
            'progress_pct' => 0,
        ]);
    }
}
