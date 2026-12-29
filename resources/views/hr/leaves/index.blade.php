@extends('layouts.dms')
@section('title', __('الإجازات والسلف'))

@section('content')
@php
    $labDefaultMode = $hrConfig['lab_default_mode'] ?? 'full';
    $labDefaultLimit = (float) ($hrConfig['lab_default_limit'] ?? 0);
@endphp

<div x-data="{
        leaveModal: false,
        advanceModal: false,
        advAction: '{{ route('hr.advances.store') }}',
        advMethod: 'POST',
        advEmployeeId: '{{ $employees->first()?->id ?? '' }}',
        advType: 'advance',
        advAmount: '',
        advPartnerName: '',
        advRequestDate: @js(now()->toDateString()),
        advPayrollMonth: @js(now()->format('Y-m')),
        advReason: '',
        advInstallments: 1,
        installmentAmounts: [],
        labTests: [{ name: '', price: '' }],
        labPresets: @js($labTestPresets ?? []),
        labMode: @js($labDefaultMode),
        labSplitValue: {{ $labDefaultLimit }},
        labEmpOverride: '',
        canInstallment() {
            if (this.advType === 'lab_test') {
                if (this.labMode === 'company') return false;
                if (this.advAmount !== '' && Number(this.labEmpOverride || 0) <= 0) return false;
                return true;
            }
            return ['advance', 'deduction', 'bonus'].includes(this.advType);
        },
        addLabTestRow() {
            this.labTests.push({ name: '', price: '' });
        },
        removeLabTestRow(idx) {
            if (this.labTests.length <= 1) return;
            this.labTests.splice(idx, 1);
            this.syncLabTotalFromRows();
        },
        onLabTestNameInput(idx) {
            const row = this.labTests[idx];
            if (!row) return;
            const preset = this.labPresets[String(row.name || '').trim()];
            if (preset !== undefined && (!row.price || Number(row.price) <= 0)) {
                row.price = Number(preset).toFixed(2);
                this.syncLabTotalFromRows();
            }
        },
        syncLabTotalFromRows() {
            if (this.advType !== 'lab_test') return;
            const sum = this.labTests.reduce((acc, row) => {
                const p = Number(row.price || 0);
                return acc + (p > 0 ? p : 0);
            }, 0);
            this.advAmount = sum > 0 ? (Math.round(sum * 100) / 100).toFixed(2) : '';
            this.recalcLabSplit();
        },
        onAdvTypeChange() {
            if (this.advType === 'lab_test') {
                if (!Array.isArray(this.labTests) || this.labTests.length === 0) {
                    this.labTests = [{ name: '', price: '' }];
                }
                this.syncLabTotalFromRows();
            } else {
                this.recalcLabSplit();
            }
        },
        installmentTargetTotal() {
            const raw = this.advType === 'lab_test' ? Number(this.labEmpOverride || 0) : Number(this.advAmount || 0);
            return Math.max(0, Math.round(raw * 100) / 100);
        },
        rebuildInstallments() {
            if (!this.canInstallment()) {
                this.installmentAmounts = [];
                return;
            }
            const n = Math.min(36, Math.max(1, parseInt(this.advInstallments || 1, 10) || 1));
            const total = this.installmentTargetTotal();
            const base = Math.round((total / n) * 100) / 100;
            const list = [];
            let acc = 0;
            for (let i = 1; i <= n; i++) {
                const val = i === n ? Math.max(0, Math.round((total - acc) * 100) / 100) : base;
                acc = Math.round((acc + val) * 100) / 100;
                list.push(val.toFixed(2));
            }
            this.installmentAmounts = list;
        },
        onInstallmentEdit(idx) {
            if (this.installmentAmounts.length !== 2) return;
            const total = this.installmentTargetTotal();
            const val = Number(this.installmentAmounts[idx]);
            if (Number.isNaN(val) || val < 0 || val > total) return;
            const otherIdx = idx === 0 ? 1 : 0;
            this.installmentAmounts[otherIdx] = Math.max(0, Math.round((total - val) * 100) / 100).toFixed(2);
        },
        installmentsSum() {
            return Math.round(this.installmentAmounts.reduce((s, v) => s + (Number(v) || 0), 0) * 100) / 100;
        },
        installmentsMatched() {
            if (!this.canInstallment() || this.installmentAmounts.length <= 1) return true;
            const total = this.installmentTargetTotal();
            if (total <= 0) return true;
            return Math.abs(this.installmentsSum() - total) <= 0.02;
        },
        installmentPct(amt) {
            const total = this.installmentTargetTotal();
            if (total <= 0) {
                return this.installmentAmounts.length === 1 ? '100%' : '0%';
            }
            const pct = (Number(amt || 0) / total) * 100;
            return (Math.round(pct * 10) / 10) + '%';
        },
        installmentMonthLabel(idx) {
            const m = String(this.advPayrollMonth || '').match(/^(\d{4})-(\d{2})$/);
            if (!m) return '';
            const d = new Date(parseInt(m[1], 10), parseInt(m[2], 10) - 1 + idx, 1);
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
        },
        recalcLabSplit() {
            const total = Number(this.advAmount || 0);
            if (this.advType !== 'lab_test' || !this.advAmount || total <= 0) {
                this.labEmpOverride = '';
                if (!this.canInstallment()) {
                    this.advInstallments = 1;
                }
                this.rebuildInstallments();
                return;
            }
            const val = Number(this.labSplitValue || 0);
            let emp = total;
            if (this.labMode === 'company') {
                emp = 0;
            } else if (this.labMode === 'percentage') {
                const p = Math.min(100, Math.max(0, val));
                emp = total * p / 100;
            } else if (this.labMode === 'fixed_employee') {
                emp = Math.min(total, Math.max(0, val));
            } else if (this.labMode === 'excess' && val > 0) {
                emp = Math.max(0, total - val);
            }
            this.labEmpOverride = emp.toFixed(2);
            if (!this.canInstallment()) {
                this.advInstallments = 1;
            }
            this.rebuildInstallments();
        },
        labCompShare() {
            const total = Number(this.advAmount || 0);
            const emp = Number(this.labEmpOverride || 0);
            if (total <= 0) return '0.00';
            return Math.max(0, total - Math.min(total, Math.max(0, emp))).toFixed(2);
        },
        openAdvanceModal(type = 'advance') {
            this.advAction = '{{ route('hr.advances.store') }}';
            this.advMethod = 'POST';
            this.advEmployeeId = '{{ $employees->first()?->id ?? '' }}';
            this.advType = type;
            this.advAmount = '';
            this.advPartnerName = '';
            this.advRequestDate = @js(now()->toDateString());
            this.advPayrollMonth = @js(now()->format('Y-m'));
            this.advReason = '';
            this.advInstallments = 1;
            this.labTests = [{ name: '', price: '' }];
            this.labMode = @js($labDefaultMode);
            this.labSplitValue = {{ $labDefaultLimit }};
            this.labEmpOverride = '';
            this.rebuildInstallments();
            this.advanceModal = true;
        },
        openEditAdvance(payload) {
            this.advAction = payload.update_url;
            this.advMethod = 'PUT';
            this.advEmployeeId = payload.employee_id;
            this.advType = payload.type;
            this.advAmount = payload.amount;
            this.advPartnerName = payload.partner_name || '';
            this.advRequestDate = payload.request_date;
            this.advPayrollMonth = payload.payroll_month;
            this.advReason = payload.reason || '';
            this.advInstallments = 1;
            this.labTests = Array.isArray(payload.lab_tests) && payload.lab_tests.length > 0
                ? payload.lab_tests
                : [{ name: '', price: '' }];
            this.labMode = payload.deduction_mode || 'full';
            this.labSplitValue = payload.split_value ?? 0;
            this.labEmpOverride = payload.emp_override ?? '';
            this.rebuildInstallments();
            this.advanceModal = true;
        }
     }"
     class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">🧪 {{ __('السلف وتحاليل المعامل والإجازات') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('إدارة السلف المقسطة، تحاليل المعامل الطبية (تحمل كامل / شركة / تقسيم)، المكافآت والخصومات والإجازات المرتبطة بالراتب') }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <button type="button" @click="leaveModal = true"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                🌴 {{ __('طلب إجازة جديد') }}
            </button>
            <button type="button" @click="openAdvanceModal('lab_test')"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-3.5 text-xs font-semibold text-sky-800 hover:bg-sky-100">
                🧪 {{ __('تسجيل تحليل معمل') }}
            </button>
            <button type="button" @click="openAdvanceModal('advance')"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
                💵 {{ __('تسجيل سلفة / مكافأة / خصم') }}
            </button>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجازات قيد المراجعة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-amber-600 tabular-nums">{{ $summary['pending_leaves'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجازات معتمدة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ $summary['approved_leaves'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('سلف هذا الشهر') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-rose-700 tabular-nums">{{ number_format($summary['month_advances'], 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي تحاليل الشهر') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-sky-700 tabular-nums">{{ number_format($summary['month_labs_total'] ?? 0, 2, '.', '') }}</div>
            <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11px] font-semibold tabular-nums">
                <span class="text-emerald-700">{{ __('شركة') }}: {{ number_format($summary['month_labs_company'] ?? 0, 2, '.', '') }}</span>
                <span class="text-rose-700">{{ __('موظف') }}: {{ number_format($summary['month_labs'] ?? 0, 2, '.', '') }}</span>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('مكافآت هذا الشهر') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-indigo-700 tabular-nums">{{ number_format($summary['month_bonuses'], 2, '.', '') }}</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Leave Requests --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-3.5">
                <h2 class="text-sm font-bold text-slate-900">🌴 {{ __('طلبات الإجازات') }}</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($leaves as $lv)
                    @php
                        $lvBadge = match ($lv->status) {
                            'approved' => 'bg-emerald-50 text-emerald-700',
                            'rejected' => 'bg-rose-50 text-rose-700',
                            default    => 'bg-amber-50 text-amber-700',
                        };
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $lv->employee?->display_name }}
                                <span class="ms-1 rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">
                                    {{ __(\App\Models\HrLeaveRequest::TYPES[$lv->leave_type] ?? $lv->leave_type) }}
                                </span>
                            </div>
                            <div class="mt-0.5 text-[11px] text-slate-500" dir="ltr">
                                {{ $lv->start_date?->format('Y/m/d') }} → {{ $lv->end_date?->format('Y/m/d') }} ({{ $lv->days_count }} {{ __('يوم') }})
                            </div>
                            @if ($lv->reason)
                                <div class="mt-0.5 text-[11px] text-slate-400">{{ $lv->reason }}</div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $lvBadge }}">
                                {{ __(\App\Models\HrLeaveRequest::STATUSES[$lv->status] ?? $lv->status) }}
                            </span>
                            @if ($lv->status === 'pending')
                                <form method="POST" action="{{ route('hr.leaves.status', $lv) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button class="rounded bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700">{{ __('اعتماد') }}</button>
                                </form>
                                <form method="POST" action="{{ route('hr.leaves.status', $lv) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <button class="rounded bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-rose-700">{{ __('رفض') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-10 text-center text-xs text-slate-400">{{ __('لا توجد طلبات إجازات بعد') }}</p>
                @endforelse
            </div>
            @if ($leaves->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">{{ $leaves->links() }}</div>
            @endif
        </div>

        {{-- Advances / Lab Tests / Bonuses / Deductions --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
                <h2 class="text-sm font-bold text-slate-900">💵 {{ __('السلف والتحاليل والمكافآت والخصومات') }}</h2>
                <form method="GET" action="{{ route('hr.leaves.index') }}" class="flex items-center gap-2">
                    <select name="type" onchange="this.form.submit()" class="dms-select h-8 w-auto text-xs">
                        <option value="">{{ __('الكل') }}</option>
                        @foreach (\App\Models\HrAdvance::TYPES as $tk => $tl)
                            <option value="{{ $tk }}" @selected(($typeFilter ?? '') === $tk)>{{ __($tl) }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($advances as $adv)
                    @php
                        $typeColor = match ($adv->type) {
                            'bonus'    => 'text-emerald-700 bg-emerald-50',
                            'lab_test' => 'text-sky-700 bg-sky-50',
                            'advance'  => 'text-amber-700 bg-amber-50',
                            default    => 'text-rose-700 bg-rose-50',
                        };
                        $compShare = (float) ($adv->company_share ?? 0);
                        $totalCost = (float) ($adv->total_cost ?? 0) > 0 ? (float) $adv->total_cost : (float) $adv->amount;
                        $cleanReason = preg_replace('/\s*—\s*قسط\s+\d+\/\d+\s*$/u', '', (string) ($adv->reason ?? '')) ?? '';
                        $parsedLabTests = [];
                        if ($adv->type === 'lab_test') {
                            if (str_contains($cleanReason, ' + ')) {
                                foreach (explode(' + ', $cleanReason) as $part) {
                                    if (preg_match('/^(.+?)\s*\((\d+(?:\.\d+)?)\)\s*$/u', trim($part), $m)) {
                                        $parsedLabTests[] = ['name' => trim($m[1]), 'price' => number_format((float) $m[2], 2, '.', '')];
                                    } else {
                                        $parsedLabTests[] = ['name' => trim($part), 'price' => ''];
                                    }
                                }
                            } else {
                                $parsedLabTests[] = [
                                    'name'  => trim($cleanReason),
                                    'price' => number_format($totalCost, 2, '.', ''),
                                ];
                            }
                        }
                        $inferredLabMode = $adv->deduction_mode ?? 'full';
                        $inferredLabSplit = (float) ($adv->split_value ?? 0);
                        if ($adv->type === 'lab_test') {
                            if ((float) $adv->amount <= 0 && $compShare > 0) {
                                $inferredLabMode = 'company';
                                $inferredLabSplit = 0.0;
                            } elseif ($compShare <= 0 && (float) $adv->amount > 0) {
                                $inferredLabMode = 'full';
                                $inferredLabSplit = 0.0;
                            }
                        }
                        $advPayload = [
                            'update_url'     => route('hr.advances.update', $adv),
                            'employee_id'    => (string) $adv->employee_id,
                            'type'           => $adv->type,
                            'amount'         => number_format($totalCost, 2, '.', ''),
                            'partner_name'   => $adv->partner_name ?? '',
                            'request_date'   => $adv->request_date?->format('Y-m-d') ?? now()->toDateString(),
                            'payroll_month'  => $adv->payroll_month,
                            'deduction_mode' => $inferredLabMode,
                            'split_value'    => $inferredLabSplit,
                            'emp_override'   => number_format((float) $adv->amount, 2, '.', ''),
                            'reason'         => $adv->reason ?? '',
                            'lab_tests'      => $parsedLabTests,
                        ];
                    @endphp
                    <div class="flex items-center justify-between gap-3 px-5 py-3 text-xs">
                        <div>
                            <div class="font-bold text-slate-900">
                                {{ $adv->employee?->display_name }}
                                <span class="ms-1 rounded px-1.5 py-0.5 text-[11px] font-semibold {{ $typeColor }}">
                                    {{ __(\App\Models\HrAdvance::TYPES[$adv->type] ?? $adv->type) }}
                                </span>
                                @if ($adv->type === 'lab_test' && ($adv->deduction_mode ?? 'full') === 'percentage')
                                    <span class="ms-1 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700">{{ number_format($adv->split_value, 0, '.', '') }}% {{ __('موظف') }}</span>
                                @elseif ($adv->type === 'lab_test' && $compShare > 0 && (float) $adv->amount <= 0)
                                    <span class="ms-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">{{ __('لا يُخصم (شركة)') }}</span>
                                @elseif ($adv->type === 'lab_test' && $compShare > 0)
                                    <span class="ms-1 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">{{ __('تقسيم جزئي') }}</span>
                                @endif
                                @if ($adv->partner_name)
                                    <span class="ms-1 text-[11px] font-medium text-sky-700">· {{ $adv->partner_name }}</span>
                                @endif
                            </div>
                            <div class="mt-0.5 text-[11px] text-slate-400">
                                {{ __('شهر الراتب') }}: <span class="font-mono" dir="ltr">{{ $adv->payroll_month }}</span>
                                @if ($adv->type === 'lab_test')
                                    · {{ __('الإجمالي') }}: {{ number_format($totalCost, 2, '.', '') }}
                                    @if ($compShare > 0)
                                        ({{ __('شركة') }}: {{ number_format($compShare, 2, '.', '') }})
                                    @endif
                                @endif
                                · <span class="font-medium text-slate-600">{{ $adv->reason ?: '—' }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-end tabular-nums">
                                @if ($adv->type === 'lab_test' && (float) $adv->amount <= 0 && $compShare > 0)
                                    <div class="font-bold text-emerald-700">{{ __('شركة') }} {{ number_format($compShare, 2, '.', '') }}</div>
                                @else
                                    <div class="font-bold {{ $adv->type === 'bonus' ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $adv->type === 'bonus' ? '+' : '-' }}{{ number_format($adv->amount, 2, '.', '') }}
                                    </div>
                                @endif
                                <div class="text-[10px] text-slate-400">{{ __(\App\Models\HrAdvance::STATUSES[$adv->status] ?? $adv->status) }}</div>
                            </div>
                            @if ($adv->status !== 'settled')
                                <button type="button" @click="openEditAdvance(@js($advPayload))" class="font-semibold text-brand hover:underline">{{ __('تعديل') }}</button>
                                <form method="POST" action="{{ route('hr.advances.destroy', $adv) }}" class="inline" onsubmit="return confirm(@js(__('حذف هذه الحركة؟')))">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-10 text-center text-xs text-slate-400">{{ __('لا توجد سلف أو تحاليل أو مكافآت مسجلة') }}</p>
                @endforelse
            </div>
            @if ($advances->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">{{ $advances->links() }}</div>
            @endif
        </div>
    </div>

    {{-- New Leave Modal --}}
    <div x-show="leaveModal" x-cloak @keydown.escape.window="leaveModal = false" @click.self="leaveModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('hr.leaves.store') }}" @click.stop
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">🌴 {{ __('تسجيل طلب إجازة') }}</h3>
                <button type="button" @click="leaveModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الموظف') }} *</label>
                    <select name="employee_id" required class="dms-select"
                            data-quick-add-url="{{ route('hr.quick_employee') }}"
                            data-quick-add-field="name"
                            data-quick-add-label="{{ __('إضافة موظف جديد...') }}"
                            data-quick-add-placeholder="{{ __('اكتب اسم الموظف الجديد...') }}"
                            data-quick-add-sync="hr_employee">
                        <option value="">{{ $employees->isEmpty() ? __('— لا يوجد موظفون مسجلون بعد —') : __('— اختر الموظف —') }}</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->display_name }} ({{ $emp->annual_leave_balance }} {{ __('يوم') }})</option>
                        @endforeach
                    </select>
                    @if ($employees->isEmpty() && auth()->user()->hasPermission('hr.employees'))
                        <div class="mt-2 flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-900">
                            <span>{{ __('يجب إضافة الموظفين أولاً.') }}</span>
                            <a href="{{ route('hr.employees.index') }}" class="shrink-0 font-bold text-brand hover:underline">{{ __('إضافة موظف') }} ←</a>
                        </div>
                    @endif
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('نوع الإجازة') }} *</label>
                    <select name="leave_type" required class="dms-select">
                        @foreach (\App\Models\HrLeaveRequest::TYPES as $tk => $tl)
                            <option value="{{ $tk }}">{{ __($tl) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('من تاريخ') }} *</label>
                        <input type="date" name="start_date" value="{{ now()->toDateString() }}" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('إلى تاريخ') }} *</label>
                        <input type="date" name="end_date" value="{{ now()->toDateString() }}" required class="dms-input">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('السبب') }}</label>
                    <input type="text" name="reason" class="dms-input">
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="leaveModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>

    {{-- Advance / Lab Test / Bonus / Deduction Modal --}}
    <div x-show="advanceModal" x-cloak @keydown.escape.window="advanceModal = false" @click.self="advanceModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" :action="advAction" @click.stop
              @submit="if (canInstallment() && installmentAmounts.length > 1 && installmentTargetTotal() > 0 && !installmentsMatched()) { $event.preventDefault(); }"
              class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <template x-if="advMethod === 'PUT'">
                <input type="hidden" name="_method" value="PUT">
            </template>
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900"
                    x-text="advMethod === 'PUT'
                        ? @js('✏️ ' . __('تعديل بيانات الحركة'))
                        : (advType === 'lab_test'
                            ? @js('🧪 ' . __('تسجيل تحليل معمل'))
                            : @js('💵 ' . __('تسجيل سلفة / مكافأة / خصم')))">
                </h3>
                <button type="button" @click="advanceModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="max-h-[75vh] space-y-4 overflow-y-auto p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الموظف') }} *</label>
                    <select name="employee_id" x-model="advEmployeeId" required class="dms-select"
                            data-quick-add-url="{{ route('hr.quick_employee') }}"
                            data-quick-add-field="name"
                            data-quick-add-label="{{ __('إضافة موظف جديد...') }}"
                            data-quick-add-placeholder="{{ __('اكتب اسم الموظف الجديد...') }}"
                            data-quick-add-sync="hr_employee">
                        <option value="">{{ $employees->isEmpty() ? __('— لا يوجد موظفون مسجلون بعد —') : __('— اختر الموظف —') }}</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->display_name }}@if ($emp->employee_code) ({{ $emp->employee_code }})@endif</option>
                        @endforeach
                    </select>
                    @if ($employees->isEmpty() && auth()->user()->hasPermission('hr.employees'))
                        <div class="mt-2 flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-900">
                            <span>{{ __('يجب إضافة الموظفين أولاً.') }}</span>
                            <a href="{{ route('hr.employees.index') }}" class="shrink-0 font-bold text-brand hover:underline">{{ __('إضافة موظف') }} ←</a>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('النوع') }} *</label>
                        <select name="type" x-model="advType" @change="onAdvTypeChange()" required class="dms-select">
                            @foreach (\App\Models\HrAdvance::TYPES as $ak => $al)
                                <option value="{{ $ak }}">{{ __($al) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <template x-if="advType !== 'lab_test'">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المبلغ الإجمالي') }} *</label>
                            <input type="number" step="0.01" min="0.01" name="amount" x-model="advAmount" @input="recalcLabSplit()" required class="dms-input">
                        </div>
                    </template>
                    <template x-if="advType === 'lab_test'">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('اسم المعمل') }}</label>
                            <input type="text" name="partner_name" x-model="advPartnerName" placeholder="{{ __('مثال: معمل المختبر / البرج') }}" class="dms-input">
                        </div>
                    </template>
                </div>

                <template x-if="advType === 'lab_test'">
                    <input type="hidden" name="amount" :value="advAmount">
                </template>

                {{-- Smart Lab Tests (Name + Price rows + Autocomplete) & Cost Splitting --}}
                <div x-show="advType === 'lab_test'" class="space-y-3 rounded-xl border border-sky-200 bg-sky-50/60 p-3.5">
                    <datalist id="lab-test-presets">
                        @foreach (($labTestPresets ?? []) as $pName => $pPrice)
                            <option value="{{ $pName }}"></option>
                        @endforeach
                    </datalist>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-sky-950">🧪 {{ __('بيانات التحليل (الاسم والسعر)') }}</span>
                            <button type="button" @click="addLabTestRow()"
                                    class="rounded-md border border-sky-300 bg-white px-2 py-0.5 text-[11px] font-semibold text-sky-800 hover:bg-sky-100">
                                + {{ __('إضافة تحليل') }}
                            </button>
                        </div>

                        <template x-for="(test, tIdx) in labTests" :key="tIdx">
                            <div class="flex items-center gap-2">
                                <div class="flex-1">
                                    <input type="text"
                                           name="lab_test_names[]"
                                           x-model="test.name"
                                           @input="onLabTestNameInput(tIdx)"
                                           @change="onLabTestNameInput(tIdx)"
                                           list="lab-test-presets"
                                           :required="advType === 'lab_test'"
                                           :disabled="advType !== 'lab_test'"
                                           placeholder="{{ __('اسم التحليل (مثال: صورة دم CBC)') }}"
                                           class="dms-input h-9 text-xs">
                                </div>
                                <div class="w-28">
                                    <input type="number" step="0.01" min="0.01"
                                           name="lab_test_prices[]"
                                           x-model="test.price"
                                           @input="syncLabTotalFromRows()"
                                           :required="advType === 'lab_test'"
                                           :disabled="advType !== 'lab_test'"
                                           placeholder="{{ __('السعر') }}"
                                           class="dms-input h-9 text-xs font-bold tabular-nums">
                                </div>
                                <button type="button" x-show="labTests.length > 1" @click="removeLabTestRow(tIdx)"
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-rose-200 bg-white text-xs text-rose-600 hover:bg-rose-50">
                                    ✕
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-2 gap-3 border-t border-sky-200/70 pt-2.5">
                        <div :class="['excess', 'fixed_employee', 'percentage'].includes(labMode) ? '' : 'col-span-2'">
                            <label class="mb-1 block text-xs font-semibold text-sky-950">{{ __('سياسة التحمل والتقسيم') }}</label>
                            <select name="deduction_mode" x-model="labMode" @change="recalcLabSplit()" :disabled="advType !== 'lab_test'" class="dms-select">
                                @foreach (\App\Models\HrEmployeeMobileLine::MODES as $mk => $ml)
                                    <option value="{{ $mk }}">{{ __($ml) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div x-show="['excess', 'fixed_employee', 'percentage'].includes(labMode)">
                            <label class="mb-1 block text-xs font-semibold text-sky-950"
                                   x-text="labMode === 'percentage'
                                        ? @js(__('نسبة الموظف (%)'))
                                        : (labMode === 'fixed_employee'
                                            ? @js(__('حصة الموظف الثابتة'))
                                            : @js(__('حد الشركة')))"></label>
                            <input type="number" step="0.01" min="0"
                                   :max="labMode === 'percentage' ? 100 : 9999999"
                                   name="split_value" x-model="labSplitValue" @input="recalcLabSplit()"
                                   :disabled="advType !== 'lab_test'" class="dms-input">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-sky-900">{{ __('إجمالي التحاليل') }}</label>
                            <div class="flex h-10 items-center rounded-lg border border-sky-200 bg-white px-3 text-sm font-bold text-slate-900 tabular-nums"
                                 x-text="Number(advAmount || 0).toFixed(2)"></div>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-emerald-800">{{ __('تتحمله الشركة') }}</label>
                            <div class="flex h-10 items-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-sm font-bold text-emerald-700 tabular-nums"
                                 x-text="labCompShare()"></div>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-rose-800"
                                   x-text="labMode === 'company' ? @js(__('خصم الموظف')) : @js(__('المخصوم من الموظف'))"></label>
                            <input type="number" step="0.01" min="0" name="emp_deduction_total" x-model="labEmpOverride"
                                   :readonly="labMode === 'company'"
                                   :disabled="advType !== 'lab_test'"
                                   @input="if (Number(labEmpOverride || 0) <= 0) advInstallments = 1; rebuildInstallments()"
                                   placeholder="0.00"
                                   class="dms-input font-bold text-rose-700 tabular-nums"
                                   :class="labMode === 'company' ? 'bg-slate-50 text-slate-400' : ''">
                        </div>
                    </div>
                </div>

                <div class="grid gap-3" :class="canInstallment() ? 'grid-cols-3' : 'grid-cols-2'">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('التاريخ') }} *</label>
                        <input type="date" name="request_date" x-model="advRequestDate" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700"
                               x-text="canInstallment() ? (advType === 'bonus' ? @js(__('بدء الصرف من شهر')) : @js(__('بدء الخصم من شهر'))) + ' *' : @js(__('شهر الراتب')) + ' *'"></label>
                        <input type="month" name="payroll_month" x-model="advPayrollMonth" required class="dms-input">
                    </div>
                    <div x-show="canInstallment()">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('عدد الأقساط (شهور)') }}</label>
                        <input type="number" min="1" max="36" name="installments_count" x-model="advInstallments"
                               @input="rebuildInstallments()"
                               @change="advInstallments = Math.min(36, Math.max(1, parseInt(advInstallments || 1, 10) || 1)); rebuildInstallments()"
                               :disabled="!canInstallment()" class="dms-input">
                    </div>
                </div>

                <div x-show="canInstallment() && installmentAmounts.length > 0"
                     class="space-y-2.5 rounded-xl border border-amber-200 bg-amber-50/70 p-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-bold text-amber-950">
                            📅 {{ __('توزيع مبالغ الأقساط') }}
                            <span class="ms-1 font-normal text-amber-800"
                                  x-text="'(' + installmentAmounts.length + ' ' + (installmentAmounts.length === 1 ? @js(__('قسط')) : @js(__('أقساط'))) + ')'"></span>
                        </div>
                        <button type="button" x-show="installmentAmounts.length > 1" @click="rebuildInstallments()"
                                class="rounded-md border border-amber-300 bg-white px-2 py-0.5 text-[11px] font-semibold text-amber-900 hover:bg-amber-100">
                            {{ __('توزيع متساوٍ') }}
                        </button>
                    </div>

                    <div class="grid gap-2.5" :class="installmentAmounts.length === 1 ? 'grid-cols-1' : 'grid-cols-2'">
                        <template x-for="(amt, idx) in installmentAmounts" :key="idx">
                            <div class="rounded-lg border border-amber-200/80 bg-white p-2.5">
                                <div class="mb-1 flex items-center justify-between gap-1 text-[11px]">
                                    <span class="font-bold text-slate-800">
                                        {{ __('قسط') }} <span x-text="idx + 1"></span>
                                        <span class="ms-1 font-mono text-[10px] font-normal text-slate-500" dir="ltr" x-text="installmentMonthLabel(idx)"></span>
                                    </span>
                                    <span class="rounded bg-amber-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-amber-900 tabular-nums"
                                          x-text="installmentPct(amt)"></span>
                                </div>
                                <input type="number" step="0.01" min="0"
                                       name="installment_amounts[]"
                                       x-model="installmentAmounts[idx]"
                                       :readonly="installmentAmounts.length === 1"
                                       @input="onInstallmentEdit(idx)"
                                       :disabled="!canInstallment()"
                                       class="dms-input h-9 text-sm font-bold tabular-nums"
                                       :class="installmentAmounts.length === 1 ? 'bg-slate-50 text-slate-700' : 'text-slate-900'">
                            </div>
                        </template>
                    </div>

                    <div x-show="installmentAmounts.length > 1 && installmentTargetTotal() > 0"
                         class="flex flex-wrap items-center justify-between gap-2 pt-0.5 text-[11px] tabular-nums">
                        <span :class="installmentsMatched() ? 'font-semibold text-emerald-700' : 'font-bold text-rose-700'">
                            {{ __('مجموع الأقساط') }}:
                            <span x-text="installmentsSum().toFixed(2)"></span> /
                            <span x-text="installmentTargetTotal().toFixed(2)"></span>
                        </span>
                        <span x-show="!installmentsMatched()" class="font-semibold text-rose-700">
                            {{ __('الفرق') }}:
                            <span dir="ltr" x-text="(installmentTargetTotal() - installmentsSum()).toFixed(2)"></span>
                        </span>
                    </div>
                </div>

                <div x-show="advType !== 'lab_test'">
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('البيان / السبب') }}</label>
                    <input type="text" name="reason" x-model="advReason" :disabled="advType === 'lab_test'" class="dms-input">
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="advanceModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold"
                        :disabled="canInstallment() && installmentAmounts.length > 1 && installmentTargetTotal() > 0 && !installmentsMatched()"
                        :class="(canInstallment() && installmentAmounts.length > 1 && installmentTargetTotal() > 0 && !installmentsMatched()) ? 'opacity-50 cursor-not-allowed' : ''">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
