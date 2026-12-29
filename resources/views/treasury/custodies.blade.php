@extends('layouts.dms')
@section('title', __('العُهد والتسويات'))

@section('content')
<div x-data="{
    issueModal: false,
    importModal: false,
    issueType: 'employee',
    issueSourceId: @js($sheets->first()?->id ?? ''),
    issueTargetId: @js($subSheets->first()?->id ?? ''),
    issueAmount: '',
    issuePurpose: '',
    issueSector: '',
    issueHeadUserId: '',
    issueHeadName: '',
    issueManagerUserIds: [],
    issueManagersText: '',
    sectorLeadersMap: @js($sectorLeadersMap ?? []),
    subSheetRoutingMap: @js($subSheetRoutingMap ?? []),
    usersMetaMap: @js($usersMetaMap ?? []),
    settleCustody: null,
    settlePicker: false,
    openCustodiesList: @js($openCustodyOptions ?? []),
    settleType: 'expense',
    settleAmount: '',
    settleTargetSheetId: '',
    detailCustody: null,
    applyRouting(r) {
        if (!r) return;
        this.issueSector = r.sector || '';
        this.issueHeadUserId = r.head_user_id ? String(r.head_user_id) : '';
        this.issueHeadName = r.head_name || '';
        this.issueManagerUserIds = Array.isArray(r.manager_user_ids) ? r.manager_user_ids.map(String) : [];
        this.issueManagersText = r.managers_text || '';
    },
    onTargetSheetChange() {
        const r = this.subSheetRoutingMap[String(this.issueTargetId)];
        if (r && (r.sector || r.head_name || r.managers_text)) {
            this.applyRouting(r);
        }
    },
    onSectorChange() {
        const key = (this.issueSector || '').trim().toLowerCase();
        const r = this.sectorLeadersMap[key];
        if (r) {
            this.issueHeadUserId = r.head_user_id ? String(r.head_user_id) : '';
            this.issueHeadName = r.head_name || '';
            this.issueManagerUserIds = Array.isArray(r.manager_user_ids) ? r.manager_user_ids.map(String) : [];
            this.issueManagersText = r.managers_text || '';
        }
    },
    get issueHeadMeta() {
        return this.issueHeadUserId ? (this.usersMetaMap[String(this.issueHeadUserId)] || null) : null;
    },
    onHeadUserChange() {
        const meta = this.issueHeadMeta;
        if (!meta) {
            this.issueHeadName = '';
            return;
        }
        this.issueHeadName = meta.label || meta.name || '';
        if (!this.issueSector && meta.sector) {
            this.issueSector = meta.sector;
        }
    },
    onHeadNameInput() {
        const val = (this.issueHeadName || '').trim().toLowerCase();
        if (!val) return;
        const match = Object.values(this.usersMetaMap || {}).find(u => (u.name || '').trim().toLowerCase() === val);
        if (match && match.title) {
            this.issueHeadUserId = String(match.id);
            this.issueHeadName = match.label;
            if (!this.issueSector && match.sector) {
                this.issueSector = match.sector;
            }
        }
    },
    openIssue(type, sourceId, targetId, amount, purpose) {
        this.issueType = type || 'employee';
        this.issueSourceId = sourceId ? String(sourceId) : String(@js($sheets->first()?->id ?? ''));
        this.issueTargetId = targetId ? String(targetId) : String(@js($subSheets->first()?->id ?? ''));
        this.issueAmount = amount || '';
        this.issuePurpose = purpose || '';
        this.issueSector = '';
        this.issueHeadUserId = '';
        this.issueHeadName = '';
        this.issueManagerUserIds = [];
        this.issueManagersText = '';
        if (this.issueType === 'sheet' && this.issueTargetId) {
            this.onTargetSheetChange();
        }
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
                {{ __('متابعة رصيد كل شخص معاه عهدة، والعُهد اللي اتسوّت واللي لسه مفتوحة.') }}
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
            <button type="button" @click="importModal = true"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                </svg>
                <span>{{ __('استيراد Excel') }}</span>
            </button>
            <a href="{{ route('treasury.custodies.export', request()->query()) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>{{ __('تصدير Excel') }}</span>
            </a>
            <a href="{{ route('treasury.custodies.template') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-600 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
                <span>{{ __('نموذج الاستيراد') }}</span>
            </a>
            <a href="{{ route('my_custodies.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3.5 text-xs font-semibold text-amber-900 hover:bg-amber-100 whitespace-nowrap shrink-0">
                <span>🙋 {{ __('عُهدي والاستلام') }}</span>
                @if (($kpis['my_pending_count'] ?? 0) > 0)
                    <span class="rounded-full bg-amber-600 px-1.5 py-0.5 text-[10px] font-bold text-white tabular-nums">{{ $kpis['my_pending_count'] }}</span>
                @endif
            </a>
            <a href="{{ route('treasury.custodies.responsible_report') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-sky-300 bg-sky-50 px-3.5 text-xs font-semibold text-sky-900 hover:bg-sky-100 whitespace-nowrap shrink-0">
                <span>📊 {{ __('تقرير مسؤول') }}</span>
            </a>
            <a href="{{ route('treasury.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                <span>📒 {{ __('يومية الخزنة') }}</span>
            </a>
        </div>
    </div>

    {{-- Simple 3 KPI Summary Cards --}}
    <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="flex items-center justify-between gap-2 text-xs font-medium text-slate-500">
                <span>{{ __('إجمالي العُهد اللي لسه مفتوحة') }}</span>
                <span class="rounded bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-700 tabular-nums">{{ $kpis['active_count'] }}</span>
            </div>
            <div class="mt-1.5 text-xl font-bold text-rose-700 tabular-nums">{{ number_format($kpis['active_total'], 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('أشخاص / جهات معاهم عُهد') }}</div>
            <div class="mt-1.5 text-xl font-bold text-slate-900 tabular-nums">{{ $kpis['holders_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="flex items-center justify-between gap-2 text-xs font-medium text-slate-500">
                <span>{{ __('إجمالي اللي اتسوّى واترد') }}</span>
                <span class="rounded bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700 tabular-nums">{{ $kpis['settled_count'] }}</span>
            </div>
            <div class="mt-1.5 text-xl font-bold text-emerald-700 tabular-nums">{{ number_format($kpis['settled_total'], 2, '.', '') }}</div>
        </div>
    </div>

    @if (($hasAcceptance ?? false) && ($kpis['pending_count'] ?? 0) > 0)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs text-amber-900">
            <span>
                ⏳ {{ __('توجد') }} <strong class="tabular-nums">{{ $kpis['pending_count'] }}</strong> {{ __('عهدة مصروفة بانتظار قبول واستلام الموظف/الخزنة الفرعية.') }}
            </span>
            <a href="{{ route('treasury.custodies.index', ['tab' => 'all', 'acceptance' => 'pending']) }}"
               class="font-bold text-amber-900 underline hover:text-amber-950 whitespace-nowrap">
                {{ __('عرض المعلّقة') }} ←
            </a>
        </div>
    @endif

    {{-- Active Holders Quick Balance Strip --}}
    @if (!in_array($tab, ['balances', 'sectors'], true) && $activeHolders->isNotEmpty())
        <div class="mb-5 rounded-xl border border-slate-200 bg-white p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('رصيد كل شخص معاه عهدة حالياً') }}</h2>
                    <span class="rounded-md bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700 tabular-nums">{{ $activeHolders->count() }}</span>
                </div>
                <a href="{{ route('treasury.custodies.index', ['tab' => 'balances']) }}"
                   class="text-xs font-semibold text-brand hover:underline">
                    {{ __('عرض جدول الأرصدة بالكامل') }} ←
                </a>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($activeHolders->take(8) as $holder)
                    <div class="flex flex-col justify-between rounded-xl border border-slate-200 bg-slate-50/70 p-3 transition hover:border-slate-300">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('treasury.custodies.index', ['tab' => 'all', 'q' => $holder->holder_name]) }}"
                                   class="block truncate text-sm font-bold text-slate-900 hover:text-brand hover:underline"
                                   title="{{ $holder->holder_name }}">
                                    {{ $holder->holder_name }}
                                </a>
                                <span class="mt-0.5 inline-block text-[11px] text-slate-500">
                                    {{ $holder->holder_type === 'sheet' ? __('خزنة فرعية') : __('موظف') }} · {{ $holder->open_count }} {{ __('عهدة مفتوحة') }}
                                </span>
                                @if ($holder->sector_head_name || $holder->sector)
                                    <div class="mt-1 truncate text-[10px] font-medium text-sky-700" title="{{ trim(($holder->sector ? $holder->sector . ' · ' : '') . ($holder->sector_head_name ?? '')) }}">
                                        {{ __('عن طريق:') }} {{ $holder->sector_head_name ?: $holder->sector }}
                                    </div>
                                @endif
                            </div>
                            @if ($holder->first_open)
                                <button type="button"
                                        @click="openSettle(@js($holder->first_open), {{ $holder->open_count > 1 ? 'true' : 'false' }})"
                                        class="btn-brand shrink-0 rounded-md px-2.5 py-1 text-[11px] font-semibold">
                                    {{ __('تسوية') }}
                                </button>
                            @endif
                        </div>
                        <div class="mt-3 flex items-baseline justify-between border-t border-slate-200/80 pt-2">
                            <span class="text-[11px] text-slate-500">{{ __('المتبقي عليه') }}</span>
                            <span class="text-base font-bold text-rose-700 tabular-nums">{{ number_format($holder->remaining_balance, 2, '.', '') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Simple 1-Click Tabs & Clean Search --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3">
        <div class="flex flex-wrap items-center gap-1 rounded-lg bg-slate-100 p-1">
            <a href="{{ route('treasury.custodies.index', array_merge(request()->except('tab', 'status', 'page'), ['tab' => 'all'])) }}"
               class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $tab === 'all' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                <span>📋 {{ __('الكل') }}</span>
                <span class="rounded bg-slate-200/80 px-1.5 py-0.2 text-[10px] font-bold text-slate-700 tabular-nums">{{ $tabCounts['all'] }}</span>
            </a>
            <a href="{{ route('treasury.custodies.index', array_merge(request()->except('tab', 'status', 'page'), ['tab' => 'open'])) }}"
               class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $tab === 'open' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                <span>⏳ {{ __('لسه ماتسوّتش') }}</span>
                <span class="rounded bg-amber-100 px-1.5 py-0.2 text-[10px] font-bold text-amber-800 tabular-nums">{{ $tabCounts['open'] }}</span>
            </a>
            <a href="{{ route('treasury.custodies.index', array_merge(request()->except('tab', 'status', 'page'), ['tab' => 'settled'])) }}"
               class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $tab === 'settled' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                <span>✅ {{ __('اتسوّت') }}</span>
                <span class="rounded bg-emerald-100 px-1.5 py-0.2 text-[10px] font-bold text-emerald-800 tabular-nums">{{ $tabCounts['settled'] }}</span>
            </a>
            <a href="{{ route('treasury.custodies.index', array_merge(request()->except('tab', 'status', 'page'), ['tab' => 'balances'])) }}"
               class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $tab === 'balances' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                <span>👤 {{ __('أرصدة الأشخاص') }}</span>
                <span class="rounded bg-slate-200/80 px-1.5 py-0.2 text-[10px] font-bold text-slate-700 tabular-nums">{{ $tabCounts['balances'] }}</span>
            </a>
            <a href="{{ route('treasury.custodies.index', array_merge(request()->except('tab', 'status', 'page'), ['tab' => 'sectors'])) }}"
               class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $tab === 'sectors' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                <span>🏛️ {{ __('المسؤولون') }}</span>
                <span class="rounded bg-sky-100 px-1.5 py-0.2 text-[10px] font-bold text-sky-800 tabular-nums">{{ $tabCounts['sectors'] ?? 0 }}</span>
            </a>
        </div>

        <form method="GET" action="{{ route('treasury.custodies.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('ابحث بالاسم أو الكود أو المسؤول...') }}"
                   class="dms-input h-9 w-52 text-xs">
            @if ($tab !== 'sectors' && ($responsibleOptions ?? collect())->isNotEmpty())
                <select name="leader" class="dms-select h-9 w-auto min-w-[140px] text-xs">
                    <option value="">{{ __('كل المسؤولين') }}</option>
                    @foreach ($responsibleOptions as $respOpt)
                        <option value="{{ $respOpt }}" @selected($leaderFilter === $respOpt)>{{ $respOpt }}</option>
                    @endforeach
                </select>
            @endif
            @if ($tab !== 'sectors' && ($sectorOptions ?? collect())->isNotEmpty())
                <select name="sector" class="dms-select h-9 w-auto min-w-[130px] text-xs">
                    <option value="">{{ __('كل القطاعات') }}</option>
                    @foreach ($sectorOptions as $sOpt)
                        <option value="{{ $sOpt }}" @selected($sectorFilter === $sOpt)>{{ $sOpt }}</option>
                    @endforeach
                </select>
            @endif
            @if (!in_array($tab, ['balances', 'sectors'], true) && $sheets->count() > 1)
                <select name="source_sheet_id" class="dms-select h-9 w-auto min-w-[140px] text-xs">
                    <option value="">{{ __('كل الخزن') }}</option>
                    @foreach ($sheets as $sh)
                        <option value="{{ $sh->id }}" @selected((string) $sheetFilter === (string) $sh->id)>{{ $sh->display_title }}</option>
                    @endforeach
                </select>
            @endif
            @if (!in_array($tab, ['balances', 'sectors'], true) && ($hasAcceptance ?? false))
                <select name="acceptance" class="dms-select h-9 w-auto min-w-[140px] text-xs">
                    <option value="">{{ __('كل حالات الاستلام') }}</option>
                    <option value="pending" @selected(($acceptanceFilter ?? '') === 'pending')>{{ __('بانتظار الاستلام') }}</option>
                    <option value="accepted" @selected(($acceptanceFilter ?? '') === 'accepted')>{{ __('مقبولة ومستلمة') }}</option>
                    <option value="rejected" @selected(($acceptanceFilter ?? '') === 'rejected')>{{ __('مرفوضة') }}</option>
                </select>
            @endif
            <button class="btn-brand h-9 rounded-lg px-3.5 text-xs font-semibold">{{ __('بحث') }}</button>
            @if ($search !== '' || $sheetFilter || $sectorFilter !== '' || $leaderFilter !== '' || ($acceptanceFilter ?? '') !== '' || $holderTypeFilter !== '' || $statusFilter !== '')
                <a href="{{ route('treasury.custodies.index', ['tab' => $tab]) }}"
                   class="inline-flex h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-600 hover:bg-slate-50">
                    {{ __('مسح') }}
                </a>
            @endif
        </form>
    </div>

    @if ($tab === 'sectors')
        {{-- Single Responsible Person Summary Table --}}
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sky-200 bg-sky-50/70 px-4 py-2.5 text-xs text-sky-900">
            <span>{{ __('يعرض هذا الجدول إجمالي العُهد التي تمر عن طريق كل مسؤول (مثل: مدير الصيانة) مع زر لفتح تقريره الكامل.') }}</span>
            <a href="{{ route('treasury.settings.index') }}" class="font-bold text-sky-800 hover:underline whitespace-nowrap">
                {{ __('ضبط مسؤولي القطاعات') }} ←
            </a>
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full whitespace-nowrap text-xs">
                <thead class="border-b border-slate-200 bg-slate-50/90 text-[11px] font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('المسؤول') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('القطاع') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الخزن الفرعية') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('العُهد (مفتوحة / الكل)') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('المنصرف') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('المُسوّى') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('المتبقي') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sectorSummary as $sec)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 font-bold text-sky-800">{{ $sec->head_name ?: __('غير محدد') }}</td>
                            <td class="px-4 py-3 font-medium text-slate-700">{{ $sec->sector }}</td>
                            <td class="max-w-[220px] truncate px-4 py-3 text-slate-500" title="{{ $sec->sub_sheets_text }}">
                                {{ $sec->sub_sheets_text ?: '—' }}
                            </td>
                            <td class="px-4 py-3 text-center tabular-nums">
                                <span class="font-bold {{ $sec->open_count > 0 ? 'text-amber-700' : 'text-slate-400' }}">{{ $sec->open_count }}</span>
                                <span class="text-slate-400">/ {{ $sec->custodies_count }}</span>
                            </td>
                            <td class="px-4 py-3 text-end font-semibold text-slate-800 tabular-nums">{{ number_format($sec->total_issued, 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-semibold text-emerald-700 tabular-nums">{{ number_format($sec->total_settled, 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-bold tabular-nums {{ $sec->remaining_balance > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ number_format($sec->remaining_balance, 2, '.', '') }}
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('treasury.custodies.responsible_report', array_filter(['leader' => $sec->head_name, 'sector' => $sec->head_name ? null : $sec->sector_raw])) }}"
                                       class="btn-brand rounded-md px-2.5 py-1 text-[11px] font-semibold">
                                        📊 {{ __('تقرير') }}
                                    </a>
                                    <a href="{{ route('treasury.custodies.index', array_filter(['tab' => 'all', 'leader' => $sec->head_name, 'sector' => $sec->head_name ? null : $sec->sector_raw])) }}"
                                       class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                        {{ __('عرض العُهد') }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-xs text-slate-400">
                                {{ __('لا توجد عُهد مرتبطة بمسؤولين بعد.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif ($tab === 'balances')
        {{-- Person & Sub-Sheet Balances Table --}}
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full whitespace-nowrap text-xs">
                <thead class="border-b border-slate-200 bg-slate-50/90 text-[11px] font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">#</th>
                        <th class="px-4 py-3 text-start">{{ __('الشخص / الجهة') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('العُهد (مفتوحة / الكل)') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجمالي المنصرف له') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('اللي اتسوّى واترد') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('الرصيد المتبقي عليه') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('الحالة') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($balancesSummary as $row)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 text-slate-400 tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('treasury.custodies.index', ['tab' => 'all', 'q' => $row->holder_name]) }}" class="font-bold text-slate-900 hover:text-brand hover:underline">
                                    {{ $row->holder_name }}
                                </a>
                                <span class="ms-1.5 rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $row->holder_type === 'sheet' ? 'bg-sky-50 text-sky-700' : 'bg-indigo-50 text-indigo-700' }}">
                                    {{ $row->holder_type === 'sheet' ? __('خزنة فرعية') : __('موظف') }}
                                </span>
                                @if ($row->sector || $row->sector_head_name)
                                    <div class="mt-0.5 text-[10px] font-medium text-sky-700">
                                        {{ __('عن طريق:') }}
                                        {{ collect([$row->sector_head_name ? __('المسؤول:') . ' ' . $row->sector_head_name : null, $row->sector])->filter()->implode(' · ') }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center tabular-nums">
                                <span class="font-bold {{ $row->open_count > 0 ? 'text-amber-700' : 'text-slate-400' }}">{{ $row->open_count }}</span>
                                <span class="text-slate-400">/ {{ $row->custodies_count }}</span>
                            </td>
                            <td class="px-4 py-3 text-end font-semibold text-slate-800 tabular-nums">{{ number_format($row->total_issued, 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-semibold text-emerald-700 tabular-nums">{{ number_format($row->total_settled, 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end font-bold tabular-nums {{ $row->remaining_balance > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ number_format($row->remaining_balance, 2, '.', '') }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($row->remaining_balance > 0)
                                    <span class="inline-flex rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900">{{ __('عليه رصيد') }}</span>
                                @else
                                    <span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700">{{ __('خالص') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($row->first_open)
                                        <button type="button"
                                                @click="openSettle(@js($row->first_open), {{ $row->open_count > 1 ? 'true' : 'false' }})"
                                                class="btn-brand rounded-md px-2.5 py-1 text-[11px] font-semibold">
                                            {{ __('تسوية') }}
                                        </button>
                                    @endif
                                    <a href="{{ route('treasury.custodies.index', ['tab' => 'all', 'q' => $row->holder_name]) }}"
                                       class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                        {{ __('عُهده') }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-xs text-slate-400">{{ __('لا توجد عُهد مسجلة بعد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        {{-- Clean Open + Settled Custodies Table --}}
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full whitespace-nowrap text-xs">
                <thead class="border-b border-slate-200 bg-slate-50/90 text-[11px] font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('الشخص / الجهة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('من خزنة / البيان') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('مبلغ العهدة') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('المُسوّى') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('المتبقي عليه') }}</th>
                        <th class="px-4 py-3 text-center">{{ __('الحالة') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($custodies as $c)
                        @php
                            $settlementsPayload = $c->settlements->map(fn ($s) => [
                                'id'         => $s->id,
                                'date'       => $s->settlement_date?->format('Y/m/d'),
                                'type'       => $s->settlement_type,
                                'type_label' => __(\App\Models\TreasuryCustodySettlement::TYPES[$s->settlement_type] ?? $s->settlement_type),
                                'amount'     => number_format((float) $s->amount, 2, '.', ''),
                                'sheet'      => $s->targetSheet?->display_title,
                                'doc'        => $s->document_number,
                                'desc'       => $s->description,
                                'notes'      => $s->notes,
                                'att_name'   => $s->attachment_name,
                                'att_url'    => $s->attachment_path ? route('treasury.custodies.settlements.download', $s) : null,
                                'del_url'    => route('treasury.custodies.settlements.destroy', $s),
                                'creator'    => $s->creator?->name,
                            ])->values();

                            $settledCombined = (float) $c->settled_expenses_amount + (float) $c->returned_cash_amount;

                            $settlePayload = [
                                'id'              => $c->id,
                                'code'            => $c->custody_code,
                                'holder'          => $c->display_holder_name,
                                'holder_type'     => $c->holder_type,
                                'source_sheet_id' => $c->source_sheet_id,
                                'source_sheet'    => $c->sourceSheet?->display_title,
                                'issued'          => number_format((float) $c->issued_amount, 2, '.', ''),
                                'settled'         => number_format($settledCombined, 2, '.', ''),
                                'remaining'       => round((float) $c->remaining_amount, 2),
                                'remaining_fmt'   => number_format((float) $c->remaining_amount, 2, '.', ''),
                                'action'          => route('treasury.custodies.settle', $c),
                            ];

                            $detailPayload = [
                                'code'            => $c->custody_code,
                                'holder'          => $c->display_holder_name,
                                'source_sheet'    => $c->sourceSheet?->display_title,
                                'sector'          => $c->sector,
                                'sector_head'     => $c->display_sector_head_name,
                                'sector_managers' => $c->sector_managers_text,
                                'issued'          => number_format((float) $c->issued_amount, 2, '.', ''),
                                'expenses'        => number_format((float) $c->settled_expenses_amount, 2, '.', ''),
                                'returned'        => number_format((float) $c->returned_cash_amount, 2, '.', ''),
                                'remaining'       => number_format((float) $c->remaining_amount, 2, '.', ''),
                                'purpose'         => $c->purpose,
                                'notes'           => $c->notes,
                                'items'           => $settlementsPayload,
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/80 {{ $c->status === 'settled' ? 'bg-slate-50/30' : '' }}">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-slate-900">{{ $c->display_holder_name }}</span>
                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $c->holder_type === 'sheet' ? 'bg-sky-50 text-sky-700' : 'bg-indigo-50 text-indigo-700' }}">
                                        {{ $c->holder_type === 'sheet' ? __('خزنة فرعية') : __('موظف') }}
                                    </span>
                                </div>
                                @if ($c->hasSectorRouting())
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1 text-[10px] font-medium text-sky-700">
                                        @if ($c->sector)
                                            <span class="rounded bg-sky-50 px-1.5 py-0.2 text-sky-800">{{ $c->sector }}</span>
                                        @endif
                                        @if ($c->display_sector_head_name)
                                            <a href="{{ route('treasury.custodies.responsible_report', ['leader' => $c->display_sector_head_name]) }}" class="hover:underline">
                                                {{ __('المسؤول:') }} <strong>{{ $c->display_sector_head_name }}</strong>
                                            </a>
                                        @endif
                                    </div>
                                @endif
                                <div class="mt-0.5 text-[11px] text-slate-400 tabular-nums">
                                    <span class="font-mono">{{ $c->custody_code }}</span> · {{ $c->issued_date?->format('Y/m/d') }}
                                </div>
                            </td>
                            <td class="max-w-[240px] px-4 py-3">
                                <div class="truncate font-medium text-slate-700">{{ $c->sourceSheet?->display_title }}</div>
                                @if ($c->purpose)
                                    <div class="mt-0.5 truncate text-[11px] text-slate-400" title="{{ $c->purpose }}">{{ $c->purpose }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end font-semibold text-slate-900 tabular-nums">{{ number_format((float) $c->issued_amount, 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-end tabular-nums">
                                <div class="font-semibold text-emerald-700">{{ number_format($settledCombined, 2, '.', '') }}</div>
                                @if ((float) $c->settled_expenses_amount > 0 && (float) $c->returned_cash_amount > 0)
                                    <div class="text-[10px] text-slate-400">
                                        {{ __('فواتير') }}: {{ number_format((float) $c->settled_expenses_amount, 2, '.', '') }} · {{ __('نقدي') }}: {{ number_format((float) $c->returned_cash_amount, 2, '.', '') }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end font-bold tabular-nums {{ $c->isRejected() ? 'text-slate-400 line-through' : ((float) $c->remaining_amount > 0 ? 'text-rose-700' : 'text-emerald-700') }}">
                                {{ number_format((float) $c->remaining_amount, 2, '.', '') }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($c->isRejected())
                                    <span class="inline-flex rounded-md bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-800" title="{{ $c->rejection_reason }}">✕ {{ __('مرفوضة') }}</span>
                                    @if ($c->rejection_reason)
                                        <div class="mx-auto mt-0.5 max-w-[140px] truncate text-[10px] text-rose-600" title="{{ $c->rejection_reason }}">{{ $c->rejection_reason }}</div>
                                    @endif
                                @elseif (($hasAcceptance ?? false) && $c->isPendingAcceptance())
                                    <span class="inline-flex rounded-md bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">⏳ {{ __('بانتظار قبول الموظف') }}</span>
                                @elseif ($c->status === 'settled')
                                    <span class="inline-flex rounded-md bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">{{ __('اتسوّت') }}</span>
                                @elseif ($c->status === 'partial')
                                    <span class="inline-flex rounded-md bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">{{ __('مسوّاة جزئياً') }}</span>
                                @else
                                    <span class="inline-flex rounded-md bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">{{ __('لسه مفتوحة') }}</span>
                                @endif
                                @if (($hasAcceptance ?? false) && $c->isAccepted() && $c->accepted_at)
                                    <div class="mt-0.5 text-[10px] text-emerald-700/80" title="{{ $c->acceptedBy?->name }} — {{ $c->accepted_at->format('Y/m/d H:i') }}">✓ {{ __('مستلمة') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ((float) $c->remaining_amount > 0 && (!($hasAcceptance ?? false) || $c->isAccepted()))
                                        <button type="button" @click="openSettle(@js($settlePayload))"
                                                class="btn-brand rounded-md px-2.5 py-1 text-[11px] font-semibold">
                                            {{ __('تسوية') }}
                                        </button>
                                    @endif
                                    <button type="button" @click="detailCustody = @js($detailPayload)"
                                            class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                        {{ __('التفاصيل') }}@if ($c->settlements->count() > 0) ({{ $c->settlements->count() }})@endif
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
                            <td colspan="7" class="px-4 py-12 text-center text-xs text-slate-400">{{ __('لا توجد عُهد مطابقة حالياً.') }}</td>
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
              x-data="{ empId: '' }"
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
                    <button type="button" @click="issueType = 'sheet'; $nextTick(() => onTargetSheetChange())"
                            :class="issueType === 'sheet' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'"
                            class="rounded-lg py-2 text-xs font-bold transition">
                        🏦 {{ __('عهدة لخزنة فرعية') }}
                    </button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الصرف من خزنة') }} <span class="text-rose-500">*</span></label>
                        <select name="source_sheet_id" x-model="issueSourceId" required class="dms-select"
                                data-quick-add-url="{{ route('treasury.custodies.quick_sheet') }}"
                                data-quick-add-field="title"
                                data-quick-add-type-field="sheet_type"
                                data-quick-add-type-default="main"
                                data-quick-add-label="{{ __('إضافة خزنة جديدة...') }}"
                                data-quick-add-placeholder="{{ __('اسم الخزنة الجديدة...') }}"
                                data-quick-add-sync="custody_sheet">
                            @foreach ($sheets as $sh)
                                <option value="{{ $sh->id }}">{{ $sh->display_title }} ({{ $sh->typeLabel() }})</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-slate-400">{{ __('يمكن الصرف للموظف من خزنة رئيسية أو فرعية') }}</p>
                    </div>

                    <template x-if="issueType === 'sheet'">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الخزنة الفرعية المستلمة') }} <span class="text-rose-500">*</span></label>
                            <select name="target_sheet_id" x-model="issueTargetId" @change="onTargetSheetChange()" required class="dms-select"
                                    data-quick-add-url="{{ route('treasury.custodies.quick_sheet') }}"
                                    data-quick-add-field="title"
                                    data-quick-add-type-field="sheet_type"
                                    data-quick-add-type-default="sub"
                                    data-quick-add-label="{{ __('إضافة خزنة فرعية جديدة...') }}"
                                    data-quick-add-placeholder="{{ __('اسم الخزنة الفرعية...') }}"
                                    data-quick-add-sync="custody_sheet">
                                <option value="">{{ __('اختر الخزنة الفرعية...') }}</option>
                                @foreach ($sheets as $sh)
                                    <option value="{{ $sh->id }}">{{ $sh->display_title }} ({{ $sh->typeLabel() }})</option>
                                @endforeach
                            </select>
                        </div>
                    </template>

                    <template x-if="issueType === 'employee'">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الموظف') }}</label>
                            <select name="employee_id" x-model="empId" class="dms-select"
                                    data-quick-add-url="{{ route('treasury.custodies.quick_employee') }}"
                                    data-quick-add-field="name"
                                    data-quick-add-label="{{ __('إضافة موظف جديد...') }}"
                                    data-quick-add-placeholder="{{ __('اكتب اسم الموظف الجديد...') }}"
                                    data-quick-add-sync="custody_employee">
                                <option value="">{{ __('— اختر موظفاً أو اكتب الاسم يدوياً —') }}</option>
                                @foreach ($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->display_name }} @if ($emp->employee_code) ({{ $emp->employee_code }}) @endif</option>
                                @endforeach
                            </select>
                        </div>
                    </template>
                </div>

                <div x-show="issueType === 'sheet'" class="space-y-3 rounded-xl border border-sky-200 bg-sky-50/70 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-sky-900">👤 {{ __('المسؤول عن العهدة') }}</span>
                        <a href="{{ route('treasury.settings.index') }}" class="text-[11px] font-semibold text-sky-700 hover:underline">{{ __('ضبط المسؤولين') }}</a>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-700">{{ __('القطاع') }}</label>
                            <input type="text" name="sector" x-model="issueSector" @change="onSectorChange()" @input="onSectorChange()"
                                   list="custody-sector-list" maxlength="150"
                                   placeholder="{{ __('مثلاً: الصيانة') }}" class="dms-input h-9 bg-white text-xs">
                            <datalist id="custody-sector-list">
                                @foreach ($sectorOptions ?? [] as $sOpt)
                                    <option value="{{ $sOpt }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-700">{{ __('اختر من المستخدمين') }}</label>
                            <select name="sector_head_user_id" x-model="issueHeadUserId"
                                    @change="onHeadUserChange()"
                                    class="dms-select h-9 bg-white text-xs">
                                <option value="">{{ __('— يدوي / اختياري —') }}</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->display_label_with_title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-700">{{ __('المسؤول (اسم أو منصب)') }}</label>
                            <input type="text" name="sector_head_name" x-model="issueHeadName" @input="onHeadNameInput()" list="custody-responsible-list" maxlength="150"
                                   placeholder="{{ __('مثلاً: مدير الصيانة') }}" class="dms-input h-9 bg-white text-xs">
                            <datalist id="custody-responsible-list">
                                @foreach ($responsibleOptions ?? [] as $rOpt)
                                    <option value="{{ $rOpt }}"></option>
                                @endforeach
                                @foreach ($users as $u)
                                    <option value="{{ $u->display_label_with_title }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                        <template x-if="issueHeadMeta && issueHeadMeta.title">
                            <span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700 ring-1 ring-emerald-200">
                                ✓ {{ __('المنصب:') }} <span x-text="issueHeadMeta.title"></span>
                            </span>
                        </template>
                        <template x-if="issueHeadMeta && !issueHeadMeta.title">
                            <span class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 font-medium text-amber-800 ring-1 ring-amber-200">
                                {{ __('اكتب منصبه بالجانب (مثلاً: مدير الـ IT) وهيتحفظ له تلقائياً من هنا وطالع،') }}
                                @if (auth()->user()?->isAdmin() || auth()->user()?->hasPermission('admin.users'))
                                    <a :href="issueHeadMeta.edit_url" class="font-bold underline">{{ __('أو عدّل ملفه') }}</a>
                                @endif
                            </span>
                        </template>
                        <template x-if="!issueHeadMeta">
                            <span class="text-sky-900/70">
                                {{ __('عند اختيار مستخدم يظهر منصبه تلقائياً (مثلاً: أحمد — مدير الـ IT). يُضاف المسمى الوظيفي من:') }}
                                @if (auth()->user()?->isAdmin() || auth()->user()?->hasPermission('admin.users'))
                                    <a href="{{ route('admin.users.index') }}" class="font-semibold text-sky-800 underline">{{ __('المستخدمين ← تعديل المستخدم') }}</a>
                                @else
                                    <span class="font-semibold">{{ __('المستخدمين ← تعديل المستخدم') }}</span>
                                @endif
                                @if (auth()->user()?->canAccessHr())
                                    {{ __('أو من') }}
                                    <a href="{{ route('hr.employees.index') }}" class="font-semibold text-sky-800 underline">{{ __('الموارد البشرية ← الموظفين') }}</a>
                                @endif
                            </span>
                        </template>
                    </div>
                </div>

                <div x-show="issueType === 'employee' && !empId" class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('أو مستخدم مسجل بالنظام') }}</label>
                        <select name="holder_user_id" class="dms-select"
                                data-quick-add-url="{{ route('lookup.quick_user') }}"
                                data-quick-add-field="name"
                                data-quick-add-label="{{ __('إضافة مستخدم جديد...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم المستخدم الجديد...') }}"
                                data-quick-add-sync="dms_user">
                            <option value="">{{ __('اختياري') }}</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('أو اسم مستلم العهدة يدوياً') }}</label>
                        <input type="text" name="holder_name" maxlength="150" placeholder="{{ __('اسم الموظف / المستلم') }}" class="dms-input">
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
                        <select name="target_sheet_id" x-model="settleTargetSheetId" class="dms-select"
                                data-quick-add-url="{{ route('treasury.custodies.quick_sheet') }}"
                                data-quick-add-field="title"
                                data-quick-add-type-field="sheet_type"
                                data-quick-add-type-default="main"
                                data-quick-add-label="{{ __('إضافة خزنة جديدة...') }}"
                                data-quick-add-placeholder="{{ __('اسم الخزنة الجديدة...') }}"
                                data-quick-add-sync="custody_sheet">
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
                    <template x-if="detailCustody.sector || detailCustody.sector_head">
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sky-200 bg-sky-50/70 px-4 py-2.5 text-xs text-sky-900">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                                <template x-if="detailCustody.sector_head">
                                    <span><strong class="text-sky-700">{{ __('المسؤول:') }}</strong> <span x-text="detailCustody.sector_head"></span></span>
                                </template>
                                <template x-if="detailCustody.sector">
                                    <span><strong class="text-sky-700">{{ __('القطاع:') }}</strong> <span x-text="detailCustody.sector"></span></span>
                                </template>
                            </div>
                            <template x-if="detailCustody.sector_head">
                                <a :href="'{{ route('treasury.custodies.responsible_report') }}?leader=' + encodeURIComponent(detailCustody.sector_head)"
                                   class="rounded-md border border-sky-300 bg-white px-2.5 py-1 text-[11px] font-bold text-sky-800 hover:bg-sky-100">
                                    📊 {{ __('تقرير المسؤول') }}
                                </a>
                            </template>
                        </div>
                    </template>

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

    {{-- Excel Import Modal --}}
    <div x-show="importModal" x-cloak @keydown.escape.window="importModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('treasury.custodies.import') }}" enctype="multipart/form-data"
              @click.outside="importModal = false"
              x-data="{ fileName: '' }"
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
            @csrf

            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">{{ __('استيراد العُهد من Excel') }}</h3>
                <button type="button" @click="importModal = false"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>

            <div class="space-y-4 p-6">
                <p class="text-xs leading-5 text-slate-500">
                    {{ __('ارفع ملف .xlsx أو .csv يحتوي على أسماء المستلمين ومبالغ العُهد. أي موظف أو مستخدم جديد يتسجل تلقائياً في الموظفين والمستخدمين.') }}
                </p>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الخزنة الافتراضية للصرف') }}</label>
                    <select name="source_sheet_id" class="dms-select"
                            data-quick-add-url="{{ route('treasury.custodies.quick_sheet') }}"
                            data-quick-add-field="title"
                            data-quick-add-type-field="sheet_type"
                            data-quick-add-type-default="main"
                            data-quick-add-label="{{ __('إضافة خزنة جديدة...') }}"
                            data-quick-add-placeholder="{{ __('اسم الخزنة الجديدة...') }}"
                            data-quick-add-sync="custody_sheet">
                        @foreach ($sheets as $sh)
                            <option value="{{ $sh->id }}" @selected((string) $sheetFilter === (string) $sh->id)>{{ $sh->display_title }} ({{ $sh->typeLabel() }})</option>
                        @endforeach
                    </select>
                </div>

                <label class="flex h-10 cursor-pointer items-center justify-between gap-2 rounded-lg border border-dashed border-slate-300 bg-slate-50/70 px-3 text-xs transition hover:border-slate-400 hover:bg-slate-50">
                    <span class="font-semibold text-slate-700 whitespace-nowrap">{{ __('اختر ملفات') }}</span>
                    <span class="truncate text-slate-400" :class="fileName ? 'font-medium text-slate-700' : 'text-slate-400'"
                          x-text="fileName || @js(__('لم يتم اختيار ملفات'))"></span>
                    <input type="file" name="file" accept=".xlsx,.csv" required class="sr-only"
                           @change="fileName = $event.target.files[0]?.name || ''">
                </label>
            </div>

            <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                <a href="{{ route('treasury.custodies.template') }}" class="text-xs font-semibold text-brand hover:underline">{{ __('تحميل نموذج جاهز') }}</a>
                <div class="flex gap-2">
                    <button type="button" @click="importModal = false"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
                    <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold shadow-sm">{{ __('استيراد') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
