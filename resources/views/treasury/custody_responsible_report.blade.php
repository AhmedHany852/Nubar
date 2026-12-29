@extends('layouts.dms')
@section('title', __('تقرير عُهد المسؤول'))

@section('content')
<div class="space-y-5">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4 print:hidden">
        <div class="min-w-0">
            <h1 class="text-xl font-bold text-slate-900">
                {{ __('تقرير عُهد المسؤول') }}
                @if ($selectedLeader !== '')
                    <span class="text-brand">— {{ $selectedLeader }}</span>
                @endif
            </h1>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ __('تقرير تفصيلي بكل العُهد المصروفة عن طريق مسؤول محدد (مثل: مدير الصيانة) مع التسويات والمتبقي.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.print()"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <span>🖨️ {{ __('طباعة / PDF') }}</span>
            </button>
            <a href="{{ route('treasury.custodies.export', array_filter(['leader' => $selectedLeader, 'sector' => $sectorFilter, 'status' => $statusFilter !== 'all' ? $statusFilter : null, 'from' => $dateFrom, 'to' => $dateTo])) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 whitespace-nowrap shrink-0">
                <span>📥 {{ __('تصدير Excel') }}</span>
            </a>
            <a href="{{ route('treasury.custodies.index', ['tab' => 'sectors']) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <span>← {{ __('الرجوع للعُهد') }}</span>
            </a>
        </div>
    </div>

    {{-- Printable Report Title --}}
    <div class="hidden border-b-2 border-slate-900 pb-3 print:block">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-lg font-bold text-slate-900">
                    {{ __('تقرير عُهد المسؤول:') }} {{ $selectedLeader !== '' ? $selectedLeader : __('جميع المسؤولين') }}
                </h1>
                @if ($sectorFilter !== '' || $dateFrom !== '' || $dateTo !== '')
                    <p class="mt-0.5 text-xs text-slate-600">
                        @if ($sectorFilter !== '') {{ __('القطاع:') }} {{ $sectorFilter }} · @endif
                        @if ($dateFrom !== '') {{ __('من:') }} {{ $dateFrom }} · @endif
                        @if ($dateTo !== '') {{ __('إلى:') }} {{ $dateTo }} @endif
                    </p>
                @endif
            </div>
            <div class="text-end text-xs text-slate-500 tabular-nums">
                {{ __('تاريخ التقرير:') }} {{ now()->format('Y/m/d H:i') }}
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('treasury.custodies.responsible_report') }}"
          class="grid items-end gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-6 print:hidden">
        <div class="lg:col-span-2">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ __('المسؤول عن العهدة') }}</label>
            <input type="text" name="leader" value="{{ $selectedLeader }}" list="report-responsible-list"
                   placeholder="{{ __('اختر أو اكتب مثل: مدير الصيانة...') }}" class="dms-input h-9 text-xs">
            <datalist id="report-responsible-list">
                @foreach ($responsibleOptions as $opt)
                    <option value="{{ $opt }}"></option>
                @endforeach
            </datalist>
        </div>

        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ __('القطاع') }}</label>
            <select name="sector" class="dms-select h-9 text-xs">
                <option value="">{{ __('كل القطاعات') }}</option>
                @foreach ($sectorOptions as $sOpt)
                    <option value="{{ $sOpt }}" @selected($sectorFilter === $sOpt)>{{ $sOpt }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ __('الحالة') }}</label>
            <select name="status" class="dms-select h-9 text-xs">
                <option value="all" @selected($statusFilter === 'all')>{{ __('الكل') }}</option>
                <option value="open" @selected($statusFilter === 'open')>{{ __('مفتوحة فقط') }}</option>
                <option value="settled" @selected($statusFilter === 'settled')>{{ __('مسوّاة بالكامل') }}</option>
            </select>
        </div>

        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ __('من تاريخ') }}</label>
            <input type="date" name="from" value="{{ $dateFrom }}" class="dms-input h-9 text-xs tabular-nums">
        </div>

        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ __('إلى تاريخ') }}</label>
            <input type="date" name="to" value="{{ $dateTo }}" class="dms-input h-9 text-xs tabular-nums">
        </div>

        <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-6">
            <button class="btn-brand h-9 rounded-lg px-5 text-xs font-semibold">{{ __('عرض التقرير') }}</button>
            @if ($selectedLeader !== '' || $sectorFilter !== '' || $statusFilter !== 'all' || $dateFrom !== '' || $dateTo !== '')
                <a href="{{ route('treasury.custodies.responsible_report') }}"
                   class="inline-flex h-9 items-center rounded-lg border border-slate-200 px-3.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                    {{ __('مسح الفلاتر') }}
                </a>
            @endif
            @if ($responsibleOptions->isNotEmpty())
                <div class="ms-auto flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] text-slate-400">{{ __('وصول سريع:') }}</span>
                    @foreach ($responsibleOptions->take(6) as $quickName)
                        <a href="{{ route('treasury.custodies.responsible_report', ['leader' => $quickName]) }}"
                           class="rounded-md border px-2 py-1 text-[11px] font-semibold transition {{ $selectedLeader === $quickName ? 'border-sky-600 bg-sky-600 text-white' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                            {{ $quickName }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </form>

    {{-- Summary KPIs --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                <span>{{ __('إجمالي العُهد المنصرفة') }}</span>
                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-700 tabular-nums">{{ $kpis['count'] }}</span>
            </div>
            <div class="mt-1.5 text-xl font-bold text-slate-900 tabular-nums">{{ number_format($kpis['total_issued'], 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('المُسوّى بفواتير / مصروف') }}</div>
            <div class="mt-1.5 text-xl font-bold text-emerald-700 tabular-nums">{{ number_format($kpis['total_expenses'], 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('المردود نقداً للخزنة') }}</div>
            <div class="mt-1.5 text-xl font-bold text-sky-700 tabular-nums">{{ number_format($kpis['total_returned'], 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                <span>{{ __('المتبقي عليه') }}</span>
                <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[11px] font-bold text-amber-800 tabular-nums">{{ $kpis['open_count'] }} {{ __('مفتوحة') }}</span>
            </div>
            <div class="mt-1.5 text-xl font-bold tabular-nums {{ $kpis['total_remaining'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                {{ number_format($kpis['total_remaining'], 2, '.', '') }}
            </div>
        </div>
    </div>

    {{-- Summary by Sub-Treasury --}}
    @if ($bySubSheet->count() > 1)
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 px-4 py-2.5 text-xs font-bold text-slate-800">
                {{ __('توزيع العُهد حسب الخزنة الفرعية') }}
            </div>
            <table class="w-full whitespace-nowrap text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5 text-start">{{ __('الخزنة الفرعية / الجهة') }}</th>
                        <th class="px-4 py-2.5 text-center">{{ __('العُهد (مفتوحة / الكل)') }}</th>
                        <th class="px-4 py-2.5 text-end">{{ __('المنصرف') }}</th>
                        <th class="px-4 py-2.5 text-end">{{ __('المُسوّى') }}</th>
                        <th class="px-4 py-2.5 text-end">{{ __('المتبقي') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($bySubSheet as $row)
                        <tr>
                            <td class="px-4 py-2.5 font-bold text-slate-900">{{ $row->name }}</td>
                            <td class="px-4 py-2.5 text-center tabular-nums">
                                <span class="font-bold {{ $row->open > 0 ? 'text-amber-700' : 'text-slate-400' }}">{{ $row->open }}</span>
                                <span class="text-slate-400">/ {{ $row->count }}</span>
                            </td>
                            <td class="px-4 py-2.5 text-end font-semibold text-slate-800 tabular-nums">{{ number_format($row->issued, 2, '.', '') }}</td>
                            <td class="px-4 py-2.5 text-end font-semibold text-emerald-700 tabular-nums">{{ number_format($row->settled, 2, '.', '') }}</td>
                            <td class="px-4 py-2.5 text-end font-bold tabular-nums {{ $row->remaining > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ number_format($row->remaining, 2, '.', '') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Detailed Custodies Table --}}
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-100 px-4 py-3 text-xs font-bold text-slate-800">
            {{ __('تفاصيل العُهد والتسويات') }} ({{ $custodies->count() }})
        </div>
        <table class="w-full text-xs">
            <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold text-slate-500">
                <tr>
                    <th class="px-3 py-2.5 text-start">{{ __('الكود / التاريخ') }}</th>
                    <th class="px-3 py-2.5 text-start">{{ __('الخزنة الفرعية / المستلم') }}</th>
                    <th class="px-3 py-2.5 text-start">{{ __('المسؤول / القطاع') }}</th>
                    <th class="px-3 py-2.5 text-start">{{ __('الغرض / البيان') }}</th>
                    <th class="px-3 py-2.5 text-end">{{ __('المنصرف') }}</th>
                    <th class="px-3 py-2.5 text-end">{{ __('فواتير') }}</th>
                    <th class="px-3 py-2.5 text-end">{{ __('رد نقدي') }}</th>
                    <th class="px-3 py-2.5 text-end">{{ __('المتبقي') }}</th>
                    <th class="px-3 py-2.5 text-center">{{ __('الحالة') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($custodies as $c)
                    <tr class="align-top hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-3 py-2.5 tabular-nums">
                            <div class="font-mono font-bold text-slate-900">{{ $c->custody_code }}</div>
                            <div class="text-[11px] text-slate-400">{{ $c->issued_date?->format('Y/m/d') }}</div>
                        </td>
                        <td class="px-3 py-2.5">
                            <div class="font-bold text-slate-900">{{ $c->display_holder_name }}</div>
                            <div class="text-[11px] text-slate-400">{{ __('من:') }} {{ $c->sourceSheet?->display_title }}</div>
                        </td>
                        <td class="px-3 py-2.5">
                            <div class="font-semibold text-sky-800">{{ $c->display_sector_head_name ?: '—' }}</div>
                            @if ($c->sector)
                                <div class="text-[11px] text-slate-400">{{ $c->sector }}</div>
                            @endif
                        </td>
                        <td class="max-w-[240px] px-3 py-2.5 text-slate-700">
                            <div>{{ $c->purpose ?: '—' }}</div>
                            @if ($c->settlements->isNotEmpty())
                                <div class="mt-1.5 space-y-0.5 rounded bg-slate-50 p-1.5 text-[10px] text-slate-600">
                                    @foreach ($c->settlements as $s)
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="truncate">
                                                • {{ $s->settlement_date?->format('Y/m/d') }} — {{ __(\App\Models\TreasuryCustodySettlement::TYPES[$s->settlement_type] ?? $s->settlement_type) }}
                                                @if ($s->description) ({{ $s->description }}) @endif
                                            </span>
                                            <span class="shrink-0 font-bold text-emerald-700 tabular-nums">{{ number_format((float) $s->amount, 2, '.', '') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-end font-semibold text-slate-900 tabular-nums">{{ number_format((float) $c->issued_amount, 2, '.', '') }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-end font-semibold text-emerald-700 tabular-nums">{{ number_format((float) $c->settled_expenses_amount, 2, '.', '') }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-end font-semibold text-sky-700 tabular-nums">{{ number_format((float) $c->returned_cash_amount, 2, '.', '') }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-end font-bold tabular-nums {{ (float) $c->remaining_amount > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                            {{ number_format((float) $c->remaining_amount, 2, '.', '') }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-center">
                            @if ($c->status === 'settled')
                                <span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">{{ __('اتسوّت') }}</span>
                            @elseif ($c->status === 'partial')
                                <span class="inline-flex rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-900">{{ __('مسوّاة جزئياً') }}</span>
                            @else
                                <span class="inline-flex rounded-md bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700">{{ __('لسه مفتوحة') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-12 text-center text-xs text-slate-400">
                            {{ __('لا توجد عُهد مطابقة للمسؤول أو الفلاتر المحددة.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if ($custodies->isNotEmpty())
                <tfoot class="border-t-2 border-slate-200 bg-slate-50 font-bold text-slate-900">
                    <tr>
                        <td colspan="4" class="px-3 py-2.5 text-start">{{ __('الإجمالي') }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-end tabular-nums">{{ number_format($kpis['total_issued'], 2, '.', '') }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-end text-emerald-700 tabular-nums">{{ number_format($kpis['total_expenses'], 2, '.', '') }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-end text-sky-700 tabular-nums">{{ number_format($kpis['total_returned'], 2, '.', '') }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-end tabular-nums {{ $kpis['total_remaining'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ number_format($kpis['total_remaining'], 2, '.', '') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
