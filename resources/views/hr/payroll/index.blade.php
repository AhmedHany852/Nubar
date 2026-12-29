@extends('layouts.dms')
@section('title', __('مسير الرواتب'))

@section('content')
<div x-data="{
        genModal: false,
        payModal: false,
        editModal: false,
        editAction: '',
        editItem: {
            employee_name: '', basic_salary: 0, allowances_total: 0,
            overtime_amount: 0, bonuses_amount: 0,
            social_insurance: 0, income_tax: 0,
            absence_deduction: 0, late_deduction: 0,
            advances_deduction: 0, telecom_deduction: 0, fuel_deduction: 0, lab_deduction: 0,
            other_deductions: 0, notes: ''
        },
        openEditItem(payload) {
            this.editAction = payload.action;
            this.editItem = { ...payload };
            this.editModal = true;
        },
        editNet() {
            const g = Number(this.editItem.basic_salary || 0)
                + Number(this.editItem.allowances_total || 0)
                + Number(this.editItem.overtime_amount || 0)
                + Number(this.editItem.bonuses_amount || 0);
            const d = Number(this.editItem.social_insurance || 0)
                + Number(this.editItem.income_tax || 0)
                + Number(this.editItem.absence_deduction || 0)
                + Number(this.editItem.late_deduction || 0)
                + Number(this.editItem.advances_deduction || 0)
                + Number(this.editItem.telecom_deduction || 0)
                + Number(this.editItem.fuel_deduction || 0)
                + Number(this.editItem.lab_deduction || 0)
                + Number(this.editItem.other_deductions || 0);
            return Math.max(0, g - d).toFixed(2);
        }
     }"
     class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4 print:hidden">
        <div>
            <h1 class="text-xl font-bold text-slate-900">💵 {{ __('مسير الرواتب والمرتبات') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('احتساب تلقائي للرواتب والبدلات والإضافي والغياب والسلف والضرائب والتأمينات') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($runs->isNotEmpty())
                <form method="GET" action="{{ route('hr.payroll.index') }}" class="inline">
                    <select name="run_id" onchange="this.form.submit()" class="dms-select h-9 w-auto min-w-[180px] text-xs font-semibold">
                        @foreach ($runs as $r)
                            <option value="{{ $r->id }}" @selected($activeRun && $activeRun->id === $r->id)>
                                {{ $r->display_title }} ({{ __(\App\Models\HrPayrollRun::STATUSES[$r->status] ?? $r->status) }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            <a href="{{ route('hr.settings.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                ⚙️ {{ __('إعدادات HR') }}
            </a>

            <button type="button" @click="genModal = true"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
                ⚙️ {{ __('توليد مسير رواتب') }}
            </button>

            @if ($activeRun)
                <a href="{{ route('hr.payroll.export', $activeRun) }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    ⬇️ {{ __('تصدير Excel / CSV') }}
                </a>
                <button type="button" onclick="window.print()"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    🖨️ {{ __('طباعة') }}
                </button>
            @endif
        </div>
    </div>

    @if ($activeRun)
        @php
            $runBadge = match ($activeRun->status) {
                'paid'     => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'approved' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                default    => 'bg-amber-50 text-amber-700 border-amber-200',
            };
        @endphp

        {{-- Run Status Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-base font-bold text-slate-900">{{ $activeRun->display_title }}</h2>
                <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $runBadge }}">
                    {{ __(\App\Models\HrPayrollRun::STATUSES[$activeRun->status] ?? $activeRun->status) }}
                </span>
                @if ($activeRun->treasuryLine)
                    <a href="{{ route('treasury.index', ['sheet_id' => $activeRun->treasury_sheet_id]) }}"
                       class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 hover:underline">
                        💰 {{ __('مرحل للخزنة') }} (#{{ $activeRun->treasuryLine->document_number }})
                    </a>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 print:hidden">
                @if ($activeRun->status === 'draft')
                    <form method="POST" action="{{ route('hr.payroll.generate') }}" class="inline">
                        @csrf
                        <input type="hidden" name="payroll_month" value="{{ $activeRun->payroll_month }}">
                        <button class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            🔄 {{ __('إعادة احتساب من الحضور والسلف') }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('hr.payroll.approve', $activeRun) }}" class="inline"
                          onsubmit="return confirm(@js(__('اعتماد مسير الرواتب؟ لن يمكن تعديل البنود بعد الاعتماد.')))">
                        @csrf
                        <button class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-indigo-600 px-4 text-xs font-semibold text-white hover:bg-indigo-700">
                            ✓ {{ __('اعتماد المسير') }}
                        </button>
                    </form>
                @endif

                @if ($activeRun->status !== 'paid')
                    <button type="button" @click="payModal = true"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700">
                        💸 {{ __('صرف الرواتب') }}
                    </button>
                @endif
            </div>
        </div>

        {{-- Run KPIs --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="text-xs text-slate-500">{{ __('عدد الموظفين') }}</div>
                <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $activeRun->employees_count }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="text-xs text-slate-500">{{ __('إجمالي المستحقات (Gross)') }}</div>
                <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($activeRun->total_gross, 2, '.', '') }} <span class="text-xs font-normal text-slate-400">{{ $activeRun->currency }}</span></div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="text-xs text-slate-500">{{ __('إجمالي الاستقطاعات') }}</div>
                <div class="mt-1.5 text-2xl font-bold text-rose-700 tabular-nums">{{ number_format($activeRun->total_deductions, 2, '.', '') }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="text-xs text-slate-500">{{ __('صافي الرواتب المستحقة (Net)') }}</div>
                <div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($activeRun->total_net, 2, '.', '') }} <span class="text-xs font-normal text-slate-400">{{ $activeRun->currency }}</span></div>
            </div>
        </div>

        {{-- Payroll Items Table --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-500">
                        <tr>
                            <th class="px-3 py-3 text-start">{{ __('الموظف') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('الحقيقي / التأميني') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('البدلات') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('إضافي/مكافآت') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('الإجمالي') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('تأمينات/ضرائب') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('غياب/تأخير') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('السلف') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('فواتير الموبيل') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('كروت توتال') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('تحاليل المعامل') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('خصومات أخرى') }}</th>
                            <th class="px-3 py-3 text-start">{{ __('الصافي') }}</th>
                            <th class="px-3 py-3 text-end print:hidden">{{ __('إجراء') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($activeRun->items as $it)
                            @php
                                $itemPayload = [
                                    'action'             => route('hr.payroll.items.update', $it),
                                    'employee_name'      => $it->employee?->display_name ?? '',
                                    'basic_salary'       => (float) $it->basic_salary,
                                    'allowances_total'   => (float) $it->allowances_total,
                                    'overtime_amount'    => (float) $it->overtime_amount,
                                    'bonuses_amount'     => (float) $it->bonuses_amount,
                                    'social_insurance'   => (float) $it->social_insurance,
                                    'income_tax'         => (float) $it->income_tax,
                                    'absence_deduction'  => (float) $it->absence_deduction,
                                    'late_deduction'     => (float) $it->late_deduction,
                                    'advances_deduction' => (float) $it->advances_deduction,
                                    'telecom_deduction'  => (float) ($it->telecom_deduction ?? 0),
                                    'fuel_deduction'     => (float) ($it->fuel_deduction ?? 0),
                                    'lab_deduction'      => (float) ($it->lab_deduction ?? 0),
                                    'other_deductions'   => (float) $it->other_deductions,
                                    'notes'              => $it->notes ?? '',
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-3 py-3">
                                    <div class="font-bold text-slate-900">{{ $it->employee?->display_name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $it->employee?->employee_code }} · {{ $it->employee?->department?->display_name ?? '—' }}</div>
                                </td>
                                <td class="px-3 py-3 tabular-nums">
                                    <div class="font-semibold text-slate-800">{{ number_format($it->basic_salary, 2, '.', '') }}</div>
                                    @if ((float) ($it->insured_salary ?? 0) > 0)
                                        <div class="text-[10px] text-sky-700">{{ __('تأميني') }}: {{ number_format($it->insured_salary, 2, '.', '') }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 tabular-nums text-emerald-700">+{{ number_format($it->allowances_total, 2, '.', '') }}</td>
                                <td class="px-3 py-3 tabular-nums text-emerald-700">+{{ number_format((float) $it->overtime_amount + (float) $it->bonuses_amount, 2, '.', '') }}</td>
                                <td class="px-3 py-3 font-semibold tabular-nums text-slate-900">{{ number_format($it->gross_salary, 2, '.', '') }}</td>
                                <td class="px-3 py-3 tabular-nums text-rose-700">-{{ number_format((float) $it->social_insurance + (float) $it->income_tax, 2, '.', '') }}</td>
                                <td class="px-3 py-3 tabular-nums text-rose-700">
                                    -{{ number_format((float) $it->absence_deduction + (float) $it->late_deduction, 2, '.', '') }}
                                    @if ($it->absence_days > 0 || $it->late_minutes > 0)
                                        <div class="text-[10px] text-slate-400">{{ $it->absence_days }}د غياب · {{ $it->late_minutes }}ق</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 tabular-nums text-rose-700">-{{ number_format($it->advances_deduction, 2, '.', '') }}</td>
                                <td class="px-3 py-3 tabular-nums text-rose-700">-{{ number_format($it->telecom_deduction ?? 0, 2, '.', '') }}</td>
                                <td class="px-3 py-3 tabular-nums text-amber-800">-{{ number_format($it->fuel_deduction ?? 0, 2, '.', '') }}</td>
                                <td class="px-3 py-3 tabular-nums text-sky-700">-{{ number_format($it->lab_deduction ?? 0, 2, '.', '') }}</td>
                                <td class="px-3 py-3 tabular-nums text-rose-700">-{{ number_format($it->other_deductions, 2, '.', '') }}</td>
                                <td class="px-3 py-3 text-sm font-bold tabular-nums text-emerald-800">{{ number_format($it->net_salary, 2, '.', '') }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-end print:hidden">
                                    @if ($activeRun->status === 'draft')
                                        <button type="button" @click="openEditItem(@js($itemPayload))"
                                                class="font-semibold text-brand hover:underline">{{ __('تعديل') }}</button>
                                        <span class="mx-1 text-slate-300">|</span>
                                    @endif
                                    <a href="{{ route('hr.payroll.payslip', [$activeRun, $it]) }}"
                                       class="font-semibold text-slate-700 hover:underline">🧾 {{ __('قسيمة') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-white py-16 text-center">
            <div class="mb-3 text-5xl">💵</div>
            <h2 class="text-base font-bold text-slate-900">{{ __('لا يوجد مسير رواتب حتى الآن') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('أضف الموظفين أولاً ثم اضغط «توليد مسير رواتب» لاختيار الشهر واحتساب المرتبات تلقائياً.') }}</p>
            <button type="button" @click="genModal = true" class="btn-brand mt-4 rounded-lg px-4 py-2 text-xs font-semibold">
                ⚙️ {{ __('توليد مسير رواتب') }}
            </button>
        </div>
    @endif

    {{-- Generate Run Modal --}}
    <div x-show="genModal" x-cloak @keydown.escape.window="genModal = false" @click.self="genModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('hr.payroll.generate') }}" @click.stop
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">⚙️ {{ __('توليد مسير رواتب شهري') }}</h3>
                <button type="button" @click="genModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('شهر الراتب') }} *</label>
                    <input type="month" name="payroll_month" value="{{ $defaultMonth }}" required class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('عنوان المسير (عربي)') }}</label>
                    <input type="text" name="title" placeholder="{{ __('مثال: مسير رواتب ديسمبر 2026') }}" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('عنوان المسير (إنجليزي)') }}</label>
                    <input type="text" name="title_en" dir="ltr" placeholder="December 2026 Payroll" class="dms-input">
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="genModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('توليد واحتساب') }}</button>
            </div>
        </form>
    </div>

    @if ($activeRun)
        {{-- Pay & Optional Post to Treasury Modal --}}
        <div x-show="payModal" x-cloak @keydown.escape.window="payModal = false" @click.self="payModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
            <form method="POST" action="{{ route('hr.payroll.pay', $activeRun) }}" @click.stop
                  class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                @csrf
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">💸 {{ __('تأكيد صرف الرواتب') }}</h3>
                    <button type="button" @click="payModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <div class="space-y-4 p-6">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center">
                        <div class="text-xs text-emerald-700">{{ __('إجمالي صافي الرواتب للصرف') }}</div>
                        <div class="mt-1 text-2xl font-bold text-emerald-800 tabular-nums">{{ number_format($activeRun->total_net, 2, '.', '') }} {{ $activeRun->currency }}</div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ترحيل المصروف تلقائياً لدفتر الخزنة (اختياري)') }}</label>
                        <select name="treasury_sheet_id" class="dms-select"
                                data-quick-add-url="{{ route('treasury.quick_sheet') }}"
                                data-quick-add-field="title"
                                data-quick-add-label="{{ __('إضافة خزنة جديدة...') }}"
                                data-quick-add-placeholder="{{ __('اسم الخزنة الجديدة...') }}"
                                data-quick-add-sync="treasury_sheet">
                            <option value="">{{ __('— عدم الترحيل للخزنة —') }}</option>
                            @foreach ($sheets as $sh)
                                <option value="{{ $sh->id }}">📒 {{ $sh->display_title }} ({{ $sh->currency }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                    <button type="button" @click="payModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                    <button class="h-10 rounded-lg bg-emerald-600 px-5 text-sm font-semibold text-white hover:bg-emerald-700">{{ __('تأكيد الصرف') }}</button>
                </div>
            </form>
        </div>

        {{-- Edit Single Payroll Row Modal --}}
        <div x-show="editModal" x-cloak @keydown.escape.window="editModal = false" @click.self="editModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
            <form method="POST" :action="editAction" @click.stop
                  class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                @csrf @method('PATCH')
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">✏️ {{ __('تعديل مفردات الراتب') }}: <span x-text="editItem.employee_name"></span></h3>
                    <button type="button" @click="editModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <div class="grid grid-cols-2 gap-4 p-6">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('بدل إضافي (Overtime)') }}</label>
                        <input type="number" step="0.01" min="0" name="overtime_amount" x-model="editItem.overtime_amount" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('مكافآت وحوافز') }}</label>
                        <input type="number" step="0.01" min="0" name="bonuses_amount" x-model="editItem.bonuses_amount" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('خصم الغياب') }}</label>
                        <input type="number" step="0.01" min="0" name="absence_deduction" x-model="editItem.absence_deduction" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('خصم التأخير') }}</label>
                        <input type="number" step="0.01" min="0" name="late_deduction" x-model="editItem.late_deduction" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('استقطاع السلف') }}</label>
                        <input type="number" step="0.01" min="0" name="advances_deduction" x-model="editItem.advances_deduction" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('فواتير الموبيل والاتصالات') }}</label>
                        <input type="number" step="0.01" min="0" name="telecom_deduction" x-model="editItem.telecom_deduction" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('كروت توتال والوقود') }}</label>
                        <input type="number" step="0.01" min="0" name="fuel_deduction" x-model="editItem.fuel_deduction" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('تحاليل المعامل') }}</label>
                        <input type="number" step="0.01" min="0" name="lab_deduction" x-model="editItem.lab_deduction" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('خصومات أخرى') }}</label>
                        <input type="number" step="0.01" min="0" name="other_deductions" x-model="editItem.other_deductions" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                        <input type="text" name="notes" x-model="editItem.notes" class="dms-input">
                    </div>
                    <div class="col-span-2 flex items-center justify-between rounded-xl bg-slate-50 px-4 py-2.5 text-sm">
                        <span class="font-semibold text-slate-600">{{ __('الصافي المستحق بعد التعديل') }}:</span>
                        <span class="text-lg font-bold text-emerald-700 tabular-nums" x-text="editNet()"></span>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                    <button type="button" @click="editModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                    <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
