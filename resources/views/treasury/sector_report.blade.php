@extends('layouts.dms')
@section('title', __('تقارير القطاعات والفواتير'))

@section('content')
@php
    $currency = $activeCurrency ?? 'EGP';
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold text-slate-900">📊 {{ __('تقارير القطاعات والإيرادات') }}</h1>
                @if ($selectedSector)
                    <span class="rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-xs font-bold text-indigo-800">
                        {{ $selectedSector }}
                    </span>
                @endif
                @if ($selectedManagement)
                    <span class="rounded-md border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-800">
                        {{ $selectedManagement }}
                    </span>
                @endif
                @if ($selectedDepartment)
                    <span class="rounded-md border border-teal-200 bg-teal-50 px-2.5 py-0.5 text-xs font-bold text-teal-800">
                        {{ $selectedDepartment }}
                    </span>
                @endif
            </div>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('تقرير مالي مستقل لكل قطاع ولكل نشاط فرعي وبند إيراد (مثل: مبيعات، صيانة، بطاريات) مع تصنيف الفواتير المعتمدة وغير المعتمدة') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <a href="{{ route('treasury.index', array_filter(['sheet_id' => $sheetId, 'sector' => $selectedSector, 'management' => $selectedManagement, 'department' => $selectedDepartment, 'account_name_id' => $selectedAccountId, 'invoice_status' => $invoiceStatus])) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                📒 {{ __('يومية الخزنة') }}
            </a>
            <a href="{{ route('treasury.analytics', array_filter(['sheet_id' => $sheetId, 'sector' => $selectedSector, 'invoice_status' => $invoiceStatus])) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                📈 {{ __('إحصائيات الخزنة') }}
            </a>
            <a href="{{ route('treasury.excel.export', array_filter(['sheet_id' => $sheetId, 'sector' => $selectedSector, 'management' => $selectedManagement, 'department' => $selectedDepartment, 'account_name_id' => $selectedAccountId, 'invoice_status' => $invoiceStatus, 'date_from' => $dateFrom, 'date_to' => $dateTo])) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                📥 {{ __('تصدير Excel') }}
            </a>
            <button type="button" onclick="window.print()"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold shadow-sm">
                🖨️ {{ __('طباعة التقرير') }}
            </button>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('treasury.sector_report') }}"
          class="grid items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8 print:hidden">
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('القطاع') }}</label>
            <select name="sector" class="dms-select h-9 text-xs">
                <option value="">{{ __('كل القطاعات') }}</option>
                @foreach ($sectors as $sec)
                    <option value="{{ $sec }}" @selected($selectedSector === $sec)>{{ $sec }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('النشاط / الإدارة') }}</label>
            <select name="management" class="dms-select h-9 text-xs">
                <option value="">{{ __('كل الأنشطة') }}</option>
                @foreach ($managements as $mgmt)
                    <option value="{{ $mgmt }}" @selected($selectedManagement === $mgmt)>{{ $mgmt }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('القسم') }}</label>
            <select name="department" class="dms-select h-9 text-xs">
                <option value="">{{ __('كل الأقسام') }}</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept }}" @selected($selectedDepartment === $dept)>{{ $dept }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('اسم الحساب / البند') }}</label>
            <select name="account_name_id" class="dms-select h-9 text-xs">
                <option value="">{{ __('كل الحسابات') }}</option>
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->id }}" @selected($selectedAccountId === $acc->id)>{{ $acc->display_label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('الدفتر') }}</label>
            <select name="sheet_id" class="dms-select h-9 text-xs">
                <option value="">{{ __('كل الدفاتر') }}</option>
                @foreach ($sheets as $sh)
                    <option value="{{ $sh->id }}" @selected($sheetId === $sh->id)>{{ $sh->display_title }} ({{ $sh->currency }})</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('نوع الفاتورة') }}</label>
            <select name="invoice_status" class="dms-select h-9 text-xs">
                <option value="">{{ __('كل الفواتير') }}</option>
                <option value="approved" @selected($invoiceStatus === 'approved')>{{ __('فاتورة معتمدة') }}</option>
                <option value="unapproved" @selected($invoiceStatus === 'unapproved')>{{ __('فاتورة غير معتمدة') }}</option>
            </select>
        </div>

        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('من / إلى تاريخ') }}</label>
            <div class="grid grid-cols-2 gap-1.5">
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="dms-input h-9 px-2 text-[11px] tabular-nums" title="{{ __('من تاريخ') }}">
                <input type="date" name="date_to" value="{{ $dateTo }}" class="dms-input h-9 px-2 text-[11px] tabular-nums" title="{{ __('إلى تاريخ') }}">
            </div>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn-brand h-9 flex-1 rounded-lg px-4 text-xs font-semibold">{{ __('عرض التقرير') }}</button>
            <a href="{{ route('treasury.sector_report') }}"
               class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-600 hover:bg-slate-50">
                {{ __('إعادة ضبط') }}
            </a>
        </div>
    </form>

    {{-- Level 1 & Level 2 Quick Navigation Tabs --}}
    @if ($sectors->isNotEmpty() || $managements->isNotEmpty())
        <div class="space-y-2 print:hidden">
            @if ($sectors->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="me-1 text-[11px] font-bold text-slate-500">{{ __('القطاعات:') }}</span>
                    <a href="{{ route('treasury.sector_report', array_filter(['sheet_id' => $sheetId, 'invoice_status' => $invoiceStatus, 'date_from' => $dateFrom, 'date_to' => $dateTo])) }}"
                       class="inline-flex h-8 items-center rounded-lg border px-3 text-xs font-semibold transition {{ !$selectedSector ? 'btn-brand border-transparent shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                        {{ __('كل القطاعات') }}
                    </a>
                    @foreach ($sectors as $sec)
                        <a href="{{ route('treasury.sector_report', array_filter(['sector' => $sec, 'sheet_id' => $sheetId, 'invoice_status' => $invoiceStatus, 'date_from' => $dateFrom, 'date_to' => $dateTo])) }}"
                           class="inline-flex h-8 items-center rounded-lg border px-3 text-xs font-semibold transition {{ $selectedSector === $sec ? 'btn-brand border-transparent shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                            {{ $sec }}
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($managements->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="me-1 text-[11px] font-bold text-slate-500">
                        {{ $selectedSector ? __('أنشطة قطاع :sector:', ['sector' => $selectedSector]) : __('الأنشطة والإدارات:') }}
                    </span>
                    <a href="{{ route('treasury.sector_report', array_filter(['sector' => $selectedSector, 'sheet_id' => $sheetId, 'invoice_status' => $invoiceStatus, 'date_from' => $dateFrom, 'date_to' => $dateTo])) }}"
                       class="inline-flex h-7 items-center rounded-md border px-2.5 text-[11px] font-semibold transition {{ !$selectedManagement ? 'border-sky-600 bg-sky-600 text-white' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                        {{ __('كل الأنشطة') }}
                    </a>
                    @foreach ($managements as $mgmt)
                        <a href="{{ route('treasury.sector_report', array_filter(['sector' => $selectedSector, 'management' => $mgmt, 'sheet_id' => $sheetId, 'invoice_status' => $invoiceStatus, 'date_from' => $dateFrom, 'date_to' => $dateTo])) }}"
                           class="inline-flex h-7 items-center rounded-md border px-2.5 text-[11px] font-semibold transition {{ $selectedManagement === $mgmt ? 'border-sky-600 bg-sky-600 text-white' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                            {{ $mgmt }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('إجمالي الإيرادات (الوارد)') }}</div>
            <div class="mt-2 text-lg font-bold text-emerald-700 tabular-nums">{{ number_format($totals['total_in'], 2, '.', '') }} <span class="text-[11px] font-normal text-slate-400">{{ $currency }}</span></div>
            <div class="mt-1 text-[11px] text-slate-400">{{ number_format($totals['count'], 0, '.', '') }} {{ __('قيد') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('إجمالي المصروفات (المنصرف)') }}</div>
            <div class="mt-2 text-lg font-bold text-rose-700 tabular-nums">{{ number_format($totals['total_out'], 2, '.', '') }} <span class="text-[11px] font-normal text-slate-400">{{ $currency }}</span></div>
            <div class="mt-1 text-[11px] text-slate-400">{{ $selectedManagement ?: ($selectedSector ?: __('كل القطاعات')) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">{{ __('صافي الإيراد') }}</div>
            <div class="mt-2 text-lg font-bold tabular-nums {{ $totals['net'] >= 0 ? 'text-slate-900' : 'text-rose-700' }}">
                {{ number_format($totals['net'], 2, '.', '') }} <span class="text-[11px] font-normal text-slate-400">{{ $currency }}</span>
            </div>
            <div class="mt-1 text-[11px] text-slate-400">{{ __('الوارد - المنصرف') }}</div>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold text-emerald-800">
                <span>{{ __('الفواتير المعتمدة') }}</span>
                <span>✓</span>
            </div>
            <div class="mt-2 text-lg font-bold text-emerald-700 tabular-nums">{{ number_format($totals['approved_count'], 0, '.', '') }}</div>
            <div class="mt-1 text-[11px] text-emerald-700/80 tabular-nums">
                +{{ number_format($totals['approved_in'], 0, '.', '') }} / -{{ number_format($totals['approved_out'], 0, '.', '') }}
            </div>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold text-amber-800">
                <span>{{ __('الفواتير غير المعتمدة') }}</span>
                <span>⏳</span>
            </div>
            <div class="mt-2 text-lg font-bold text-amber-800 tabular-nums">{{ number_format($totals['unapproved_count'], 0, '.', '') }}</div>
            <div class="mt-1 text-[11px] text-amber-800/80 tabular-nums">
                +{{ number_format($totals['unapproved_in'], 0, '.', '') }} / -{{ number_format($totals['unapproved_out'], 0, '.', '') }}
            </div>
        </div>
    </div>

    {{-- Table 1: Per-Sector Summary --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
            <h2 class="text-sm font-bold text-slate-900">🏢 {{ __('ملخص كل قطاع على حدة') }}</h2>
            <span class="text-xs text-slate-400">{{ $sectorRows->count() }} {{ __('قطاع') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('القطاع') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('عدد القيود') }}</th>
                        <th class="px-4 py-3 text-end text-emerald-700">{{ __('معتمدة (وارد)') }}</th>
                        <th class="px-4 py-3 text-end text-emerald-700">{{ __('معتمدة (منصرف)') }}</th>
                        <th class="px-4 py-3 text-end text-amber-700">{{ __('غير معتمدة (وارد)') }}</th>
                        <th class="px-4 py-3 text-end text-amber-700">{{ __('غير معتمدة (منصرف)') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجمالي الوارد') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجمالي المنصرف') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('الصافي') }}</th>
                        <th class="px-4 py-3 text-end print:hidden">{{ __('تقرير منفرد') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sectorRows as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $row['sector'] }}</td>
                            <td class="px-4 py-3 text-center tabular-nums text-slate-600">{{ number_format($row['count'], 0, '.', '') }}</td>
                            <td class="px-4 py-3 text-end tabular-nums text-emerald-700">{{ number_format($row['approved_in'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end tabular-nums text-rose-700">{{ number_format($row['approved_out'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end tabular-nums text-amber-700">{{ number_format($row['unapproved_in'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end tabular-nums text-amber-800">{{ number_format($row['unapproved_out'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-semibold tabular-nums text-emerald-700">{{ number_format($row['total_in'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-semibold tabular-nums text-rose-700">{{ number_format($row['total_out'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-bold tabular-nums {{ $row['net'] >= 0 ? 'text-slate-900' : 'text-rose-700' }}">{{ number_format($row['net'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end print:hidden">
                                <a href="{{ route('treasury.sector_report', array_filter(['sector' => $row['sector'] === '—' ? null : $row['sector'], 'sheet_id' => $sheetId, 'invoice_status' => $invoiceStatus, 'date_from' => $dateFrom, 'date_to' => $dateTo])) }}"
                                   class="inline-flex rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-700 hover:bg-indigo-100">
                                    {{ __('عرض كشف القطاع') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-10 text-center text-sm text-slate-400">{{ __('لا توجد بيانات قطاعات في الفلتر المحدد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Table 2: Sub-Activity / Revenue Stream Breakdown per Sector (e.g. UPS -> Sales / Maintenance / Batteries) --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
            <div>
                <h2 class="text-sm font-bold text-slate-900">📌 {{ __('تفصيل كل نشاط / إيراد على حدة داخل القطاعات') }}</h2>
                <p class="text-[11px] text-slate-400">{{ __('يفصل كل نشاط أو إدارة داخل القطاع (مثل: مبيعات، صيانة، بطاريات) بإيراداته ومصروفاته وصافيه') }}</p>
            </div>
            <span class="text-xs text-slate-400">{{ $activityRows->count() }} {{ __('نشاط') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('القطاع') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('النشاط / الإدارة') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('عدد القيود') }}</th>
                        <th class="px-4 py-3 text-end text-emerald-700">{{ __('معتمدة (وارد)') }}</th>
                        <th class="px-4 py-3 text-end text-amber-700">{{ __('غير معتمدة (وارد)') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجمالي الإيراد (الوارد)') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجمالي المنصرف') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('الصافي') }}</th>
                        <th class="px-4 py-3 text-end print:hidden">{{ __('تقرير منفرد') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($activityRows as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-semibold text-slate-700">{{ $row['sector'] }}</td>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $row['management'] }}</td>
                            <td class="px-4 py-3 text-center tabular-nums text-slate-600">{{ number_format($row['count'], 0, '.', '') }}</td>
                            <td class="px-4 py-3 text-end tabular-nums text-emerald-700">{{ number_format($row['approved_in'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end tabular-nums text-amber-700">{{ number_format($row['unapproved_in'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-semibold tabular-nums text-emerald-700">{{ number_format($row['total_in'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-semibold tabular-nums text-rose-700">{{ number_format($row['total_out'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-bold tabular-nums {{ $row['net'] >= 0 ? 'text-slate-900' : 'text-rose-700' }}">{{ number_format($row['net'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end print:hidden">
                                <a href="{{ route('treasury.sector_report', array_filter(['sector' => $row['sector'] === '—' ? null : $row['sector'], 'management' => $row['management'] === '—' ? null : $row['management'], 'sheet_id' => $sheetId, 'invoice_status' => $invoiceStatus, 'date_from' => $dateFrom, 'date_to' => $dateTo])) }}"
                                   class="inline-flex rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-800 hover:bg-sky-100">
                                    {{ __('كشف النشاط') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-sm text-slate-400">{{ __('لا توجد أنشطة مسجلة في الفلتر المحدد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Table 3: Per-Account / Revenue Item Breakdown inside Sectors --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
            <div>
                <h2 class="text-sm font-bold text-slate-900">💳 {{ __('تفصيل كل بند حساب / إيراد داخل القطاع على حدة') }}</h2>
                <p class="text-[11px] text-slate-400">{{ __('يعرض إيرادات ومصروفات كل اسم حساب داخل كل قطاع منفرداً') }}</p>
            </div>
            <span class="text-xs text-slate-400">{{ $accountRows->count() }} {{ __('بند') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('القطاع') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('اسم الحساب / البند') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('عدد القيود') }}</th>
                        <th class="px-4 py-3 text-end text-emerald-700">{{ __('معتمدة (وارد)') }}</th>
                        <th class="px-4 py-3 text-end text-amber-700">{{ __('غير معتمدة (وارد)') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجمالي الوارد') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجمالي المنصرف') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('الصافي') }}</th>
                        <th class="px-4 py-3 text-end print:hidden">{{ __('تقرير منفرد') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($accountRows as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-semibold text-slate-700">{{ $row['sector'] }}</td>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $row['account_name'] }}</td>
                            <td class="px-4 py-3 text-center tabular-nums text-slate-600">{{ number_format($row['count'], 0, '.', '') }}</td>
                            <td class="px-4 py-3 text-end tabular-nums text-emerald-700">{{ number_format($row['approved_in'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end tabular-nums text-amber-700">{{ number_format($row['unapproved_in'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-semibold tabular-nums text-emerald-700">{{ number_format($row['total_in'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-semibold tabular-nums text-rose-700">{{ number_format($row['total_out'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-bold tabular-nums {{ $row['net'] >= 0 ? 'text-slate-900' : 'text-rose-700' }}">{{ number_format($row['net'], 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end print:hidden">
                                @if (!empty($row['account_name_id']))
                                    <a href="{{ route('treasury.sector_report', array_filter(['sector' => $row['sector'] === '—' ? null : $row['sector'], 'management' => $selectedManagement, 'account_name_id' => $row['account_name_id'], 'sheet_id' => $sheetId, 'invoice_status' => $invoiceStatus, 'date_from' => $dateFrom, 'date_to' => $dateTo])) }}"
                                       class="inline-flex rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                        {{ __('كشف البند') }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-sm text-slate-400">{{ __('لا توجد بيانات حسابات في الفلتر المحدد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Detailed Statement Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
            <h2 class="text-sm font-bold text-slate-900">
                📑 {{ $selectedSector ? __('كشف حركات قطاع:') . ' ' . $selectedSector . ($selectedManagement ? ' — ' . $selectedManagement : '') : __('تفاصيل حركات القطاعات') }}
            </h2>
            <span class="text-xs text-slate-400">{{ number_format($lines->total(), 0, '.', '') }} {{ __('قيد') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full whitespace-nowrap divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-500">
                    <tr>
                        <th class="px-3 py-3 text-start">{{ __('التاريخ') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('الدفتر') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('القطاع') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('النشاط / الإدارة') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('القسم') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('المستند') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('نوع الفاتورة') }}</th>
                        <th class="px-3 py-3 text-end">{{ __('الوارد') }}</th>
                        <th class="px-3 py-3 text-end">{{ __('المنصرف') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('اسم الحساب') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('طريقة الدفع') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('اسم المستقبل') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('ملاحظات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($lines as $line)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-3 py-2.5 tabular-nums text-slate-700">{{ $line->entry_date?->format('Y/m/d') }}</td>
                            <td class="px-3 py-2.5 text-slate-600">{{ $line->sheet?->display_title ?? '—' }}</td>
                            <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $line->sector ?: '—' }}</td>
                            <td class="px-3 py-2.5 font-medium text-sky-800">{{ $line->management ?: '—' }}</td>
                            <td class="px-3 py-2.5 text-slate-700">{{ $line->department ?: '—' }}</td>
                            <td class="px-3 py-2.5 text-slate-600">{{ $line->document_number ?: '—' }}</td>
                            <td class="px-3 py-2.5">
                                @if ($line->isApprovedInvoice())
                                    <span class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">✓ {{ __('معتمدة') }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800">⏳ {{ __('غير معتمدة') }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-end font-semibold text-emerald-700 tabular-nums">{{ number_format((float) $line->incoming_amount, 2, '.', '') }}</td>
                            <td class="px-3 py-2.5 text-end font-semibold text-rose-700 tabular-nums">{{ number_format((float) $line->outgoing_amount, 2, '.', '') }}</td>
                            <td class="px-3 py-2.5 text-slate-700">{{ $line->accountOption?->display_label ?? $line->account_name_label }}</td>
                            <td class="px-3 py-2.5 text-slate-700">{{ $line->paymentMethod?->display_label ?? $line->payment_method_label }}</td>
                            <td class="px-3 py-2.5 text-slate-700">{{ $line->receiver_name }}</td>
                            <td class="px-3 py-2.5 text-slate-500">{{ $line->notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="px-4 py-10 text-center text-sm text-slate-400">{{ __('لا توجد قيود مطابقة للفلتر المحدد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="print:hidden">{{ $lines->links() }}</div>
</div>
@endsection
