@extends('layouts.dms')
@section('title', __('العُهد والتسويات'))

@section('content')
<div x-data="{
    issueModal: false,
    issueType: 'employee',
    issueSourceId: @js($sheets->first()?->id ?? ''),
    issueTargetId: @js($subSheets->first()?->id ?? ''),
    issueAmount: '',
    issuePurpose: '',
    settleCustody: null,
    settlePicker: false,
    openCustodiesList: @js($openCustodyOptions ?? []),
    settleType: 'expense',
    settleAmount: '',
    settleTargetSheetId: '',
    detailCustody: null,
    openIssue(type, sourceId, targetId, amount, purpose) {
        this.issueType = type || 'employee';
        this.issueSourceId = sourceId ? String(sourceId) : String(@js($sheets->first()?->id ?? ''));
        this.issueTargetId = targetId ? String(targetId) : String(@js($subSheets->first()?->id ?? ''));
        this.issueAmount = amount || '';
        this.issuePurpose = purpose || '';
        this.issueModal = true;
    },
    openSettle(payload, fromHeader = false) {
        this.settleCustody = payload;
        this.settlePicker = fromHeader;
        this.settleType = 'expense';
        this.settleAmount = payload.remaining;
        this.settleTargetSheetId = String(payload.source_sheet_id);
    },
    openQuickSettle() {
        if (this.openCustodiesList && this.openCustodiesList.length > 0) {
            this.openSettle(this.openCustodiesList[0], true);
        } else {
            this.openIssue('employee', @js($sheets->first()?->id), @js($subSheets->first()?->id), '', '');
        }
    },
    pickSettleCustody(id) {
        const found = (this.openCustodiesList || []).find(c => String(c.id) === String(id));
        if (found) {
            this.openSettle(found, true);
        }
    }
}">
    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-xl font-bold text-slate-900">{{ __('العُهد والتسويات') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ __('صرف العُهد من الخزنة الرئيسية أو الخزن الفرعية للخزن الفرعية والموظفين، ومتابعة التسويات الجزئية والرصيد المتبقي.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="openIssue('employee', @js($sheets->first()?->id), @js($subSheets->first()?->id), '', '')"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold shadow-sm whitespace-nowrap shrink-0">
                <span>+ {{ __('صرف عهدة جديدة') }}</span>
            </button>
            @if (($openCustodyOptions ?? collect())->isNotEmpty())
                <button type="button" @click="openQuickSettle()"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 whitespace-nowrap shrink-0">
                    <span>✓ {{ __('تسوية عهدة') }}</span>
                    <span class="rounded bg-emerald-200/80 px-1.5 py-0.5 text-[10px] font-bold tabular-nums">{{ $openCustodyOptions->count() }}</span>
                </button>
            @endif
            @if ($mainSheets->isNotEmpty() && $subSheets->isNotEmpty())
                <button type="button" @click="openIssue('sheet', @js($mainSheets->first()->id), @js($subSheets->first()->id), '', @js(__('تمويل خزنة فرعية')))"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 text-xs font-semibold text-amber-900 hover:bg-amber-100 whitespace-nowrap shrink-0">
                    <span>🔁 {{ __('تمويل خزنة فرعية') }}</span>
                </button>
            @endif
            <a href="{{ route('treasury.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <span>📒 {{ __('يومية الخزنة') }}</span>
            </a>
        </div>
    </div>

    {{-- KPI Summary Cards --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="flex items-center justify-between gap-2 text-xs font-medium text-slate-500">
                <span>{{ __('إجمالي العُهد الجارية') }}</span>
                <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 tabular-nums">{{ $kpis['active_count'] }}</span>
            </div>
            <div class="mt-1.5 text-lg font-bold text-slate-900 tabular-nums">{{ number_format($kpis['active_total'], 2) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('متبقي على الخزن الفرعية') }}</div>
            <div class="mt-1.5 text-lg font-bold text-sky-700 tabular-nums">{{ number_format($kpis['sub_treasuries_remaining'], 2) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('متبقي في ذمة الموظفين') }}</div>
            <div class="mt-1.5 text-lg font-bold text-rose-700 tabular-nums">{{ number_format($kpis['employees_remaining'], 2) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('إجمالي المُسوّى والمرتجع') }}</div>
            <div class="mt-1.5 text-lg font-bold text-emerald-700 tabular-nums">{{ number_format($kpis['settled_total'], 2) }}</div>
        </div>
    </div>

    {{-- Tabs & Filters --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3.5">
        <div class="flex flex-wrap items-center gap-1.5 rounded-lg bg-slate-100 p-1">
            <a href="{{ route('treasury.custodies.index', array_merge(request()->except('tab', 'page'), ['tab' => 'custodies'])) }}"
               class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $tab !== 'balances' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                🧾 {{ __('سجل العُهد') }}
            </a>
            <a href="{{ route('treasury.custodies.index', array_merge(request()->except('tab', 'page'), ['tab' => 'balances'])) }}"
               class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $tab === 'balances' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                📊 {{ __('أرصدة الموظفين والخزن الفرعية') }}
            </a>
        </div>

        <form method="GET" action="{{ route('treasury.custodies.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('بحث بالاسم، الكود، البيان...') }}"
                   class="dms-input h-9 w-48 text-xs">
            <select name="holder_type" class="dms-select h-9 w-auto min-w-[130px] text-xs">
                <option value="">{{ __('كل الجهات') }}</option>
                <option value="employee" @selected($holderTypeFilter === 'employee')>{{ __('عُهد الموظفين') }}</option>
                <option value="sheet" @selected($holderTypeFilter === 'sheet')>{{ __('عُهد الخزن الفرعية') }}</option>
            </select>
            @if ($tab !== 'balances')
                <select name="source_sheet_id" class="dms-select h-9 w-auto min-w-[150px] text-xs">
                    <option value="">{{ __('كل الخزن') }}</option>
                    @foreach ($sheets as $sh)
                        <option value="{{ $sh->id }}" @selected((string) $sheetFilter === (string) $sh->id)>{{ $sh->display_title }}</option>
                    @endforeach
                </select>
                <select name="status" class="dms-select h-9 w-auto min-w-[130px] text-xs">
                    <option value="">{{ __('كل الحالات') }}</option>
                    <option value="active" @selected($statusFilter === 'active')>{{ __('عليها متبقي') }}</option>
                    <option value="open" @selected($statusFilter === 'open')>{{ __('مفتوحة') }}</option>
                    <option value="partial" @selected($statusFilter === 'partial')>{{ __('مسوّاة جزئياً') }}</option>
                    <option value="settled" @selected($statusFilter === 'settled')>{{ __('مسوّاة بالكامل') }}</option>
                </select>
            @endif
            <button class="btn-brand h-9 rounded-lg px-3.5 text-xs font-semibold">{{ __('تصفية') }}</button>
            <a href="{{ route('treasury.custodies.index', ['tab' => $tab]) }}"
               class="inline-flex h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-600 hover:bg-slate-50">
                {{ __('إعادة ضبط') }}
            </a>
        </form>
    </div>

    @if ($tab === 'balances')
        {{-- Aggregated Balances Tab --}}
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full whitespace-nowrap text-xs">
                <thead class="border-b border-slate-200 bg-slate-50/90 text-[11px] font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">#</th>
                        <th class="px-4 py-3 text-start">{{ __('الجهة / المستلم') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('النوع') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('عدد العُهد') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('الجارية') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجمالي المنصرف له') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجمالي الفواتير المسوّاة') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجمالي المرتجع نقداً') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('الرصيد المتبقي عليه') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($balancesSummary as $row)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 text-slate-400 tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-bold text-slate-900">
                                <a href="{{ route('treasury.custodies.index', ['q' => $row->holder_name]) }}" class="hover:text-brand hover:underline">
                                    {{ $row->holder_name }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                @if ($row->holder_type === 'sheet')
                                    <span class="rounded bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700">{{ __('خزنة فرعية') }}</span>
                                @else
                                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">{{ __('موظف') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center tabular-nums text-slate-600">{{ $row->custodies_count }}</td>
                            <td class="px-4 py-3 text-center tabular-nums">
                                <span class="rounded px-1.5 py-0.5 text-[11px] font-bold {{ $row->open_count > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $row->open_count }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-end font-semibold text-slate-800 tabular-nums">{{ number_format($row->total_issued, 2) }}</td>
                            <td class="px-4 py-3 text-end font-semibold text-emerald-700 tabular-nums">{{ number_format($row->total_expenses, 2) }}</td>
                            <td class="px-4 py-3 text-end font-semibold text-sky-700 tabular-nums">{{ number_format($row->total_returned, 2) }}</td>
                            <td class="px-4 py-3 text-end font-bold tabular-nums {{ $row->remaining_balance > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ number_format($row->remaining_balance, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-12 text-center text-xs text-slate-400">{{ __('لا توجد عُهد مسجلة بعد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        {{-- Custodies Ledger Tab --}}
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full whitespace-nowrap text-xs">
                <thead class="border-b border-slate-200 bg-slate-50/90 text-[11px] font-semibold text-slate-500">
                    <tr>
                        <th class="px-3 py-3 text-start">{{ __('الكود') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('التاريخ') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('المستلم') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('من خزنة') }}</th>
                        <th class="px-3 py-3 text-start">{{ __('الغرض / البيان') }}</th>
                        <th class="px-3 py-3 text-end">{{ __('مبلغ العهدة') }}</th>
                        <th class="px-3 py-3 text-end">{{ __('تسوية فواتير') }}</th>
                        <th class="px-3 py-3 text-end">{{ __('مرتجع نقدي') }}</th>
                        <th class="px-3 py-3 text-end">{{ __('المتبقي عليه') }}</th>
                        <th class="px-3 py-3 text-center">{{ __('الحالة') }}</th>
                        <th class="px-3 py-3 text-end">{{ __('إجراءات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($custodies as $c)
                        @php
                            $settlementsPayload = $c->settlements->map(fn ($s) => [
                                'id'         => $s->id,
                                'date'       => $s->settlement_date?->format('Y-m-d'),
                                'type'       => $s->settlement_type,
                                'type_label' => __(\App\Models\TreasuryCustodySettlement::TYPES[$s->settlement_type] ?? $s->settlement_type),
                                'amount'     => number_format((float) $s->amount, 2),
                                'sheet'      => $s->targetSheet?->display_title,
                                'doc'        => $s->document_number,
                                'desc'       => $s->description,
                                'notes'      => $s->notes,
                                'att_name'   => $s->attachment_name,
                                'att_url'    => $s->attachment_path ? route('treasury.custodies.settlements.download', $s) : null,
                                'del_url'    => route('treasury.custodies.settlements.destroy', $s),
                                'creator'    => $s->creator?->name,
                            ])->values();

                            $settlePayload = [
                                'id'              => $c->id,
                                'code'            => $c->custody_code,
                                'holder'          => $c->display_holder_name,
                                'holder_type'     => $c->holder_type,
                                'source_sheet_id' => $c->source_sheet_id,
                                'source_sheet'    => $c->sourceSheet?->display_title,
                                'issued'          => number_format((float) $c->issued_amount, 2),
                                'settled'         => number_format((float) $c->settled_expenses_amount + (float) $c->returned_cash_amount, 2),
                                'remaining'       => round((float) $c->remaining_amount, 2),
                                'remaining_fmt'   => number_format((float) $c->remaining_amount, 2),
                                'action'          => route('treasury.custodies.settle', $c),
                            ];

                            $detailPayload = [
                                'code'         => $c->custody_code,
                                'holder'       => $c->display_holder_name,
                                'source_sheet' => $c->sourceSheet?->display_title,
                                'issued'       => number_format((float) $c->issued_amount, 2),
                                'expenses'     => number_format((float) $c->settled_expenses_amount, 2),
                                'returned'     => number_format((float) $c->returned_cash_amount, 2),
                                'remaining'    => number_format((float) $c->remaining_amount, 2),
                                'purpose'      => $c->purpose,
                                'notes'        => $c->notes,
                                'items'        => $settlementsPayload,
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2.5 font-mono font-bold text-slate-800">{{ $c->custody_code }}</td>
                            <td class="px-3 py-2.5 tabular-nums text-slate-600">{{ $c->issued_date?->format('Y-m-d') }}</td>
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $c->holder_type === 'sheet' ? 'bg-sky-50 text-sky-700' : 'bg-indigo-50 text-indigo-700' }}">
                                        {{ $c->holder_type === 'sheet' ? __('خزنة فرعية') : __('موظف') }}
                                    </span>
                                    <span class="font-semibold text-slate-900">{{ $c->display_holder_name }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="text-slate-700">{{ $c->sourceSheet?->display_title }}</span>
                                @if ($c->sourceSheet)
                                    <span class="ms-1 rounded px-1 py-0.5 text-[10px] {{ $c->sourceSheet->isSub() ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $c->sourceSheet->isSub() ? __('فرعية') : __('رئيسية') }}
                                    </span>
                                @endif
                            </td>
                            <td class="max-w-[200px] truncate px-3 py-2.5 text-slate-600" title="{{ $c->purpose }}">
                                {{ $c->purpose ?: '—' }}
                            </td>
                            <td class="px-3 py-2.5 text-end font-semibold text-slate-900 tabular-nums">{{ number_format((float) $c->issued_amount, 2) }}</td>
                            <td class="px-3 py-2.5 text-end font-semibold text-emerald-700 tabular-nums">{{ number_format((float) $c->settled_expenses_amount, 2) }}</td>
                            <td class="px-3 py-2.5 text-end font-semibold text-sky-700 tabular-nums">{{ number_format((float) $c->returned_cash_amount, 2) }}</td>
                            <td class="px-3 py-2.5 text-end font-bold tabular-nums {{ (float) $c->remaining_amount > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ number_format((float) $c->remaining_amount, 2) }}
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if ($c->status === 'settled')
                                    <span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700">{{ __('مسوّاة بالكامل') }}</span>
                                @elseif ($c->status === 'partial')
                                    <span class="inline-flex rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900">{{ __('مسوّاة جزئياً') }}</span>
                                @else
                                    <span class="inline-flex rounded-md bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700">{{ __('مفتوحة') }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ((float) $c->remaining_amount > 0)
                                        <button type="button" @click="openSettle(@js($settlePayload))"
                                                class="btn-brand rounded-md px-2.5 py-1 text-[11px] font-semibold">
                                            {{ __('تسوية / رد') }}
                                        </button>
                                    @endif
                                    @if ($c->holder_type === 'sheet' && (float) $c->settled_expenses_amount > 0 && $c->target_sheet_id)
                                        <button type="button"
                                                @click="openIssue('sheet', @js($c->source_sheet_id), @js($c->target_sheet_id), @js(round((float) $c->settled_expenses_amount, 2)), @js(__('استعاضة عهدة :code', ['code' => $c->custody_code])))"
                                                class="rounded-md border border-sky-200 bg-sky-50 px-2 py-1 text-[11px] font-semibold text-sky-800 hover:bg-sky-100">
                                            {{ __('استعاضة') }}
                                        </button>
                                    @endif
                                    <button type="button" @click="detailCustody = @js($detailPayload)"
                                            class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                        {{ __('التفاصيل') }} ({{ $c->settlements->count() }})
                                    </button>
                                    @if ($c->settlements->isEmpty())
                                        <form method="POST" action="{{ route('treasury.custodies.destroy', $c) }}"
                                              onsubmit="return confirm(@js(__('حذف هذه العهدة وقيدها في اليومية؟')))">
                                            @csrf @method('DELETE')
                                            <button class="rounded-md px-2 py-1 text-[11px] font-semibold text-red-600 hover:bg-red-50">{{ __('حذف') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-12 text-center text-xs text-slate-400">{{ __('لا توجد عُهد مطابقة حالياً.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $custodies->links() }}</div>
    @endif

    {{-- Issue Custody Modal --}}
    <div x-show="issueModal" x-cloak @keydown.escape.window="issueModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('treasury.custodies.store') }}"
              @click.outside="issueModal = false"
              x-data="{ empId: '', customName: '' }"
              class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <input type="hidden" name="holder_type" :value="issueType">

            <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">{{ __('صرف عهدة جديدة') }}</h3>
                <button type="button" @click="issueModal = false"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto p-6">
                <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
                    <button type="button" @click="issueType = 'employee'"
                            :class="issueType === 'employee' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'"
                            class="rounded-lg py-2 text-xs font-bold transition">
                        👤 {{ __('عهدة لموظف') }}
                    </button>
                    <button type="button" @click="issueType = 'sheet'"
                            :class="issueType === 'sheet' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'"
                            class="rounded-lg py-2 text-xs font-bold transition">
                        🏦 {{ __('عهدة لخزنة فرعية') }}
                    </button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الصرف من خزنة') }} <span class="text-rose-500">*</span></label>
                        <select name="source_sheet_id" x-model="issueSourceId" required class="dms-select">
                            @foreach ($sheets as $sh)
                                <option value="{{ $sh->id }}">{{ $sh->display_title }} ({{ $sh->typeLabel() }})</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-slate-400">{{ __('يمكن الصرف للموظف من خزنة رئيسية أو فرعية') }}</p>
                    </div>

                    <template x-if="issueType === 'sheet'">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الخزنة الفرعية المستلمة') }} <span class="text-rose-500">*</span></label>
                            <select name="target_sheet_id" x-model="issueTargetId" required class="dms-select">
                                <option value="">{{ __('اختر الخزنة الفرعية...') }}</option>
                                @foreach ($sheets as $sh)
                                    <option value="{{ $sh->id }}">{{ $sh->display_title }} ({{ $sh->typeLabel() }})</option>
                                @endforeach
                            </select>
                        </div>
                    </template>

                    <template x-if="issueType === 'employee'">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الموظف (من شؤون الموظفين)') }}</label>
                            <select name="employee_id" x-model="empId" class="dms-select">
                                <option value="">{{ __('— اختر موظفاً أو اكتب الاسم يدوياً —') }}</option>
                                @foreach ($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->display_name }} @if ($emp->employee_code) ({{ $emp->employee_code }}) @endif</option>
                                @endforeach
                            </select>
                        </div>
                    </template>
                </div>

                <div x-show="issueType === 'employee' && !empId" class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('أو مستخدم مسجل بالنظام') }}</label>
                        <select name="holder_user_id" class="dms-select">
                            <option value="">{{ __('اختياري') }}</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('أو اسم مستلم العهدة يدوياً') }}</label>
                        <input type="text" name="holder_name" x-model="customName" maxlength="150" placeholder="{{ __('اسم الموظف / المستلم') }}" class="dms-input">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('مبلغ العهدة') }} <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" x-model="issueAmount" required placeholder="0.00" class="dms-input tabular-nums">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('تاريخ الصرف') }} <span class="text-rose-500">*</span></label>
                        <input type="date" name="issued_date" value="{{ now()->format('Y-m-d') }}" required class="dms-input tabular-nums">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('موعد التسوية المتوقع') }}</label>
                        <input type="date" name="due_date" class="dms-input tabular-nums">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('رقم المستند / الإيصال') }}</label>
                        <input type="text" name="document_number" maxlength="150" placeholder="{{ __('اختياري (يولد تلقائياً)') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الغرض من العهدة') }}</label>
                        <input type="text" name="purpose" x-model="issuePurpose" maxlength="250" placeholder="{{ __('مثلاً: مصروفات تشغيل، مشتريات...') }}" class="dms-input">
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                    <input type="text" name="notes" maxlength="2000" placeholder="{{ __('اختياري') }}" class="dms-input">
                </div>
            </div>

            <div class="flex shrink-0 items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                <button type="button" @click="issueModal = false"
                        class="h-10 rounded-lg border border-slate-300 bg-white px-5 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-6 text-sm font-semibold shadow-sm">{{ __('صرف العهدة وتسجيل القيد') }}</button>
            </div>
        </form>
    </div>

    {{-- Settle / Return Modal --}}
    <template x-if="settleCustody">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
             @keydown.escape.window="settleCustody = null" @click.self="settleCustody = null">
            <form method="POST" :action="settleCustody.action" enctype="multipart/form-data"
                  class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                @csrf
                <input type="hidden" name="settlement_type" :value="settleType">

                <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ __('تسوية / رد عهدة:') }} <span class="font-mono text-brand" x-text="settleCustody.code"></span></h3>
                        <p class="mt-0.5 text-xs text-slate-500" x-text="settleCustody.holder"></p>
                    </div>
                    <button type="button" @click="settleCustody = null"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto p-6">
                    <div x-show="settlePicker && openCustodiesList.length > 0">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اختر العهدة المطلوب تسويتها') }}</label>
                        <select :value="settleCustody.id" @change="pickSettleCustody($event.target.value)" class="dms-select">
                            <template x-for="oc in openCustodiesList" :key="oc.id">
                                <option :value="oc.id" x-text="oc.code + ' — ' + oc.holder + ' (' + @js(__('المتبقي')) + ': ' + oc.remaining_fmt + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div class="grid grid-cols-3 gap-2 rounded-xl border border-amber-200 bg-amber-50/70 p-3 text-center text-xs">
                        <div>
                            <div class="text-slate-500">{{ __('مبلغ العهدة') }}</div>
                            <div class="mt-0.5 font-bold text-slate-900 tabular-nums" x-text="settleCustody.issued"></div>
                        </div>
                        <div>
                            <div class="text-slate-500">{{ __('سُوّي سابقاً') }}</div>
                            <div class="mt-0.5 font-bold text-emerald-700 tabular-nums" x-text="settleCustody.settled"></div>
                        </div>
                        <div>
                            <div class="text-slate-500">{{ __('المتبقي عليه') }}</div>
                            <div class="mt-0.5 font-bold text-rose-700 tabular-nums" x-text="settleCustody.remaining_fmt"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
                        <button type="button" @click="settleType = 'expense'"
                                :class="settleType === 'expense' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'"
                                class="rounded-lg py-2 text-xs font-bold transition">
                            🧾 {{ __('تسوية بفواتير / مصروف') }}
                        </button>
                        <button type="button" @click="settleType = 'cash_return'"
                                :class="settleType === 'cash_return' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'"
                                class="rounded-lg py-2 text-xs font-bold transition">
                            💵 {{ __('رد باقي نقدي للخزنة') }}
                        </button>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المبلغ') }} <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="0.01" :max="settleCustody.remaining" name="amount" x-model="settleAmount" required class="dms-input tabular-nums">
                            <p class="mt-1 text-[11px] text-slate-400">{{ __('يمكن إدخال مبلغ جزئي وسيظل الباقي على الرصيد') }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('تاريخ التسوية') }} <span class="text-rose-500">*</span></label>
                            <input type="date" name="settlement_date" value="{{ now()->format('Y-m-d') }}" required class="dms-input tabular-nums">
                        </div>
                    </div>

                    <div x-show="settleType === 'cash_return'">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الخزنة المستلمة للمبلغ المرتجع') }}</label>
                        <select name="target_sheet_id" x-model="settleTargetSheetId" class="dms-select">
                            @foreach ($sheets as $sh)
                                <option value="{{ $sh->id }}">{{ $sh->display_title }} ({{ $sh->typeLabel() }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('رقم الفاتورة / المستند') }}</label>
                            <input type="text" name="document_number" maxlength="150" placeholder="{{ __('اختياري') }}" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('بيان التسوية') }}</label>
                            <input type="text" name="description" maxlength="250" placeholder="{{ __('مثلاً: فواتير مشتريات، باقي كاش...') }}" class="dms-input">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('مرفق الفاتورة / الإيصال (اختياري)') }}</label>
                        <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp,.xlsx,.xls,.csv,.doc,.docx" class="block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                        <input type="text" name="notes" maxlength="2000" placeholder="{{ __('اختياري') }}" class="dms-input">
                    </div>
                </div>

                <div class="flex shrink-0 items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                    <button type="button" @click="settleCustody = null"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-5 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
                    <button class="btn-brand h-10 rounded-lg px-6 text-sm font-semibold shadow-sm">{{ __('حفظ التسوية') }}</button>
                </div>
            </form>
        </div>
    </template>

    {{-- Custody Settlement History Modal --}}
    <template x-if="detailCustody">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
             @keydown.escape.window="detailCustody = null" @click.self="detailCustody = null">
            <div class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ __('كشف حساب العهدة:') }} <span class="font-mono text-brand" x-text="detailCustody.code"></span></h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            <span x-text="detailCustody.holder"></span> · <span x-text="detailCustody.source_sheet"></span>
                        </p>
                    </div>
                    <button type="button" @click="detailCustody = null"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto p-6">
                    <div class="grid grid-cols-2 gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-center text-xs sm:grid-cols-4">
                        <div>
                            <div class="text-slate-500">{{ __('المنصرف') }}</div>
                            <div class="mt-0.5 font-bold text-slate-900 tabular-nums" x-text="detailCustody.issued"></div>
                        </div>
                        <div>
                            <div class="text-slate-500">{{ __('تسوية فواتير') }}</div>
                            <div class="mt-0.5 font-bold text-emerald-700 tabular-nums" x-text="detailCustody.expenses"></div>
                        </div>
                        <div>
                            <div class="text-slate-500">{{ __('مرتجع نقدي') }}</div>
                            <div class="mt-0.5 font-bold text-sky-700 tabular-nums" x-text="detailCustody.returned"></div>
                        </div>
                        <div>
                            <div class="text-slate-500">{{ __('المتبقي عليه') }}</div>
                            <div class="mt-0.5 font-bold text-rose-700 tabular-nums" x-text="detailCustody.remaining"></div>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                        <template x-for="item in detailCustody.items" :key="item.id">
                            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-xs">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-slate-800" x-text="item.type_label"></span>
                                        <span class="tabular-nums text-slate-400" x-text="item.date"></span>
                                        <template x-if="item.doc">
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-600" x-text="item.doc"></span>
                                        </template>
                                    </div>
                                    <p class="mt-0.5 text-slate-600" x-show="item.desc || item.sheet">
                                        <span x-text="item.desc || ''"></span>
                                        <template x-if="item.sheet">
                                            <span class="text-sky-700" x-text="' → ' + item.sheet"></span>
                                        </template>
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <span class="font-bold text-emerald-700 tabular-nums" x-text="item.amount"></span>
                                    <template x-if="item.att_url">
                                        <a :href="item.att_url" class="rounded border border-slate-200 px-2 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50" x-text="item.att_name"></a>
                                    </template>
                                    <form method="POST" :action="item.del_url" onsubmit="return confirm(@js(__('إلغاء حركة التسوية وإعادة المبلغ لرصيد العهدة؟')))">
                                        @csrf @method('DELETE')
                                        <button class="rounded px-2 py-0.5 text-[11px] font-semibold text-red-600 hover:bg-red-50">{{ __('إلغاء') }}</button>
                                    </form>
                                </div>
                            </div>
                        </template>
                        <div x-show="detailCustody.items.length === 0" class="px-4 py-8 text-center text-xs text-slate-400">
                            {{ __('لم يتم تسجيل أي تسويات على هذه العهدة بعد.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection
