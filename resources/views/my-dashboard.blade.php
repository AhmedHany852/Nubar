@extends('layouts.dms')
@section('title', __('لوحتي الشخصية'))

@section('content')
<div class="space-y-5">
    {{-- Personal Identity Header --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-lg font-extrabold text-white">
                    {{ mb_substr($user->name, 0, 2, 'UTF-8') }}
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-bold text-slate-900">{{ $user->name }}</h1>
                        @if ($user->resolved_job_title !== '')
                            <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-800 ring-1 ring-sky-200">
                                {{ $user->resolved_job_title }}
                            </span>
                        @endif
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                            {{ $user->roleLabel() }}
                        </span>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                        <span dir="ltr">{{ $user->email }}</span>
                        @if ($hrEmployee?->employee_code)
                            <span>· {{ __('كود الموظف:') }} <strong class="font-mono text-slate-700">{{ $hrEmployee->employee_code }}</strong></span>
                        @endif
                        @if ($hrEmployee?->department)
                            <span>· {{ __('القسم:') }} <strong class="text-slate-700">{{ $hrEmployee->department->display_name ?? $hrEmployee->department->name }}</strong></span>
                        @endif
                        @if ($user->groups->isNotEmpty())
                            <span>· {{ __('المجموعات:') }} <strong class="text-slate-700">{{ $user->groups->map(fn ($g) => $g->display_name)->implode('، ') }}</strong></span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <a href="{{ route('my_custodies.index') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3.5 text-xs font-bold text-amber-900 hover:bg-amber-100">
                    <span>🙋 {{ __('عُهدي والاستلام') }}</span>
                    @if ($custodyKpis['pending_count'] > 0)
                        <span class="rounded-full bg-amber-600 px-1.5 py-0.5 text-[10px] font-bold text-white tabular-nums">{{ $custodyKpis['pending_count'] }}</span>
                    @endif
                </a>
                <a href="{{ route('profile.edit') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    ✏️ {{ __('تعديل حسابي') }}
                </a>
                <button type="button" onclick="window.print()"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    🖨️ {{ __('طباعة') }}
                </button>
            </div>
        </div>
    </div>

    {{-- 4 Personal KPIs --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <a href="{{ route('my_custodies.index', ['tab' => 'pending']) }}"
           class="rounded-xl border {{ $custodyKpis['pending_count'] > 0 ? 'border-amber-300 bg-amber-50/70' : 'border-slate-200 bg-white' }} px-4 py-3.5 transition hover:shadow-sm">
            <div class="flex items-center justify-between gap-2 text-xs font-medium {{ $custodyKpis['pending_count'] > 0 ? 'text-amber-800' : 'text-slate-500' }}">
                <span>{{ __('عُهد بانتظار قبولي') }}</span>
                <span class="rounded bg-white px-1.5 py-0.5 text-[11px] font-bold tabular-nums">{{ $custodyKpis['pending_count'] }}</span>
            </div>
            <div class="mt-1.5 text-xl font-bold {{ $custodyKpis['pending_count'] > 0 ? 'text-amber-900' : 'text-slate-900' }} tabular-nums">
                {{ number_format($custodyKpis['pending_total'], 2, '.', '') }}
            </div>
        </a>

        <a href="{{ route('my_custodies.index', ['tab' => 'open']) }}"
           class="rounded-xl border border-slate-200 bg-white px-4 py-3.5 transition hover:shadow-sm">
            <div class="flex items-center justify-between gap-2 text-xs font-medium text-slate-500">
                <span>{{ __('المتبقي في ذمتي') }}</span>
                <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[11px] font-bold text-rose-700 tabular-nums">{{ $custodyKpis['open_count'] }}</span>
            </div>
            <div class="mt-1.5 text-xl font-bold text-rose-700 tabular-nums">{{ number_format($custodyKpis['remaining_total'], 2, '.', '') }}</div>
        </a>

        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="flex items-center justify-between gap-2 text-xs font-medium text-slate-500">
                <span>{{ __('مهامي المفتوحة') }}</span>
                @if ($tasksOverdue > 0)
                    <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700 tabular-nums">{{ $tasksOverdue }} {{ __('متأخرة') }}</span>
                @endif
            </div>
            <div class="mt-1.5 text-xl font-bold text-slate-900 tabular-nums">{{ $myTasks->count() }}</div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            @if ($hrEmployee)
                <div class="text-xs font-medium text-slate-500">{{ __('رصيد الإجازات السنوية') }}</div>
                <div class="mt-1.5 text-xl font-bold text-emerald-700 tabular-nums">
                    {{ (float) ($hrEmployee->annual_leave_balance ?? 0) }} <span class="text-xs font-semibold text-slate-500">{{ __('يوم') }}</span>
                </div>
            @else
                <div class="text-xs font-medium text-slate-500">{{ __('الأقسام المتاحة لي') }}</div>
                <div class="mt-1.5 text-xl font-bold text-sky-700 tabular-nums">{{ count($moduleShortcuts) }}</div>
            @endif
        </div>
    </div>

    {{-- Urgent Pending Custody Acceptance Alert --}}
    @if ($hasAcceptance && $pendingCustodies->isNotEmpty())
        <div class="rounded-2xl border-2 border-amber-300 bg-amber-50/70 p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-amber-950">⏳ {{ __('عندك عُهد جديدة محتاجة قبولك واستلامك') }}</h2>
                    <p class="mt-0.5 text-xs text-amber-800">{{ __('لا تُحمّل على رصيدك أو خزنتك الفرعية إلا بعد موافقتك الشخصية.') }}</p>
                </div>
                <a href="{{ route('my_custodies.index', ['tab' => 'pending']) }}"
                   class="rounded-lg bg-amber-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-amber-700">
                    {{ __('فتح الكل والقبول / الرفض') }} ←
                </a>
            </div>
            <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($pendingCustodies->take(4) as $pc)
                    <div class="rounded-xl border border-amber-200 bg-white p-3">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-mono font-bold text-slate-700">{{ $pc->custody_code }}</span>
                            <span class="text-slate-400 tabular-nums">{{ $pc->issued_date?->format('Y/m/d') }}</span>
                        </div>
                        <div class="mt-1 truncate text-xs font-bold text-slate-900">{{ $pc->display_holder_name }}</div>
                        <div class="mt-0.5 text-sm font-extrabold text-amber-700 tabular-nums">{{ number_format((float) $pc->issued_amount, 2, '.', '') }}</div>
                        <div class="mt-2 flex items-center gap-1.5">
                            <a href="{{ route('my_custodies.index', ['tab' => 'pending']) }}"
                               class="flex-1 rounded-md bg-emerald-600 px-2 py-1 text-center text-[11px] font-bold text-white hover:bg-emerald-700">
                                {{ __('استعراض وقبول') }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Main 2-Column Personal Workspace --}}
    <div class="grid gap-5 lg:grid-cols-3">
        {{-- Primary Column (2/3) --}}
        <div class="space-y-5 lg:col-span-2">
            {{-- Quick Shortcuts to ONLY My Permitted Modules --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">🚀 {{ __('الأقسام المتاحة لي') }}</h2>
                    <span class="text-[11px] text-slate-400">{{ __('مخصّصة حسب صلاحياتك فقط') }}</span>
                </div>
                <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($moduleShortcuts as $sc)
                        <a href="{{ $sc['url'] }}"
                           class="group flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3 transition hover:border-slate-300 hover:bg-white hover:shadow-xs">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-base">{{ $sc['icon'] }}</span>
                            <div class="min-w-0">
                                <div class="truncate text-xs font-bold text-slate-900 group-hover:text-brand">{{ __($sc['label']) }}</div>
                                <div class="mt-0.5 line-clamp-1 text-[11px] text-slate-500">{{ __($sc['desc']) }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Managed Sector / Responsible Custodies Summary (for Sector Heads like IT/Maintenance Manager) --}}
            @if ($managedSummary)
                <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-sky-950">🏛️ {{ __('القطاعات والعُهد التي أشرف عليها كمسؤول') }}</h2>
                            @if (!empty($managedSummary['sectors']))
                                <p class="mt-0.5 text-xs text-sky-800">{{ implode(' · ', $managedSummary['sectors']) }}</p>
                            @endif
                        </div>
                        <a href="{{ route('my_dashboard.responsible_report') }}"
                           class="inline-flex h-8 items-center rounded-lg bg-sky-700 px-3.5 text-xs font-bold text-white hover:bg-sky-800">
                            📊 {{ __('تقرير عُهدي كمسؤول') }}
                        </a>
                    </div>
                    <div class="mt-3 grid grid-cols-3 gap-3 text-xs">
                        <div class="rounded-lg bg-white p-3">
                            <div class="text-slate-500">{{ __('العُهد (مفتوحة / الكل)') }}</div>
                            <div class="mt-1 text-base font-bold text-slate-900 tabular-nums">{{ $managedSummary['open_count'] }} / {{ $managedSummary['count'] }}</div>
                        </div>
                        <div class="rounded-lg bg-white p-3">
                            <div class="text-slate-500">{{ __('إجمالي المنصرف') }}</div>
                            <div class="mt-1 text-base font-bold text-sky-800 tabular-nums">{{ number_format($managedSummary['total_issued'], 2, '.', '') }}</div>
                        </div>
                        <div class="rounded-lg bg-white p-3">
                            <div class="text-slate-500">{{ __('المتبقي تحت إشرافي') }}</div>
                            <div class="mt-1 text-base font-bold text-rose-700 tabular-nums">{{ number_format($managedSummary['total_remaining'], 2, '.', '') }}</div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- My Active Custodies & Sub-Treasuries --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900">🧾 {{ __('عُهدي المفتوحة حالياً') }}</h2>
                    <a href="{{ route('my_custodies.index') }}" class="text-xs font-semibold text-brand hover:underline">{{ __('عرض السجل الكامل') }} ←</a>
                </div>
                @if ($mySubSheets->isNotEmpty())
                    <div class="mb-3 flex flex-wrap gap-2">
                        @foreach ($mySubSheets as $sh)
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700">
                                🏦 {{ $sh->display_title }}
                                <span class="font-bold text-rose-700 tabular-nums">{{ number_format($sh->my_open_balance, 2, '.', '') }}</span>
                            </span>
                        @endforeach
                    </div>
                @endif
                @if ($openCustodies->isEmpty())
                    <div class="rounded-lg border border-dashed border-slate-200 p-6 text-center text-xs text-slate-400">
                        {{ __('لا توجد عُهد مفتوحة في ذمتك حالياً.') }}
                    </div>
                @else
                    <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                        @foreach ($openCustodies->take(6) as $c)
                            <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono font-bold text-slate-700">{{ $c->custody_code }}</span>
                                        <span class="truncate font-semibold text-slate-900">{{ $c->display_holder_name }}</span>
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-slate-500">
                                        {{ $c->sourceSheet?->display_title }} · {{ $c->issued_date?->format('Y/m/d') }}
                                        @if ($c->purpose) · {{ $c->purpose }} @endif
                                    </div>
                                </div>
                                <div class="text-end shrink-0 tabular-nums">
                                    <div class="font-bold text-rose-700">{{ number_format((float) $c->remaining_amount, 2, '.', '') }}</div>
                                    <div class="text-[10px] text-slate-400">{{ __('من') }} {{ number_format((float) $c->issued_amount, 2, '.', '') }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- My Open Tasks --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900">📋 {{ __('مهامي المكلّف بها') }}</h2>
                    @if ($user->hasPermission('tasks.board'))
                        <a href="{{ route('tasks.index') }}" class="text-xs font-semibold text-brand hover:underline">{{ __('لوحة المهام') }} ←</a>
                    @endif
                </div>
                @if ($myTasks->isEmpty())
                    <div class="rounded-lg border border-dashed border-slate-200 p-6 text-center text-xs text-slate-400">
                        {{ __('لا توجد مهام مفتوحة مكلّف بها حالياً.') }}
                    </div>
                @else
                    <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                        @foreach ($myTasks as $task)
                            @php $isOverdue = $task->due_date && $task->due_date->isPast(); @endphp
                            <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-slate-900">{{ $task->title }}</div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                        <span>{{ __(\App\Models\WorkTask::STATUSES[$task->status] ?? $task->status) }}</span>
                                        @if ($task->due_date)
                                            <span class="{{ $isOverdue ? 'font-bold text-rose-600' : '' }} tabular-nums">
                                                {{ __('موعد التسليم:') }} {{ $task->due_date->format('Y/m/d') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700 tabular-nums">
                                    {{ (int) ($task->progress_pct ?? 0) }}%
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Secondary Column (1/3) --}}
        <div class="space-y-5">
            {{-- My HR Profile --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🪪 {{ __('بياناتي الوظيفية') }}</h2>
                @if ($hrEmployee)
                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between gap-2 border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-500">{{ __('كود الموظف') }}</dt>
                            <dd class="font-mono font-bold text-slate-800">{{ $hrEmployee->employee_code ?: '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-500">{{ __('المسمى الوظيفي') }}</dt>
                            <dd class="font-semibold text-slate-800">{{ $hrEmployee->display_job_title ?: ($user->resolved_job_title ?: '—') }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-500">{{ __('القسم') }}</dt>
                            <dd class="font-semibold text-slate-800">{{ $hrEmployee->department?->display_name ?? $hrEmployee->department?->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-500">{{ __('تاريخ التعيين') }}</dt>
                            <dd class="font-semibold text-slate-800 tabular-nums">{{ $hrEmployee->hire_date?->format('Y/m/d') ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">{{ __('رصيد الإجازات') }}</dt>
                            <dd class="font-bold text-emerald-700 tabular-nums">{{ (float) ($hrEmployee->annual_leave_balance ?? 0) }} {{ __('يوم') }}</dd>
                        </div>
                    </dl>

                    @if ($myLeaves->isNotEmpty())
                        <div class="mt-4 border-t border-slate-100 pt-3">
                            <h3 class="mb-2 text-[11px] font-bold text-slate-600">{{ __('آخر طلبات الإجازة') }}</h3>
                            <div class="space-y-1.5 text-[11px]">
                                @foreach ($myLeaves as $lv)
                                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-2.5 py-1.5">
                                        <span class="tabular-nums text-slate-700">{{ $lv->start_date?->format('Y/m/d') }} ({{ (float) $lv->days_count }} {{ __('يوم') }})</span>
                                        <span class="rounded px-1.5 py-0.5 font-bold {{ $lv->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($lv->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                            {{ __($lv->status) }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($myAdvances->isNotEmpty())
                        <div class="mt-3 border-t border-slate-100 pt-3">
                            <h3 class="mb-2 text-[11px] font-bold text-slate-600">{{ __('آخر السلف') }}</h3>
                            <div class="space-y-1.5 text-[11px]">
                                @foreach ($myAdvances as $adv)
                                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-2.5 py-1.5">
                                        <span class="tabular-nums text-slate-700">{{ $adv->request_date?->format('Y/m/d') }}</span>
                                        <span class="font-bold text-slate-900 tabular-nums">{{ number_format((float) $adv->amount, 2, '.', '') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @else
                    <div class="space-y-2 text-xs text-slate-500">
                        <p>{{ __('حسابك غير مربوط بملف موظف في الموارد البشرية بعد.') }}</p>
                        @if ($user->resolved_job_title !== '')
                            <p><strong class="text-slate-800">{{ __('المسمى الوظيفي:') }}</strong> {{ $user->resolved_job_title }}</p>
                        @endif
                    </div>
                @endif
            </div>

            {{-- My Permissions Summary --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🔐 {{ __('ملخص صلاحياتي') }}</h2>
                @if ($user->isSuperAdmin())
                    <div class="rounded-lg bg-amber-50 p-3 text-xs font-semibold text-amber-900">
                        👑 {{ __('سوبر ادمن — لديك كامل الصلاحيات على جميع أقسام النظام.') }}
                    </div>
                @elseif (empty($permissionSummary))
                    <div class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                        {{ __('صلاحية الموظف الأساسية: لوحتي الشخصية + عُهدي والاستلام + الملفات المشاركة معك.') }}
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach ($permissionSummary as $modInfo)
                            <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs">
                                <span class="flex items-center gap-2 font-semibold text-slate-800">
                                    <span>{{ $modInfo['icon'] }}</span>
                                    <span>{{ __($modInfo['label']) }}</span>
                                </span>
                                <span class="rounded bg-white px-2 py-0.5 text-[11px] font-bold text-slate-600 tabular-nums ring-1 ring-slate-200">
                                    {{ $modInfo['count'] }}/{{ $modInfo['total'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Recent Personal Activity --}}
            @if ($myActivities->isNotEmpty())
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="mb-3 text-sm font-bold text-slate-900">🕒 {{ __('آخر تحركاتي') }}</h2>
                    <div class="space-y-2 text-xs">
                        @foreach ($myActivities as $act)
                            <div class="rounded-lg bg-slate-50 px-3 py-2">
                                <div class="font-semibold text-slate-800">{{ __($act->action) }}</div>
                                <div class="mt-0.5 text-[10px] text-slate-400 tabular-nums">{{ $act->created_at?->diffForHumans() }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
