@extends('layouts.dms')
@section('title', __('إدارة المهام والتاسكات'))

@section('content')
<div x-data="{
        taskModal: false,
        draggingTaskId: null,
        moveTaskStatus(taskId, status) {
            if (!taskId || !status) return;
            fetch('/tasks/' + taskId + '/move', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ status: status })
            }).then(res => {
                if (res.ok) window.location.reload();
            });
        }
     }"
     class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">📋 {{ __('إدارة المهام ومتابعة التاسكات') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('لوحة Kanban تفاعلية، قوائم تحقق، تتبع ساعات العمل، والتكرار التلقائي والربط بأرشيف الملفات') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-xs font-semibold">
                <a href="{{ route('tasks.index', array_merge(request()->query(), ['view' => 'kanban'])) }}"
                   class="rounded-md px-3 py-1.5 {{ $viewMode === 'kanban' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    🗂️ Kanban
                </a>
                <a href="{{ route('tasks.index', array_merge(request()->query(), ['view' => 'list'])) }}"
                   class="rounded-md px-3 py-1.5 {{ $viewMode === 'list' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    📋 {{ __('جدول المتابعة') }}
                </a>
            </div>
            <a href="{{ route('tasks.followups') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                🔔 {{ __('رادار المتابعة') }} ({{ $summary['followup_due'] }})
            </a>
            <a href="{{ route('tasks.export') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                📥 CSV
            </a>
            <button type="button" @click="taskModal = true"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
                ➕ {{ __('مهمة جديدة') }}
            </button>
        </div>
    </div>

    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('مهام مفتوحة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $summary['open'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('مهام اليوم') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-sky-700 tabular-nums">{{ $summary['due_today'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('متأخرة التسليم') }}</div>
            <div class="mt-1.5 text-2xl font-bold {{ $summary['overdue'] > 0 ? 'text-rose-700' : 'text-emerald-700' }} tabular-nums">{{ $summary['overdue'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('مطلوب متابعة') }}</div>
            <div class="mt-1.5 text-2xl font-bold {{ $summary['followup_due'] > 0 ? 'text-amber-700' : 'text-emerald-700' }} tabular-nums">{{ $summary['followup_due'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('قيد المراجعة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-purple-700 tabular-nums">{{ $summary['in_review'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('معدل الإنجاز') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ $summary['completion_pct'] }}%</div>
        </div>
    </div>

    {{-- Quick Scope Tabs + Filters --}}
    <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 pb-3 text-xs font-semibold">
            @php
                $scopes = [
                    'all'     => __('جميع المهام'),
                    'mine'    => __('المسندة لي'),
                    'today'   => __('تستحق اليوم'),
                    'overdue' => __('المتأخرة'),
                    'created' => __('التي أنشأتها'),
                ];
                $activeScope = request('scope', 'all');
            @endphp
            @foreach ($scopes as $sk => $sl)
                <a href="{{ route('tasks.index', array_merge(request()->query(), ['scope' => $sk])) }}"
                   class="rounded-lg px-3 py-1.5 transition {{ $activeScope === $sk ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $sl }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('tasks.index') }}" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <input type="hidden" name="scope" value="{{ $activeScope }}">
            <div class="min-w-[200px] flex-1">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث بعنوان المهمة، الكود، الوصف، أو الوسوم...') }}" class="dms-input h-9">
            </div>
            <select name="board_id" class="dms-select h-9 w-auto min-w-[150px]">
                <option value="">{{ __('كل اللوحات') }}</option>
                @foreach ($boards as $b)
                    <option value="{{ $b->id }}" @selected(request('board_id') == $b->id)>{{ $b->icon }} {{ $b->display_name }}</option>
                @endforeach
            </select>
            <select name="assignee_id" class="dms-select h-9 w-auto min-w-[150px]">
                <option value="">{{ __('كل الموظفين') }}</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected(request('assignee_id') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
            <select name="priority" class="dms-select h-9 w-auto min-w-[125px]">
                <option value="">{{ __('كل الأولويات') }}</option>
                @foreach (\App\Models\WorkTask::PRIORITIES as $pk => $pl)
                    <option value="{{ $pk }}" @selected(request('priority') === $pk)>{{ __($pl) }}</option>
                @endforeach
            </select>
            <select name="category" class="dms-select h-9 w-auto min-w-[130px]">
                <option value="">{{ __('كل التصنيفات') }}</option>
                @foreach (\App\Models\WorkTask::CATEGORIES as $ck => $cl)
                    <option value="{{ $ck }}" @selected(request('category') === $ck)>{{ __($cl) }}</option>
                @endforeach
            </select>
            <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('عرض') }}</button>
        </form>
    </div>

    @if ($viewMode === 'kanban')
        {{-- Interactive Drag & Drop Kanban Board --}}
        <div class="flex gap-4 overflow-x-auto pb-4">
            @foreach ($kanbanStatuses as $stKey)
                @php
                    $colTasks = $tasksByStatus->get($stKey, collect());
                    $stHeader = match ($stKey) {
                        'in_progress' => 'border-sky-500 bg-sky-50/70',
                        'review'      => 'border-purple-500 bg-purple-50/70',
                        'blocked'     => 'border-rose-500 bg-rose-50/70',
                        'done'        => 'border-emerald-500 bg-emerald-50/70',
                        default       => 'border-amber-500 bg-amber-50/70',
                    };
                @endphp
                <div @dragover.prevent
                     @drop.prevent="moveTaskStatus(draggingTaskId, '{{ $stKey }}')"
                     class="flex w-72 shrink-0 flex-col rounded-xl border border-slate-200 bg-slate-100/60">
                    <div class="rounded-t-xl border-t-4 px-3.5 py-3 {{ $stHeader }}">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-bold text-slate-900">{{ __(\App\Models\WorkTask::STATUSES[$stKey]) }}</h2>
                            <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-bold text-slate-700 tabular-nums">{{ $colTasks->count() }}</span>
                        </div>
                    </div>

                    <div class="flex-1 space-y-2.5 p-2.5 min-h-[300px]">
                        @forelse ($colTasks as $task)
                            <div draggable="true"
                                 @dragstart="draggingTaskId = {{ $task->id }}"
                                 @dragend="draggingTaskId = null"
                                 class="cursor-grab rounded-xl border bg-white p-3 shadow-sm transition hover:shadow {{ $task->is_overdue ? 'border-rose-300 ring-1 ring-rose-100' : 'border-slate-200' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-mono text-[10px] font-semibold text-slate-400" dir="ltr">{{ $task->code }}</span>
                                    <div class="flex items-center gap-1">
                                        @if ($task->is_overdue)
                                            <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-700">{{ __('متأخرة') }}</span>
                                        @elseif ($task->is_followup_due)
                                            <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">{{ __('متابعة') }}</span>
                                        @endif
                                        <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $task->priorityBadgeClass() }}">
                                            {{ __(\App\Models\WorkTask::PRIORITIES[$task->priority] ?? $task->priority) }}
                                        </span>
                                    </div>
                                </div>

                                <a href="{{ route('tasks.show', $task) }}"
                                   class="mt-1.5 block text-sm font-bold text-slate-900 hover:text-brand line-clamp-2">
                                    {{ $task->title }}
                                </a>

                                @if ($task->board)
                                    <div class="mt-1 text-[11px] text-slate-500">
                                        {{ $task->board->icon }} {{ $task->board->display_name }}
                                    </div>
                                @endif

                                {{-- Progress bar --}}
                                <div class="mt-2.5">
                                    <div class="flex items-center justify-between text-[10px] text-slate-500 tabular-nums">
                                        <span>{{ __('الإنجاز') }}</span>
                                        <span class="font-bold">{{ $task->progress_pct }}%</span>
                                    </div>
                                    <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full {{ $task->progress_pct >= 100 ? 'bg-emerald-500' : 'bg-indigo-600' }}"
                                             style="width: {{ $task->progress_pct }}%"></div>
                                    </div>
                                </div>

                                <div class="mt-2.5 flex items-center justify-between border-t border-slate-100 pt-2 text-[11px] text-slate-500">
                                    <div class="flex items-center gap-2">
                                        <span class="truncate max-w-[110px]">👤 {{ $task->assignee?->name ?? __('غير مسند') }}</span>
                                        @if ($task->checklists_count > 0)
                                            <span class="tabular-nums">☑️ {{ $task->done_checklists_count }}/{{ $task->checklists_count }}</span>
                                        @endif
                                        @if ($task->followups_count > 0)
                                            <span class="tabular-nums">💬 {{ $task->followups_count }}</span>
                                        @endif
                                    </div>
                                    @if ($task->due_date)
                                        <span dir="ltr" class="tabular-nums {{ $task->is_overdue ? 'font-bold text-rose-600' : 'text-slate-400' }}">
                                            {{ $task->due_date->format('m-d') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="rounded-lg border border-dashed border-slate-300 py-8 text-center text-xs text-slate-400">
                                {{ __('اسحب المهمة هنا') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @else
        {{-- Detailed Tracking Table --}}
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('المهمة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('اللوحة والتصنيف') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('المسؤول') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الحالة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الأولوية') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الإنجاز') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الاستحقاق') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('آخر متابعة') }}</th>
                        <th class="px-4 py-3 text-end"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tasks as $task)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('tasks.show', $task) }}" class="font-bold text-slate-900 hover:text-brand">
                                    <span class="font-mono text-[10px] text-slate-400 me-1" dir="ltr">{{ $task->code }}</span>
                                    {{ $task->title }}
                                </a>
                                <div class="mt-0.5 text-[11px] text-slate-400">
                                    @if ($task->checklists_count > 0)
                                        ☑️ {{ $task->done_checklists_count }}/{{ $task->checklists_count }} ·
                                    @endif
                                    💬 {{ $task->followups_count }} {{ __('متابعة') }}
                                    @if ($task->attachments_count > 0)
                                        · 📎 {{ $task->attachments_count }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <div>{{ $task->board?->icon }} {{ $task->board?->display_name ?? '—' }}</div>
                                <div class="text-[11px] text-slate-400">{{ __(\App\Models\WorkTask::CATEGORIES[$task->category] ?? $task->category) }}</div>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-700">{{ $task->assignee?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $task->statusBadgeClass() }}">
                                    {{ __(\App\Models\WorkTask::STATUSES[$task->status] ?? $task->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $task->priorityBadgeClass() }}">
                                    {{ __(\App\Models\WorkTask::PRIORITIES[$task->priority] ?? $task->priority) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 w-28 tabular-nums">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-indigo-600" style="width: {{ $task->progress_pct }}%"></div>
                                    </div>
                                    <span class="font-bold">{{ $task->progress_pct }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 tabular-nums" dir="ltr">
                                @if ($task->due_date)
                                    <span class="{{ $task->is_overdue ? 'font-bold text-rose-600' : 'text-slate-600' }}">
                                        {{ $task->due_date->format('Y-m-d H:i') }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[11px] text-slate-500">
                                {{ $task->last_followup_at?->diffForHumans() ?? '—' }}
                                @if ($task->is_followup_due)
                                    <span class="ms-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">{{ __('متابعة') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <a href="{{ route('tasks.show', $task) }}" class="font-semibold text-brand hover:underline">{{ __('متابعة وتفاصيل') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-slate-400">{{ __('لا توجد مهام مطابقة للبحث') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($tasks instanceof \Illuminate\Pagination\AbstractPaginator && $tasks->hasPages())
            <div class="mt-4">
                {{ $tasks->links() }}
            </div>
        @endif
    @endif

    {{-- Create Task Modal --}}
    <div x-show="taskModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="taskModal = false" class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-center justify-between border-b pb-3">
                <h3 class="text-base font-bold text-slate-900">➕ {{ __('إنشاء مهمة جديدة') }}</h3>
                <button type="button" @click="taskModal = false" class="text-slate-400 hover:text-slate-700">✕</button>
            </div>

            <form method="POST" action="{{ route('tasks.store') }}" class="space-y-4 text-xs">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('عنوان المهمة') }} *</label>
                        <input type="text" name="title" required placeholder="{{ __('مثال: مراجعة عقود الموردين وإرسال الملخص للإدارة') }}" class="dms-input">
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('اللوحة (Board)') }}</label>
                        <select name="board_id" class="dms-select"
                                data-quick-add-url="{{ route('tasks.boards.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-label="{{ __('إضافة لوحة جديدة...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم اللوحة الجديدة...') }}"
                                data-quick-add-sync="task_board">
                            <option value="">{{ __('بدون لوحة محددة') }}</option>
                            @foreach ($boards as $b)
                                <option value="{{ $b->id }}">{{ $b->icon }} {{ $b->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المسؤول عن التنفيذ') }}</label>
                        <select name="assigned_to" class="dms-select">
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" @selected($u->id === auth()->id())>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الأولوية') }} *</label>
                        <select name="priority" required class="dms-select">
                            @foreach (\App\Models\WorkTask::PRIORITIES as $pk => $pl)
                                <option value="{{ $pk }}" @selected($pk === 'medium')>{{ __($pl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('التصنيف') }} *</label>
                        <select name="category" required class="dms-select">
                            @foreach (\App\Models\WorkTask::CATEGORIES as $ck => $cl)
                                <option value="{{ $ck }}">{{ __($cl) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تاريخ البدء') }}</label>
                        <input type="date" name="start_date" value="{{ now()->toDateString() }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الموعد النهائي للاستحقاق') }}</label>
                        <input type="datetime-local" name="due_date" class="dms-input" dir="ltr">
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الساعات المقدرة') }}</label>
                        <input type="number" step="0.5" min="0" name="estimated_hours" value="2" class="dms-input" dir="ltr">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('التكرار التلقائي') }}</label>
                        <select name="recurrence" class="dms-select">
                            @foreach (\App\Models\WorkTask::RECURRENCES as $rk => $rl)
                                <option value="{{ $rk }}">{{ __($rl) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('موعد المتابعة القادمة') }}</label>
                        <input type="datetime-local" name="next_followup_at" class="dms-input" dir="ltr">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('ربط بفولدر أرشيف DMS') }}</label>
                        <select name="folder_id" class="dms-select"
                                data-quick-add-url="{{ route('folders.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-extra='@json(["module" => "tasks"])'
                                data-quick-add-label="{{ __('إضافة فولدر جديد...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم الفولدر الجديد...') }}"
                                data-quick-add-sync="dms_folder">
                            <option value="">{{ __('بدون ربط') }}</option>
                            @foreach ($folders as $f)
                                <option value="{{ $f->id }}">{{ $f->display_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('القسم (HR)') }}</label>
                        <select name="hr_department_id" class="dms-select"
                                data-quick-add-url="{{ route('hr.quick_department') }}"
                                data-quick-add-field="name"
                                data-quick-add-label="{{ __('إضافة قسم جديد...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم القسم الجديد...') }}"
                                data-quick-add-sync="hr_department">
                            <option value="">{{ __('بدون') }}</option>
                            @foreach ($departments as $d)
                                <option value="{{ $d->id }}">{{ $d->display_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($crmDeals->isNotEmpty())
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('ربط بصفقة CRM') }}</label>
                            <select name="crm_deal_id" class="dms-select">
                                <option value="">{{ __('بدون') }}</option>
                                @foreach ($crmDeals as $cd)
                                    <option value="{{ $cd->id }}">{{ $cd->code }} - {{ $cd->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المتابعون / المشاركون (Watchers)') }}</label>
                        <div class="flex flex-wrap gap-3 rounded-lg border border-slate-200 bg-slate-50 p-2.5 max-h-28 overflow-y-auto">
                            @foreach ($users as $u)
                                <label class="inline-flex items-center gap-1.5">
                                    <input type="checkbox" name="watchers[]" value="{{ $u->id }}">
                                    <span>{{ $u->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('قائمة المهام الفرعية الأولية (بند في كل سطر - اختياري)') }}</label>
                        <textarea name="checklist_lines" rows="3" placeholder="{{ __('مثال:&#10;تجهيز البيانات&#10;مراجعة المدير&#10;اعتماد النسخة النهائية') }}"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('وصف المهمة والتعليمات') }}</label>
                        <textarea name="description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t pt-3">
                    <button type="button" @click="taskModal = false" class="rounded-lg border px-4 py-2 text-slate-600 hover:bg-slate-50">{{ __('إلغاء') }}</button>
                    <button class="btn-brand rounded-lg px-5 py-2 font-semibold">{{ __('حفظ وإنشاء المهمة') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
