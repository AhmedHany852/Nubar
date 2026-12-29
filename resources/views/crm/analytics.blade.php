@extends('layouts.dms')
@section('title', __('إحصائيات المبيعات والـ CRM'))

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">📈 {{ __('لوحة تحليلات المبيعات والـ CRM التنفيذية') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('تحليل قمع المبيعات (Funnel)، تحقيق المستهدف الشهري، مصادر العملاء، وترتيب فريق المبيعات') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <a href="{{ route('crm.leads.index') }}" class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">🎯 {{ __('العملاء المحتملون') }}</a>
            <a href="{{ route('crm.deals.index') }}" class="btn-brand inline-flex h-9 items-center rounded-lg px-3.5 text-xs font-semibold">💼 {{ __('مسار الصفقات') }}</a>
        </div>
    </div>

    {{-- Target Progress Bar --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-bold text-slate-900">🎯 {{ __('تحقيق مستهدف المبيعات الشهري') }}</span>
            <span class="font-bold tabular-nums text-brand">
                {{ number_format($kpis['won_this_month'], 0, '.', '') }} / {{ number_format($kpis['monthly_target'], 0, '.', '') }} {{ $kpis['currency'] }}
                ({{ $kpis['target_achievement'] }}%)
            </span>
        </div>
        <div class="mt-2.5 h-3 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-emerald-600 transition-all" style="width: {{ min(100, $kpis['target_achievement']) }}%"></div>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('الفرص المفتوحة') }}</div>
            <div class="mt-1.5 text-xl font-bold text-slate-900 tabular-nums">{{ number_format($kpis['open_pipeline'], 0, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('التوقع الموزون') }}</div>
            <div class="mt-1.5 text-xl font-bold text-indigo-700 tabular-nums">{{ number_format($kpis['weighted_pipeline'], 0, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي الصفقات الفائزة') }}</div>
            <div class="mt-1.5 text-xl font-bold text-emerald-700 tabular-nums">{{ number_format($kpis['won_revenue'], 0, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('معدل الفوز (Win Rate)') }}</div>
            <div class="mt-1.5 text-xl font-bold text-sky-700 tabular-nums">{{ $kpis['win_rate'] }}%</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('العملاء والحسابات') }}</div>
            <div class="mt-1.5 text-xl font-bold text-slate-900 tabular-nums">{{ $kpis['accounts_count'] }}</div>
            <div class="text-[10px] text-slate-400">Leads: {{ $kpis['leads_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('مهام متأخرة / تذاكر') }}</div>
            <div class="mt-1.5 text-xl font-bold text-rose-700 tabular-nums">{{ $kpis['overdue_tasks'] }} / {{ $kpis['open_tickets'] }}</div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="mb-3 text-sm font-bold text-slate-900">📊 {{ __('توزيع الصفقات على مراحل البيع (Pipeline Funnel)') }}</h2>
            <div class="h-72"><canvas id="crmStageChart"></canvas></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">🎯 {{ __('مصادر العملاء المحتملين') }}</h2>
            <div class="h-72"><canvas id="crmSourceChart"></canvas></div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">📈 {{ __('المبيعات المغلقة (آخر 6 شهور)') }}</h2>
            <div class="h-64"><canvas id="crmMonthlyChart"></canvas></div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">🏆 {{ __('ترتيب فريق المبيعات (Leaderboard)') }}</h2>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse ($repLeaderboard as $idx => $rep)
                    <div class="flex items-center justify-between py-2.5">
                        <div>
                            <span class="me-2 font-bold text-slate-400">#{{ $idx + 1 }}</span>
                            <span class="font-bold text-slate-900">{{ $rep['name'] }}</span>
                            <span class="ms-2 text-[11px] text-slate-400">{{ $rep['won_count'] }} {{ __('فائزة') }} · {{ $rep['activities'] }} {{ __('متابعة') }}</span>
                        </div>
                        <div class="text-end tabular-nums">
                            <div class="font-bold text-emerald-700">{{ number_format($rep['won_amount'], 0, '.', '') }}</div>
                            <div class="text-[10px] text-slate-400">{{ __('مفتوح') }}: {{ number_format($rep['pipeline'], 0, '.', '') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-slate-400">{{ __('لا توجد بيانات مبيعات مسجلة بعد') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;
    const palette = ['#4f46e5', '#0ea5e9', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#f43f5e', '#64748b'];

    const stData = @json($stageChart);
    if (document.getElementById('crmStageChart')) {
        new Chart(document.getElementById('crmStageChart'), {
            type: 'bar',
            data: {
                labels: stData.labels,
                datasets: [{ label: @json(__('القيمة')), data: stData.amounts, backgroundColor: '#4f46e5', borderRadius: 6 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });
    }

    const srcData = @json($sourceChart);
    if (document.getElementById('crmSourceChart')) {
        new Chart(document.getElementById('crmSourceChart'), {
            type: 'doughnut',
            data: {
                labels: srcData.labels,
                datasets: [{ data: srcData.counts, backgroundColor: palette, borderWidth: 2, borderColor: '#fff' }]
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '58%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } }
        });
    }

    const mData = @json($monthlyChart);
    if (document.getElementById('crmMonthlyChart')) {
        new Chart(document.getElementById('crmMonthlyChart'), {
            type: 'line',
            data: {
                labels: mData.labels,
                datasets: [{ label: @json(__('المبيعات الفائزة')), data: mData.won, borderColor: '#10b981', backgroundColor: 'rgba(16, 185, 129, 0.15)', fill: true, tension: 0.3 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });
    }
});
</script>
@endsection
