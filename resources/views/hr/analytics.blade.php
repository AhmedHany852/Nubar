@extends('layouts.dms')
@section('title', __('إحصائيات الموارد البشرية'))

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">📈 {{ __('إحصائيات الموارد البشرية والمرتبات') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('تحليل تكلفة الرواتب الشهرية، توزيع الموظفين بالأقسام، الحضور والإجازات') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <a href="{{ route('hr.employees.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                👥 {{ __('الموظفين') }}
            </a>
            <a href="{{ route('hr.payroll.index') }}"
               class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold">
                💵 {{ __('مسير الرواتب') }}
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('الموظفين النشطين') }}</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ $kpis['active_employees'] }} <span class="text-sm font-normal text-slate-400">/ {{ $kpis['total_employees'] }}</span></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('الأجر الحقيقي الشهري') }}</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($kpis['real_gross_total'] ?? $kpis['monthly_payroll'], 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('الأجر التأميني المسجل') }}</div>
            <div class="mt-2 text-2xl font-bold text-sky-700 tabular-nums">{{ number_format($kpis['insured_total'] ?? 0, 2, '.', '') }}</div>
            <div class="mt-1 text-[10px] text-slate-400">{{ __('حصة الشركة') }}: {{ number_format($kpis['company_insurance'] ?? 0, 0, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('فواتير الموبيل والبنزين (الشهر)') }}</div>
            <div class="mt-2 text-lg font-bold text-slate-900 tabular-nums">📱 {{ number_format($kpis['month_telecom_total'] ?? $kpis['month_telecom'] ?? 0, 2, '.', '') }}</div>
            <div class="text-[10px] font-semibold tabular-nums">
                <span class="text-emerald-700">{{ __('شركة') }}: {{ number_format($kpis['month_telecom_company'] ?? 0, 0, '.', '') }}</span> ·
                <span class="text-rose-700">{{ __('موظف') }}: {{ number_format($kpis['month_telecom'] ?? 0, 0, '.', '') }}</span>
            </div>
            <div class="mt-1.5 text-sm font-bold text-amber-700 tabular-nums">⛽ {{ number_format($kpis['month_fuel_total'] ?? $kpis['month_fuel'] ?? 0, 2, '.', '') }}</div>
            <div class="text-[10px] font-semibold tabular-nums">
                <span class="text-emerald-700">{{ __('شركة') }}: {{ number_format($kpis['month_fuel_company'] ?? 0, 0, '.', '') }}</span> ·
                <span class="text-rose-700">{{ __('موظف') }}: {{ number_format($kpis['month_fuel'] ?? 0, 0, '.', '') }}</span>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('إجمالي تحاليل المعامل (الشهر)') }}</div>
            <div class="mt-2 text-2xl font-bold text-sky-700 tabular-nums">{{ number_format($kpis['month_labs_total'] ?? 0, 2, '.', '') }}</div>
            <div class="mt-1 flex flex-wrap items-center gap-x-2 text-[10px] font-semibold tabular-nums">
                <span class="text-emerald-700">{{ __('شركة') }}: {{ number_format($kpis['month_labs_company'] ?? 0, 0, '.', '') }}</span>
                <span class="text-rose-700">{{ __('موظف') }}: {{ number_format($kpis['month_labs'] ?? 0, 0, '.', '') }}</span>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('سلف ومكافآت الشهر') }}</div>
            <div class="mt-2 flex items-baseline gap-2 tabular-nums">
                <span class="text-base font-bold text-rose-700">-{{ number_format($kpis['month_advances'], 0, '.', '') }}</span>
                <span class="text-xs font-semibold text-emerald-700">+{{ number_format($kpis['month_bonuses'], 0, '.', '') }}</span>
            </div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">{{ __('تطور مسيرات الرواتب الشهرية') }}</h2>
                <p class="text-xs text-slate-400">{{ __('مقارنة إجمالي المستحقات والاستقطاعات وصافي الرواتب') }}</p>
            </div>
            @if (count($payrollChart['labels']) > 0)
                <div class="h-72"><canvas id="hrPayrollChart"></canvas></div>
            @else
                <div class="flex h-64 items-center justify-center rounded-lg border border-dashed border-slate-200 text-sm text-slate-400">
                    {{ __('قم بتوليد أول مسير رواتب لعرض الرسم البياني') }}
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">{{ __('تكلفة الرواتب حسب القسم') }}</h2>
                <p class="text-xs text-slate-400">{{ __('توزيع صافي الرواتب على أقسام الشركة') }}</p>
            </div>
            @if ($departmentBreakdown->isNotEmpty())
                <div class="h-72"><canvas id="hrDeptChart"></canvas></div>
            @else
                <div class="flex h-64 items-center justify-center rounded-lg border border-dashed border-slate-200 text-sm text-slate-400">
                    {{ __('لا توجد بيانات أقسام بعد') }}
                </div>
            @endif
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">🏢 {{ __('تفصيل الأقسام') }}</h2>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse ($departmentBreakdown as $d)
                    <div class="flex items-center justify-between py-2.5">
                        <span class="font-semibold text-slate-800">{{ $d['name'] }} ({{ $d['count'] }} {{ __('موظف') }})</span>
                        <span class="font-bold tabular-nums text-slate-900">{{ number_format($d['net'], 2, '.', '') }} {{ $kpis['currency'] }}</span>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد بيانات') }}</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">⏱️ {{ __('ملخص الحضور هذا الشهر') }}</h2>
            <div class="grid grid-cols-2 gap-3 text-xs sm:grid-cols-4">
                <div class="rounded-lg bg-emerald-50 p-3 text-center">
                    <div class="text-emerald-700">{{ __('حضور') }}</div>
                    <div class="mt-1 text-lg font-bold text-emerald-800 tabular-nums">{{ $attendanceSummary['present'] }}</div>
                </div>
                <div class="rounded-lg bg-amber-50 p-3 text-center">
                    <div class="text-amber-700">{{ __('تأخير') }}</div>
                    <div class="mt-1 text-lg font-bold text-amber-800 tabular-nums">{{ $attendanceSummary['late'] }}</div>
                </div>
                <div class="rounded-lg bg-rose-50 p-3 text-center">
                    <div class="text-rose-700">{{ __('غياب') }}</div>
                    <div class="mt-1 text-lg font-bold text-rose-800 tabular-nums">{{ $attendanceSummary['absent'] }}</div>
                </div>
                <div class="rounded-lg bg-indigo-50 p-3 text-center">
                    <div class="text-indigo-700">{{ __('ساعات إضافي') }}</div>
                    <div class="mt-1 text-lg font-bold text-indigo-800 tabular-nums">{{ number_format($attendanceSummary['overtime'], 1, '.', '') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;
    const palette = ['#4f46e5', '#10b981', '#f59e0b', '#ec4899', '#06b6d4', '#8b5cf6', '#f97316', '#64748b'];

    const payData = @json($payrollChart);
    const payEl = document.getElementById('hrPayrollChart');
    if (payEl && payData.labels && payData.labels.length) {
        new Chart(payEl, {
            type: 'bar',
            data: {
                labels: payData.labels,
                datasets: [
                    { label: @json(__('الإجمالي')), data: payData.gross, backgroundColor: 'rgba(79, 70, 229, 0.8)', borderRadius: 6 },
                    { label: @json(__('الاستقطاعات')), data: payData.deductions, backgroundColor: 'rgba(244, 63, 94, 0.8)', borderRadius: 6 },
                    { label: @json(__('الصافي')), data: payData.net, type: 'line', borderColor: '#10b981', backgroundColor: 'rgba(16, 185, 129, 0.15)', tension: 0.3, borderWidth: 2.5 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
        });
    }

    const deptData = @json($departmentBreakdown);
    const deptEl = document.getElementById('hrDeptChart');
    if (deptEl && deptData.length) {
        new Chart(deptEl, {
            type: 'doughnut',
            data: {
                labels: deptData.map(d => d.name),
                datasets: [{ data: deptData.map(d => d.net), backgroundColor: palette, borderWidth: 2, borderColor: '#fff' }]
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } }
        });
    }
});
</script>
@endsection
