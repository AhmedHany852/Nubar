@extends('layouts.dms')
@section('title', __('يومية الخزنة'))

@section('content')
@php
    $currency = $activeSheet?->currency ?? 'EGP';
    $missingRequiredLists = collect(\App\Models\TreasuryOption::REQUIRED_LIST_CATEGORIES)
        ->filter(fn ($c) => ($options[$c] ?? collect())->isEmpty());
    $routingOptions = $routings ?? ($options['routing'] ?? collect())->map(fn ($o) => $o->display_label)->values();
    $sectorOptions = $sectors ?? ($options['sector'] ?? collect())->map(fn ($o) => $o->display_label)->values();
    $managementOptions = $managements ?? ($options['management'] ?? collect())->map(fn ($o) => $o->display_label)->values();
    $departmentOptions = $departments ?? ($options['department'] ?? collect())->map(fn ($o) => $o->display_label)->values();
    $expenseItemOptions = $expenseItems ?? ($options['expense_item'] ?? collect())->map(fn ($o) => $o->display_label)->values();
    $comboConfigs = [
        ['name' => 'routing', 'category' => 'routing', 'label' => __('التوجيه'), 'opts' => $routingOptions, 'required' => false],
        ['name' => 'sector', 'category' => 'sector', 'label' => __('القطاع'), 'opts' => $sectorOptions, 'required' => true],
        ['name' => 'management', 'category' => 'management', 'label' => __('الإدارة'), 'opts' => $managementOptions, 'required' => true],
        ['name' => 'department', 'category' => 'department', 'label' => __('القسم'), 'opts' => $departmentOptions, 'required' => true],
        ['name' => 'expense_item', 'category' => 'expense_item', 'label' => __('البند'), 'opts' => $expenseItemOptions, 'required' => false],
    ];
    $primarySelectConfigs = [
        ['name' => 'account_name_id', 'category' => 'account_name', 'label' => __('اسم الحساب'), 'items' => $options['account_name'], 'required' => true],
        ['name' => 'payment_method_id', 'category' => 'payment_method', 'label' => __('طريقة الدفع'), 'items' => $options['payment_method'], 'required' => true],
    ];
    $legacySelectConfigs = [
        ['name' => 'nubar_party_id', 'category' => 'nubar_party', 'label' => __('جهة صرف/استلام نوبار'), 'items' => $options['nubar_party'], 'required' => false],
        ['name' => 'client_party_id', 'category' => 'client_party', 'label' => __('جهة صرف/استلام العميل'), 'items' => $options['client_party'], 'required' => false],
    ];
@endphp

