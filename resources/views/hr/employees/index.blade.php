@extends('layouts.dms')
@section('title', __('الموظفين والأقسام'))

@section('content')
<div x-data="{
        empModal: false,
        deptModal: false,
        editing: null,
        formAction: '{{ route('hr.employees.store') }}',
        formMethod: 'POST',
        empInsPct: {{ (float) ($hrConfig['emp_insurance_pct'] ?? 11) }},
        compInsPct: {{ (float) ($hrConfig['company_insurance_pct'] ?? 18.75) }},
        incomeTaxPct: {{ (float) ($hrConfig['income_tax_pct'] ?? 0) }},
        autoCalcIns: @js((bool) ($hrConfig['auto_calc_insurance'] ?? true)),
        defaultCurrency: @js($hrConfig['default_currency'] ?? 'EGP'),
        defaultAnnualLeave: {{ (int) ($hrConfig['default_annual_leave'] ?? 21) }},
        f: {
            employee_code: @js($nextCode),
            name: '', name_en: '', department_id: '', user_id: '',
            national_id: '', phone: '', email: '',
            job_title: '', job_title_en: '',
            hire_date: '{{ now()->toDateString() }}',
            contract_type: 'full_time', status: 'active',
            basic_salary: 0, insured_salary: 0, housing_allowance: 0, transport_allowance: 0, other_allowance: 0,
            social_insurance: 0, company_social_insurance: 0, income_tax: 0, currency: @js($hrConfig['default_currency'] ?? 'EGP'),
            payment_method: 'bank', bank_name: '', bank_account: '',
            annual_leave_balance: {{ (int) ($hrConfig['default_annual_leave'] ?? 21) }}, notes: ''
        },
        openNew() {
            this.editing = null;
            this.formAction = '{{ route('hr.employees.store') }}';
            this.formMethod = 'POST';
            this.f = {
                employee_code: @js($nextCode), name: '', name_en: '', department_id: '', user_id: '',
                national_id: '', phone: '', email: '', job_title: '', job_title_en: '',
                hire_date: '{{ now()->toDateString() }}', contract_type: 'full_time', status: 'active',
                basic_salary: 0, insured_salary: 0, housing_allowance: 0, transport_allowance: 0, other_allowance: 0,
                social_insurance: 0, company_social_insurance: 0, income_tax: 0, currency: this.defaultCurrency,
                payment_method: 'bank', bank_name: '', bank_account: '', annual_leave_balance: this.defaultAnnualLeave, notes: ''
            };
            this.empModal = true;
        },
        openEdit(emp) {
            this.editing = emp.id;
            this.formAction = emp.update_url;
            this.formMethod = 'PUT';
            this.f = { ...emp };
            this.empModal = true;
        },
        calcInsuranceFromInsured() {
            const ins = Number(this.f.insured_salary || 0);
            if (ins > 0) {
                this.f.social_insurance = (ins * (this.empInsPct / 100)).toFixed(2);
                this.f.company_social_insurance = (ins * (this.compInsPct / 100)).toFixed(2);
            } else {
                this.f.social_insurance = 0;
                this.f.company_social_insurance = 0;
            }
            if (this.incomeTaxPct > 0) {
                const basic = Number(this.f.basic_salary || 0);
                this.f.income_tax = (basic * (this.incomeTaxPct / 100)).toFixed(2);
            }
        },
        grossPreview() {
            return (Number(this.f.basic_salary || 0) + Number(this.f.housing_allowance || 0) + Number(this.f.transport_allowance || 0) + Number(this.f.other_allowance || 0)).toFixed(2);
        },
        netPreview() {
            const g = Number(this.grossPreview());
            const d = Number(this.f.social_insurance || 0) + Number(this.f.income_tax || 0);
            return Math.max(0, g - d).toFixed(2);
        }
     }"
     class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">👥 {{ __('الموظفين والأقسام') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('سجل الموظفين، الهيكل الإداري، وحزم الرواتب والبدلات') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('hr.payroll.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                💵 {{ __('مسير الرواتب') }}
            </a>
            <a href="{{ route('hr.attendance.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                ⏱️ {{ __('الحضور والانصراف') }}
            </a>
            <a href="{{ route('hr.settings.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                ⚙️ {{ __('إعدادات HR') }}
            </a>
            <button type="button" @click="deptModal = true"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                🏢 {{ __('إدارة الأقسام') }} ({{ $summary['departments'] }})
            </button>
            <button type="button" @click="openNew()"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
                ➕ {{ __('إضافة موظف') }}
            </button>
        </div>
    </div>

    {{-- Summary KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('إجمالي الموظفين') }}</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($summary['total'], 0, '.', '') }} <span class="text-xs font-normal text-emerald-700">({{ $summary['active'] }} {{ __('نشط') }})</span></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('إجمالي الأجر الحقيقي الصافي') }}</div>
            <div class="mt-2 text-2xl font-bold text-indigo-700 tabular-nums">{{ number_format($summary['monthly_budget'], 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('إجمالي الأجر التأميني') }}</div>
            <div class="mt-2 text-2xl font-bold text-sky-700 tabular-nums">{{ number_format($summary['insured_total'] ?? 0, 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('خطوط الموبيل وكروت توتال') }}</div>
            <div class="mt-2 flex items-center gap-4 text-lg font-bold text-slate-900 tabular-nums">
                <a href="{{ route('hr.telecom.index') }}" class="hover:text-brand">📱 {{ number_format($summary['mobile_lines'] ?? 0, 0, '.', '') }}</a>
                <a href="{{ route('hr.total_cards.index') }}" class="hover:text-brand">⛽ {{ number_format($summary['total_cards'] ?? 0, 0, '.', '') }}</a>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('hr.employees.index') }}" class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث بالاسم أو الكود أو المسمى الوظيفي...') }}"
               class="dms-input min-w-[220px] flex-1">
        <select name="department_id" class="dms-select w-auto min-w-[160px]">
            <option value="">{{ __('كل الأقسام') }}</option>
            @foreach ($departments as $dept)
                <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->display_name }}</option>
            @endforeach
        </select>
        <select name="status" class="dms-select w-auto min-w-[150px]">
            <option value="">{{ __('كل الحالات') }}</option>
            @foreach (\App\Models\HrEmployee::STATUSES as $stKey => $stLabel)
                <option value="{{ $stKey }}" @selected(request('status') === $stKey)>{{ __($stLabel) }}</option>
            @endforeach
        </select>
        <button class="btn-brand h-10 rounded-lg px-4 text-xs font-semibold">{{ __('بحث') }}</button>
        @if (request()->hasAny(['q', 'department_id', 'status']))
            <a href="{{ route('hr.employees.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">{{ __('إعادة ضبط') }}</a>
        @endif
    </form>

    {{-- Employees Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('الكود') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الموظف') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('القسم / الوظيفة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الأجر الحقيقي') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الأجر التأميني') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('البدلات') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الاستقطاعات الثابتة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('صافي الباقة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('خطوط الموبيل') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الحالة') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($employees as $emp)
                        @php
                            $empPayload = [
                                'id'                       => $emp->id,
                                'update_url'               => route('hr.employees.update', $emp),
                                'employee_code'            => $emp->employee_code,
                                'name'                     => $emp->name,
                                'name_en'                  => $emp->name_en ?? '',
                                'department_id'            => $emp->department_id ?? '',
                                'user_id'                  => $emp->user_id ?? '',
                                'national_id'              => $emp->national_id ?? '',
                                'phone'                    => $emp->phone ?? '',
                                'email'                    => $emp->email ?? '',
                                'job_title'                => $emp->job_title,
                                'job_title_en'             => $emp->job_title_en ?? '',
                                'hire_date'                => $emp->hire_date?->format('Y-m-d') ?? '',
                                'contract_type'            => $emp->contract_type,
                                'status'                   => $emp->status,
                                'basic_salary'             => (float) $emp->basic_salary,
                                'insured_salary'           => (float) ($emp->insured_salary ?? 0),
                                'housing_allowance'        => (float) $emp->housing_allowance,
                                'transport_allowance'      => (float) $emp->transport_allowance,
                                'other_allowance'          => (float) $emp->other_allowance,
                                'social_insurance'         => (float) $emp->social_insurance,
                                'company_social_insurance' => (float) ($emp->company_social_insurance ?? 0),
                                'income_tax'               => (float) $emp->income_tax,
                                'currency'                 => $emp->currency,
                                'payment_method'           => $emp->payment_method,
                                'bank_name'                => $emp->bank_name ?? '',
                                'bank_account'             => $emp->bank_account ?? '',
                                'annual_leave_balance'     => (int) $emp->annual_leave_balance,
                                'notes'                    => $emp->notes ?? '',
                            ];
                            $badge = match ($emp->status) {
                                'active'     => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'on_leave'   => 'bg-amber-50 text-amber-700 border-amber-200',
                                default      => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                            $linesCount = $emp->relationLoaded('mobileLines') ? $emp->mobileLines->where('is_active', true)->where('category', '!=', 'total_card')->count() : 0;
                            $cardsCount = $emp->relationLoaded('mobileLines') ? $emp->mobileLines->where('is_active', true)->where('category', 'total_card')->count() : 0;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-600" dir="ltr">{{ $emp->employee_code }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $emp->display_name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $emp->phone ?: ($emp->email ?: '—') }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-medium text-slate-800">{{ $emp->display_job_title }}</div>
                                <div class="text-[11px] text-slate-400">{{ $emp->department?->display_name ?? __('بدون قسم') }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold tabular-nums text-slate-800">{{ number_format($emp->basic_salary, 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-xs tabular-nums text-sky-700">{{ number_format($emp->insured_salary ?? 0, 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-xs tabular-nums text-emerald-700">+{{ number_format($emp->allowances_total, 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-xs tabular-nums text-rose-700">-{{ number_format($emp->fixed_deductions, 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-xs font-bold tabular-nums text-slate-900">{{ number_format($emp->expected_net_salary, 2, '.', '') }} <span class="font-normal text-slate-400">{{ $emp->currency }}</span></td>
                            <td class="px-4 py-3 text-xs">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('hr.telecom.index', ['employee_id' => $emp->id]) }}"
                                       class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-200">
                                        📱 {{ $linesCount }}
                                    </a>
                                    <a href="{{ route('hr.total_cards.index', ['employee_id' => $emp->id]) }}"
                                       class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 hover:bg-amber-100">
                                        ⛽ {{ $cardsCount }}
                                    </a>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $badge }}">
                                    {{ __(\App\Models\HrEmployee::STATUSES[$emp->status] ?? $emp->status) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-end text-xs">
                                <button type="button" @click="openEdit(@js($empPayload))" class="font-semibold text-brand hover:underline">{{ __('تعديل') }}</button>
                                <form method="POST" action="{{ route('hr.employees.destroy', $emp) }}" class="ms-2 inline"
                                      onsubmit="return confirm(@js(__('أرشفة ملف الموظف؟')))">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-12 text-center text-sm text-slate-400">
                                {{ __('لسه مفيش موظفين مسجلين. اضغط «إضافة موظف» للبدء.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($employees->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $employees->links() }}</div>
        @endif
    </div>

    {{-- Employee Create/Edit Modal --}}
    <div x-show="empModal" x-cloak @keydown.escape.window="empModal = false" @click.self="empModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" :action="formAction" @click.stop
              class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <template x-if="formMethod === 'PUT'">
                <input type="hidden" name="_method" value="PUT">
            </template>

            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-100 bg-white px-6 py-4">
                <h3 class="text-base font-bold text-slate-900" x-text="editing ? @js(__('تعديل بيانات موظف')) : @js(__('إضافة موظف جديد'))"></h3>
                <button type="button" @click="empModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>

            <div class="grid gap-4 p-6 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('كود الموظف') }} *</label>
                    <input type="text" name="employee_code" x-model="f.employee_code" required dir="ltr" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('اسم الموظف (عربي)') }} *</label>
                    <input type="text" name="name" x-model="f.name" required class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('اسم الموظف (إنجليزي)') }}</label>
                    <input type="text" name="name_en" x-model="f.name_en" dir="ltr" class="dms-input">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المسمى الوظيفي (عربي)') }} *</label>
                    <input type="text" name="job_title" x-model="f.job_title" required class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المسمى الوظيفي (إنجليزي)') }}</label>
                    <input type="text" name="job_title_en" x-model="f.job_title_en" dir="ltr" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('القسم') }}</label>
                    <select name="department_id" x-model="f.department_id" class="dms-select"
                            data-quick-add-url="{{ route('hr.departments.store') }}"
                            data-quick-add-field="name"
                            data-quick-add-label="{{ __('إضافة قسم جديد...') }}"
                            data-quick-add-placeholder="{{ __('اكتب اسم القسم الجديد...') }}"
                            data-quick-add-sync="hr_department">
                        <option value="">{{ __('بدون قسم') }}</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->display_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('تاريخ التعيين') }} *</label>
                    <input type="date" name="hire_date" x-model="f.hire_date" required class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('نوع التعاقد') }}</label>
                    <select name="contract_type" x-model="f.contract_type" class="dms-select">
                        @foreach (\App\Models\HrEmployee::CONTRACT_TYPES as $ck => $cl)
                            <option value="{{ $ck }}">{{ __($cl) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الحالة الوظيفية') }}</label>
                    <select name="status" x-model="f.status" class="dms-select">
                        @foreach (\App\Models\HrEmployee::STATUSES as $sk => $sl)
                            <option value="{{ $sk }}">{{ __($sl) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الهاتف') }}</label>
                    <input type="text" name="phone" x-model="f.phone" dir="ltr" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الرقم القومي') }}</label>
                    <input type="text" name="national_id" x-model="f.national_id" dir="ltr" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ربط بحساب مستخدم') }}</label>
                    <select name="user_id" x-model="f.user_id" class="dms-select"
                            data-quick-add-url="{{ route('lookup.quick_user') }}"
                            data-quick-add-field="name"
                            data-quick-add-label="{{ __('إضافة مستخدم جديد...') }}"
                            data-quick-add-placeholder="{{ __('اكتب اسم المستخدم الجديد...') }}"
                            data-quick-add-sync="dms_user">
                        <option value="">{{ __('غير مرتبط') }}</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-full mt-2 border-t border-slate-100 pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-xs font-bold text-slate-800">💵 {{ __('هيكل الراتب والبدلات والاستقطاعات') }}</h4>
                        <div class="flex gap-3 text-xs tabular-nums">
                            <span class="rounded bg-slate-100 px-2 py-0.5">{{ __('الإجمالي') }}: <strong x-text="grossPreview()"></strong></span>
                            <span class="rounded bg-emerald-50 px-2 py-0.5 text-emerald-700">{{ __('الصافي المتوقع') }}: <strong x-text="netPreview()"></strong></span>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الأجر الأساسي الحقيقي') }} *</label>
                    <input type="number" step="0.01" min="0" name="basic_salary" x-model="f.basic_salary"
                           @input="if (autoCalcIns && incomeTaxPct > 0) { f.income_tax = (Number(f.basic_salary || 0) * (incomeTaxPct / 100)).toFixed(2); }"
                           required class="dms-input">
                </div>
                <div>
                    <label class="mb-1 flex items-center justify-between gap-1 text-xs font-semibold text-sky-800">
                        <span>{{ __('الأجر التأميني (في التأمينات)') }}</span>
                        <button type="button" @click="calcInsuranceFromInsured()" class="text-[10px] font-bold text-brand hover:underline">
                            {{ __('احسب') }} ({{ $hrConfig['emp_insurance_pct'] ?? 11 }}% + {{ $hrConfig['company_insurance_pct'] ?? 18.75 }}%)
                        </button>
                    </label>
                    <input type="number" step="0.01" min="0" name="insured_salary" x-model="f.insured_salary"
                           @input="if (autoCalcIns) calcInsuranceFromInsured()"
                           class="dms-input border-sky-300 bg-sky-50/40">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('بدل سكن') }}</label>
                    <input type="number" step="0.01" min="0" name="housing_allowance" x-model="f.housing_allowance" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('بدل انتقال') }}</label>
                    <input type="number" step="0.01" min="0" name="transport_allowance" x-model="f.transport_allowance" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('بدلات أخرى') }}</label>
                    <input type="number" step="0.01" min="0" name="other_allowance" x-model="f.other_allowance" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('تأمينات الموظف (تُخصم)') }}</label>
                    <input type="number" step="0.01" min="0" name="social_insurance" x-model="f.social_insurance" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('حصة الشركة تأمينات (معلومة)') }}</label>
                    <input type="number" step="0.01" min="0" name="company_social_insurance" x-model="f.company_social_insurance" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ضريبة الدخل') }}</label>
                    <input type="number" step="0.01" min="0" name="income_tax" x-model="f.income_tax" class="dms-input">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('العملة') }}</label>
                    <input type="text" name="currency" x-model="f.currency" required dir="ltr" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('طريقة صرف الراتب') }}</label>
                    <select name="payment_method" x-model="f.payment_method" class="dms-select">
                        @foreach (\App\Models\HrEmployee::PAYMENT_METHODS as $pk => $pl)
                            <option value="{{ $pk }}">{{ __($pl) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('رصيد الإجازات السنوي') }}</label>
                    <input type="number" min="0" name="annual_leave_balance" x-model="f.annual_leave_balance" class="dms-input">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('اسم البنك') }}</label>
                    <input type="text" name="bank_name" x-model="f.bank_name" class="dms-input">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('رقم الحساب / IBAN') }}</label>
                    <input type="text" name="bank_account" x-model="f.bank_account" dir="ltr" class="dms-input">
                </div>
            </div>

            <div class="sticky bottom-0 flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="empModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>

    {{-- Departments Modal --}}
    <div x-show="deptModal" x-cloak @keydown.escape.window="deptModal = false" @click.self="deptModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <div @click.stop class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">🏢 {{ __('أقسام الشركة') }}</h3>
                <button type="button" @click="deptModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <form method="POST" action="{{ route('hr.departments.store') }}" class="grid gap-3 sm:grid-cols-2">
                    @csrf
                    <input type="text" name="name" required placeholder="{{ __('اسم القسم (عربي)') }}" class="dms-input">
                    <input type="text" name="name_en" dir="ltr" placeholder="Department name (EN)" class="dms-input">
                    <input type="text" name="code" dir="ltr" placeholder="{{ __('كود القسم') }}" class="dms-input">
                    <input type="text" name="manager_name" placeholder="{{ __('رئيس القسم') }}" class="dms-input">
                    <button class="btn-brand h-10 rounded-lg px-4 text-xs font-semibold sm:col-span-2">➕ {{ __('إضافة قسم') }}</button>
                </form>

                <div class="max-h-60 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-100">
                    @forelse ($departments as $dept)
                        <div class="flex items-center justify-between px-4 py-2.5 text-xs">
                            <div>
                                <div class="font-semibold text-slate-800">{{ $dept->display_name }} @if ($dept->code) <span class="font-mono text-slate-400">({{ $dept->code }})</span> @endif</div>
                                <div class="text-[11px] text-slate-400">{{ $dept->employees_count }} {{ __('موظف') }} @if ($dept->manager_name) · {{ $dept->manager_name }} @endif</div>
                            </div>
                            <form method="POST" action="{{ route('hr.departments.destroy', $dept) }}" onsubmit="return confirm(@js(__('حذف القسم؟')))">
                                @csrf @method('DELETE')
                                <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                            </form>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد أقسام بعد') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
