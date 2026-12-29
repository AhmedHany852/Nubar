@extends('layouts.dms')
@section('title', __('إحصائيات الاستيراد والشحن'))

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">📊 {{ __('لوحة تحليلات الاستيراد والجمارك') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('تحليل هيكل التكاليف (بضاعة مقابل شحن وجمارك)، إجماليات العملات، وأكبر الموردين') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <a href="{{ route('imports.suppliers.index') }}" class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">🌐 {{ __('الموردون') }}</a>
            <a href="{{ route('imports.shipments.index') }}" class="btn-brand inline-flex h-9 items-center rounded-lg px-3.5 text-xs font-semibold">🚢 {{ __('مسار الشحنات') }}</a>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي الشحنات') }}</div>
            <div class="mt-1.5 text-xl font-bold text-slate-900 tabular-nums">{{ $kpis['total_shipments'] }}</div>
            <div class="text-[10px] text-cyan-700">{{ __('جارية') }}: {{ $kpis['active_shipments'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('بالميناء والتخليص') }}</div>
            <div class="mt-1.5 text-xl font-bold text-amber-700 tabular-nums">{{ $kpis['in_clearance'] }}</div>
            <div class="text-[10px] text-rose-600">{{ __('متأخرة') }}: {{ $kpis['delayed_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('قيمة البضائع') }} ({{ $kpis['local_currency'] }})</div>
            <div class="mt-1.5 text-lg font-bold text-indigo-700 tabular-nums" dir="ltr">{{ number_format($kpis['total_goods_local'], 0, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('الشحن والجمارك والمصاريف') }}</div>
            <div class="mt-1.5 text-lg font-bold text-amber-700 tabular-nums" dir="ltr">{{ number_format($kpis['extra_costs_local'], 0, '.', '') }}</div>
            <div class="text-[10px] text-slate-400">+{{ $kpis['overhead_pct'] }}% {{ __('فوق سعر البضاعة') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي التكلفة (Landed)') }}</div>
            <div class="mt-1.5 text-lg font-bold text-emerald-700 tabular-nums" dir="ltr">{{ number_format($kpis['total_landed_local'], 0, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('المرحل للخزنة') }}</div>
            <div class="mt-1.5 text-lg font-bold text-slate-900 tabular-nums" dir="ltr">{{ number_format($kpis['posted_treasury'], 0, '.', '') }}</div>
            <div class="text-[10px] text-slate-400">{{ $kpis['suppliers_count'] }} {{ __('مورد') }}</div>
        </div>
    </div>

    {{-- Charts Row 1 --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="mb-3 text-sm font-bold text-slate-900">📈 {{ __('الشحنات حسب المرحلة') }} ({{ $kpis['local_currency'] }})</h2>
            <div class="h-72"><canvas id="impStageChart"></canvas></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">🧮 {{ __('توزيع هيكل التكلفة') }}</h2>
            <div class="h-72"><canvas id="impCostChart"></canvas></div>
        </div>
    </div>

    {{-- Charts Row 2 + Currency & Suppliers --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">📅 {{ __('حجم الاستيراد الشهري (آخر 6 شهور)') }}</h2>
            <div class="h-64"><canvas id="impMonthlyChart"></canvas></div>
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">💱 {{ __('الاستيراد حسب العملة الأجنبية') }}</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($currencyTotals as $ct)
                        <div class="flex items-center justify-between py-2">
                            <div>
                                <span class="font-mono font-bold text-slate-900">{{ $ct->currency }}</span>
                                <span class="ms-2 text-slate-400">{{ $ct->cnt }} {{ __('شحنة') }}</span>
                            </div>
                            <div class="text-end tabular-nums" dir="ltr">
                                <span class="font-bold text-indigo-700">{{ number_format((float) $ct->sum_fx, 2, '.', '') }} {{ $ct->currency }}</span>
                                <span class="ms-2 text-[11px] text-slate-400">({{ number_format((float) $ct->sum_local, 0, '.', '') }} {{ $kpis['local_currency'] }})</span>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-400">{{ __('لا توجد بيانات بعد') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🏆 {{ __('أكبر الموردين الخارجيين') }}</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($topSuppliers as $sup)
                        <div class="flex items-center justify-between py-2">
                            <div>
                                <span class="font-bold text-slate-900">{{ $sup->display_name }}</span>
                                <span class="ms-2 text-[11px] text-slate-400">{{ $sup->country }} · {{ $sup->active_or_done_count }} {{ __('شحنة') }}</span>
                            </div>
                            <span class="font-mono font-bold text-emerald-700" dir="ltr">{{ number_format((float) ($sup->landed_sum ?? 0), 0, '.', '') }} {{ $kpis['local_currency'] }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-400">{{ __('لا توجد بيانات موردين بعد') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;
    const palette = ['#4f46e5', '#0ea5e9', '#f59e0b', '#10b981', '#8b5cf6', '#ec4899', '#64748b'];

    new Chart(document.getElementById('impStageChart'), {
        type: 'bar',
        data: {
            labels: @json($stageLabels),
            datasets: [{ label: @json(__('إجمالي التكلفة')), data: @json($stageAmounts), backgroundColor: '#0284c7', borderRadius: 6 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('impCostChart'), {
        type: 'doughnut',
        data: {
            labels: @json($costBreakdown['labels']),
            datasets: [{ data: @json($costBreakdown['values']), backgroundColor: palette }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new Chart(document.getElementById('impMonthlyChart'), {
        type: 'line',
        data: {
            labels: @json($monthlyLabels),
            datasets: [{ label: @json(__('إجمالي التكلفة')), data: @json($monthlyValues), borderColor: '#059669', backgroundColor: 'rgba(5,150,105,0.12)', fill: true, tension: 0.3 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
});
</script>
@endsection