<div x-data="{ addModal: false, importModal: false, editSheetModal: false, newSheetModal: false, editLine: null, docsLine: null }">

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold text-slate-900">{{ __('يومية الخزنة') }}</h1>
                @if ($activeSheet)
                    <span class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                        <span>{{ $activeSheet->display_title }}</span>
                        <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $activeSheet->isSub() ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800' }}">
                            {{ $activeSheet->typeLabel() }}
                        </span>
                        @if ($activeSheet->custodian)
                            <span class="text-slate-300">·</span>
                            <span class="text-[11px] font-normal text-slate-500">{{ $activeSheet->custodian->name }}</span>
                        @endif
                        <span class="text-slate-300">·</span>
                        <span dir="ltr">{{ $currency }}</span>
                    </span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($sheets->count() > 1)
                <form method="GET" action="{{ route('treasury.index') }}" class="inline">
                    <select name="sheet_id" onchange="this.form.submit()" class="dms-select h-9 w-auto min-w-[170px] text-xs font-medium">
                        @foreach ($sheets as $sh)
                            <option value="{{ $sh->id }}" @selected($activeSheet && $activeSheet->id === $sh->id)>
                                {{ $sh->display_title }} ({{ $sh->typeLabel() }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            @if (auth()->user()->hasPermission('treasury.custodies'))
                <a href="{{ route('treasury.custodies.index', ['source_sheet_id' => $activeSheet?->id]) }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 text-xs font-semibold text-amber-900 hover:bg-amber-100 whitespace-nowrap shrink-0">
                    <span>🧾 {{ __('العُهد والتسويات') }}</span>
                    @if (($openCustodiesTotal ?? 0) > 0)
                        <span class="rounded bg-amber-200/80 px-1.5 py-0.5 text-[10px] font-bold tabular-nums">{{ number_format($openCustodiesTotal, 0, '.', '') }}</span>
                    @endif
                </a>
            @endif

            @if (auth()->user()->isAdmin() || auth()->user()->hasPermission('treasury.settings'))
                <button type="button" @click="newSheetModal = true"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                    <span>+ {{ __('دفتر جديد') }}</span>
                </button>
            @endif

            <button type="button" @click="addModal = true"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold shadow-sm whitespace-nowrap shrink-0">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>{{ __('إضافة سطر يومية') }}</span>
            </button>

            <button type="button" @click="importModal = true"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                </svg>
                <span>{{ __('استيراد Excel') }}</span>
            </button>

            <a href="{{ route('treasury.excel.export', array_merge(request()->query(), array_filter(['sheet_id' => $activeSheet?->id]))) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>{{ __('تصدير Excel') }}</span>
            </a>

            <a href="{{ route('treasury.excel.export', array_merge(request()->except('date_from', 'date_to', 'page'), array_filter(['sheet_id' => $activeSheet?->id, 'today' => 1]))) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 whitespace-nowrap shrink-0">
                <svg class="h-3.5 w-3.5 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
                <span>{{ __('تصدير يومية اليوم') }}</span>
            </a>

            <a href="{{ route('treasury.excel.template', array_filter(['sheet_id' => $activeSheet?->id])) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-600 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
                <span>{{ __('نموذج الاستيراد') }}</span>
            </a>

            <a href="{{ route('treasury.archive') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <span>🗂️ {{ __('أرشيف الخزنة') }}</span>
            </a>

            @if (auth()->user()->hasPermission('treasury.sector_report'))
                <a href="{{ route('treasury.sector_report', ['sheet_id' => $activeSheet?->id]) }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3 text-xs font-semibold text-indigo-800 hover:bg-indigo-100 whitespace-nowrap shrink-0">
                    <span>📊 {{ __('تقارير القطاعات') }}</span>
                </a>
            @endif

            <a href="{{ route('treasury.analytics') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <span>📈 {{ __('إحصائيات الخزنة') }}</span>
            </a>

            @if (auth()->user()->isAdmin())
                <a href="{{ route('treasury.settings.index') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-600 hover:bg-slate-50 whitespace-nowrap shrink-0">
                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>{{ __('إعدادات الخزنة') }}</span>
                </a>
            @endif
        </div>
    </div>

    @if ($missingRequiredLists->isNotEmpty())
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-xs text-amber-900">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
                <span>
                    {{ __('يجب إضافة خيارات القوائم أولاً من إعدادات الخزنة قبل تسجيل القيود:') }}
                    <strong class="font-semibold">{{ $missingRequiredLists->map(fn ($c) => __(\App\Models\TreasuryOption::CATEGORIES[$c] ?? $c))->implode('، ') }}</strong>
                </span>
            </div>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('treasury.settings.index') }}" class="font-bold text-amber-950 underline hover:no-underline">{{ __('افتح الإعدادات') }}</a>
            @endif
        </div>
    @endif

    {{-- KPI Summary Strip --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-slate-500">{{ __('الرصيد الافتتاحي') }}</span>
                @if (auth()->user()->isAdmin() && $activeSheet)
                    <button type="button" @click="editSheetModal = true"
                            class="text-[11px] font-semibold text-brand hover:underline">
                        {{ __('تعديل') }}
                    </button>
                @endif
            </div>
            <div class="mt-1.5 flex items-baseline gap-1.5 whitespace-nowrap tabular-nums">
                <span class="text-lg font-bold text-slate-900">{{ number_format($openingBalance, 2, '.', '') }}</span>
                <span class="text-[11px] font-medium text-slate-400">{{ $currency }}</span>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('إجمالي الوارد') }}</div>
            <div class="mt-1.5 flex items-baseline gap-1.5 whitespace-nowrap tabular-nums">
                <span class="text-lg font-bold text-emerald-600" dir="ltr">+{{ number_format($totalIn, 2, '.', '') }}</span>
                <span class="text-[11px] font-medium text-slate-400">{{ $currency }}</span>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('إجمالي المنصرف') }}</div>
            <div class="mt-1.5 flex items-baseline gap-1.5 whitespace-nowrap tabular-nums">
                <span class="text-lg font-bold text-rose-600" dir="ltr">-{{ number_format($totalOut, 2, '.', '') }}</span>
                <span class="text-[11px] font-medium text-slate-400">{{ $currency }}</span>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('الرصيد الحالي') }}</div>
            <div class="mt-1.5 flex items-baseline gap-1.5 whitespace-nowrap tabular-nums">
                <span class="text-lg font-bold {{ $netBalance >= 0 ? 'text-slate-900' : 'text-red-600' }}">{{ number_format($netBalance, 2, '.', '') }}</span>
                <span class="text-[11px] font-medium text-slate-400">{{ $currency }}</span>
            </div>
        </div>
    </div>

    {{-- Approved / Unapproved Split Amounts Strip --}}
    <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
        <a href="{{ route('treasury.index', array_merge(request()->except('invoice_status', 'page'), ['invoice_status' => 'approved'])) }}"
           class="flex items-center justify-between gap-3 rounded-xl border px-4 py-3 transition {{ request('invoice_status') === 'approved' ? 'border-rose-400 bg-rose-50/70' : 'border-slate-200 bg-white hover:border-rose-200' }}">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-sm text-rose-700">✓</span>
                <div>
                    <div class="text-xs font-bold text-slate-800">{{ __('إجمالي المبلغ المعتمد') }}</div>
                    <div class="text-[11px] text-slate-500 tabular-nums">{{ number_format($invoiceStats['approved_count'] ?? 0, 0, '.', '') }} {{ __('قيد') }}</div>
                </div>
            </div>
            <div class="text-base font-bold text-rose-600 tabular-nums" dir="ltr">
                {{ number_format($totalApprovedAmount ?? 0, 2, '.', '') }} <span class="text-[11px] font-medium text-slate-400">{{ $currency }}</span>
            </div>
        </a>
        <a href="{{ route('treasury.index', array_merge(request()->except('invoice_status', 'page'), ['invoice_status' => 'unapproved'])) }}"
           class="flex items-center justify-between gap-3 rounded-xl border px-4 py-3 transition {{ request('invoice_status') === 'unapproved' ? 'border-slate-500 bg-slate-100/80' : 'border-slate-200 bg-white hover:border-slate-300' }}">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-sm text-slate-700">⏳</span>
                <div>
                    <div class="text-xs font-bold text-slate-800">{{ __('إجمالي المبلغ الغير معتمد') }}</div>
                    <div class="text-[11px] text-slate-500 tabular-nums">{{ number_format($invoiceStats['unapproved_count'] ?? 0, 0, '.', '') }} {{ __('قيد') }}</div>
                </div>
            </div>
            <div class="text-base font-bold text-slate-900 tabular-nums" dir="ltr">
                {{ number_format($totalUnapprovedAmount ?? 0, 2, '.', '') }} <span class="text-[11px] font-medium text-slate-400">{{ $currency }}</span>
            </div>
        </a>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('treasury.index') }}"
          class="mb-5 grid items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-6">
        @if ($activeSheet)
            <input type="hidden" name="sheet_id" value="{{ $activeSheet->id }}">
        @endif
        <div class="lg:col-span-2">
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('بحث') }}</label>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('بحث بالقطاع، الإدارة، الشخص، المستند...') }}"
                   class="dms-input">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('القطاع') }}</label>
            <select name="sector" class="dms-select">
                <option value="">{{ __('كل القطاعات') }}</option>
                @foreach ($sectors as $sec)
                    <option value="{{ $sec }}" @selected(request('sector') === $sec)>{{ $sec }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('النشاط / الإدارة') }}</label>
            <select name="management" class="dms-select">
                <option value="">{{ __('كل الأنشطة') }}</option>
                @foreach ($managements as $mgmt)
                    <option value="{{ $mgmt }}" @selected(request('management') === $mgmt)>{{ $mgmt }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('التوجيه') }}</label>
            <select name="routing" class="dms-select">
                <option value="">{{ __('كل التوجيهات') }}</option>
                @foreach ($routingOptions as $rt)
                    <option value="{{ $rt }}" @selected(request('routing') === $rt)>{{ $rt }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('البند') }}</label>
            <select name="expense_item" class="dms-select">
                <option value="">{{ __('كل البنود') }}</option>
                @foreach ($expenseItemOptions as $ei)
                    <option value="{{ $ei }}" @selected(request('expense_item') === $ei)>{{ $ei }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('نوع الفاتورة') }}</label>
            <select name="invoice_status" class="dms-select">
                <option value="">{{ __('كل الفواتير') }}</option>
                <option value="approved" @selected(request('invoice_status') === 'approved')>{{ __('فاتورة معتمدة') }}</option>
                <option value="unapproved" @selected(request('invoice_status') === 'unapproved')>{{ __('فاتورة غير معتمدة') }}</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('من تاريخ') }}</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="dms-input tabular-nums">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('إلى تاريخ') }}</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="dms-input tabular-nums">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('الحساب') }}</label>
            <select name="account_name_id" class="dms-select" data-quick-add-sync="treasury_opt_account_name">
                <option value="">{{ __('كل الحسابات') }}</option>
                @foreach ($options['account_name'] as $opt)
                    <option value="{{ $opt->id }}" @selected(request('account_name_id') == $opt->id)>{{ $opt->display_label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button class="btn-brand h-10 flex-1 rounded-lg px-4 text-sm font-semibold whitespace-nowrap">{{ __('تصفية') }}</button>
            <a href="{{ route('treasury.index', array_filter(['sheet_id' => $activeSheet?->id, 'date_from' => now()->toDateString(), 'date_to' => now()->toDateString()])) }}"
               class="inline-flex h-10 items-center justify-center rounded-lg border border-emerald-300 bg-emerald-50 px-3 text-sm font-semibold text-emerald-900 hover:bg-emerald-100 whitespace-nowrap">
                {{ __('اليوم') }}
            </a>
            <a href="{{ route('treasury.index', array_filter(['sheet_id' => $activeSheet?->id])) }}"
               class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-700 hover:bg-slate-50 whitespace-nowrap">
                {{ __('إعادة ضبط') }}
            </a>
        </div>
    </form>

    {{-- Unified 19-Column Ledger Table (matches Contracting Treasury Excel Sheet 1:1) --}}
    <div class="overflow-x-auto rounded-xl border border-black/30 bg-white">
        <table class="w-full whitespace-nowrap text-xs border-collapse">
            <thead class="text-[11px] font-bold">
                <tr class="bg-[#92D050] text-black border-b border-black/50">
                    <th class="px-2.5 py-2 text-center border-e border-black/30">—</th>
                    <th class="px-3 py-2 text-center border-e border-black/30 tabular-nums">{{ now()->format('Y/m/d') }}</th>
                    <th colspan="3" class="px-3 py-2 text-center border-e border-black/30 text-xs font-extrabold">{{ $activeSheet ? __('يومية') . ' ' . $activeSheet->display_title : __('يومية الخزنة') }}</th>
                    <th class="px-3 py-2 text-center border-e border-black/30">{{ $activeSheet?->sector_head_name ?: (auth()->user()?->name ?? '') }}</th>
                    <th class="px-3 py-2 text-center border-e border-black/30">T</th>
                    <th class="px-3 py-2 text-center border-e border-black/30"></th>
                    <th class="px-3 py-2 text-center border-e border-black/30" dir="ltr">Treasury {{ now()->year }}</th>
                    <th colspan="3" class="px-3 py-2 text-center border-e border-black/30 text-xs font-extrabold tracking-wide" dir="ltr">{{ \App\Models\Setting::appName() ?: 'ELNUBAR TRADING COMPANY' }}</th>
                    <th colspan="9" class="px-3 py-2"></th>
                </tr>
                <tr class="border-b border-black/40 bg-[#002060] text-white">
                    <th class="px-2.5 py-2.5 text-center border-e border-white/15">#</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('تاريخ') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('وارد') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('منصرف') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('الرصيد') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('التوجيه') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('طريقة الدفع') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('بيان العملية') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('اسم الحساب') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('ملاحظات') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('القطاع') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('الإدارة') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('القسم') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('البند') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('اسم المسؤول') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('اسم المنفذ') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('بيانات أخرى') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15">{{ __('مستندات الخزنة') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15 bg-[#0070C0]">{{ __('المبلغ المعتمد') }}</th>
                    <th class="px-3 py-2.5 text-center border-e border-white/15 bg-[#0070C0]">{{ __('المبلغ الغير معتمد') }}</th>
                    <th class="px-3 py-2.5 text-center">{{ __('إجراءات') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @if ($lines->currentPage() === 1 && $activeSheet)
                    <tr class="bg-rose-50/40 font-bold text-rose-600">
                        <td class="px-2.5 py-2 text-center border-e border-slate-100 text-slate-400">—</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 tabular-nums">{{ ($lines->first()?->entry_date ?? now())->format('Y/m/d') }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 tabular-nums">{{ $openingBalance > 0 ? number_format($openingBalance, 2, '.', '') : '' }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 tabular-nums">{{ $openingBalance < 0 ? number_format(abs($openingBalance), 2, '.', '') : '' }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 tabular-nums">{{ number_format($openingBalance, 2, '.', '') }}</td>
                        <td class="px-3 py-2 border-e border-slate-100"></td>
                        <td class="px-3 py-2 border-e border-slate-100"></td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 tracking-wide">{{ __('رصيد افتتاحي') }}</td>
                        <td colspan="13" class="px-3 py-2"></td>
                    </tr>
                @endif
                @forelse ($lines as $line)
                    @php
                        $tDocs = $line->attachments->where('kind', 'treasury_doc')->values();
                        $rDocs = $line->attachments->where('kind', 'received_doc')->values();
                        $isIncoming = (float) $line->incoming_amount > 0 && (float) $line->outgoing_amount <= 0;
                    @endphp
                    <tr class="transition-colors hover:bg-slate-50 {{ $isIncoming ? 'bg-rose-50/20' : '' }}">
                        <td class="px-2.5 py-2 text-center border-e border-slate-100 text-slate-400 tabular-nums">{{ ($lines->firstItem() ?? 0) + $loop->index }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 tabular-nums {{ $isIncoming ? 'font-bold text-rose-600' : 'text-slate-800' }}">{{ $line->entry_date?->format('Y/m/d') }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 font-bold text-rose-600 tabular-nums">{{ (float) $line->incoming_amount > 0 ? number_format((float) $line->incoming_amount, 2, '.', '') : '' }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 font-semibold text-slate-900 tabular-nums">{{ (float) $line->outgoing_amount > 0 ? number_format((float) $line->outgoing_amount, 2, '.', '') : '' }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 font-bold text-rose-600 tabular-nums">{{ number_format((float) ($line->running_balance ?? 0), 2, '.', '') }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 text-slate-700">{{ $line->routing ?: '' }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 text-slate-700">{{ $line->paymentMethod?->display_label ?? $line->payment_method_label }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 {{ $isIncoming ? 'font-bold text-rose-600' : 'font-medium text-slate-900' }}">
                            <span>{{ $line->statement ?: ($line->document_number ?: '') }}</span>
                            @if ($line->custody)
                                <a href="{{ route('treasury.custodies.index', ['q' => $line->custody->custody_code]) }}"
                                   class="ms-1 inline-flex rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 hover:bg-amber-100">
                                    {{ $line->custody->custody_code }}
                                </a>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 {{ $isIncoming ? 'font-semibold text-rose-600' : 'text-slate-800' }}">{{ $line->accountOption?->display_label ?? $line->account_name_label }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 text-slate-700 max-w-[200px] truncate" title="{{ $line->notes }}">{{ $line->notes ?: '' }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 font-bold text-[#FF0000]">{{ $line->sector }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 text-slate-800">{{ $line->management }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 text-slate-800">{{ $line->department }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 {{ $isIncoming ? 'font-bold text-rose-600' : 'text-slate-800' }}">{{ $line->expense_item ?: '' }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 text-slate-700">{{ $line->responsible_name }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 text-slate-700">{{ $line->executor_name }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 text-slate-600">{{ $line->extra_details ?: '' }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100">
                            <div class="flex flex-wrap items-center justify-center gap-1">
                                @if ($line->document_number)
                                    <span class="font-semibold text-slate-700">{{ $line->document_number }}</span>
                                @endif
                                @foreach ($line->attachments as $att)
                                    @if ($att->isViewable())
                                        <button type="button" @click="$store.viewer.show(@js($att->viewerPayload()))"
                                                class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] text-slate-700 hover:bg-slate-200"
                                                title="{{ $att->original_name }}">
                                            {{ \Illuminate\Support\Str::limit($att->original_name, 12) }}
                                        </button>
                                    @else
                                        <a href="{{ route('treasury.attachments.download', $att) }}"
                                           class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] text-slate-700 hover:bg-slate-200">
                                            {{ \Illuminate\Support\Str::limit($att->original_name, 12) }}
                                        </a>
                                    @endif
                                @endforeach
                                <button type="button"
                                        @click="docsLine = { id: {{ $line->id }}, doc: @js($line->statement ?: ($line->document_number ?: '#' . $line->id)), items: @js($line->attachments->map(fn($a) => ['id'=>$a->id,'name'=>$a->original_name,'kind'=>$a->kind,'viewable'=>$a->isViewable(),'payload'=>$a->viewerPayload(),'download'=>route('treasury.attachments.download',$a),'del'=>route('treasury.attachments.destroy',$a)])->values()) }"
                                        class="rounded border border-dashed border-slate-300 px-1.5 py-0.5 text-[10px] text-slate-500 hover:bg-slate-100">
                                    📎 {{ $tDocs->count() + $rDocs->count() }}
                                </button>
                            </div>
                        </td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 font-bold text-rose-600 tabular-nums">{{ (float) ($line->approved_amount ?? 0) > 0 ? number_format((float) $line->approved_amount, 2, '.', '') : '' }}</td>
                        <td class="px-3 py-2 text-center border-e border-slate-100 font-bold text-slate-900 tabular-nums">{{ (float) ($line->unapproved_amount ?? 0) > 0 ? number_format((float) $line->unapproved_amount, 2, '.', '') : '' }}</td>
                        <td class="px-3 py-2 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button type="button"
                                        @click="editLine = @js([
                                            'id' => $line->id,
                                            'entry_date' => $line->entry_date?->format('Y-m-d'),
                                            'routing' => $line->routing ?? '',
                                            'statement' => $line->statement ?? '',
                                            'sector' => $line->sector,
                                            'management' => $line->management,
                                            'department' => $line->department,
                                            'expense_item' => $line->expense_item ?? '',
                                            'responsible_name' => $line->responsible_name,
                                            'executor_name' => $line->executor_name,
                                            'receiver_name' => $line->receiver_name,
                                            'extra_details' => $line->extra_details ?? '',
                                            'document_number' => $line->document_number ?? '',
                                            'invoice_status' => $line->invoice_status ?? 'approved',
                                            'incoming_amount' => $line->incoming_amount,
                                            'outgoing_amount' => $line->outgoing_amount,
                                            'approved_amount' => $line->approved_amount ?? 0,
                                            'unapproved_amount' => $line->unapproved_amount ?? 0,
                                            'nubar_party_id' => $line->nubar_party_id,
                                            'client_party_id' => $line->client_party_id,
                                            'account_name_id' => $line->account_name_id,
                                            'payment_method_id' => $line->payment_method_id,
                                            'notes' => $line->notes ?? '',
                                            'action' => route('treasury.lines.update', $line),
                                        ])"
                                        class="text-brand font-semibold hover:underline">{{ __('تعديل') }}</button>
                                <form method="POST" action="{{ route('treasury.lines.destroy', $line) }}" class="inline"
                                      onsubmit="return confirm(@js(__('حذف هذا السطر؟')))">
                                    @csrf @method('DELETE')
                                    <button class="font-semibold text-red-600 hover:underline">{{ __('حذف') }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="21" class="px-4 py-12 text-center text-sm text-slate-400">
                            {{ __('لا توجد قيود في الخزنة بعد. اضغط «إضافة سطر يومية» أو استورد ملف Excel.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $lines->links() }}</div>

    {{-- Create Line Modal --}}
    <div x-show="addModal" x-cloak @keydown.escape.window="addModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('treasury.lines.store') }}" enctype="multipart/form-data"
              @click.outside="addModal = false"
              x-data="{
                  inc: @js(old('incoming_amount', '0')),
                  out: @js(old('outgoing_amount', '0')),
                  amountErr: ''
              }"
              @submit="
                  if (inc === '' || inc === null) { inc = '0'; $el.querySelector('[name=incoming_amount]').value = '0'; }
                  if (out === '' || out === null) { out = '0'; $el.querySelector('[name=outgoing_amount]').value = '0'; }
                  if (Number(inc || 0) <= 0 && Number(out || 0) <= 0) {
                      $event.preventDefault();
                      amountErr = @js(__('يجب إدخال قيمة أكبر من صفر في خانة الوارد أو المنصرف.'));
                  }
              "
              class="flex max-h-[calc(100vh-2rem)] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
            @csrf
            <input type="hidden" name="sheet_id" value="{{ $activeSheet?->id }}">

            <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ __('إضافة سطر يومية خزنة') }}</h3>
                        @if ($activeSheet)
                            <p class="text-[11px] text-slate-400">{{ $activeSheet->display_title }} · <span dir="ltr">{{ $currency }}</span></p>
                        @endif
                    </div>
                </div>
                <button type="button" @click="addModal = false"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5">
                {{-- Section 1: Date & Amounts --}}
                <div>
                    <h4 class="mb-3 text-xs font-bold text-slate-500">{{ __('التاريخ والمبالغ') }}</h4>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('التاريخ') }} <span class="text-rose-500">*</span></label>
                            <input type="date" name="entry_date" value="{{ old('entry_date', now()->format('Y-m-d')) }}" required
                                   oninvalid="this.setCustomValidity(@js(__('من فضلك أكمل هذا الحقل')))" oninput="this.setCustomValidity('')"
                                   class="dms-input tabular-nums">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الوارد') }}</label>
                            <input type="number" step="0.01" min="0" name="incoming_amount" x-model="inc"
                                   @focus="if (Number(inc || 0) === 0) inc = ''"
                                   @input="amountErr = ''; if (Number(inc || 0) > 0) out = '0'"
                                   @blur="if (inc === '' || inc === null) inc = '0'"
                                   placeholder="0.00"
                                   class="dms-input tabular-nums">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المنصرف') }}</label>
                            <input type="number" step="0.01" min="0" name="outgoing_amount" x-model="out"
                                   @focus="if (Number(out || 0) === 0) out = ''"
                                   @input="amountErr = ''; if (Number(out || 0) > 0) inc = '0'"
                                   @blur="if (out === '' || out === null) out = '0'"
                                   placeholder="0.00"
                                   class="dms-input tabular-nums">
                        </div>
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-400">{{ __('يُدخل أحد الحقلين فقط (الوارد أو المنصرف) وتُحسب الخانة الفارغة صفراً تلقائياً.') }}</p>
                    <p x-show="amountErr" x-text="amountErr" class="mt-1 text-xs font-semibold text-rose-600"></p>
                </div>

                {{-- Section 2: Structure & Personnel --}}
                <div class="border-t border-slate-100 pt-5">
                    <h4 class="mb-3 text-xs font-bold text-slate-500">{{ __('الهيكل والمسؤولون') }}</h4>
                    <div class="grid gap-4 sm:grid-cols-3">
                        @foreach ($comboConfigs as $cf)
                            <div class="relative"
                                 x-data="{
                                     open: false,
                                     filtering: false,
                                     saving: false,
                                     qaOpen: false,
                                     qaVal: '',
                                     qaErr: '',
                                     val: @js(old($cf['name'], '')),
                                     opts: @js($cf['opts']),
                                     openQuickBox() {
                                         this.open = false;
                                         this.qaErr = '';
                                         this.qaVal = (this.val && !this.opts.some(o => o.toLowerCase() === this.val.trim().toLowerCase())) ? this.val.trim() : '';
                                         this.qaOpen = true;
                                         this.$nextTick(() => this.$refs.qaInput?.focus());
                                     },
                                     saveQuick(customLabel) {
                                         const label = (customLabel !== undefined ? customLabel : this.qaVal || '').trim();
                                         if (!label || this.saving) {
                                             this.qaErr = @js(__('اكتب الاسم الجديد...'));
                                             this.$refs.qaInput?.focus();
                                             return;
                                         }
                                         this.qaErr = '';
                                         this.saving = true;
                                         fetch(@js(route('treasury.quick_option')), {
                                             method: 'POST',
                                             headers: {
                                                 'Content-Type': 'application/json',
                                                 'Accept': 'application/json',
                                                 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                                             },
                                             body: JSON.stringify({ category: @js($cf['category']), label })
                                         }).then(r => r.json().then(d => ({ ok: r.ok, d }))).then(({ ok, d }) => {
                                             if (!ok) {
                                                 this.qaErr = d?.message || @js(__('تعذر الحفظ، تأكد من الاسم وحاول مرة أخرى.'));
                                                 return;
                                             }
                                             const lbl = d.raw_label || d.label || label;
                                             window.dispatchEvent(new CustomEvent('treasury-combo-added', { detail: { category: @js($cf['category']), label: lbl } }));
                                             if (!this.opts.includes(lbl)) this.opts.push(lbl);
                                             this.val = lbl;
                                             if (this.$refs.mainInput) this.$refs.mainInput.setCustomValidity('');
                                             this.filtering = false;
                                             this.open = false;
                                             this.qaOpen = false;
                                         }).catch(() => {
                                             this.qaErr = @js(__('تعذر الحفظ، تأكد من الاسم وحاول مرة أخرى.'));
                                         }).finally(() => { this.saving = false; });
                                     }
                                 }"
                                 @treasury-combo-added.window="if ($event.detail.category === @js($cf['category']) && !opts.includes($event.detail.label)) opts.push($event.detail.label)"
                                 @click.outside="open = false">
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <label class="text-xs font-semibold text-slate-700">{{ $cf['label'] }} @if (!empty($cf['required']))<span class="text-rose-500">*</span>@endif</label>
                                    <button type="button" @click="openQuickBox()"
                                            class="shrink-0 rounded px-1.5 py-0.5 text-[11px] font-semibold text-brand hover:bg-indigo-50">
                                        + {{ __('إضافة') }}
                                    </button>
                                </div>
                                <div class="relative">
                                    <input type="text" x-ref="mainInput" name="{{ $cf['name'] }}" x-model="val"
                                           @focus="filtering = false; open = true"
                                           @input="filtering = true; open = true; $el.setCustomValidity('')"
                                           @invalid="$el.setCustomValidity(@js(__('من فضلك أكمل هذا الحقل')))"
                                           placeholder="{{ __('اختر أو اكتب...') }}" @required(!empty($cf['required'])) autocomplete="off"
                                           class="dms-input pe-9">
                                    <button type="button" tabindex="-1" @click="filtering = false; open = !open"
                                            class="absolute inset-y-0 end-0 flex w-9 items-center justify-center text-slate-500 hover:text-slate-800">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 20 20" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4" />
                                        </svg>
                                    </button>
                                </div>
                                <div x-show="open" x-cloak
                                     class="absolute z-20 mt-1 max-h-52 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                                    <template x-for="opt in opts.filter(o => !filtering || !val || o.toLowerCase().includes(val.toLowerCase()))" :key="opt">
                                        <button type="button" @click="val = opt; filtering = false; open = false"
                                                class="block w-full px-3 py-2 text-start text-sm text-slate-700 hover:bg-slate-100" x-text="opt"></button>
                                    </template>
                                    <button type="button"
                                            x-show="val && val.trim() && !opts.some(o => o.toLowerCase() === val.trim().toLowerCase())"
                                            @click="saveQuick(val)"
                                            class="flex w-full items-center gap-1.5 border-t border-slate-100 bg-indigo-50/70 px-3 py-2 text-start text-xs font-bold text-brand hover:bg-indigo-100/70">
                                        <span>+ {{ __('إضافة وحفظ:') }}</span>
                                        <span x-text="val.trim()"></span>
                                    </button>
                                    <button type="button" @click="openQuickBox()"
                                            class="block w-full border-t border-slate-100 px-3 py-2 text-start text-xs font-semibold text-brand hover:bg-indigo-50/60">
                                        + {{ __('إضافة خيار جديد...') }}
                                    </button>
                                </div>
                                <div x-show="qaOpen" x-cloak class="mt-1.5 rounded-lg border border-indigo-200 bg-indigo-50/70 p-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <input type="text" x-ref="qaInput" x-model="qaVal" maxlength="150"
                                               placeholder="{{ __('اكتب الاسم الجديد...') }}"
                                               @keydown.enter.prevent.stop="saveQuick()"
                                               @keydown.escape.prevent.stop="qaOpen = false"
                                               class="dms-input h-8 min-w-[140px] flex-1 bg-white text-xs">
                                        <button type="button" @click="saveQuick()" :disabled="saving"
                                                class="btn-brand h-8 shrink-0 rounded-lg px-3 text-xs font-semibold">
                                            {{ __('حفظ') }}
                                        </button>
                                        <button type="button" @click="qaOpen = false"
                                                class="h-8 shrink-0 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-600 hover:bg-slate-100">
                                            {{ __('إلغاء') }}
                                        </button>
                                    </div>
                                    <p x-show="qaErr" x-text="qaErr" class="mt-1 text-[11px] font-semibold text-rose-600"></p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المبلغ المعتمد') }}</label>
                            <input type="number" step="0.01" min="0" name="approved_amount" value="{{ old('approved_amount', '') }}"
                                   placeholder="{{ __('يُملأ تلقائياً أو أدخل يدوياً للتقسيم') }}"
                                   class="dms-input tabular-nums text-rose-700 font-semibold">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المبلغ الغير معتمد') }}</label>
                            <input type="number" step="0.01" min="0" name="unapproved_amount" value="{{ old('unapproved_amount', '') }}"
                                   placeholder="{{ __('يُملأ تلقائياً أو أدخل يدوياً للتقسيم') }}"
                                   class="dms-input tabular-nums">
                        </div>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('بيان العملية') }}</label>
                            <input type="text" name="statement" value="{{ old('statement') }}"
                                   placeholder="{{ __('مثال: دفعة حسين شطا / مرتبات') }}" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم المسؤول') }}</label>
                            <input type="text" name="responsible_name" value="{{ old('responsible_name') }}"
                                   placeholder="{{ __('الاسم...') }}"
                                   class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم المنفذ') }}</label>
                            <input type="text" name="executor_name" value="{{ old('executor_name') }}"
                                   placeholder="{{ __('الاسم...') }}"
                                   class="dms-input">
                        </div>
                    </div>
                </div>

                {{-- Section 3: Account, Parties & Details --}}
                <div class="border-t border-slate-100 pt-5">
                    <h4 class="mb-3 text-xs font-bold text-slate-500">{{ __('الحساب والتفاصيل والمستند') }}</h4>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($primarySelectConfigs as $sf)
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ $sf['label'] }} <span class="text-rose-500">*</span></label>
                                <select name="{{ $sf['name'] }}" required
                                        data-quick-add-url="{{ route('treasury.quick_option') }}"
                                        data-quick-add-field="label"
                                        data-quick-add-extra='@json(["category" => $sf["category"]])'
                                        data-quick-add-label="{{ __('إضافة خيار جديد...') }}"
                                        data-quick-add-placeholder="{{ __('اكتب الاسم الجديد...') }}"
                                        data-quick-add-sync="treasury_opt_{{ $sf['category'] }}"
                                        oninvalid="this.setCustomValidity(@js(__('من فضلك أكمل هذا الحقل')))" onchange="this.setCustomValidity('')"
                                        class="dms-select">
                                    <option value="">{{ __('اختر...') }}</option>
                                    @foreach ($sf['items'] as $opt)
                                        <option value="{{ $opt->id }}" @selected(old($sf['name']) == $opt->id)>{{ $opt->display_label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('نوع الفاتورة') }}</label>
                            <select name="invoice_status" class="dms-select">
                                <option value="approved" @selected(old('invoice_status', 'approved') === 'approved')>{{ __('فاتورة معتمدة') }}</option>
                                <option value="unapproved" @selected(old('invoice_status') === 'unapproved')>{{ __('فاتورة غير معتمدة') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('مستندات الخزنة (الوصف / الرقم)') }}</label>
                            <input type="text" name="document_number" value="{{ old('document_number') }}"
                                   placeholder="{{ __('مثال: إيصال صرف / كشف مرتبات / سويفت') }}" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                            <input type="text" name="notes" value="{{ old('notes') }}"
                                   placeholder="{{ __('اختياري') }}" class="dms-input">
                        </div>
                    </div>

                    <div class="mt-4">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('بيانات أخرى') }}</label>
                        <input type="text" name="extra_details" value="{{ old('extra_details') }}"
                               placeholder="{{ __('اختياري') }}" class="dms-input">
                    </div>

                    <details class="mt-4 rounded-lg border border-slate-200 bg-slate-50/70 p-3">
                        <summary class="cursor-pointer text-xs font-semibold text-slate-600">{{ __('حقول إضافية اختيارية (المستقبل / جهات نوبار والعميل)') }}</summary>
                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-600">{{ __('اسم المستقبل') }}</label>
                                <input type="text" name="receiver_name" value="{{ old('receiver_name') }}" placeholder="{{ __('اختياري') }}" class="dms-input">
                            </div>
                            @foreach ($legacySelectConfigs as $sf)
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">{{ $sf['label'] }}</label>
                                    <select name="{{ $sf['name'] }}"
                                            data-quick-add-url="{{ route('treasury.quick_option') }}"
                                            data-quick-add-field="label"
                                            data-quick-add-extra='@json(["category" => $sf["category"]])'
                                            data-quick-add-label="{{ __('إضافة خيار جديد...') }}"
                                            data-quick-add-placeholder="{{ __('اكتب الاسم الجديد...') }}"
                                            data-quick-add-sync="treasury_opt_{{ $sf['category'] }}"
                                            class="dms-select">
                                        <option value="">{{ __('اختر...') }}</option>
                                        @foreach ($sf['items'] as $opt)
                                            <option value="{{ $opt->id }}" @selected(old($sf['name']) == $opt->id)>{{ $opt->display_label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    </details>
                </div>

                {{-- Section 4: Attachments --}}
                <div class="border-t border-slate-100 pt-5">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h4 class="text-xs font-bold text-slate-500">{{ __('المرفقات (متعدد الملفات أو سحب وإفلات)') }}</h4>
                        <span class="text-[11px] text-slate-400">{{ __('PDF · Word · Excel · صور') }}</span>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div x-data="dmsMultiFiles()">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('مستندات الخزنة') }}</label>
                            <div @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="handleDrop($event)"
                                 :class="dragging ? 'border-indigo-400 bg-indigo-50/60' : 'border-slate-300 bg-slate-50/70 hover:border-slate-400 hover:bg-slate-50'"
                                 class="rounded-xl border border-dashed p-3 transition">
                                <div class="flex items-center justify-between gap-2">
                                    <button type="button" @click="$refs.fileInput.click()"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-100">
                                        <span>📎</span>
                                        <span x-text="items.length ? @js(__('إضافة ملفات أخرى')) : @js(__('اختر ملفات'))"></span>
                                    </button>
                                    <span class="text-[11px] text-slate-400" x-text="items.length ? items.length + ' ' + @js(__('ملفات محددة')) : @js(__('اسحب الملفات هنا'))"></span>
                                </div>
                                <input type="file" name="treasury_docs[]" multiple accept="{{ $allowedExtensions }}" x-ref="fileInput" class="sr-only"
                                       @change="addFiles($event.target.files)">
                                <div x-show="items.length > 0" class="mt-2.5 max-h-28 space-y-1 overflow-y-auto">
                                    <template x-for="(f, idx) in items" :key="f.name + f.size + idx">
                                        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-white px-2.5 py-1 text-[11px]">
                                            <span class="truncate font-medium text-slate-700" x-text="f.name"></span>
                                            <div class="flex shrink-0 items-center gap-1.5">
                                                <span class="text-slate-400 tabular-nums" x-text="formatSize(f.size)"></span>
                                                <button type="button" @click="removeAt(idx)" class="font-bold text-rose-600 hover:text-rose-800">✕</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div x-data="dmsMultiFiles()">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المستندات المستلمة') }}</label>
                            <div @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="handleDrop($event)"
                                 :class="dragging ? 'border-indigo-400 bg-indigo-50/60' : 'border-slate-300 bg-slate-50/70 hover:border-slate-400 hover:bg-slate-50'"
                                 class="rounded-xl border border-dashed p-3 transition">
                                <div class="flex items-center justify-between gap-2">
                                    <button type="button" @click="$refs.fileInput.click()"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-100">
                                        <span>📎</span>
                                        <span x-text="items.length ? @js(__('إضافة ملفات أخرى')) : @js(__('اختر ملفات'))"></span>
                                    </button>
                                    <span class="text-[11px] text-slate-400" x-text="items.length ? items.length + ' ' + @js(__('ملفات محددة')) : @js(__('اسحب الملفات هنا'))"></span>
                                </div>
                                <input type="file" name="received_docs[]" multiple accept="{{ $allowedExtensions }}" x-ref="fileInput" class="sr-only"
                                       @change="addFiles($event.target.files)">
                                <div x-show="items.length > 0" class="mt-2.5 max-h-28 space-y-1 overflow-y-auto">
                                    <template x-for="(f, idx) in items" :key="f.name + f.size + idx">
                                        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-white px-2.5 py-1 text-[11px]">
                                            <span class="truncate font-medium text-slate-700" x-text="f.name"></span>
                                            <div class="flex shrink-0 items-center gap-1.5">
                                                <span class="text-slate-400 tabular-nums" x-text="formatSize(f.size)"></span>
                                                <button type="button" @click="removeAt(idx)" class="font-bold text-rose-600 hover:text-rose-800">✕</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 items-center justify-between border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                <span class="text-xs text-slate-400"><span class="text-rose-500">*</span> {{ __('الحقول المطلوبة') }}</span>
                <div class="flex items-center gap-2.5">
                    <button type="button" @click="addModal = false"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        {{ __('إلغاء') }}
                    </button>
                    <button class="btn-brand h-10 rounded-lg px-6 text-sm font-semibold shadow-sm">{{ __('حفظ السطر') }}</button>
                </div>
            </div>
        </form>
    </div>

    {{-- Edit Line Modal --}}
    <template x-if="editLine">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
             @keydown.escape.window="editLine = null" @click.self="editLine = null">
            <form method="POST" :action="editLine.action" enctype="multipart/form-data"
                  x-data="{ amountErr: '' }"
                  @submit="
                      if (editLine.incoming_amount === '' || editLine.incoming_amount === null) { editLine.incoming_amount = '0'; $el.querySelector('[name=incoming_amount]').value = '0'; }
                      if (editLine.outgoing_amount === '' || editLine.outgoing_amount === null) { editLine.outgoing_amount = '0'; $el.querySelector('[name=outgoing_amount]').value = '0'; }
                      if (Number(editLine.incoming_amount || 0) <= 0 && Number(editLine.outgoing_amount || 0) <= 0) {
                          $event.preventDefault();
                          amountErr = @js(__('يجب إدخال قيمة أكبر من صفر في خانة الوارد أو المنصرف.'));
                      }
                  "
                  class="flex max-h-[calc(100vh-2rem)] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
                @csrf @method('PUT')

                <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">{{ __('تعديل سطر اليومية') }}</h3>
                    <button type="button" @click="editLine = null"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5">
                    <div>
                        <h4 class="mb-3 text-xs font-bold text-slate-500">{{ __('التاريخ والمبالغ') }}</h4>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('التاريخ') }} <span class="text-rose-500">*</span></label>
                                <input type="date" name="entry_date" x-model="editLine.entry_date" required
                                       oninvalid="this.setCustomValidity(@js(__('من فضلك أكمل هذا الحقل')))" oninput="this.setCustomValidity('')"
                                       class="dms-input tabular-nums">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الوارد') }}</label>
                                <input type="number" step="0.01" min="0" name="incoming_amount" x-model="editLine.incoming_amount"
                                       @focus="if (Number(editLine.incoming_amount || 0) === 0) editLine.incoming_amount = ''"
                                       @input="amountErr = ''; if (Number(editLine.incoming_amount || 0) > 0) editLine.outgoing_amount = '0'"
                                       @blur="if (editLine.incoming_amount === '' || editLine.incoming_amount === null) editLine.incoming_amount = '0'"
                                       placeholder="0.00"
                                       class="dms-input tabular-nums">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المنصرف') }}</label>
                                <input type="number" step="0.01" min="0" name="outgoing_amount" x-model="editLine.outgoing_amount"
                                       @focus="if (Number(editLine.outgoing_amount || 0) === 0) editLine.outgoing_amount = ''"
                                       @input="amountErr = ''; if (Number(editLine.outgoing_amount || 0) > 0) editLine.incoming_amount = '0'"
                                       @blur="if (editLine.outgoing_amount === '' || editLine.outgoing_amount === null) editLine.outgoing_amount = '0'"
                                       placeholder="0.00"
                                       class="dms-input tabular-nums">
                            </div>
                        </div>
                        <p class="mt-1.5 text-[11px] text-slate-400">{{ __('يُدخل أحد الحقلين فقط (الوارد أو المنصرف) وتُحسب الخانة الفارغة صفراً تلقائياً.') }}</p>
                        <p x-show="amountErr" x-text="amountErr" class="mt-1 text-xs font-semibold text-rose-600"></p>
                    </div>

                    <div class="border-t border-slate-100 pt-5">
                        <h4 class="mb-3 text-xs font-bold text-slate-500">{{ __('الهيكل والمسؤولون') }}</h4>
                        <div class="grid gap-4 sm:grid-cols-3">
                            @foreach ($comboConfigs as $cf)
                                <div class="relative"
                                     x-data="{
                                         open: false,
                                         filtering: false,
                                         saving: false,
                                         qaOpen: false,
                                         qaVal: '',
                                         qaErr: '',
                                         opts: @js($cf['opts']),
                                         openQuickBox() {
                                             this.open = false;
                                             this.qaErr = '';
                                             const cur = (editLine['{{ $cf['name'] }}'] || '').trim();
                                             this.qaVal = (cur && !this.opts.some(o => o.toLowerCase() === cur.toLowerCase())) ? cur : '';
                                             this.qaOpen = true;
                                             this.$nextTick(() => this.$refs.qaInput?.focus());
                                         },
                                         saveQuick(customLabel) {
                                             const label = (customLabel !== undefined ? customLabel : this.qaVal || '').trim();
                                             if (!label || this.saving) {
                                                 this.qaErr = @js(__('اكتب الاسم الجديد...'));
                                                 this.$refs.qaInput?.focus();
                                                 return;
                                             }
                                             this.qaErr = '';
                                             this.saving = true;
                                             fetch(@js(route('treasury.quick_option')), {
                                                 method: 'POST',
                                                 headers: {
                                                     'Content-Type': 'application/json',
                                                     'Accept': 'application/json',
                                                     'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                                                 },
                                                 body: JSON.stringify({ category: @js($cf['category']), label })
                                             }).then(r => r.json().then(d => ({ ok: r.ok, d }))).then(({ ok, d }) => {
                                                 if (!ok) {
                                                     this.qaErr = d?.message || @js(__('تعذر الحفظ، تأكد من الاسم وحاول مرة أخرى.'));
                                                     return;
                                                 }
                                                 const lbl = d.raw_label || d.label || label;
                                                 window.dispatchEvent(new CustomEvent('treasury-combo-added', { detail: { category: @js($cf['category']), label: lbl } }));
                                                 if (!this.opts.includes(lbl)) this.opts.push(lbl);
                                                 editLine['{{ $cf['name'] }}'] = lbl;
                                                 if (this.$refs.mainInput) this.$refs.mainInput.setCustomValidity('');
                                                 this.filtering = false;
                                                 this.open = false;
                                                 this.qaOpen = false;
                                             }).catch(() => {
                                                 this.qaErr = @js(__('تعذر الحفظ، تأكد من الاسم وحاول مرة أخرى.'));
                                             }).finally(() => { this.saving = false; });
                                         }
                                     }"
                                     @treasury-combo-added.window="if ($event.detail.category === @js($cf['category']) && !opts.includes($event.detail.label)) opts.push($event.detail.label)"
                                     @click.outside="open = false">
                                    <div class="mb-1.5 flex items-center justify-between gap-2">
                                        <label class="text-xs font-semibold text-slate-700">{{ $cf['label'] }} @if (!empty($cf['required']))<span class="text-rose-500">*</span>@endif</label>
                                        <button type="button" @click="openQuickBox()"
                                                class="shrink-0 rounded px-1.5 py-0.5 text-[11px] font-semibold text-brand hover:bg-indigo-50">
                                            + {{ __('إضافة') }}
                                        </button>
                                    </div>
                                    <div class="relative">
                                        <input type="text" x-ref="mainInput" name="{{ $cf['name'] }}" x-model="editLine.{{ $cf['name'] }}"
                                               @focus="filtering = false; open = true"
                                               @input="filtering = true; open = true; $el.setCustomValidity('')"
                                               @invalid="$el.setCustomValidity(@js(__('من فضلك أكمل هذا الحقل')))"
                                               placeholder="{{ __('اختر أو اكتب...') }}" @required(!empty($cf['required'])) autocomplete="off"
                                               class="dms-input pe-9">
                                        <button type="button" tabindex="-1" @click="filtering = false; open = !open"
                                                class="absolute inset-y-0 end-0 flex w-9 items-center justify-center text-slate-500 hover:text-slate-800">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 20 20" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4" />
                                            </svg>
                                        </button>
                                    </div>
                                    <div x-show="open" x-cloak
                                         class="absolute z-20 mt-1 max-h-52 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                                        <template x-for="opt in opts.filter(o => !filtering || !editLine.{{ $cf['name'] }} || o.toLowerCase().includes(editLine.{{ $cf['name'] }}.toLowerCase()))" :key="opt">
                                            <button type="button" @click="editLine.{{ $cf['name'] }} = opt; filtering = false; open = false"
                                                    class="block w-full px-3 py-2 text-start text-sm text-slate-700 hover:bg-slate-100" x-text="opt"></button>
                                        </template>
                                        <button type="button"
                                                x-show="editLine.{{ $cf['name'] }} && editLine.{{ $cf['name'] }}.trim() && !opts.some(o => o.toLowerCase() === editLine.{{ $cf['name'] }}.trim().toLowerCase())"
                                                @click="saveQuick(editLine.{{ $cf['name'] }})"
                                                class="flex w-full items-center gap-1.5 border-t border-slate-100 bg-indigo-50/70 px-3 py-2 text-start text-xs font-bold text-brand hover:bg-indigo-100/70">
                                            <span>+ {{ __('إضافة وحفظ:') }}</span>
                                            <span x-text="editLine.{{ $cf['name'] }}.trim()"></span>
                                        </button>
                                        <button type="button" @click="openQuickBox()"
                                                class="block w-full border-t border-slate-100 px-3 py-2 text-start text-xs font-semibold text-brand hover:bg-indigo-50/60">
                                            + {{ __('إضافة خيار جديد...') }}
                                        </button>
                                    </div>
                                    <div x-show="qaOpen" x-cloak class="mt-1.5 rounded-lg border border-indigo-200 bg-indigo-50/70 p-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <input type="text" x-ref="qaInput" x-model="qaVal" maxlength="150"
                                                   placeholder="{{ __('اكتب الاسم الجديد...') }}"
                                                   @keydown.enter.prevent.stop="saveQuick()"
                                                   @keydown.escape.prevent.stop="qaOpen = false"
                                                   class="dms-input h-8 min-w-[140px] flex-1 bg-white text-xs">
                                            <button type="button" @click="saveQuick()" :disabled="saving"
                                                    class="btn-brand h-8 shrink-0 rounded-lg px-3 text-xs font-semibold">
                                                {{ __('حفظ') }}
                                            </button>
                                            <button type="button" @click="qaOpen = false"
                                                    class="h-8 shrink-0 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-600 hover:bg-slate-100">
                                                {{ __('إلغاء') }}
                                            </button>
                                        </div>
                                        <p x-show="qaErr" x-text="qaErr" class="mt-1 text-[11px] font-semibold text-rose-600"></p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المبلغ المعتمد') }}</label>
                                <input type="number" step="0.01" min="0" name="approved_amount" x-model="editLine.approved_amount"
                                       placeholder="0.00" class="dms-input tabular-nums text-rose-700 font-semibold">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المبلغ الغير معتمد') }}</label>
                                <input type="number" step="0.01" min="0" name="unapproved_amount" x-model="editLine.unapproved_amount"
                                       placeholder="0.00" class="dms-input tabular-nums">
                            </div>
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-3">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('بيان العملية') }}</label>
                                <input type="text" name="statement" x-model="editLine.statement"
                                       placeholder="{{ __('مثال: دفعة حسين شطا / مرتبات') }}" class="dms-input">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم المسؤول') }}</label>
                                <input type="text" name="responsible_name" x-model="editLine.responsible_name"
                                       placeholder="{{ __('الاسم...') }}"
                                       class="dms-input">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم المنفذ') }}</label>
                                <input type="text" name="executor_name" x-model="editLine.executor_name"
                                       placeholder="{{ __('الاسم...') }}"
                                       class="dms-input">
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-5">
                        <h4 class="mb-3 text-xs font-bold text-slate-500">{{ __('الحساب والتفاصيل والمستند') }}</h4>
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($primarySelectConfigs as $sf)
                                <div>
                                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ $sf['label'] }} <span class="text-rose-500">*</span></label>
                                    <select name="{{ $sf['name'] }}" x-model="editLine.{{ $sf['name'] }}" required
                                            data-quick-add-url="{{ route('treasury.quick_option') }}"
                                            data-quick-add-field="label"
                                            data-quick-add-extra='@json(["category" => $sf["category"]])'
                                            data-quick-add-label="{{ __('إضافة خيار جديد...') }}"
                                            data-quick-add-placeholder="{{ __('اكتب الاسم الجديد...') }}"
                                            data-quick-add-sync="treasury_opt_{{ $sf['category'] }}"
                                            oninvalid="this.setCustomValidity(@js(__('من فضلك أكمل هذا الحقل')))" onchange="this.setCustomValidity('')"
                                            class="dms-select">
                                        <option value="">{{ __('اختر...') }}</option>
                                        @foreach ($sf['items'] as $opt)
                                            <option value="{{ $opt->id }}">{{ $opt->display_label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-3">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('نوع الفاتورة') }}</label>
                                <select name="invoice_status" x-model="editLine.invoice_status" class="dms-select">
                                    <option value="approved">{{ __('فاتورة معتمدة') }}</option>
                                    <option value="unapproved">{{ __('فاتورة غير معتمدة') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('مستندات الخزنة (الوصف / الرقم)') }}</label>
                                <input type="text" name="document_number" x-model="editLine.document_number"
                                       placeholder="{{ __('مثال: إيصال صرف / كشف مرتبات / سويفت') }}" class="dms-input">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                                <input type="text" name="notes" x-model="editLine.notes"
                                       placeholder="{{ __('اختياري') }}" class="dms-input">
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('بيانات أخرى') }}</label>
                            <input type="text" name="extra_details" x-model="editLine.extra_details"
                                   placeholder="{{ __('اختياري') }}" class="dms-input">
                        </div>

                        <details class="mt-4 rounded-lg border border-slate-200 bg-slate-50/70 p-3">
                            <summary class="cursor-pointer text-xs font-semibold text-slate-600">{{ __('حقول إضافية اختيارية (المستقبل / جهات نوبار والعميل)') }}</summary>
                            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold text-slate-600">{{ __('اسم المستقبل') }}</label>
                                    <input type="text" name="receiver_name" x-model="editLine.receiver_name" placeholder="{{ __('اختياري') }}" class="dms-input">
                                </div>
                                @foreach ($legacySelectConfigs as $sf)
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-600">{{ $sf['label'] }}</label>
                                        <select name="{{ $sf['name'] }}" x-model="editLine.{{ $sf['name'] }}"
                                                data-quick-add-url="{{ route('treasury.quick_option') }}"
                                                data-quick-add-field="label"
                                                data-quick-add-extra='@json(["category" => $sf["category"]])'
                                                data-quick-add-label="{{ __('إضافة خيار جديد...') }}"
                                                data-quick-add-placeholder="{{ __('اكتب الاسم الجديد...') }}"
                                                data-quick-add-sync="treasury_opt_{{ $sf['category'] }}"
                                                class="dms-select">
                                            <option value="">{{ __('اختر...') }}</option>
                                            @foreach ($sf['items'] as $opt)
                                                <option value="{{ $opt->id }}">{{ $opt->display_label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    </div>

                    <div class="border-t border-slate-100 pt-5">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <h4 class="text-xs font-bold text-slate-500">{{ __('إرفاق ملفات جديدة للسطر') }}</h4>
                            <span class="text-[11px] text-slate-400">{{ __('PDF · Word · Excel · صور') }}</span>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div x-data="dmsMultiFiles()">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('مستندات الخزنة') }}</label>
                                <div @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="handleDrop($event)"
                                     :class="dragging ? 'border-indigo-400 bg-indigo-50/60' : 'border-slate-300 bg-slate-50/70 hover:border-slate-400 hover:bg-slate-50'"
                                     class="rounded-xl border border-dashed p-3 transition">
                                    <div class="flex items-center justify-between gap-2">
                                        <button type="button" @click="$refs.fileInput.click()"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-100">
                                            <span>📎</span>
                                            <span x-text="items.length ? @js(__('إضافة ملفات أخرى')) : @js(__('اختر ملفات'))"></span>
                                        </button>
                                        <span class="text-[11px] text-slate-400" x-text="items.length ? items.length + ' ' + @js(__('ملفات محددة')) : @js(__('اسحب الملفات هنا'))"></span>
                                    </div>
                                    <input type="file" name="treasury_docs[]" multiple accept="{{ $allowedExtensions }}" x-ref="fileInput" class="sr-only"
                                           @change="addFiles($event.target.files)">
                                    <div x-show="items.length > 0" class="mt-2.5 max-h-28 space-y-1 overflow-y-auto">
                                        <template x-for="(f, idx) in items" :key="f.name + f.size + idx">
                                            <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-white px-2.5 py-1 text-[11px]">
                                                <span class="truncate font-medium text-slate-700" x-text="f.name"></span>
                                                <div class="flex shrink-0 items-center gap-1.5">
                                                    <span class="text-slate-400 tabular-nums" x-text="formatSize(f.size)"></span>
                                                    <button type="button" @click="removeAt(idx)" class="font-bold text-rose-600 hover:text-rose-800">✕</button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div x-data="dmsMultiFiles()">
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المستندات المستلمة') }}</label>
                                <div @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="handleDrop($event)"
                                     :class="dragging ? 'border-indigo-400 bg-indigo-50/60' : 'border-slate-300 bg-slate-50/70 hover:border-slate-400 hover:bg-slate-50'"
                                     class="rounded-xl border border-dashed p-3 transition">
                                    <div class="flex items-center justify-between gap-2">
                                        <button type="button" @click="$refs.fileInput.click()"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-100">
                                            <span>📎</span>
                                            <span x-text="items.length ? @js(__('إضافة ملفات أخرى')) : @js(__('اختر ملفات'))"></span>
                                        </button>
                                        <span class="text-[11px] text-slate-400" x-text="items.length ? items.length + ' ' + @js(__('ملفات محددة')) : @js(__('اسحب الملفات هنا'))"></span>
                                    </div>
                                    <input type="file" name="received_docs[]" multiple accept="{{ $allowedExtensions }}" x-ref="fileInput" class="sr-only"
                                           @change="addFiles($event.target.files)">
                                    <div x-show="items.length > 0" class="mt-2.5 max-h-28 space-y-1 overflow-y-auto">
                                        <template x-for="(f, idx) in items" :key="f.name + f.size + idx">
                                            <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-white px-2.5 py-1 text-[11px]">
                                                <span class="truncate font-medium text-slate-700" x-text="f.name"></span>
                                                <div class="flex shrink-0 items-center gap-1.5">
                                                    <span class="text-slate-400 tabular-nums" x-text="formatSize(f.size)"></span>
                                                    <button type="button" @click="removeAt(idx)" class="font-bold text-rose-600 hover:text-rose-800">✕</button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center justify-between border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                    <span class="text-xs text-slate-400"><span class="text-rose-500">*</span> {{ __('الحقول المطلوبة') }}</span>
                    <div class="flex items-center gap-2.5">
                        <button type="button" @click="editLine = null"
                                class="h-10 rounded-lg border border-slate-300 bg-white px-5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            {{ __('إلغاء') }}
                        </button>
                        <button class="btn-brand h-10 rounded-lg px-6 text-sm font-semibold shadow-sm">{{ __('حفظ التعديلات') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </template>

    {{-- Attachments Manager Modal --}}
    <template x-if="docsLine">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
             @keydown.escape.window="docsLine = null" @click.self="docsLine = null">
            <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">{{ __('مستندات القيد:') }} <span class="text-slate-500" x-text="docsLine.doc"></span></h3>
                    <button type="button" @click="docsLine = null"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-5 p-6">
                    <div class="max-h-60 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200">
                        <template x-for="item in docsLine.items" :key="item.id">
                            <div class="flex items-center gap-2.5 px-3.5 py-2.5 text-xs">
                                <span class="flex-1 truncate font-semibold text-slate-800" x-text="item.name"></span>
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500"
                                      x-text="item.kind === 'treasury_doc' ? @js(__('مستند خزنة')) : @js(__('مستند مستلم'))"></span>
                                <template x-if="item.viewable">
                                    <button type="button" @click="$store.viewer.show(item.payload)" class="text-brand font-semibold hover:underline">{{ __('معاينة') }}</button>
                                </template>
                                <a :href="item.download" class="font-medium text-slate-600 hover:underline">{{ __('تحميل') }}</a>
                                <form method="POST" :action="item.del" onsubmit="return confirm(@js(__('حذف المستند؟')))">
                                    @csrf @method('DELETE')
                                    <button class="font-medium text-red-600 hover:underline">{{ __('حذف') }}</button>
                                </form>
                            </div>
                        </template>
                        <div x-show="docsLine.items.length === 0" class="px-3 py-8 text-center text-xs text-slate-400">
                            {{ __('لا توجد مرفقات لهذا القيد بعد.') }}
                        </div>
                    </div>

                    <form method="POST" :action="'{{ url('/treasury/lines') }}/' + docsLine.id + '/attachments'" enctype="multipart/form-data"
                          class="space-y-3 border-t border-slate-100 pt-4"
                          x-data="dmsMultiFiles()">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-3">
                            <select name="kind" class="dms-select">
                                <option value="treasury_doc">{{ __('مستندات الخزنة') }}</option>
                                <option value="received_doc">{{ __('المستندات المستلمة') }}</option>
                            </select>
                            <div class="sm:col-span-2"
                                 @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="handleDrop($event)">
                                <div :class="dragging ? 'border-indigo-400 bg-indigo-50/60' : 'border-slate-300 bg-slate-50/70 hover:border-slate-400'"
                                     class="flex h-10 items-center justify-between gap-2 rounded-lg border border-dashed px-3 text-xs transition">
                                    <button type="button" @click="$refs.fileInput.click()"
                                            class="inline-flex items-center gap-1.5 font-semibold text-slate-700 whitespace-nowrap hover:text-slate-950">
                                        <span>📎</span>
                                        <span x-text="items.length ? @js(__('إضافة ملفات أخرى')) : @js(__('اختر ملفات'))"></span>
                                    </button>
                                    <span class="truncate text-slate-400" :class="items.length > 0 ? 'font-medium text-slate-700' : 'text-slate-400'"
                                          x-text="items.length > 0 ? (items.length + ' ' + @js(__('ملفات محددة'))) : @js(__('اسحب عدة ملفات هنا'))"></span>
                                    <input type="file" name="files[]" multiple required accept="{{ $allowedExtensions }}" x-ref="fileInput" class="sr-only"
                                           @change="addFiles($event.target.files)">
                                </div>
                            </div>
                        </div>
                        <div x-show="items.length > 0" class="max-h-32 space-y-1 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50/50 p-2">
                            <template x-for="(f, idx) in items" :key="f.name + f.size + idx">
                                <div class="flex items-center justify-between gap-2 rounded bg-white px-2.5 py-1 text-[11px] shadow-2xs">
                                    <span class="truncate font-medium text-slate-700" x-text="f.name"></span>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <span class="text-slate-400 tabular-nums" x-text="formatSize(f.size)"></span>
                                        <button type="button" @click="removeAt(idx)" class="font-bold text-rose-600 hover:text-rose-800">✕</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <button class="btn-brand h-10 w-full rounded-lg text-xs font-semibold shadow-sm">
                            {{ __('رفع مستندات جديدة') }} <span x-show="items.length > 0" x-text="'(' + items.length + ')'"></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </template>

    {{-- Excel Import Modal --}}
    <div x-show="importModal" x-cloak @keydown.escape.window="importModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('treasury.excel.import') }}" enctype="multipart/form-data"
              @click.outside="importModal = false"
              x-data="{ fileName: '' }"
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
            @csrf
            <input type="hidden" name="sheet_id" value="{{ $activeSheet?->id }}">

            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">{{ __('استيراد يومية الخزنة من Excel') }}</h3>
                <button type="button" @click="importModal = false"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-4 p-6">
                <p class="text-xs leading-5 text-slate-500">
                    {{ __('ارفع نفس شيت يومية الخزنة (.xlsx أو .csv) بـ 19 عمود مباشرةً (يتعرف النظام تلقائياً على صف العناوين في الصف 1 أو الصف 2 ويحدّث الرصيد الافتتاحي عند وجود سطر رصيد افتتاحي).') }}
                </p>
                <label class="flex h-10 cursor-pointer items-center justify-between gap-2 rounded-lg border border-dashed border-slate-300 bg-slate-50/70 px-3 text-xs transition hover:border-slate-400 hover:bg-slate-50">
                    <span class="font-semibold text-slate-700 whitespace-nowrap">{{ __('اختر ملفات') }}</span>
                    <span class="truncate text-slate-400" :class="fileName ? 'font-medium text-slate-700' : 'text-slate-400'"
                          x-text="fileName || @js(__('لم يتم اختيار ملفات'))"></span>
                    <input type="file" name="file" accept=".xlsx,.csv" required class="sr-only"
                           @change="fileName = $event.target.files[0]?.name || ''">
                </label>
            </div>

            <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                <a href="{{ route('treasury.excel.template', array_filter(['sheet_id' => $activeSheet?->id])) }}" class="text-xs font-semibold text-brand hover:underline">{{ __('تحميل نفس الشيت كـ نموذج استيراد') }}</a>
                <div class="flex gap-2">
                    <button type="button" @click="importModal = false"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
                    <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold shadow-sm">{{ __('استيراد') }}</button>
                </div>
            </div>
        </form>
    </div>

    @if (auth()->user()->isAdmin() || auth()->user()->hasPermission('treasury.settings'))
        @if ($activeSheet)
            {{-- Edit Sheet / Opening Balance Modal --}}
            <div x-show="editSheetModal" x-cloak @keydown.escape.window="editSheetModal = false"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
                <form method="POST" action="{{ route('treasury.sheets.update', $activeSheet) }}"
                      @click.outside="editSheetModal = false"
                      x-data="{ sheetType: @js($activeSheet->sheet_type ?? 'main') }"
                      class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
                    @csrf @method('PATCH')

                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <h3 class="text-base font-bold text-slate-900">{{ __('تعديل الرصيد الافتتاحي والدفتر') }}</h3>
                        <button type="button" @click="editSheetModal = false"
                                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-4 p-6">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم الدفتر (عربي)') }} <span class="text-rose-500">*</span></label>
                                <input type="text" name="title" value="{{ $activeSheet->title }}" required maxlength="150" class="dms-input">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم الدفتر (إنجليزي)') }}</label>
                                <input type="text" name="title_en" value="{{ $activeSheet->title_en }}" maxlength="150" dir="ltr" placeholder="Ledger title in English" class="dms-input">
                            </div>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('نوع الخزنة') }}</label>
                                <select name="sheet_type" x-model="sheetType" class="dms-select">
                                    <option value="main">{{ __('خزنة رئيسية') }}</option>
                                    <option value="sub">{{ __('خزنة فرعية') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('أمين الخزنة') }}</label>
                                <select name="custodian_user_id" class="dms-select"
                                        data-quick-add-url="{{ route('lookup.quick_user') }}"
                                        data-quick-add-field="name"
                                        data-quick-add-label="{{ __('إضافة مستخدم جديد...') }}"
                                        data-quick-add-placeholder="{{ __('اكتب اسم المستخدم الجديد...') }}"
                                        data-quick-add-sync="dms_user">
                                    <option value="">{{ __('غير محدد') }}</option>
                                    @foreach ($users as $u)
                                        <option value="{{ $u->id }}" @selected($activeSheet->custodian_user_id === $u->id)>{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div x-show="sheetType === 'sub'">
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('تابعة للخزنة الرئيسية') }}</label>
                            <select name="parent_sheet_id" class="dms-select">
                                <option value="">{{ __('اختر الخزنة الرئيسية...') }}</option>
                                @foreach ($mainSheets as $ms)
                                    @if ($ms->id !== $activeSheet->id)
                                        <option value="{{ $ms->id }}" @selected($activeSheet->parent_sheet_id === $ms->id)>{{ $ms->display_title }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الرصيد الافتتاحي') }} <span class="text-rose-500">*</span></label>
                                <input type="number" step="0.01" name="opening_balance" value="{{ $activeSheet->opening_balance }}" required class="dms-input tabular-nums">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('العملة') }} <span class="text-rose-500">*</span></label>
                                <input type="text" name="currency" value="{{ $activeSheet->currency }}" required maxlength="20" dir="ltr" class="dms-input">
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                        <button type="button" @click="editSheetModal = false"
                                class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
                        <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold shadow-sm">{{ __('حفظ التعديلات') }}</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- New Sheet Modal --}}
        <div x-show="newSheetModal" x-cloak @keydown.escape.window="newSheetModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
            <form method="POST" action="{{ route('treasury.sheets.store') }}"
                  @click.outside="newSheetModal = false"
                  x-data="{ sheetType: 'sub' }"
                  class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
                @csrf

                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">{{ __('إنشاء دفتر خزنة جديد') }}</h3>
                    <button type="button" @click="newSheetModal = false"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-4 p-6">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم الدفتر (عربي)') }} <span class="text-rose-500">*</span></label>
                            <input type="text" name="title" required maxlength="150" placeholder="{{ __('مثلاً: خزنة فرعية 1') }}" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم الدفتر (إنجليزي)') }}</label>
                            <input type="text" name="title_en" maxlength="150" dir="ltr" placeholder="Sub Treasury 1" class="dms-input">
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('نوع الخزنة') }}</label>
                            <select name="sheet_type" x-model="sheetType" class="dms-select">
                                <option value="main">{{ __('خزنة رئيسية') }}</option>
                                <option value="sub">{{ __('خزنة فرعية') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('أمين الخزنة') }}</label>
                            <select name="custodian_user_id" class="dms-select"
                                    data-quick-add-url="{{ route('lookup.quick_user') }}"
                                    data-quick-add-field="name"
                                    data-quick-add-label="{{ __('إضافة مستخدم جديد...') }}"
                                    data-quick-add-placeholder="{{ __('اكتب اسم المستخدم الجديد...') }}"
                                    data-quick-add-sync="dms_user">
                                <option value="">{{ __('غير محدد') }}</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div x-show="sheetType === 'sub'">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('تابعة للخزنة الرئيسية') }}</label>
                        <select name="parent_sheet_id" class="dms-select">
                            <option value="">{{ __('اختر الخزنة الرئيسية...') }}</option>
                            @foreach ($mainSheets as $ms)
                                <option value="{{ $ms->id }}">{{ $ms->display_title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الرصيد الافتتاحي') }} <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" name="opening_balance" value="0" required class="dms-input tabular-nums">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('العملة') }} <span class="text-rose-500">*</span></label>
                            <input type="text" name="currency" value="EGP" required maxlength="20" dir="ltr" class="dms-input">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                    <button type="button" @click="newSheetModal = false"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
                    <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold shadow-sm">{{ __('إنشاء') }}</button>
                </div>
            </form>
        </div>
    @endif
</div>

<script>
function dmsMultiFiles() {
    return {
        items: [],
        dragging: false,
        addFiles(fileList) {
            if (!fileList || !fileList.length) return;
            for (let i = 0; i < fileList.length; i++) {
                const f = fileList[i];
                const exists = this.items.some(x => x.name === f.name && x.size === f.size && x.lastModified === f.lastModified);
                if (!exists) this.items.push(f);
            }
            this.syncInput();
        },
        handleDrop(e) {
            this.dragging = false;
            this.addFiles(e.dataTransfer && e.dataTransfer.files);
        },
        removeAt(idx) {
            this.items.splice(idx, 1);
            this.syncInput();
        },
        syncInput() {
            if (!this.$refs.fileInput) return;
            const dt = new DataTransfer();
            this.items.forEach(f => dt.items.add(f));
            this.$refs.fileInput.files = dt.files;
        },
        formatSize(bytes) {
            if (!bytes) return '0 B';
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(2) + ' MB';
        }
    };
}
</script>

@include('partials.file-viewer')
@endsection
