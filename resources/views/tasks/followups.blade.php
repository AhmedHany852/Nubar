@extends('layouts.dms')
@section('title', __('رادار متابعة التاسكات'))

@section('content')
<div x-data="{
        quickModal: false,
        quickTaskId: null,
        quickTaskTitle: '',
        quickProgress: 0,
        openQuickFollowup(id, title, progress) {
            this.quickTaskId = id;
            this.quickTaskTitle = title;
            this.quickProgress = progress;
            this.quickModal = true;
        }
     }"
     class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">🔔 {{ __('رادار متابعة التاسكات والتنبيهات') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('رصد المهام المتأخرة، المهام التي لم تُحدَّث منذ :days أيام، المعلقة للمراجعة، وتسجيل المتابعة الفورية', ['days' => $staleDays]) }}</p>
        </div>
        <a href="{{ route('tasks.index') }}" class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold">
            📋 {{ __('العودة للوحة المهام') }}
        </a>
    </div>

    {{-- Radar Buckets KPI --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-4">
            <div class="text-xs font-semibold text-rose-700">{{ __('تاسكات متأخرة التسليم') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-rose-900 tabular-nums">{{ $overdueTasks->count() }}</div>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
            <div class="text-xs font-semibold text-amber-800">{{ __('تحتاج متابعة الآن') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-amber-900 tabular-nums">{{ $followupDueTasks->count() }}</div>
        </div>
        <div class="rounded-xl border border-purple-200 bg-purple-50/70 p-4">
            <div class="text-xs font-semibold text-purple-800">{{ __('مراجعة / معلقة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-purple-900 tabular-nums">{{ $reviewOrBlockedTasks->count() }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs font-semibold text-slate-500">{{ __('تصعيدات مفتوحة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $escalationsCount }}</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Overdue & Stale Tasks Requiring Action --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Overdue --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-rose-700">⚠️ {{ __('تاسكات تجاوزت موعد الاستحقاق') }} ({{ $overdueTasks->count() }})</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($overdueTasks as $t)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('tasks.show', $t) }}" class="font-bold text-slate-900 hover:text-brand">
                                    <span class="font-mono text-[10px] text-slate-400 me-1" dir="ltr">{{ $t->code }}</span>
                                    {{ $t->title }}
                                </a>
                                <div class="mt-1 text-[11px] text-slate-500">
                                    👤 {{ $t->assignee?->name ?? '—' }} ·
                                    <span class="font-bold text-rose-600" dir="ltr">{{ $t->due_date?->format('Y-m-d H:i') }}</span>
                                    · {{ $t->progress_pct }}%
                                </div>
                            </div>
                            <button type="button"
                                    @click="openQuickFollowup({{ $t->id }}, @js($t->code . ' - ' . $t->title), {{ $t->progress_pct }})"
                                    class="rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700">
                                🔔 {{ __('متابعة فورية') }}
                            </button>
                        </div>
                    @empty
                        <p class="py-6 text-center text-slate-400">{{ __('ممتاز! لا توجد مهام متأخرة حالياً') }}</p>
                    @endforelse
                </div>
            </div>

            {{-- Follow-up Due / Stale --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-amber-800">🕒 {{ __('تاسكات مطلوب متابعتها (متابعة مجدولة أو بدون تحديث)') }} ({{ $followupDueTasks->count() }})</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($followupDueTasks as $t)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('tasks.show', $t) }}" class="font-bold text-slate-900 hover:text-brand">
                                    <span class="font-mono text-[10px] text-slate-400 me-1" dir="ltr">{{ $t->code }}</span>
                                    {{ $t->title }}
                                </a>
                                <div class="mt-1 text-[11px] text-slate-500">
                                    👤 {{ $t->assignee?->name ?? '—' }} ·
                                    {{ __('آخر متابعة') }}: {{ $t->last_followup_at?->diffForHumans() ?? __('لا يوجد') }} ·
                                    {{ $t->progress_pct }}%
                                </div>
                            </div>
                            <button type="button"
                                    @click="openQuickFollowup({{ $t->id }}, @js($t->code . ' - ' . $t->title), {{ $t->progress_pct }})"
                                    class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 font-semibold text-amber-900 hover:bg-amber-100">
                                📝 {{ __('تسجيل متابعة') }}
                            </button>
                        </div>
                    @empty
                        <p class="py-6 text-center text-slate-400">{{ __('كل المهام محدثة وتحت السيطرة') }}</p>
                    @endforelse
                </div>
            </div>

            {{-- Review & Blocked --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-purple-800">🔎 {{ __('تاسكات قيد المراجعة أو معلّقة') }} ({{ $reviewOrBlockedTasks->count() }})</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($reviewOrBlockedTasks as $t)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('tasks.show', $t) }}" class="font-bold text-slate-900 hover:text-brand">{{ $t->code }} - {{ $t->title }}</a>
                                <div class="mt-1 flex items-center gap-2 text-[11px] text-slate-500">
                                    <span class="rounded border px-1.5 py-0.5 font-semibold {{ $t->statusBadgeClass() }}">
                                        {{ __(\App\Models\WorkTask::STATUSES[$t->status] ?? $t->status) }}
                                    </span>
                                    <span>👤 {{ $t->assignee?->name ?? '—' }}</span>
                                </div>
                            </div>
                            <a href="{{ route('tasks.show', $t) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">
                                {{ __('مراجعة واعتماد') }}
                            </a>
                        </div>
                    @empty
                        <p class="py-6 text-center text-slate-400">{{ __('لا توجد مهام معلّقة أو منتظرة للمراجعة') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Live Follow-ups Stream --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">📜 {{ __('أحدث سجل متابعات الفريق') }}</h2>
            <div class="space-y-3 text-xs">
                @forelse ($recentFollowups as $fu)
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900">{{ $fu->user?->name ?? __('النظام') }}</span>
                            <span class="text-[10px] text-slate-400">{{ $fu->created_at?->diffForHumans() }}</span>
                        </div>
                        @if ($fu->task)
                            <a href="{{ route('tasks.show', $fu->task) }}" class="mt-1 block truncate font-semibold text-brand hover:underline">
                                {{ $fu->task->code }} · {{ $fu->task->title }}
                            </a>
                        @endif
                        <p class="mt-1 text-slate-600 line-clamp-2">{{ $fu->note }}</p>
                    </div>
                @empty
                    <p class="py-8 text-center text-slate-400">{{ __('لا توجد متابعات مسجلة بعد') }}</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Quick Follow-up Modal --}}
    <div x-show="quickModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="quickModal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-center justify-between border-b pb-3">
                <h3 class="text-sm font-bold text-slate-900 truncate">🔔 <span x-text="quickTaskTitle"></span></h3>
                <button type="button" @click="quickModal = false" class="text-slate-400 hover:text-slate-700">✕</button>
            </div>

            <form method="POST" :action="'/tasks/' + quickTaskId + '/followups'" class="space-y-3 text-xs">
                @csrf
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('النوع') }}</label>
                        <select name="type" class="dms-select h-9">
                            @foreach (\App\Models\TaskFollowup::TYPES as $tk => $tl)
                                <option value="{{ $tk }}">{{ __($tl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('نسبة الإنجاز (%)') }}</label>
                        <input type="number" min="0" max="100" name="progress_pct" x-model="quickProgress" class="dms-input h-9" dir="ltr">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('ساعات مضافة') }}</label>
                        <input type="number" step="0.25" min="0" name="hours_spent" value="0" class="dms-input h-9" dir="ltr">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">{{ __('نتيجة المتابعة') }} *</label>
                    <textarea name="note" required rows="3" placeholder="{{ __('ما هو الوضع الحالي للتاسك؟') }}"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تغيير الحالة (اختياري)') }}</label>
                        <select name="new_status" class="dms-select h-9">
                            <option value="">{{ __('بدون تغيير') }}</option>
                            @foreach (\App\Models\WorkTask::STATUSES as $sk => $sl)
                                <option value="{{ $sk }}">{{ __($sl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('موعد المتابعة القادمة') }}</label>
                        <input type="datetime-local" name="next_followup_at" class="dms-input h-9" dir="ltr">
                    </div>
                </div>

                <label class="inline-flex items-center gap-1.5 font-semibold text-rose-700">
                    <input type="checkbox" name="needs_action" value="1">
                    {{ __('يتطلب تصعيد أو تدخل عاجل') }}
                </label>

                <div class="flex justify-end gap-2 border-t pt-3">
                    <button type="button" @click="quickModal = false" class="rounded-lg border px-4 py-2 text-slate-600">{{ __('إلغاء') }}</button>
                    <button class="btn-brand rounded-lg px-5 py-2 font-semibold">{{ __('حفظ المتابعة') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
