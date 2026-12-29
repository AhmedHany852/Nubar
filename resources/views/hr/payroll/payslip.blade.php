@extends('layouts.dms')
@section('title', __('قسيمة راتب') . ' - ' . ($item->employee?->display_name ?? ''))

@section('content')
@php
    $appName = \App\Models\Setting::appName();
    $emp = $item->employee;
@endphp

<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between print:hidden">
        <a href="{{ route('hr.payroll.index', ['run_id' => $run->id]) }}"
           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            ← {{ __('رجوع لمسير الرواتب') }}
        </a>
        <button type="button" onclick="window.print()"
                class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold">
            🖨️ {{ __('طباعة قسيمة الراتب') }}
        </button>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ $appName }}</h1>
                <p class="mt-1 text-sm font-semibold text-slate-600">🧾 {{ __('بيان مفردات راتب') }} ({{ $run->payroll_month }})</p>
            </div>
            <div class="text-end text-xs text-slate-500">
                <div>{{ $run->display_title }}</div>
                <div class="mt-1 font-semibold text-slate-800">
                    {{ __(\App\Models\HrPayrollRun::STATUSES[$run->status] ?? $run->status) }}
                </div>
            </div>
        </div>

        <div class="grid gap-4 border-b border-slate-200 py-5 text-xs sm:grid-cols-4">
            <div>
                <span class="text-slate-400">{{ __('الموظف') }}:</span>
                <div class="mt-0.5 text-sm font-bold text-slate-900">{{ $emp?->display_name }}</div>
                <div class="text-slate-500" dir="ltr">{{ $emp?->employee_code }}</div>
            </div>
            <div>
                <span class="text-slate-400">{{ __('القسم / الوظيفة') }}:</span>
                <div class="mt-0.5 font-semibold text-slate-800">{{ $emp?->department?->display_name ?? '—' }}</div>
                <div class="text-slate-500">{{ $emp?->display_job_title }}</div>
            </div>
            <div>
                <span class="text-slate-400">{{ __('الأجر التأميني المرجعي') }}:</span>
                <div class="mt-0.5 font-semibold text-sky-700 tabular-nums">{{ number_format($item->insured_salary ?? 0, 2, '.', '') }} {{ $run->currency }}</div>
                <div class="text-slate-400">{{ __('حصة الشركة تأمينات') }}: {{ number_format($item->company_social_insurance ?? 0, 2, '.', '') }}</div>
            </div>
            <div>
                <span class="text-slate-400">{{ __('طريقة الصرف') }}:</span>
                <div class="mt-0.5 font-semibold text-slate-800">
                    {{ __(\App\Models\HrEmployee::PAYMENT_METHODS[$emp?->payment_method ?? 'bank'] ?? '') }}
                </div>
                @if ($emp?->bank_account)
                    <div class="text-slate-500" dir="ltr">{{ $emp->bank_name }} · {{ $emp->bank_account }}</div>
                @endif
            </div>
        </div>

        <div class="grid gap-6 py-6 md:grid-cols-2">
            {{-- Earnings --}}
            <div class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-4">
                <h2 class="mb-3 text-sm font-bold text-emerald-800">➕ {{ __('المستحقات') }}</h2>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span>{{ __('الأجر الأساسي الحقيقي') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->basic_salary, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('إجمالي البدلات') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->allowances_total, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('ساعات العمل الإضافي') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->overtime_amount, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('المكافآت والحوافز') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->bonuses_amount, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between border-t border-emerald-200 pt-2 text-sm font-bold text-emerald-900">
                        <span>{{ __('إجمالي المستحقات') }}</span>
                        <span class="tabular-nums">{{ number_format($item->gross_salary, 2, '.', '') }}</span>
                    </div>
                </div>
            </div>

            {{-- Deductions --}}
            <div class="rounded-xl border border-rose-100 bg-rose-50/40 p-4">
                <h2 class="mb-3 text-sm font-bold text-rose-800">➖ {{ __('الاستقطاعات والخصومات') }}</h2>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span>{{ __('التأمينات الاجتماعية') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->social_insurance, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('ضريبة الدخل') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->income_tax, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('خصم الغياب') }} ({{ $item->absence_days }} {{ __('يوم') }})</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->absence_deduction, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('خصم التأخير') }} ({{ $item->late_minutes }} {{ __('دقيقة') }})</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->late_deduction, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('استقطاع السلف') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->advances_deduction, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('فواتير الموبيل والاتصالات') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->telecom_deduction ?? 0, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('كروت توتال والوقود') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->fuel_deduction ?? 0, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('تحاليل المعامل الطبية') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->lab_deduction ?? 0, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>{{ __('خصومات أخرى') }}</span>
                        <span class="font-semibold tabular-nums">{{ number_format($item->other_deductions, 2, '.', '') }}</span>
                    </div>
                    <div class="flex justify-between border-t border-rose-200 pt-2 text-sm font-bold text-rose-900">
                        <span>{{ __('إجمالي الاستقطاعات') }}</span>
                        <span class="tabular-nums">{{ number_format($item->total_deductions, 2, '.', '') }}</span>
                    </div>
                </div>
            </div>
        </div>

        @if ((isset($telecomBills) && $telecomBills->isNotEmpty()) || (isset($totalBills) && $totalBills->isNotEmpty()) || (isset($monthEntries) && $monthEntries->isNotEmpty()))
            <div class="mb-6 grid gap-4 md:grid-cols-2">
                @if (isset($telecomBills) && $telecomBills->isNotEmpty())
                    <div class="rounded-xl border border-slate-200 p-4 text-xs">
                        <h3 class="mb-2 font-bold text-slate-800">📱 {{ __('تفصيل فواتير خطوط الموبيل') }}</h3>
                        <div class="divide-y divide-slate-100">
                            @foreach ($telecomBills as $tb)
                                <div class="flex justify-between py-1.5">
                                    <span><span class="font-mono" dir="ltr">{{ $tb->mobile_number }}</span> ({{ __(\App\Models\HrEmployeeMobileLine::CARRIERS[$tb->carrier] ?? $tb->carrier) }})</span>
                                    <span class="font-semibold tabular-nums {{ (float) $tb->employee_deduction > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                        {{ (float) $tb->employee_deduction > 0 ? '-' . number_format($tb->employee_deduction, 2, '.', '') : __('تتحمله الشركة') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (isset($totalBills) && $totalBills->isNotEmpty())
                    <div class="rounded-xl border border-slate-200 p-4 text-xs">
                        <h3 class="mb-2 font-bold text-slate-800">⛽ {{ __('تفصيل شحنات كروت توتال') }}</h3>
                        <div class="divide-y divide-slate-100">
                            @foreach ($totalBills as $fb)
                                <div class="flex justify-between py-1.5">
                                    <span><span class="font-mono" dir="ltr">{{ $fb->mobile_number }}</span> ({{ number_format($fb->bill_amount, 2, '.', '') }})</span>
                                    <span class="font-semibold tabular-nums {{ (float) $fb->employee_deduction > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                        {{ (float) $fb->employee_deduction > 0 ? '-' . number_format($fb->employee_deduction, 2, '.', '') : __('تتحمله الشركة') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (isset($monthEntries) && $monthEntries->isNotEmpty())
                    <div class="rounded-xl border border-slate-200 p-4 text-xs">
                        <h3 class="mb-2 font-bold text-slate-800">🧪 {{ __('تفصيل السلف والتحاليل والمكافآت') }}</h3>
                        <div class="divide-y divide-slate-100">
                            @foreach ($monthEntries as $me)
                                <div class="flex justify-between gap-2 py-1.5">
                                    <span>
                                        {{ __(\App\Models\HrAdvance::TYPES[$me->type] ?? $me->type) }}
                                        @if ($me->partner_name) ({{ $me->partner_name }}) @endif
                                        @if ($me->reason) — {{ $me->reason }} @endif
                                        @if ($me->type === 'lab_test' && (float) ($me->company_share ?? 0) > 0)
                                            <span class="text-[11px] text-emerald-700">({{ __('تتحمله الشركة') }}: {{ number_format($me->company_share, 2, '.', '') }})</span>
                                        @endif
                                    </span>
                                    @if ($me->type === 'lab_test' && (float) $me->amount <= 0 && (float) ($me->company_share ?? 0) > 0)
                                        <span class="font-semibold tabular-nums text-emerald-700">{{ __('تتحمله الشركة') }}</span>
                                    @else
                                        <span class="font-semibold tabular-nums {{ $me->type === 'bonus' ? 'text-emerald-700' : 'text-rose-700' }}">
                                            {{ $me->type === 'bonus' ? '+' : '-' }}{{ number_format($me->amount, 2, '.', '') }}
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-slate-900 px-6 py-4 text-white">
            <span class="text-sm font-semibold">{{ __('صافي الراتب المستحق للصرف') }}</span>
            <span class="text-2xl font-bold tabular-nums" dir="ltr">{{ number_format($item->net_salary, 2, '.', '') }} {{ $run->currency }}</span>
        </div>

        @if ($item->notes)
            <p class="mt-4 text-xs text-slate-500">{{ __('ملاحظات') }}: {{ $item->notes }}</p>
        @endif
    </div>
</div>
@endsection
