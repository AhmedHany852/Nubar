@extends('layouts.dms')
@section('title', $isTotal ? __('كروت توتال وشحن الوقود') : __('فواتير الموبيل والاتصالات'))

@section('content')
@php
    $activeLines = $lines->where('is_active', true);
    $defaultCarrier = $isTotal ? 'total' : 'etisalat';
    $defaultMode = $isTotal ? ($hrConfig['total_default_mode'] ?? 'company') : ($hrConfig['telecom_default_mode'] ?? 'full');
    $defaultLimit = $isTotal ? (float) ($hrConfig['total_default_limit'] ?? 0) : (float) ($hrConfig['telecom_default_limit'] ?? 0);
    $formActionRoute = $isTotal ? route('hr.total_cards.index') : route('hr.telecom.index');
@endphp

<div x-data="{
        tab: 'bulk',
        lineModal: false,
        singleModal: false,
        csvModal: false,
        lineAction: '{{ route('hr.telecom.lines.store') }}',
        lineMethod: 'POST',
        billAction: '{{ route('hr.telecom.bills.single') }}',
        billMethod: 'POST',
        lf: {
            id: null, employee_id: '{{ (string) ($employees->first()?->id ?? $allEmployees->first()?->id ?? '') }}',
            mobile_number: '', carrier: @js($defaultCarrier),
            deduction_mode: @js($defaultMode),
            plan_limit: {{ $defaultLimit }},
            is_active: true, notes: ''
        },
        sf: {
            line_id: '',
            employee_id: '{{ (string) ($employees->first()?->id ?? $allEmployees->first()?->id ?? '') }}',
            mobile_number: '',
            carrier: @js($defaultCarrier),
            deduction_mode: @js($defaultMode),
            bill_amount: '',
            split_value: {{ $defaultLimit }},
            emp_override: '',
            payroll_month: @js($month),
            bill_date: @js(now()->toDateString()),
            invoice_number: '',
            installments_count: 1,
            installment_amounts: [],
            notes: ''
        },
        linesMap: @js($lines->mapWithKeys(fn ($l) => [
            $l->id => [
                'employee_id'    => (string) $l->employee_id,
                'mobile_number'  => $l->mobile_number,
                'carrier'        => $l->carrier,
                'deduction_mode' => $l->deduction_mode,
                'plan_limit'     => (float) $l->plan_limit,
            ]
        ])),
        openSingleModal(lineId = '') {
            this.billAction = '{{ route('hr.telecom.bills.single') }}';
            this.billMethod = 'POST';
            this.sf = {
                line_id: '',
                employee_id: '{{ (string) ($employees->first()?->id ?? $allEmployees->first()?->id ?? '') }}',
                mobile_number: '',
                carrier: @js($defaultCarrier),
                deduction_mode: @js($defaultMode),
                bill_amount: '',
                split_value: {{ $defaultLimit }},
                emp_override: '',
                payroll_month: @js($month),
                bill_date: @js(now()->toDateString()),
                invoice_number: '',
                installments_count: 1,
                installment_amounts: [],
                notes: ''
            };
            if (lineId) {
                this.pickQuickLine(String(lineId));
            } else {
                this.rebuildBillInstallments();
            }
            this.singleModal = true;
        },
        openEditBill(payload) {
            this.billAction = payload.update_url;
            this.billMethod = 'PUT';
            this.sf = { ...payload, installments_count: 1, installment_amounts: [] };
            this.rebuildBillInstallments();
            this.singleModal = true;
        },
        pickQuickLine(lineId) {
            this.sf.line_id = lineId;
            const item = this.linesMap[lineId];
            if (item) {
                this.sf.employee_id = item.employee_id;
                this.sf.mobile_number = item.mobile_number;
                this.sf.carrier = item.carrier;
                this.sf.deduction_mode = item.deduction_mode;
                this.sf.split_value = item.plan_limit;
                this.recalcSingleSplit();
            }
        },
        recalcSingleSplit() {
            const b = Number(this.sf.bill_amount || 0);
            const v = Number(this.sf.split_value || 0);
            if (!this.sf.bill_amount || b <= 0) {
                this.sf.emp_override = '';
                this.rebuildBillInstallments();
                return;
            }
            if (this.sf.deduction_mode === 'company') {
                this.sf.emp_override = '0.00';
            } else if (this.sf.deduction_mode === 'percentage') {
                const p = Math.min(100, Math.max(0, v));
                this.sf.emp_override = (b * p / 100).toFixed(2);
            } else if (this.sf.deduction_mode === 'fixed_employee') {
                this.sf.emp_override = Math.min(b, Math.max(0, v)).toFixed(2);
            } else if (this.sf.deduction_mode === 'excess') {
                this.sf.emp_override = Math.max(0, b - Math.max(0, v)).toFixed(2);
            } else {
                this.sf.emp_override = b.toFixed(2);
            }
            this.rebuildBillInstallments();
        },
        billInstallmentTargetTotal() {
            const emp = Number(this.sf.emp_override || 0);
            const raw = emp > 0 ? emp : Number(this.sf.bill_amount || 0);
            return Math.max(0, Math.round(raw * 100) / 100);
        },
        rebuildBillInstallments() {
            const n = Math.min(36, Math.max(1, parseInt(this.sf.installments_count || 1, 10) || 1));
            const total = this.billInstallmentTargetTotal();
            if (total <= 0) {
                this.sf.installment_amounts = [];
                return;
            }
            const base = Math.round((total / n) * 100) / 100;
            const list = [];
            let acc = 0;
            for (let i = 1; i <= n; i++) {
                const val = i === n ? Math.max(0, Math.round((total - acc) * 100) / 100) : base;
                acc = Math.round((acc + val) * 100) / 100;
                list.push(val.toFixed(2));
            }
            this.sf.installment_amounts = list;
        },
        onBillInstallmentEdit(idx) {
            if (!this.sf.installment_amounts || this.sf.installment_amounts.length !== 2) return;
            const total = this.billInstallmentTargetTotal();
            const val = Number(this.sf.installment_amounts[idx]);
            if (Number.isNaN(val) || val < 0 || val > total) return;
            const otherIdx = idx === 0 ? 1 : 0;
            this.sf.installment_amounts[otherIdx] = Math.max(0, Math.round((total - val) * 100) / 100).toFixed(2);
        },
        billInstallmentsSum() {
            const list = this.sf.installment_amounts || [];
            return Math.round(list.reduce((s, v) => s + (Number(v) || 0), 0) * 100) / 100;
        },
        billInstallmentsMatched() {
            const list = this.sf.installment_amounts || [];
            if (list.length <= 1) return true;
            const total = this.billInstallmentTargetTotal();
            if (total <= 0) return true;
            return Math.abs(this.billInstallmentsSum() - total) <= 0.02;
        },
        billInstallmentPct(amt) {
            const total = this.billInstallmentTargetTotal();
            if (total <= 0) {
                return (this.sf.installment_amounts || []).length === 1 ? '100%' : '0%';
            }
            const pct = (Number(amt || 0) / total) * 100;
            return (Math.round(pct * 10) / 10) + '%';
        },
        billInstallmentMonthLabel(idx) {
            const m = String(this.sf.payroll_month || '').match(/^(\d{4})-(\d{2})$/);
            if (!m) return '';
            const d = new Date(parseInt(m[1], 10), parseInt(m[2], 10) - 1 + idx, 1);
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
        },
        sfCompShare() {
            const b = Number(this.sf.bill_amount || 0);
            const e = Number(this.sf.emp_override || 0);
            if (b <= 0) return '0.00';
            return Math.max(0, b - Math.min(b, Math.max(0, e))).toFixed(2);
        },
        openNewLine() {
            this.lineAction = '{{ route('hr.telecom.lines.store') }}';
            this.lineMethod = 'POST';
            this.lf = {
                id: null, employee_id: '{{ (string) ($employees->first()?->id ?? $allEmployees->first()?->id ?? '') }}',
                mobile_number: '', carrier: @js($defaultCarrier),
                deduction_mode: @js($defaultMode),
                plan_limit: {{ $defaultLimit }},
                is_active: true, notes: ''
            };
            this.lineModal = true;
        },
        openEditLine(payload) {
            this.lineAction = payload.update_url;
            this.lineMethod = 'PUT';
            this.lf = { ...payload };
            this.lineModal = true;
        }
     }"
     class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">
                {{ $isTotal ? '⛽ ' . __('كروت توتال وشحن الوقود') : '📱 ' . __('فواتير الموبيل والاتصالات') }}
            </h1>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ $isTotal
                    ? __('إدارة كروت توتال للموظفين: تحمل كامل، إعفاء كامل، أو تقسيم بين الموظف والشركة (نسبة % أو مبلغ ثابت أو سقف)')
                    : __('إدارة خطوط الموظفين: تحمل كامل، إعفاء كامل، أو تقسيم بين الموظف والشركة (نسبة % أو مبلغ ثابت أو حد باقة)') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $isTotal ? route('hr.telecom.index') : route('hr.total_cards.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                {{ $isTotal ? '📱 ' . __('فواتير الموبيل') : '⛽ ' . __('كروت توتال') }}
            </a>
            <button type="button" @click="csvModal = true"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                📥 {{ __('استيراد CSV') }}
            </button>
            <button type="button" @click="openSingleModal()"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                🧾 {{ $isTotal ? __('إضافة شحنة سريعة') : __('إضافة تجديد / فاتورة سريعة') }}
            </button>
            <button type="button" @click="openNewLine()"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
                ➕ {{ $isTotal ? __('تسجيل كارت لموظف') : __('تسجيل خط لموظف') }}
            </button>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ $formActionRoute }}" class="grid grid-cols-1 items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-12">
        <div class="min-w-0 lg:col-span-2">
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('شهر الراتب') }}</label>
            <input type="month" name="payroll_month" value="{{ $month }}" class="dms-input h-9 w-full">
        </div>
        <div class="min-w-0 {{ $isTotal ? 'lg:col-span-5' : 'lg:col-span-4' }}">
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('الموظف') }}</label>
            <select name="employee_id" class="dms-select h-9 w-full">
                <option value="">{{ __('كل الموظفين') }}</option>
                @foreach ($allEmployees as $emp)
                    <option value="{{ $emp->id }}" @selected(request('employee_id') == $emp->id)>{{ $emp->display_name }} ({{ $emp->employee_code }})</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-0 {{ $isTotal ? 'lg:col-span-4' : 'lg:col-span-3' }}">
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('سياسة الخصم') }}</label>
            <select name="deduction_mode" class="dms-select h-9 w-full">
                <option value="">{{ __('كل السياسات') }}</option>
                @foreach (\App\Models\HrEmployeeMobileLine::MODES as $mk => $ml)
                    <option value="{{ $mk }}" @selected(request('deduction_mode') === $mk)>{{ __($ml) }}</option>
                @endforeach
            </select>
        </div>
        @if (!$isTotal)
            <div class="min-w-0 lg:col-span-2">
                <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('الشبكة') }}</label>
                <select name="carrier" class="dms-select h-9 w-full">
                    <option value="">{{ __('كل الشبكات') }}</option>
                    @foreach ($carrierOptions as $ck => $cl)
                        <option value="{{ $ck }}" @selected(request('carrier') === $ck)>{{ __($cl) }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="min-w-0 lg:col-span-1">
            <button class="btn-brand h-9 w-full rounded-lg px-4 text-xs font-semibold">{{ __('عرض') }}</button>
        </div>
    </form>

    {{-- KPI Summary --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ $isTotal ? __('الكروت النشطة المسجلة') : __('الخطوط النشطة المسجلة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $summary['active_lines'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ $isTotal ? __('إجمالي شحنات الشهر') : __('إجمالي فواتير الشهر') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($summary['total_bills'], 2) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('تتحمله الشركة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($summary['company_share'], 2) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('المخصوم من المرتبات') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-rose-700 tabular-nums">{{ number_format($summary['employee_deduction'], 2) }}</div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200">
        <button type="button" @click="tab = 'bulk'"
                :class="tab === 'bulk' ? 'border-brand text-brand border-b-2 font-bold' : 'text-slate-500 hover:text-slate-800'"
                class="px-4 py-2.5 text-xs transition">
            🧾 {{ $isTotal ? __('إضافة شحنات الشهر') : __('إضافة تجديدات / فواتير الشهر') }} ({{ $activeLines->count() }})
        </button>
        <button type="button" @click="tab = 'lines'"
                :class="tab === 'lines' ? 'border-brand text-brand border-b-2 font-bold' : 'text-slate-500 hover:text-slate-800'"
                class="px-4 py-2.5 text-xs transition">
            {{ $isTotal ? '⛽ ' . __('كروت توتال المسجلة') : '📱 ' . __('أرقام وخطوط الموظفين') }} ({{ $lines->count() }})
        </button>
        <button type="button" @click="tab = 'history'"
                :class="tab === 'history' ? 'border-brand text-brand border-b-2 font-bold' : 'text-slate-500 hover:text-slate-800'"
                class="px-4 py-2.5 text-xs transition">
            📋 {{ $isTotal ? __('سجل شحنات شهر') : __('سجل تجديدات وفواتير شهر') }} {{ $month }} ({{ $bills->total() }})
        </button>
    </div>

    {{-- Tab 1: Bulk Monthly Entry --}}
    <div x-show="tab === 'bulk'" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @if ($activeLines->isNotEmpty())
            <form method="POST" action="{{ route('hr.telecom.bills.bulk') }}">
                @csrf
                <input type="hidden" name="category" value="{{ $category }}">
                <input type="hidden" name="payroll_month" value="{{ $month }}">

                <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 bg-slate-50/60 p-4">
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ $isTotal ? __('تاريخ الشحن / الفاتورة') : __('تاريخ الفاتورة') }} *</label>
                            <input type="date" name="bill_date" value="{{ now()->toDateString() }}" required class="dms-input h-9 w-auto">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ $isTotal ? __('رقم الفاتورة المجمعة (توتال)') : __('رقم الفاتورة المجمعة (اتصالات / الشركة)') }}</label>
                            <input type="text" name="invoice_number" dir="ltr" placeholder="{{ ($isTotal ? 'TOT-' : 'ET-') . $month }}" class="dms-input h-9 w-48">
                        </div>
                    </div>
                    <button class="btn-brand h-9 rounded-lg px-5 text-xs font-semibold shadow-sm">
                        💾 {{ $isTotal ? __('حفظ وترحيل شحنات شهر') : __('حفظ وترحيل الفواتير لمرتبات') }} {{ $month }}
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-xs">
                        <thead class="bg-slate-50 font-semibold text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-start">{{ __('الموظف') }}</th>
                                <th class="px-4 py-3 text-start">{{ $isTotal ? __('رقم الكارت / السيارة') : __('رقم الموبيل') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('سياسة هذه العملية') }}</th>
                                <th class="px-4 py-3 text-start">{{ $isTotal ? __('قيمة الشحن') : __('قيمة التجديد / الفاتورة') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('تتحمله الشركة') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('المخصوم من الراتب') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('الأقساط (شهور)') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('البيان / الباقة') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($activeLines as $line)
                                @php
                                    $lineBills = $existingBillsByLine->get($line->id, collect());
                                    $lineBillsCount = $lineBills->count();
                                    $lineBillsSum = round((float) $lineBills->sum('bill_amount'), 2);
                                    $lastBill = $lineBills->first();
                                @endphp
                                <tr x-data="{
                                        amt: '',
                                        empDed: '',
                                        mode: '{{ $line->deduction_mode }}',
                                        limit: {{ (float) $line->plan_limit }},
                                        recalcFromAmt() {
                                            const v = Number(this.amt || 0);
                                            if (!this.amt || v <= 0) {
                                                this.empDed = '';
                                                return;
                                            }
                                            if (this.mode === 'company') {
                                                this.empDed = '0.00';
                                            } else if (this.mode === 'percentage') {
                                                const p = Math.min(100, Math.max(0, Number(this.limit || 0)));
                                                this.empDed = (v * p / 100).toFixed(2);
                                            } else if (this.mode === 'fixed_employee') {
                                                this.empDed = Math.min(v, Math.max(0, Number(this.limit || 0))).toFixed(2);
                                            } else if (this.mode === 'excess' && Number(this.limit || 0) > 0) {
                                                this.empDed = Math.max(0, v - Number(this.limit || 0)).toFixed(2);
                                            } else {
                                                this.empDed = v.toFixed(2);
                                            }
                                        },
                                        compShare() {
                                            const v = Number(this.amt || 0);
                                            const e = Number(this.empDed || 0);
                                            if (v <= 0) return '0.00';
                                            return Math.max(0, v - Math.min(v, Math.max(0, e))).toFixed(2);
                                        }
                                    }"
                                    class="hover:bg-slate-50/70">
                                    <td class="px-4 py-2.5">
                                        <div class="font-bold text-slate-900">{{ $line->employee?->display_name }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $line->employee?->employee_code }} · {{ $line->employee?->department?->display_name ?? '—' }}</div>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <div class="font-mono font-semibold text-slate-800" dir="ltr">{{ $line->mobile_number }}</div>
                                        <div class="text-[10px] text-slate-400">{{ __(\App\Models\HrEmployeeMobileLine::CARRIERS[$line->carrier] ?? $line->carrier) }}</div>
                                        @if ($lineBillsCount > 0)
                                            <div class="mt-0.5 text-[10px] font-semibold text-sky-700 tabular-nums">
                                                {{ __('مسجل هذا الشهر') }}: {{ $lineBillsCount }} · {{ number_format($lineBillsSum, 2) }}
                                            </div>
                                            @if ($lastBill)
                                                <div class="text-[10px] text-slate-500 tabular-nums">
                                                    {{ __('آخر سعر') }}: <strong class="text-slate-700">{{ number_format($lastBill->bill_amount, 2) }}</strong> ({{ $lastBill->bill_date?->format('m/d') }})
                                                </div>
                                            @endif
                                        @endif
                                        <button type="button" @click="openSingleModal('{{ $line->id }}')"
                                                class="mt-1 inline-flex items-center gap-1 rounded border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 hover:bg-sky-100">
                                            + {{ $isTotal ? __('شحنة جديدة') : __('تجديد بسعر جديد') }}
                                        </button>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <div class="flex flex-col gap-1">
                                            <select name="deduction_modes[{{ $line->id }}]" x-model="mode" @change="recalcFromAmt()"
                                                    class="dms-select h-8 min-w-[175px] text-[11px]">
                                                @foreach (\App\Models\HrEmployeeMobileLine::MODES as $mk => $ml)
                                                    <option value="{{ $mk }}">{{ __($ml) }}</option>
                                                @endforeach
                                            </select>
                                            <div x-show="['excess', 'fixed_employee', 'percentage'].includes(mode)" class="flex items-center gap-1.5">
                                                <input type="number" step="0.01" min="0"
                                                       :max="mode === 'percentage' ? 100 : 9999999"
                                                       name="split_values[{{ $line->id }}]"
                                                       x-model="limit"
                                                       @input="recalcFromAmt()"
                                                       class="dms-input h-7 w-24 text-[11px] tabular-nums">
                                                <span class="text-[10px] text-slate-500"
                                                      x-text="mode === 'percentage' ? '%' : (mode === 'fixed_employee' ? @js(__('موظف')) : @js(__('حد الشركة')))"></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <input type="number" step="0.01" min="0"
                                               name="amounts[{{ $line->id }}]"
                                               x-model="amt"
                                               @input="recalcFromAmt()"
                                               placeholder="0.00"
                                               class="dms-input h-8 w-28 tabular-nums">
                                    </td>
                                    <td class="px-4 py-2.5 font-semibold text-emerald-700 tabular-nums">
                                        <span x-text="compShare()"></span>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <input type="number" step="0.01" min="0"
                                               name="emp_deductions[{{ $line->id }}]"
                                               x-model="empDed"
                                               :readonly="mode === 'company'"
                                               placeholder="0.00"
                                               class="dms-input h-8 w-28 font-bold text-rose-700 tabular-nums"
                                               :class="mode === 'company' ? 'bg-slate-50 text-slate-400' : ''">
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <input type="number" min="1" max="36"
                                               name="installments[{{ $line->id }}]"
                                               value="1"
                                               class="dms-input h-8 w-16 text-center tabular-nums">
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <input type="text"
                                               name="row_notes[{{ $line->id }}]"
                                               placeholder="{{ $isTotal ? __('مثال: شحنة إضافية') : __('مثال: تجديد باقة') }}"
                                               class="dms-input h-8 w-32 text-[11px]">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        @else
            <div class="flex flex-col items-center justify-center py-14 text-center">
                <div class="mb-2 text-4xl">{{ $isTotal ? '⛽' : '📱' }}</div>
                <h2 class="text-sm font-bold text-slate-900">
                    {{ $isTotal ? __('لا توجد كروت توتال مسجلة حتى الآن') : __('لا توجد خطوط موبيل مسجلة حتى الآن') }}
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $isTotal
                        ? __('سجل كروت توتال الخاصة بكل موظف وحدد ما إذا كانت تُخصم من راتبه أو تتحملها الشركة أو تُقسّم بينهما.')
                        : __('سجل خطوط كل موظف أولاً وحدد سياسة الخصم أو التقسيم لإدخال الفاتورة الشهرية دفعة واحدة.') }}
                </p>
                <button type="button" @click="openNewLine()" class="btn-brand mt-4 rounded-lg px-4 py-2 text-xs font-semibold">
                    ➕ {{ $isTotal ? __('تسجيل أول كارت') : __('تسجيل أول خط') }}
                </button>
            </div>
        @endif
    </div>

    {{-- Tab 2: Registry --}}
    <div x-show="tab === 'lines'" x-cloak class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('الموظف') }}</th>
                        <th class="px-4 py-3 text-start">{{ $isTotal ? __('رقم الكارت') : __('رقم الخط') }}</th>
                        <th class="px-4 py-3 text-start">{{ $isTotal ? __('الجهة') : __('الشبكة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('سياسة الخصم والتقسيم') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('القيمة / النسبة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الحالة') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($lines as $line)
                        @php
                            $linePayload = [
                                'id'             => $line->id,
                                'update_url'     => route('hr.telecom.lines.update', $line),
                                'employee_id'    => (string) $line->employee_id,
                                'mobile_number'  => $line->mobile_number,
                                'carrier'        => $line->carrier,
                                'deduction_mode' => $line->deduction_mode,
                                'plan_limit'     => (float) $line->plan_limit,
                                'is_active'      => (bool) $line->is_active,
                                'notes'          => $line->notes ?? '',
                            ];
                            $modeBadge = match ($line->deduction_mode) {
                                'company'        => 'bg-emerald-50 text-emerald-700',
                                'percentage'     => 'bg-indigo-50 text-indigo-700',
                                'fixed_employee' => 'bg-amber-50 text-amber-800',
                                'excess'         => 'bg-sky-50 text-sky-700',
                                default          => 'bg-rose-50 text-rose-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-semibold text-slate-900">
                                {{ $line->employee?->display_name }}
                                <span class="ms-1 text-[11px] font-normal text-slate-400">({{ $line->employee?->employee_code }})</span>
                            </td>
                            <td class="px-4 py-3 font-mono font-bold text-slate-800" dir="ltr">{{ $line->mobile_number }}</td>
                            <td class="px-4 py-3">{{ __(\App\Models\HrEmployeeMobileLine::CARRIERS[$line->carrier] ?? $line->carrier) }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $modeBadge }}">
                                    {{ __(\App\Models\HrEmployeeMobileLine::MODES[$line->deduction_mode] ?? $line->deduction_mode) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                @if ($line->deduction_mode === 'percentage')
                                    {{ number_format($line->plan_limit, 1) }}% {{ __('موظف') }}
                                @elseif (in_array($line->deduction_mode, ['excess', 'fixed_employee'], true))
                                    {{ number_format($line->plan_limit, 2) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($line->is_active)
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">{{ __('نشط') }}</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500">{{ __('موقوف') }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-end">
                                <button type="button" @click="openEditLine(@js($linePayload))" class="font-semibold text-brand hover:underline">{{ __('تعديل') }}</button>
                                <form method="POST" action="{{ route('hr.telecom.lines.destroy', $line) }}" class="ms-2 inline"
                                      onsubmit="return confirm(@js(__('حذف هذا السجل؟')))">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-xs text-slate-400">{{ __('لا توجد سجلات') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tab 3: Bills History --}}
    <div x-show="tab === 'history'" x-cloak class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('التاريخ') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الموظف') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الرقم') }}</th>
                        <th class="px-4 py-3 text-start">{{ $isTotal ? __('الجهة') : __('الشبكة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('رقم الفاتورة / البيان') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الإجمالي') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('تتحمله الشركة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('خصم الموظف') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الحالة') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($bills as $b)
                        @php
                            $inferredMode = $b->mobileLine?->deduction_mode ?? 'full';
                            $inferredSplit = (float) ($b->mobileLine?->plan_limit ?? 0);
                            if ((float) $b->employee_deduction <= 0 && (float) $b->company_share > 0) {
                                $inferredMode = 'company';
                                $inferredSplit = 0.0;
                            } elseif ((float) $b->company_share <= 0 && (float) $b->employee_deduction > 0) {
                                $inferredMode = 'full';
                                $inferredSplit = 0.0;
                            } elseif (in_array($inferredMode, ['company', 'full'], true)) {
                                $inferredMode = 'fixed_employee';
                                $inferredSplit = (float) $b->employee_deduction;
                            }
                            $billPayload = [
                                'update_url'     => route('hr.telecom.bills.update', $b),
                                'line_id'        => $b->mobile_line_id ? (string) $b->mobile_line_id : '',
                                'employee_id'    => (string) $b->employee_id,
                                'mobile_number'  => $b->mobile_number,
                                'carrier'        => $b->carrier,
                                'deduction_mode' => $inferredMode,
                                'bill_amount'    => number_format((float) $b->bill_amount, 2, '.', ''),
                                'split_value'    => $inferredSplit,
                                'emp_override'   => number_format((float) $b->employee_deduction, 2, '.', ''),
                                'payroll_month'  => $b->payroll_month,
                                'bill_date'      => $b->bill_date?->format('Y-m-d') ?? $month . '-01',
                                'invoice_number' => $b->invoice_number ?? '',
                                'notes'          => $b->notes ?? '',
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500" dir="ltr">{{ $b->bill_date?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $b->employee?->display_name }}</td>
                            <td class="px-4 py-3 font-mono" dir="ltr">{{ $b->mobile_number }}</td>
                            <td class="px-4 py-3">{{ __(\App\Models\HrEmployeeMobileLine::CARRIERS[$b->carrier] ?? $b->carrier) }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                @if ($b->invoice_number)
                                    <span class="font-mono text-[11px]" dir="ltr">{{ $b->invoice_number }}</span>
                                @endif
                                @if ($b->notes)
                                    <div class="text-[11px] text-slate-500">{{ $b->notes }}</div>
                                @elseif (!$b->invoice_number)
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 font-semibold tabular-nums">{{ number_format($b->bill_amount, 2) }}</td>
                            <td class="px-4 py-3 tabular-nums text-emerald-700">{{ number_format($b->company_share, 2) }}</td>
                            <td class="px-4 py-3 font-bold tabular-nums {{ (float) $b->employee_deduction > 0 ? 'text-rose-700' : 'text-slate-400' }}">
                                {{ (float) $b->employee_deduction > 0 ? '-' . number_format($b->employee_deduction, 2) : '0.00' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $b->status === 'settled' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ __(\App\Models\HrTelecomBill::STATUSES[$b->status] ?? $b->status) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-end">
                                @if ($b->status !== 'settled')
                                    <button type="button" @click="openEditBill(@js($billPayload))" class="font-semibold text-brand hover:underline">{{ __('تعديل') }}</button>
                                    <form method="POST" action="{{ route('hr.telecom.bills.destroy', $b) }}" class="ms-2 inline" onsubmit="return confirm(@js(__('حذف هذه الفاتورة؟')))">
                                        @csrf @method('DELETE')
                                        <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-10 text-center text-xs text-slate-400">{{ __('لا توجد سجلات لهذا الشهر') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bills->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $bills->links() }}</div>
        @endif
    </div>

    {{-- Line / Card Modal --}}
    <div x-show="lineModal" x-cloak @keydown.escape.window="lineModal = false" @click.self="lineModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" :action="lineAction" @click.stop
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <input type="hidden" name="category" value="{{ $category }}">
            <template x-if="lineMethod === 'PUT'">
                <input type="hidden" name="_method" value="PUT">
            </template>
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">
                    {{ $isTotal ? '⛽ ' . __('بيانات كارت توتال للموظف') : '📱 ' . __('بيانات خط موبيل الموظف') }}
                </h3>
                <button type="button" @click="lineModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الموظف') }} *</label>
                    <select name="employee_id" x-model="lf.employee_id" required class="dms-select"
                            data-quick-add-url="{{ route('hr.quick_employee') }}"
                            data-quick-add-field="name"
                            data-quick-add-label="{{ __('إضافة موظف جديد...') }}"
                            data-quick-add-placeholder="{{ __('اكتب اسم الموظف الجديد...') }}"
                            data-quick-add-sync="hr_employee">
                        <option value="">{{ $allEmployees->isEmpty() ? __('— لا يوجد موظفون مسجلون بعد —') : __('— اختر الموظف —') }}</option>
                        @foreach ($allEmployees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->display_name }}@if ($emp->employee_code) ({{ $emp->employee_code }})@endif</option>
                        @endforeach
                    </select>
                    @if ($allEmployees->isEmpty())
                        <div class="mt-2 flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-900">
                            <span>{{ __('يجب إضافة الموظفين أولاً قبل تسجيل الخطوط.') }}</span>
                            @if (auth()->user()->hasPermission('hr.employees'))
                                <a href="{{ route('hr.employees.index') }}" class="shrink-0 font-bold text-brand hover:underline">{{ __('إضافة موظف') }} ←</a>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ $isTotal ? __('رقم الكارت') : __('رقم الخط') }} *</label>
                        <input type="text" name="mobile_number" x-model="lf.mobile_number" required dir="ltr"
                               placeholder="{{ $isTotal ? 'TOT-1001' : '011XXXXXXXX' }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ $isTotal ? __('الجهة') : __('الشبكة') }} *</label>
                        <select name="carrier" x-model="lf.carrier" class="dms-select">
                            @foreach ($carrierOptions as $ck => $cl)
                                <option value="{{ $ck }}">{{ __($cl) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('سياسة التحمل والتقسيم') }}</label>
                    <select name="deduction_mode" x-model="lf.deduction_mode" class="dms-select">
                        @foreach (\App\Models\HrEmployeeMobileLine::MODES as $mk => $ml)
                            <option value="{{ $mk }}">{{ __($ml) }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="['excess', 'fixed_employee', 'percentage'].includes(lf.deduction_mode)" class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <label class="mb-1 block text-xs font-semibold text-slate-700"
                           x-text="lf.deduction_mode === 'percentage'
                                ? @js(__('نسبة تحمل الموظف (%)'))
                                : (lf.deduction_mode === 'fixed_employee'
                                    ? @js(__('المبلغ الثابت الذي يتحمله الموظف'))
                                    : @js(__('الحد الأقصى الذي تتحمله الشركة')))"></label>
                    <input type="number" step="0.01" min="0"
                           :max="lf.deduction_mode === 'percentage' ? 100 : 9999999"
                           name="plan_limit" x-model="lf.plan_limit" class="dms-input">
                    <p x-show="lf.deduction_mode === 'percentage'" class="mt-1.5 text-[11px] text-indigo-700">
                        {{ __('تحمل الموظف') }}: <strong x-text="Math.min(100, Math.max(0, Number(lf.plan_limit || 0))) + '%'"></strong>
                        · {{ __('تتحمله الشركة') }}: <strong x-text="Math.max(0, 100 - Math.min(100, Math.max(0, Number(lf.plan_limit || 0)))).toFixed(0) + '%'"></strong>
                    </p>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ $isTotal ? __('ملاحظات (رقم السيارة / الاستخدام)') : __('ملاحظات (الباقة / الاستخدام)') }}</label>
                    <input type="text" name="notes" x-model="lf.notes" placeholder="{{ $isTotal ? __('مثال: سيارة أ ب ج 123') : __('مثال: باقة العمل / خط خدمة العملاء') }}" class="dms-input">
                </div>
                <template x-if="lineMethod === 'PUT'">
                    <label class="flex items-center gap-2 text-xs">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" x-model="lf.is_active">
                        {{ __('مفعّل ونشط') }}
                    </label>
                </template>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="lineModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>

    {{-- Single Quick Bill / Top-up Modal --}}
    <div x-show="singleModal" x-cloak @keydown.escape.window="singleModal = false" @click.self="singleModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" :action="billAction" @click.stop
              @submit="if (sf.installment_amounts && sf.installment_amounts.length > 1 && billInstallmentTargetTotal() > 0 && !billInstallmentsMatched()) { $event.preventDefault(); }"
              class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <input type="hidden" name="category" value="{{ $category }}">
            <template x-if="billMethod === 'PUT'">
                <input type="hidden" name="_method" value="PUT">
            </template>
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900"
                    x-text="billMethod === 'PUT'
                        ? @js('✏️ ' . __('تعديل بيانات التجديد / الفاتورة'))
                        : @js('🧾 ' . ($isTotal ? __('إضافة شحنة كارت توتال سريعة') : __('إضافة تجديد باقة / فاتورة موبيل')))">
                </h3>
                <button type="button" @click="singleModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="max-h-[75vh] space-y-4 overflow-y-auto p-6">
                @if ($lines->isNotEmpty())
                    <div x-show="billMethod === 'POST'">
                        <label class="mb-1 block text-xs font-semibold text-sky-900">{{ $isTotal ? __('اختيار كارت مسجل (تعبئة تلقائية)') : __('اختيار خط مسجل (تعبئة تلقائية)') }}</label>
                        <select x-model="sf.line_id" @change="pickQuickLine($event.target.value)" class="dms-select border-sky-200 bg-sky-50/50">
                            <option value="">{{ __('إدخال يدوي / رقم جديد') }}</option>
                            @foreach ($lines as $ql)
                                <option value="{{ $ql->id }}">{{ $ql->employee?->display_name }} — {{ $ql->mobile_number }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الموظف') }} *</label>
                    <select name="employee_id" x-model="sf.employee_id" required class="dms-select"
                            data-quick-add-url="{{ route('hr.quick_employee') }}"
                            data-quick-add-field="name"
                            data-quick-add-label="{{ __('إضافة موظف جديد...') }}"
                            data-quick-add-placeholder="{{ __('اكتب اسم الموظف الجديد...') }}"
                            data-quick-add-sync="hr_employee">
                        <option value="">{{ $allEmployees->isEmpty() ? __('— لا يوجد موظفون مسجلون بعد —') : __('— اختر الموظف —') }}</option>
                        @foreach ($allEmployees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->display_name }}@if ($emp->employee_code) ({{ $emp->employee_code }})@endif</option>
                        @endforeach
                    </select>
                    @if ($allEmployees->isEmpty())
                        <div class="mt-2 flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-900">
                            <span>{{ __('يجب إضافة الموظفين أولاً قبل تسجيل الفواتير.') }}</span>
                            @if (auth()->user()->hasPermission('hr.employees'))
                                <a href="{{ route('hr.employees.index') }}" class="shrink-0 font-bold text-brand hover:underline">{{ __('إضافة موظف') }} ←</a>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ $isTotal ? __('رقم الكارت') : __('رقم الخط') }} *</label>
                        <input type="text" name="mobile_number" x-model="sf.mobile_number" required dir="ltr" placeholder="{{ $isTotal ? 'TOT-1001' : '011XXXXXXXX' }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ $isTotal ? __('الجهة') : __('الشبكة') }} *</label>
                        <select name="carrier" x-model="sf.carrier" class="dms-select">
                            @foreach ($carrierOptions as $ck => $cl)
                                <option value="{{ $ck }}">{{ __($cl) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('نظام الخصم لهذه العملية') }}</label>
                    <select name="deduction_mode" x-model="sf.deduction_mode" @change="recalcSingleSplit()" class="dms-select">
                        @foreach (\App\Models\HrEmployeeMobileLine::MODES as $mk => $ml)
                            <option value="{{ $mk }}">{{ __($ml) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div :class="['excess', 'fixed_employee', 'percentage'].includes(sf.deduction_mode) ? '' : 'col-span-2'">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ $isTotal ? __('قيمة الشحن') : __('إجمالي قيمة التجديد / الفاتورة') }} *</label>
                        <input type="number" step="0.01" min="0.01" name="bill_amount" x-model="sf.bill_amount" @input="recalcSingleSplit()" required class="dms-input">
                    </div>
                    <div x-show="['excess', 'fixed_employee', 'percentage'].includes(sf.deduction_mode)">
                        <label class="mb-1 block text-xs font-semibold text-slate-700"
                               x-text="sf.deduction_mode === 'percentage'
                                    ? @js(__('نسبة الموظف (%)'))
                                    : (sf.deduction_mode === 'fixed_employee'
                                        ? @js(__('حصة الموظف الثابتة'))
                                        : @js(__('حد الشركة')))"></label>
                        <input type="number" step="0.01" min="0" name="split_value" x-model="sf.split_value" @input="recalcSingleSplit()" class="dms-input">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2.5 rounded-xl border border-sky-200 bg-sky-50/50 p-3">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-sky-900">{{ __('الإجمالي') }}</label>
                        <div class="flex h-10 items-center rounded-lg border border-sky-200 bg-white px-3 text-sm font-bold text-slate-900 tabular-nums"
                             x-text="Number(sf.bill_amount || 0).toFixed(2)"></div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-emerald-800">{{ __('تتحمله الشركة') }}</label>
                        <div class="flex h-10 items-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-sm font-bold text-emerald-700 tabular-nums"
                             x-text="sfCompShare()"></div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-rose-800"
                               x-text="sf.deduction_mode === 'company' ? @js(__('خصم الموظف')) : @js(__('المخصوم من الموظف (قابل للتعديل)'))"></label>
                        <input type="number" step="0.01" min="0" name="emp_deduction_total" x-model="sf.emp_override"
                               :readonly="sf.deduction_mode === 'company'"
                               @input="rebuildBillInstallments()"
                               placeholder="0.00"
                               class="dms-input font-bold text-rose-700 tabular-nums"
                               :class="sf.deduction_mode === 'company' ? 'bg-slate-50 text-slate-400' : ''">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700"
                               x-text="(Number(sf.installments_count || 1) > 1 ? @js(__('بدء التحصيل من شهر')) : @js(__('شهر الراتب'))) + ' *'"></label>
                        <input type="month" name="payroll_month" x-model="sf.payroll_month" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('التاريخ') }} *</label>
                        <input type="date" name="bill_date" x-model="sf.bill_date" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('عدد الأقساط (شهور)') }}</label>
                        <input type="number" min="1" max="36" name="installments_count" x-model="sf.installments_count"
                               @input="rebuildBillInstallments()"
                               @change="sf.installments_count = Math.min(36, Math.max(1, parseInt(sf.installments_count || 1, 10) || 1)); rebuildBillInstallments()"
                               class="dms-input">
                    </div>
                </div>

                <div x-show="sf.installment_amounts && sf.installment_amounts.length > 0 && billInstallmentTargetTotal() > 0"
                     class="space-y-2.5 rounded-xl border border-amber-200 bg-amber-50/70 p-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-bold text-amber-950">
                            📅 {{ __('توزيع مبالغ الأقساط') }}
                            <span class="ms-1 font-normal text-amber-800"
                                  x-text="'(' + (sf.installment_amounts || []).length + ' ' + ((sf.installment_amounts || []).length === 1 ? @js(__('قسط')) : @js(__('أقساط'))) + ')'"></span>
                        </div>
                        <button type="button" x-show="(sf.installment_amounts || []).length > 1" @click="rebuildBillInstallments()"
                                class="rounded-md border border-amber-300 bg-white px-2 py-0.5 text-[11px] font-semibold text-amber-900 hover:bg-amber-100">
                            {{ __('توزيع متساوٍ') }}
                        </button>
                    </div>

                    <div class="grid gap-2.5" :class="(sf.installment_amounts || []).length === 1 ? 'grid-cols-1' : 'grid-cols-2'">
                        <template x-for="(amt, idx) in (sf.installment_amounts || [])" :key="idx">
                            <div class="rounded-lg border border-amber-200/80 bg-white p-2.5">
                                <div class="mb-1 flex items-center justify-between gap-1 text-[11px]">
                                    <span class="font-bold text-slate-800">
                                        {{ __('قسط') }} <span x-text="idx + 1"></span>
                                        <span class="ms-1 font-mono text-[10px] font-normal text-slate-500" dir="ltr" x-text="billInstallmentMonthLabel(idx)"></span>
                                    </span>
                                    <span class="rounded bg-amber-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-amber-900 tabular-nums"
                                          x-text="billInstallmentPct(amt)"></span>
                                </div>
                                <input type="number" step="0.01" min="0"
                                       name="installment_amounts[]"
                                       x-model="sf.installment_amounts[idx]"
                                       :readonly="(sf.installment_amounts || []).length === 1"
                                       @input="onBillInstallmentEdit(idx)"
                                       class="dms-input h-9 text-sm font-bold tabular-nums"
                                       :class="(sf.installment_amounts || []).length === 1 ? 'bg-slate-50 text-slate-700' : 'text-slate-900'">
                            </div>
                        </template>
                    </div>

                    <div x-show="(sf.installment_amounts || []).length > 1 && billInstallmentTargetTotal() > 0"
                         class="flex flex-wrap items-center justify-between gap-2 pt-0.5 text-[11px] tabular-nums">
                        <span :class="billInstallmentsMatched() ? 'font-semibold text-emerald-700' : 'font-bold text-rose-700'">
                            {{ __('مجموع الأقساط') }}:
                            <span x-text="billInstallmentsSum().toFixed(2)"></span> /
                            <span x-text="billInstallmentTargetTotal().toFixed(2)"></span>
                        </span>
                        <span x-show="!billInstallmentsMatched()" class="font-semibold text-rose-700">
                            {{ __('الفرق') }}:
                            <span dir="ltr" x-text="(billInstallmentTargetTotal() - billInstallmentsSum()).toFixed(2)"></span>
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('رقم الفاتورة') }}</label>
                        <input type="text" name="invoice_number" x-model="sf.invoice_number" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('البيان / نوع الباقة') }}</label>
                        <input type="text" name="notes" x-model="sf.notes" placeholder="{{ $isTotal ? __('مثال: شحنة إضافية') : __('مثال: تجديد باقة / إضافية') }}" class="dms-input">
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="singleModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold"
                        :disabled="sf.installment_amounts && sf.installment_amounts.length > 1 && billInstallmentTargetTotal() > 0 && !billInstallmentsMatched()"
                        :class="(sf.installment_amounts && sf.installment_amounts.length > 1 && billInstallmentTargetTotal() > 0 && !billInstallmentsMatched()) ? 'opacity-50 cursor-not-allowed' : ''">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>

    {{-- CSV Import Modal --}}
    <div x-show="csvModal" x-cloak @keydown.escape.window="csvModal = false" @click.self="csvModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('hr.telecom.bills.import') }}" enctype="multipart/form-data" @click.stop
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <input type="hidden" name="category" value="{{ $category }}">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">
                    📥 {{ $isTotal ? __('استيراد شحنات توتال CSV') : __('استيراد فاتورة اتصالات CSV') }}
                </h3>
                <button type="button" @click="csvModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <p class="rounded-lg bg-slate-50 p-3 text-xs leading-5 text-slate-600">
                    {{ __('ارفع ملف CSV يحتوي في العمود الأول على الرقم وفي العمود الثاني على المبلغ، وسيتم تطبيق سياسة كل موظف (كامل / شركة / تقسيم) تلقائياً.') }}
                </p>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ملف CSV / TXT') }} *</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required class="block w-full text-xs text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('شهر الراتب') }} *</label>
                        <input type="month" name="payroll_month" value="{{ $month }}" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('التاريخ') }} *</label>
                        <input type="date" name="bill_date" value="{{ now()->toDateString() }}" required class="dms-input">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('رقم الفاتورة المجمعة') }}</label>
                    <input type="text" name="invoice_number" dir="ltr" class="dms-input">
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="csvModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('استيراد') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
