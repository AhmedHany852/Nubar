@extends('layouts.dms')
@section('title', __('إعدادات الموارد البشرية'))

@section('content')
<div x-data="{
        empPct: {{ (float) $hr['emp_insurance_pct'] }},
        compPct: {{ (float) $hr['company_insurance_pct'] }},
        sampleInsured: 5000,
        empShare() { return (Number(this.sampleInsured || 0) * Number(this.empPct || 0) / 100).toFixed(2); },
        compShare() { return (Number(this.sampleInsured || 0) * Number(this.compPct || 0) / 100).toFixed(2); }
     }"
     class="mx-auto max-w-4xl space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">⚙️ {{ __('إعدادات ونسب الموارد البشرية') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('التحكم في نسب التأمينات الاجتماعية، الضرائب، معدلات الإضافي والغياب والتأخير والإعدادات الافتراضية') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('hr.employees.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                🧑‍💼 {{ __('الموظفين') }}
            </a>
            <a href="{{ route('hr.payroll.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                💵 {{ __('مسير الرواتب') }}
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('hr.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Social Insurance & Tax Rates --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 flex items-center gap-2 text-base font-bold text-slate-900">
                🛡️ {{ __('نسب التأمينات الاجتماعية وضريبة الدخل') }}
            </h2>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('نسبة تأمينات الموظف (%)') }} *</label>
                    <input type="number" step="0.01" min="0" max="100"
                           name="hr_emp_insurance_pct" x-model="empPct" required dir="ltr" class="dms-input">
                    <p class="mt-1 text-[11px] text-slate-400">{{ __('تُخصم من صافي راتب الموظف بناءً على الأجر التأميني') }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('نسبة حصة الشركة تأمينات (%)') }} *</label>
                    <input type="number" step="0.01" min="0" max="100"
                           name="hr_company_insurance_pct" x-model="compPct" required dir="ltr" class="dms-input">
                    <p class="mt-1 text-[11px] text-slate-400">{{ __('تتحملها الشركة كمعلومة وتقرير دون خصمها من الموظف') }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('نسبة ضريبة الدخل الافتراضية (%)') }} *</label>
                    <input type="number" step="0.01" min="0" max="100"
                           name="hr_income_tax_pct" value="{{ $hr['income_tax_pct'] }}" required dir="ltr" class="dms-input">
                    <p class="mt-1 text-[11px] text-slate-400">{{ __('اتركها 0 إذا كانت الضريبة تُدخل يدوياً لكل موظف') }}</p>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-sky-100 bg-sky-50/50 p-4 text-xs">
                <label class="flex items-center gap-2 font-semibold text-slate-700">
                    <input type="hidden" name="hr_auto_calc_insurance" value="0">
                    <input type="checkbox" name="hr_auto_calc_insurance" value="1" @checked($hr['auto_calc_insurance'])>
                    {{ __('احتساب التأمينات تلقائياً عند إدخال الأجر التأميني للموظف') }}
                </label>

                <div class="flex items-center gap-2 tabular-nums text-sky-900">
                    <span>{{ __('معاينة على أجر تأميني') }}:</span>
                    <input type="number" x-model="sampleInsured" class="dms-input h-7 w-24 text-xs" dir="ltr">
                    <span>→ {{ __('الموظف') }}: <strong x-text="empShare()"></strong></span>
                    <span>· {{ __('الشركة') }}: <strong x-text="compShare()"></strong></span>
                </div>
            </div>
        </div>

        {{-- Payroll & Attendance Multipliers --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 flex items-center gap-2 text-base font-bold text-slate-900">
                🧮 {{ __('معدلات احتساب المرتب والإضافي والحضور') }}
            </h2>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('أيام الشهر لحساب أجر اليوم') }} *</label>
                    <input type="number" step="0.5" min="1" max="31"
                           name="hr_work_days_per_month" value="{{ $hr['work_days_per_month'] }}" required dir="ltr" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ساعات العمل اليومية') }} *</label>
                    <input type="number" step="0.5" min="1" max="24"
                           name="hr_work_hours_per_day" value="{{ $hr['work_hours_per_day'] }}" required dir="ltr" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('معامل ساعة الإضافي (×)') }} *</label>
                    <input type="number" step="0.05" min="0" max="10"
                           name="hr_overtime_multiplier" value="{{ $hr['overtime_multiplier'] }}" required dir="ltr" class="dms-input">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('معامل خصم يوم الغياب (×)') }} *</label>
                    <input type="number" step="0.05" min="0" max="10"
                           name="hr_absence_deduction_multiplier" value="{{ $hr['absence_deduction_multiplier'] }}" required dir="ltr" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('معامل خصم دقيقة التأخير (×)') }} *</label>
                    <input type="number" step="0.05" min="0" max="10"
                           name="hr_late_deduction_multiplier" value="{{ $hr['late_deduction_multiplier'] }}" required dir="ltr" class="dms-input">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ميعاد الحضور') }}</label>
                        <input type="time" name="hr_default_check_in" value="{{ $hr['default_check_in'] }}" required dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ميعاد الانصراف') }}</label>
                        <input type="time" name="hr_default_check_out" value="{{ $hr['default_check_out'] }}" required dir="ltr" class="dms-input">
                    </div>
                </div>
            </div>
        </div>

        {{-- Employee, Mobile & Total Card Defaults --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 flex items-center gap-2 text-base font-bold text-slate-900">
                📱 {{ __('الإعدادات الافتراضية للموظفين والموبيل وتوتال والتحاليل') }}
            </h2>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('العملة الافتراضية') }} *</label>
                    <input type="text" name="hr_default_currency" value="{{ $hr['default_currency'] }}" required dir="ltr" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('رصيد الإجازات السنوي') }} *</label>
                    <input type="number" min="0" max="365" name="hr_default_annual_leave" value="{{ $hr['default_annual_leave'] }}" required dir="ltr" class="dms-input">
                </div>
                <div></div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('نظام خصم خطوط الموبيل الافتراضي') }}</label>
                    <select name="hr_telecom_default_mode" class="dms-select">
                        @foreach (\App\Models\HrEmployeeMobileLine::MODES as $mk => $ml)
                            <option value="{{ $mk }}" @selected($hr['telecom_default_mode'] === $mk)>{{ __($ml) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('حد باقة الموبيل الافتراضي') }}</label>
                    <input type="number" step="0.01" min="0" name="hr_telecom_default_limit" value="{{ $hr['telecom_default_limit'] }}" required dir="ltr" class="dms-input">
                </div>
                <div></div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('نظام خصم كروت توتال الافتراضي') }}</label>
                    <select name="hr_total_default_mode" class="dms-select">
                        @foreach (\App\Models\HrEmployeeMobileLine::MODES as $mk => $ml)
                            <option value="{{ $mk }}" @selected(($hr['total_default_mode'] ?? 'company') === $mk)>{{ __($ml) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('حد كارت توتال الافتراضي') }}</label>
                    <input type="number" step="0.01" min="0" name="hr_total_default_limit" value="{{ $hr['total_default_limit'] ?? 0 }}" required dir="ltr" class="dms-input">
                </div>
                <div></div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('نظام خصم تحاليل المعامل الافتراضي') }}</label>
                    <select name="hr_lab_default_mode" class="dms-select">
                        @foreach (\App\Models\HrEmployeeMobileLine::MODES as $mk => $ml)
                            <option value="{{ $mk }}" @selected(($hr['lab_default_mode'] ?? 'full') === $mk)>{{ __($ml) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('قيمة / حد تحاليل المعامل الافتراضي') }}</label>
                    <input type="number" step="0.01" min="0" name="hr_lab_default_limit" value="{{ $hr['lab_default_limit'] ?? 0 }}" required dir="ltr" class="dms-input">
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button class="btn-brand h-10 rounded-lg px-6 text-sm font-semibold shadow-sm">
                💾 {{ __('حفظ إعدادات الموارد البشرية') }}
            </button>
        </div>
    </form>

    {{-- Bulk Recalculate Existing Employees Insurance --}}
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50/70 p-5">
        <div>
            <h3 class="text-sm font-bold text-amber-950">🔄 {{ __('تحديث قيم التأمينات للموظفين الحاليين') }}</h3>
            <p class="mt-0.5 text-xs text-amber-800">
                {{ __('عند تعديل نسب التأمينات وحفظها، يمكنك الضغط هنا لإعادة حساب حصة الموظف والشركة لجميع الموظفين المسجلين بأجر تأميني') }}
                ({{ $insuredEmployeesCount }} {{ __('موظف') }}).
            </p>
        </div>
        <form method="POST" action="{{ route('hr.settings.recalculateInsurance') }}"
              onsubmit="return confirm(@js(__('إعادة احتساب قيم التأمينات لجميع الموظفين المسجلين وفق النسب المحفوظة حالياً؟')))">
            @csrf
            <button class="h-9 rounded-lg border border-amber-400 bg-white px-4 text-xs font-bold text-amber-900 hover:bg-amber-100">
                ⚡ {{ __('إعادة احتساب التأمينات الآن') }}
            </button>
        </form>
    </div>
</div>
@endsection
