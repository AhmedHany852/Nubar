@extends('layouts.dms')
@section('title', $task->code . ' · ' . $task->title)

@section('content')
<div x-data="{ editModal: false }" class="space-y-6">
    {{-- Header & Actions --}}
    <div class="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('tasks.index') }}" class="font-semibold text-brand hover:underline">← {{ __('لوحة المهام') }}</a>
                <span class="text-slate-300">/</span>
                <span class="font-mono font-bold text-slate-500" dir="ltr">{{ $task->code }}</span>
                <span class="rounded-full border px-2.5 py-0.5 font-semibold {{ $task->statusBadgeClass() }}">
                    {{ __(\App\Models\WorkTask::STATUSES[$task->status] ?? $task->status) }}
                </span>
                <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $task->priorityBadgeClass() }}">
                    {{ __(\App\Models\WorkTask::PRIORITIES[$task->priority] ?? $task->priority) }}
                </span>
                @if ($task->is_overdue)
                    <span class="rounded-full bg-rose-100 px-2.5 py-0.5 font-bold text-rose-700">⚠️ {{ __('متأخرة') }}</span>
                @endif
            </div>
            <h1 class="mt-2 text-xl font-bold text-slate-900">{{ $task->title }}</h1>
            @if ($task->description)
                <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-slate-600">{{ $task->description }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="editModal = true"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                ✏️ {{ __('تعديل المهمة') }}
            </button>
            @if (auth()->user()->isSuperAdmin() || (int) $task->created_by === (int) auth()->id())
                <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                      onsubmit="return confirm(@js(__('حذف هذه المهمة نهائياً؟')))">
                    @csrf @method('DELETE')
                    <button class="inline-flex h-9 items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                        🗑️ {{ __('حذف') }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Quick Status Transition Stepper --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="mb-2 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-700">{{ __('نقل سريع لحالة المهمة') }}</span>
            <span class="font-bold tabular-nums text-brand">{{ __('نسبة الإنجاز') }}: {{ $task->progress_pct }}%</span>
        </div>
        <div class="mb-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full {{ $task->progress_pct >= 100 ? 'bg-emerald-500' : 'bg-indigo-600' }} transition-all"
                 style="width: {{ $task->progress_pct }}%"></div>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach (\App\Models\WorkTask::STATUSES as $stKey => $stLabel)
                <form method="POST" action="{{ route('tasks.move', $task) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $stKey }}">
                    <button class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $task->status === $stKey ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                        {{ __($stLabel) }}
                    </button>
                </form>
            @endforeach
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Left Column: Checklists & Follow-up Logger + Timeline --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Subtasks / Checklists --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">☑️ {{ __('قائمة المهام الفرعية (Checklist)') }}</h2>
                    <span class="text-xs text-slate-500 tabular-nums">
                        {{ $task->checklists->where('is_done', true)->count() }} / {{ $task->checklists->count() }}
                    </span>
                </div>

                <div class="space-y-2">
                    @forelse ($task->checklists as $item)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2 text-xs">
                            <form method="POST" action="{{ route('tasks.checklists.toggle', [$task, $item]) }}" class="flex flex-1 items-center gap-2.5">
                                @csrf @method('PATCH')
                                <button type="submit"
                                        class="flex h-5 w-5 shrink-0 items-center justify-center rounded border text-[11px] {{ $item->is_done ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent hover:border-slate-500' }}">
                                    ✓
                                </button>
                                <span class="{{ $item->is_done ? 'line-through text-slate-400' : 'font-medium text-slate-800' }}">{{ $item->title }}</span>
                            </form>
                            <form method="POST" action="{{ route('tasks.checklists.destroy', [$task, $item]) }}">
                                @csrf @method('DELETE')
                                <button class="text-[11px] text-slate-400 hover:text-rose-600">✕</button>
                            </form>
                        </div>
                    @empty
                        <p class="py-3 text-center text-xs text-slate-400">{{ __('لا توجد بنود فرعية مضافة بعد') }}</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('tasks.checklists.store', $task) }}" class="mt-3 flex gap-2 border-t border-slate-100 pt-3">
                    @csrf
                    <input type="text" name="title" required placeholder="{{ __('أضف بنداً فرعياً جديداً...') }}" class="dms-input h-9 flex-1 text-xs">
                    <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold whitespace-nowrap">➕ {{ __('إضافة') }}</button>
                </form>
            </div>

            {{-- Log Follow-up / Progress Check-in --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🔔 {{ __('تسجيل متابعة وتحديث الإنجاز') }}</h2>
                <form method="POST" action="{{ route('tasks.followups.store', $task) }}" class="space-y-3 text-xs">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-4">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-600">{{ __('نوع المتابعة') }}</label>
                            <select name="type" class="dms-select h-9">
                                @foreach (\App\Models\TaskFollowup::TYPES as $tk => $tl)
                                    <option value="{{ $tk }}">{{ __($tl) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-600">{{ __('تحديث الإنجاز (%)') }}</label>
                            <input type="number" min="0" max="100" name="progress_pct" value="{{ $task->progress_pct }}" class="dms-input h-9" dir="ltr">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-600">{{ __('ساعات عمل مضافة') }}</label>
                            <input type="number" step="0.25" min="0" max="500" name="hours_spent" value="0" class="dms-input h-9" dir="ltr">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-600">{{ __('تحديث الحالة (اختياري)') }}</label>
                            <select name="new_status" class="dms-select h-9">
                                <option value="">{{ __('الإبقاء كما هي') }}</option>
                                @foreach (\App\Models\WorkTask::STATUSES as $sk => $sl)
                                    <option value="{{ $sk }}">{{ __($sl) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold text-slate-600">{{ __('تفاصيل المتابعة / ما تم إنجازه / المعوقات') }} *</label>
                        <textarea name="note" required rows="2" placeholder="{{ __('اكتب ملخص المتابعة أو نتيجة التنفيذ...') }}"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-4">
                            <div class="flex items-center gap-2">
                                <label class="font-semibold text-slate-600">{{ __('موعد المتابعة القادمة') }}:</label>
                                <input type="datetime-local" name="next_followup_at" class="dms-input h-8 w-auto" dir="ltr">
                            </div>
                            <label class="inline-flex items-center gap-1.5 font-semibold text-rose-700">
                                <input type="checkbox" name="needs_action" value="1">
                                {{ __('يتطلب تدخل / تصعيد عاجل') }}
                            </label>
                        </div>
                        <button class="btn-brand h-9 rounded-lg px-5 font-semibold">{{ __('حفظ المتابعة') }}</button>
                    </div>
                </form>
            </div>

            {{-- Follow-up Timeline --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-4 text-sm font-bold text-slate-900">📜 {{ __('سجل المتابعات والتحديثات') }} ({{ $task->followups->count() }})</h2>
                <div class="space-y-3">
                    @forelse ($task->followups as $fu)
                        <div class="rounded-xl border p-3.5 text-xs {{ $fu->needs_action || $fu->type === 'escalation' ? 'border-rose-200 bg-rose-50/50' : 'border-slate-100 bg-slate-50/70' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-slate-900">{{ $fu->user?->name ?? __('النظام') }}</span>
                                    <span class="rounded bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-600 border">
                                        {{ __(\App\Models\TaskFollowup::TYPES[$fu->type] ?? $fu->type) }}
                                    </span>
                                    @if ($fu->needs_action)
                                        <span class="rounded bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white">🚨 {{ __('تصعيد') }}</span>
                                    @endif
                                    @if ($fu->progress_pct !== null)
                                        <span class="rounded bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700 tabular-nums">{{ $fu->progress_pct }}%</span>
                                    @endif
                                    @if ((float) $fu->hours_spent > 0)
                                        <span class="rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 tabular-nums">+{{ $fu->hours_spent }}h</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 text-[11px] text-slate-400">
                                    <span>{{ $fu->created_at?->diffForHumans() }}</span>
                                    @if (auth()->user()->isSuperAdmin() || (int) $fu->user_id === (int) auth()->id())
                                        <form method="POST" action="{{ route('tasks.followups.destroy', [$task, $fu]) }}">
                                            @csrf @method('DELETE')
                                            <button class="text-slate-400 hover:text-rose-600">✕</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                            <p class="mt-2 whitespace-pre-line text-slate-700">{{ $fu->note }}</p>
                            @if ($fu->next_followup_at)
                                <div class="mt-1.5 text-[11px] text-amber-700" dir="ltr">
                                    🔔 {{ __('متابعة قادمة') }}: {{ $fu->next_followup_at->format('Y-m-d H:i') }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد متابعات مسجلة لهذه المهمة بعد') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column: Details, Watchers, Links & Attachments --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm text-xs space-y-3">
                <h2 class="text-sm font-bold text-slate-900 border-b pb-2">📌 {{ __('تفاصيل المهمة') }}</h2>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('اللوحة') }}:</span><span class="font-semibold">{{ $task->board?->icon }} {{ $task->board?->display_name ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('التصنيف') }}:</span><span class="font-semibold">{{ __(\App\Models\WorkTask::CATEGORIES[$task->category] ?? $task->category) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('المسؤول') }}:</span><span class="font-semibold">{{ $task->assignee?->name ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('أنشئت بواسطة') }}:</span><span class="font-semibold">{{ $task->creator?->name ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('تاريخ البدء') }}:</span><span dir="ltr" class="tabular-nums">{{ $task->start_date?->format('Y-m-d') ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('الاستحقاق') }}:</span><span dir="ltr" class="tabular-nums font-semibold {{ $task->is_overdue ? 'text-rose-700' : '' }}">{{ $task->due_date?->format('Y-m-d H:i') ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('آخر متابعة') }}:</span><span>{{ $task->last_followup_at?->diffForHumans() ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('المتابعة القادمة') }}:</span><span dir="ltr" class="tabular-nums">{{ $task->next_followup_at?->format('Y-m-d H:i') ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('الساعات (فعلي / مقدر)') }}:</span><span dir="ltr" class="font-bold tabular-nums">{{ $task->actual_hours }}h / {{ $task->estimated_hours }}h</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('التكرار') }}:</span><span class="font-semibold">{{ __(\App\Models\WorkTask::RECURRENCES[$task->recurrence] ?? $task->recurrence) }}</span></div>

                @if ($task->folder)
                    <div class="border-t pt-2.5">
                        <span class="text-slate-500 block mb-1">{{ __('فولدر DMS المرتبط') }}:</span>
                        <a href="{{ route('folders.show', $task->folder) }}" class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-2.5 py-1 font-semibold text-indigo-700 hover:bg-indigo-100">
                            📁 {{ $task->folder->display_name }}
                        </a>
                    </div>
                @endif

                @if ($task->crmDeal)
                    <div class="border-t pt-2.5">
                        <span class="text-slate-500 block mb-1">{{ __('صفقة CRM المرتبطة') }}:</span>
                        <a href="{{ route('crm.deals.show', $task->crmDeal) }}" class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-2.5 py-1 font-semibold text-amber-800 hover:bg-amber-100">
                            💼 {{ $task->crmDeal->code }} - {{ $task->crmDeal->title }}
                        </a>
                    </div>
                @endif
            </div>

            {{-- Watchers --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm text-xs">
                <h2 class="mb-3 text-sm font-bold text-slate-900">👀 {{ __('المتابعون (Watchers)') }}</h2>
                <div class="flex flex-wrap gap-1.5">
                    @forelse ($task->watchers as $w)
                        <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700">{{ $w->name }}</span>
                    @empty
                        <span class="text-slate-400">{{ __('لا يوجد متابعون إضافيون') }}</span>
                    @endforelse
                </div>
            </div>

            {{-- Attachments --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm text-xs space-y-3">
                <h2 class="text-sm font-bold text-slate-900">📎 {{ __('مرفقات المهمة') }} ({{ $task->attachments->count() }})</h2>
                <div class="space-y-2">
                    @forelse ($task->attachments as $att)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50 px-2.5 py-2">
                            <a href="{{ route('tasks.attachments.download', [$task, $att]) }}" class="min-w-0 flex-1 truncate font-semibold text-brand hover:underline">
                                {{ $att->original_name }}
                            </a>
                            <div class="flex shrink-0 items-center gap-2 text-[10px] text-slate-400">
                                <span>{{ $att->size_for_humans }}</span>
                                <form method="POST" action="{{ route('tasks.attachments.destroy', [$task, $att]) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-slate-400 hover:text-rose-600">✕</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-slate-400">{{ __('لا توجد ملفات مرفقة') }}</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('tasks.attachments.store', $task) }}" enctype="multipart/form-data" class="border-t pt-3 space-y-2">
                    @csrf
                    <input type="file" name="file" required class="block w-full text-[11px] text-slate-600">
                    <button class="btn-brand h-8 w-full rounded-lg text-xs font-semibold">⬆️ {{ __('رفع مرفق') }}</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit Task Modal --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="editModal = false" class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-center justify-between border-b pb-3">
                <h3 class="text-base font-bold text-slate-900">✏️ {{ __('تعديل بيانات المهمة') }}</h3>
                <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-700">✕</button>
            </div>

            <form method="POST" action="{{ route('tasks.update', $task) }}" class="space-y-4 text-xs">
                @csrf @method('PUT')
                <input type="hidden" name="watchers_submitted" value="1">

                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('عنوان المهمة') }} *</label>
                        <input type="text" name="title" value="{{ $task->title }}" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('اللوحة (Board)') }}</label>
                        <select name="board_id" class="dms-select"
                                data-quick-add-url="{{ route('tasks.boards.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-label="{{ __('إضافة لوحة جديدة...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم اللوحة الجديدة...') }}"
                                data-quick-add-sync="task_board">
                            <option value="">{{ __('بدون') }}</option>
                            @foreach ($boards as $b)
                                <option value="{{ $b->id }}" @selected($task->board_id == $b->id)>{{ $b->icon }} {{ $b->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المسؤول') }}</label>
                        <select name="assigned_to" class="dms-select">
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" @selected($task->assigned_to == $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الحالة') }}</label>
                        <select name="status" class="dms-select">
                            @foreach (\App\Models\WorkTask::STATUSES as $sk => $sl)
                                <option value="{{ $sk }}" @selected($task->status === $sk)>{{ __($sl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الأولوية') }}</label>
                        <select name="priority" class="dms-select">
                            @foreach (\App\Models\WorkTask::PRIORITIES as $pk => $pl)
                                <option value="{{ $pk }}" @selected($task->priority === $pk)>{{ __($pl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('التصنيف') }}</label>
                        <select name="category" class="dms-select">
                            @foreach (\App\Models\WorkTask::CATEGORIES as $ck => $cl)
                                <option value="{{ $ck }}" @selected($task->category === $ck)>{{ __($cl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('نسبة الإنجاز (%)') }}</label>
                        <input type="number" min="0" max="100" name="progress_pct" value="{{ $task->progress_pct }}" class="dms-input" dir="ltr">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تاريخ البدء') }}</label>
                        <input type="date" name="start_date" value="{{ $task->start_date?->format('Y-m-d') }}" class="dms-input" dir="ltr">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الموعد النهائي') }}</label>
                        <input type="datetime-local" name="due_date" value="{{ $task->due_date?->format('Y-m-d\TH:i') }}" class="dms-input" dir="ltr">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الساعات المقدرة') }}</label>
                        <input type="number" step="0.5" min="0" name="estimated_hours" value="{{ $task->estimated_hours }}" class="dms-input" dir="ltr">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('التكرار') }}</label>
                        <select name="recurrence" class="dms-select">
                            @foreach (\App\Models\WorkTask::RECURRENCES as $rk => $rl)
                                <option value="{{ $rk }}" @selected($task->recurrence === $rk)>{{ __($rl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('موعد المتابعة القادمة') }}</label>
                        <input type="datetime-local" name="next_followup_at" value="{{ $task->next_followup_at?->format('Y-m-d\TH:i') }}" class="dms-input" dir="ltr">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('فولدر أرشيف DMS') }}</label>
                        <select name="folder_id" class="dms-select"
                                data-quick-add-url="{{ route('folders.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-extra='@json(["module" => "tasks"])'
                                data-quick-add-label="{{ __('إضافة فولدر جديد...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم الفولدر الجديد...') }}"
                                data-quick-add-sync="dms_folder">
                            <option value="">{{ __('بدون ربط') }}</option>
                            @foreach ($folders as $f)
                                <option value="{{ $f->id }}" @selected($task->folder_id == $f->id)>{{ $f->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المتابعون (Watchers)') }}</label>
                        <div class="flex flex-wrap gap-3 rounded-lg border border-slate-200 bg-slate-50 p-2.5 max-h-28 overflow-y-auto">
                            @php $watchedIds = $task->watchers->pluck('id')->all(); @endphp
                            @foreach ($users as $u)
                                <label class="inline-flex items-center gap-1.5">
                                    <input type="checkbox" name="watchers[]" value="{{ $u->id }}" @checked(in_array($u->id, $watchedIds))>
                                    <span>{{ $u->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الوصف') }}</label>
                        <textarea name="description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">{{ $task->description }}</textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t pt-3">
                    <button type="button" @click="editModal = false" class="rounded-lg border px-4 py-2 text-slate-600 hover:bg-slate-50">{{ __('إلغاء') }}</button>
                    <button class="btn-brand rounded-lg px-5 py-2 font-semibold">{{ __('حفظ التعديلات') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
