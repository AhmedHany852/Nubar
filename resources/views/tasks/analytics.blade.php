@extends('layouts.dms')
@section('title', __('إحصائيات وإنتاجية المهام'))

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">📊 {{ __('لوحة تحليلات وإنتاجية المهام') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('متابعة معدلات الإنجاز، الالتزام بالمواعيد، ساعات العمل، وأداء الفريق') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <a href="{{ route('tasks.followups') }}" class="inline-flex h-9 items-center rounded-lg border border-amber-200 bg-amber-50 px-3 text-xs font-semibold text-amber-800 hover:bg-amber-100">🔔 {{ __('رادار المتابعة') }}</a>
            <a href="{{ route('tasks.index') }}" class="btn-brand inline-flex h-9 items-center rounded-lg px-3.5 text-xs font-semibold">📋 {{ __('لوحة المهام') }}</a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي المهام') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $kpis['total'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('المهام المفتوحة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-sky-700 tabular-nums">{{ $kpis['open'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('معدل الإنجاز') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ $kpis['completion_pct'] }}%</div>
            <div class="text-[11px] text-slate-400">{{ $kpis['done'] }} {{ __('مكتملة') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('الالتزام بالموعد') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-indigo-700 tabular-nums">{{ $kpis['on_time_pct'] }}%</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('مهام متأخرة') }}</div>
            <div class="mt-1.5 text-2xl font-bold {{ $kpis['overdue'] > 0 ? 'text-rose-700' : 'text-emerald-700' }} tabular-nums">{{ $kpis['overdue'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('الساعات (فعلي / مقدر)') }}</div>
            <div class="mt-1.5 text-xl font-bold text-slate-900 tabular-nums" dir="ltr">{{ $kpis['actual_hours'] }} / {{ $kpis['est_hours'] }}h</div>
        </div>
    </div>

    {{-- Charts Row 1 --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="mb-3 text-sm font-bold text-slate-900">📈 {{ __('حركة المهام (آخر 14 يوم)') }}</h2>
            <div class="h-72"><canvas id="tasksTrendChart"></canvas></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">🗂️ {{ __('توزيع المهام حسب الحالة') }}</h2>
            <div class="h-72"><canvas id="tasksStatusChart"></canvas></div>
        </div>
    </div>

    {{-- Charts Row 2 + Leaderboard --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">📌 {{ __('المهام حسب اللوحة (Board)') }}</h2>
            <div class="h-64"><canvas id="tasksBoardChart"></canvas></div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">🏆 {{ __('إنتاجية فريق العمل') }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-500">
                        <tr>
                            <th class="px-3 py-2 text-start">{{ __('الموظف') }}</th>
                            <th class="px-3 py-2 text-center">{{ __('الإجمالي') }}</th>
                            <th class="px-3 py-2 text-center">{{ __('مكتمل') }}</th>
                            <th class="px-3 py-2 text-center">{{ __('متأخر') }}</th>
                            <th class="px-3 py-2 text-center">{{ __('الساعات') }}</th>
                            <th class="px-3 py-2 text-end">{{ __('الإنجاز') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($leaderboard as $row)
                            <tr>
                                <td class="px-3 py-2.5 font-bold text-slate-900">{{ $row['name'] }}</td>
                                <td class="px-3 py-2.5 text-center tabular-nums">{{ $row['total'] }}</td>
                                <td class="px-3 py-2.5 text-center font-bold text-emerald-700 tabular-nums">{{ $row['done'] }}</td>
                                <td class="px-3 py-2.5 text-center font-bold {{ $row['overdue'] > 0 ? 'text-rose-700' : 'text-slate-400' }} tabular-nums">{{ $row['overdue'] }}</td>
                                <td class="px-3 py-2.5 text-center tabular-nums" dir="ltr">{{ $row['hours'] }}h</td>
                                <td class="px-3 py-2.5 text-end font-bold text-indigo-700 tabular-nums">{{ $row['rate'] }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">{{ __('لا توجد بيانات مهام مسجلة بعد') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const trendLabels = @json($trendLabels);
    const trendCreated = @json($trendCreated);
    const trendDone = @json($trendDone);
    if (document.getElementById('tasksTrendChart')) {
        new Chart(document.getElementById('tasksTrendChart'), {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [
                    { label: @json(__('مهام جديدة')), data: trendCreated, borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,0.12)', tension: 0.3, fill: true },
                    { label: @json(__('مهام منجزة')), data: trendDone, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.12)', tension: 0.3, fill: true }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }

    const stRows = @json($statusBreakdown);
    if (document.getElementById('tasksStatusChart')) {
        new Chart(document.getElementById('tasksStatusChart'), {
            type: 'doughnut',
            data: {
                labels: stRows.map(r => r.label),
                datasets: [{
                    data: stRows.map(r => r.count),
                    backgroundColor: ['#f59e0b', '#0ea5e9', '#8b5cf6', '#f43f5e', '#10b981', '#94a3b8']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    const brRows = @json($boardBreakdown);
    if (document.getElementById('tasksBoardChart')) {
        new Chart(document.getElementById('tasksBoardChart'), {
            type: 'bar',
            data: {
                labels: brRows.map(b => b.name),
                datasets: [
                    { label: @json(__('مفتوحة')), data: brRows.map(b => b.open), backgroundColor: '#4f46e5', borderRadius: 6 },
                    { label: @json(__('مكتملة')), data: brRows.map(b => b.done), backgroundColor: '#10b981', borderRadius: 6 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
});
</script>
@endsection
