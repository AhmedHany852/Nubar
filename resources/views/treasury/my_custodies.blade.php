@extends('layouts.dms')
@section('title', __('عُهدي واستلام العُهد'))

@section('content')
<div x-data="{
    acceptTarget: null,
    rejectTarget: null,
    detailCustody: null,
    openAccept(payload) {
        this.acceptTarget = payload;
    },
    openReject(payload) {
        this.rejectTarget = payload;
    }
}">
    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-bold text-slate-900">🙋 {{ __('عُهدي واستلام العُهد') }}</h1>
                @if ($kpis['pending_count'] > 0)
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800 ring-1 ring-amber-300 tabular-nums">
                        {{ $kpis['pending_count'] }} {{ __('بانتظار استلامك') }}
                    </span>
                @endif
            </div>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ __('مرحباً') }} <strong class="text-slate-800">{{ $user->display_label_with_title }}</strong> —
                {{ __('هنا كل العُهد والخزن الفرعية اللي تخصك فقط. أي عهدة تتصرف من الخزنة الرئيسية لازم تقبلها وتستلمها بنفسك.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <button type="button" onclick="window.print()"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">
                🖨️ {{ __('طباعة') }}
            </button>
            @if ($user->hasPermission('treasury.custodies'))
                <a href="{{ route('treasury.custodies.index') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">
                    🧾 {{ __('إدارة كل العُهد') }}
                </a>
            @endif
            @if ($user->hasPermission('treasury.view'))
                <a href="{{ route('treasury.index') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">
                    📒 {{ __('يومية الخزنة') }}
                </a>
            @endif
        </div>
    </div>

    @if (!$hasAcceptance)
        <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-900">
            ⚠️ {{ __('ملاحظة: لتفعيل زري قبول ورفض العُهد، يرجى تشغيل الأمر') }} <code dir="ltr" class="rounded bg-white px-1.5 py-0.5 font-mono">php artisan migrate</code>.
        </div>
    @endif

    {{-- Personal KPI Cards --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-5">
        <div class="rounded-xl border {{ $kpis['pending_count'] > 0 ? 'border-amber-300 bg-amber-50/70' : 'border-slate-200 bg-white' }} px-4 py-3.5">
            <div class="flex items-center justify-between gap-2 text-xs font-medium {{ $kpis['pending_count'] > 0 ? 'text-amber-800' : 'text-slate-500' }}">
                <span>{{ __('بانتظار قبولي') }}</span>
                <span class="rounded bg-white px-1.5 py-0.5 text-[11px] font-bold tabular-nums">{{ $kpis['pending_count'] }}</span>
            </div>
            <div class="mt-1.5 text-lg font-bold {{ $kpis['pending_count'] > 0 ? 'text-amber-900' : 'text-slate-900' }} tabular-nums">
                {{ number_format($kpis['pending_total'], 2, '.', '') }}
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('عُهد نشطة في ذمتي') }}</div>
            <div class="mt-1.5 text-lg font-bold text-slate-900 tabular-nums">{{ $kpis['open_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('إجمالي العُهد المقبولة') }}</div>
            <div class="mt-1.5 text-lg font-bold text-sky-700 tabular-nums">{{ number_format($kpis['accepted_total'], 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('إجمالي المسوّى والمردود') }}</div>
            <div class="mt-1.5 text-lg font-bold text-emerald-700 tabular-nums">{{ number_format($kpis['settled_total'], 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5">
            <div class="text-xs font-medium text-slate-500">{{ __('المتبقي في ذمتي الآن') }}</div>
            <div class="mt-1.5 text-lg font-bold text-rose-700 tabular-nums">{{ number_format($kpis['remaining_total'], 2, '.', '') }}</div>
        </div>
    </div>

    {{-- My Sub-Treasuries Strip --}}
    @if ($mySubSheets->isNotEmpty())
        <div class="mb-5 rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="mb-3 text-sm font-bold text-slate-900">🏦 {{ __('الخزن الفرعية التابعة لك') }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($mySubSheets as $sh)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-bold text-slate-900">{{ $sh->display_title }}</div>
                                @if ($sh->sector)
                                    <div class="mt-0.5 text-[11px] text-slate-500">{{ __('القطاع:') }} {{ $sh->sector }}</div>
                                @endif
                            </div>
                            @if ($sh->my_pending_count > 0)
                                <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800 tabular-nums">
                                    {{ $sh->my_pending_count }} {{ __('معلقة') }}
                                </span>
                            @endif
                        </div>
                        <div class="mt-2 flex items-center justify-between border-t border-slate-200/70 pt-2 text-xs">
                            <span class="text-slate-500">{{ __('رصيد العُهد المفتوحة') }}</span>
                            <span class="font-bold text-rose-700 tabular-nums">{{ number_format($sh->my_open_balance, 2, '.', '') }} {{ $sh->currency }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Pending Action Cards (Highlighted Acceptance Inbox) --}}
    @if ($hasAcceptance && $pendingCustodies->isNotEmpty())
        <div class="mb-6 rounded-2xl border-2 border-amber-300 bg-amber-50/60 p-4 sm:p-5">
            <div class="mb-3.5 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-amber-950">⏳ {{ __('عُهد بانتظار قبولك واستلامك') }}</h2>
                    <p class="mt-0.5 text-xs text-amber-800">{{ __('لن تُحمّل أي عهدة على رصيدك أو خزنتك الفرعية إلا بعد الضغط على «قبول واستلام». وفي حالة الرفض يرجع القيد تلقائياً للخزنة الرئيسية.') }}</p>
                </div>
                <span class="rounded-full bg-amber-200 px-3 py-1 text-xs font-bold text-amber-950 tabular-nums">
                    {{ $pendingCustodies->count() }} {{ __('عهدة معلّقة') }}
                </span>
            </div>

            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($pendingCustodies as $pc)
                    @php
                        $actionPayload = [
                            'id'           => $pc->id,
                            'code'         => $pc->custody_code,
                            'holder'       => $pc->display_holder_name,
                            'source_sheet' => $pc->sourceSheet?->display_title,
                            'issued_date'  => $pc->issued_date?->format('Y/m/d'),
                            'amount_fmt'   => number_format((float) $pc->issued_amount, 2, '.', ''),
                            'currency'     => $pc->sourceSheet?->currency ?? 'EGP',
                            'purpose'      => $pc->purpose,
                            'sector'       => $pc->sector,
                            'head'         => $pc->display_sector_head_name,
                            'creator'      => $pc->creator?->name,
                            'accept_url'   => route('my_custodies.accept', $pc),
                            'reject_url'   => route('my_custodies.reject', $pc),
                        ];
                    @endphp
                    <div class="flex flex-col justify-between rounded-xl border border-amber-200 bg-white p-4 shadow-sm">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-bold text-slate-700">{{ $pc->custody_code }}</span>
                                        <span class="rounded bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-800">
                                            {{ $pc->holder_type === 'sheet' ? __('خزنة فرعية') : __('عهدة موظف') }}
                                        </span>
                                    </div>
                                    <div class="mt-1.5 text-sm font-bold text-slate-900">{{ $pc->display_holder_name }}</div>
                                    <div class="mt-0.5 text-xs text-slate-500">
                                        {{ __('من:') }} <strong class="text-slate-700">{{ $pc->sourceSheet?->display_title }}</strong>
                                        · {{ $pc->issued_date?->format('Y/m/d') }}
                                    </div>
                                </div>
                                <div class="text-end shrink-0">
                                    <div class="text-[11px] text-slate-400">{{ __('المبلغ') }}</div>
                                    <div class="text-lg font-extrabold text-amber-700 tabular-nums">{{ number_format((float) $pc->issued_amount, 2, '.', '') }}</div>
                                    <div class="text-[10px] font-semibold text-slate-400">{{ $pc->sourceSheet?->currency ?? 'EGP' }}</div>
                                </div>
                            </div>

                            <div class="mt-3 space-y-1 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                @if ($pc->purpose)
                                    <div><span class="font-semibold text-slate-700">{{ __('الغرض:') }}</span> {{ $pc->purpose }}</div>
                                @endif
                                @if ($pc->sector || $pc->display_sector_head_name)
                                    <div>
                                        @if ($pc->sector)
                                            <span class="font-semibold text-slate-700">{{ __('القطاع:') }}</span> {{ $pc->sector }}
                                        @endif
                                        @if ($pc->sector && $pc->display_sector_head_name) · @endif
                                        @if ($pc->display_sector_head_name)
                                            <span class="font-semibold text-slate-700">{{ __('المسؤول:') }}</span> {{ $pc->display_sector_head_name }}
                                        @endif
                                    </div>
                                @endif
                                @if ($pc->creator)
                                    <div><span class="font-semibold text-slate-700">{{ __('صرفها:') }}</span> {{ $pc->creator->name }}</div>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3.5 flex items-center gap-2 print:hidden">
                            <button type="button" @click="openAccept(@js($actionPayload))"
                                    class="flex-1 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 transition">
                                ✓ {{ __('قبول واستلام العهدة') }}
                            </button>
                            <button type="button" @click="openReject(@js($actionPayload))"
                                    class="rounded-lg border border-rose-300 bg-white px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-50 transition">
                                ✕ {{ __('رفض') }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Tabs --}}
    <div class="mb-4 flex flex-wrap items-center gap-1.5 border-b border-slate-200 pb-2 print:hidden">
        @php
            $tabs = [
                'pending'  => ['label' => __('بانتظار الاستلام'), 'count' => $counts['pending'], 'tone' => 'amber'],
                'open'     => ['label' => __('مقبولة ومفتوحة'), 'count' => $counts['open'], 'tone' => 'rose'],
                'settled'  => ['label' => __('مسوّاة بالكامل'), 'count' => $counts['settled'], 'tone' => 'emerald'],
                'rejected' => ['label' => __('مرفوضة'), 'count' => $counts['rejected'], 'tone' => 'slate'],
                'all'      => ['label' => __('الكل'), 'count' => $counts['all'], 'tone' => 'sky'],
            ];
        @endphp
        @foreach ($tabs as $key => $meta)
            <a href="{{ route('my_custodies.index', ['tab' => $key]) }}"
               class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $tab === $key ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                <span>{{ $meta['label'] }}</span>
                <span class="rounded px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">
                    {{ $meta['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- Custodies Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('الكود / التاريخ') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('العهدة / الخزنة الفرعية') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('من خزنة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('المبلغ') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('المسوّى') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('المتبقي') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('حالة الاستلام') }}</th>
                        <th class="px-4 py-3 text-end print:hidden">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($displayedCustodies as $c)
                        @php
                            $settledSum = (float) $c->settled_expenses_amount + (float) $c->returned_cash_amount;
                            $actionPayload = [
                                'id'           => $c->id,
                                'code'         => $c->custody_code,
                                'holder'       => $c->display_holder_name,
                                'source_sheet' => $c->sourceSheet?->display_title,
                                'issued_date'  => $c->issued_date?->format('Y/m/d'),
                                'amount_fmt'   => number_format((float) $c->issued_amount, 2, '.', ''),
                                'currency'     => $c->sourceSheet?->currency ?? 'EGP',
                                'purpose'      => $c->purpose,
                                'sector'       => $c->sector,
                                'head'         => $c->display_sector_head_name,
                                'creator'      => $c->creator?->name,
                                'accept_url'   => route('my_custodies.accept', $c),
                                'reject_url'   => route('my_custodies.reject', $c),
                            ];
                            $detailPayload = [
                                'code'             => $c->custody_code,
                                'holder'           => $c->display_holder_name,
                                'source_sheet'     => $c->sourceSheet?->display_title,
                                'sector'           => $c->sector,
                                'sector_head'      => $c->display_sector_head_name,
                                'issued_date'      => $c->issued_date?->format('Y/m/d'),
                                'purpose'          => $c->purpose,
                                'notes'            => $c->notes,
                                'issued'           => number_format((float) $c->issued_amount, 2, '.', ''),
                                'settled'          => number_format($settledSum, 2, '.', ''),
                                'remaining'        => number_format((float) $c->remaining_amount, 2, '.', ''),
                                'acceptance'       => $c->acceptance_status ?? 'accepted',
                                'accepted_by'      => $c->acceptedBy?->name,
                                'accepted_at'      => $c->accepted_at?->format('Y/m/d H:i'),
                                'rejected_by'      => $c->rejectedBy?->name,
                                'rejected_at'      => $c->rejected_at?->format('Y/m/d H:i'),
                                'rejection_reason' => $c->rejection_reason,
                                'settlements'      => $c->settlements->map(fn ($s) => [
                                    'date' => $s->settlement_date?->format('Y/m/d'),
                                    'type' => $s->settlement_type === 'cash_return' ? __('رد نقدي') : __('تسوية مصروف'),
                                    'amount' => number_format((float) $s->amount, 2, '.', ''),
                                    'desc' => $s->description ?: $s->notes,
                                    'doc' => $s->document_number,
                                ])->values()->all(),
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-mono font-bold text-slate-800">{{ $c->custody_code }}</div>
                                <div class="text-[11px] text-slate-400 tabular-nums">{{ $c->issued_date?->format('Y/m/d') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $c->display_holder_name }}</div>
                                @if ($c->purpose)
                                    <div class="mt-0.5 text-[11px] text-slate-500">{{ $c->purpose }}</div>
                                @endif
                                @if ($c->display_sector_head_name)
                                    <div class="mt-0.5 text-[11px] text-sky-700">{{ __('المسؤول:') }} {{ $c->display_sector_head_name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                <div>{{ $c->sourceSheet?->display_title }}</div>
                                @if ($c->creator)
                                    <div class="text-[10px] text-slate-400">{{ __('بواسطة:') }} {{ $c->creator->name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-bold text-slate-900 tabular-nums whitespace-nowrap">{{ number_format((float) $c->issued_amount, 2, '.', '') }}</td>
                            <td class="px-4 py-3 font-semibold text-emerald-700 tabular-nums whitespace-nowrap">{{ number_format($settledSum, 2, '.', '') }}</td>
                            <td class="px-4 py-3 font-bold {{ $c->isRejected() ? 'text-slate-400 line-through' : ((float) $c->remaining_amount > 0 ? 'text-rose-700' : 'text-emerald-700') }} tabular-nums whitespace-nowrap">
                                {{ number_format((float) $c->remaining_amount, 2, '.', '') }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($c->isPendingAcceptance())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 whitespace-nowrap">
                                        ⏳ {{ __('بانتظار قبولك') }}
                                    </span>
                                @elseif ($c->isRejected())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-800 whitespace-nowrap">
                                        ✕ {{ __('مرفوضة') }}
                                    </span>
                                    @if ($c->rejection_reason)
                                        <div class="mt-0.5 max-w-[200px] truncate text-[10px] text-rose-600" title="{{ $c->rejection_reason }}">{{ $c->rejection_reason }}</div>
                                    @endif
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 whitespace-nowrap">
                                        ✓ {{ __('مقبولة ومستلمة') }}
                                    </span>
                                    @if ($c->accepted_at)
                                        <div class="mt-0.5 text-[10px] text-slate-400 tabular-nums">{{ $c->accepted_at->format('Y/m/d H:i') }}</div>
                                    @endif
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end whitespace-nowrap print:hidden">
                                <div class="inline-flex items-center gap-1.5">
                                    @if ($hasAcceptance && $c->isPendingAcceptance())
                                        <button type="button" @click="openAccept(@js($actionPayload))"
                                                class="rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700">
                                            {{ __('قبول') }}
                                        </button>
                                        <button type="button" @click="openReject(@js($actionPayload))"
                                                class="rounded-md border border-rose-300 bg-white px-2 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-50">
                                            {{ __('رفض') }}
                                        </button>
                                    @endif
                                    <button type="button" @click="detailCustody = @js($detailPayload)"
                                            class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                        {{ __('التفاصيل') }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-xs text-slate-400">
                                {{ __('لا توجد عُهد في هذا القسم حالياً.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Accept Confirmation Modal --}}
    <template x-if="acceptTarget">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
             @keydown.escape.window="acceptTarget = null" @click.self="acceptTarget = null">
            <form method="POST" :action="acceptTarget.accept_url"
                  class="w-full max-w-md overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-2xl">
                @csrf
                <div class="border-b border-slate-100 bg-emerald-50/70 px-6 py-4">
                    <h3 class="text-base font-bold text-emerald-950">✓ {{ __('تأكيد قبول واستلام العهدة') }}</h3>
                    <p class="mt-0.5 text-xs text-emerald-800">
                        <span class="font-mono font-bold" x-text="acceptTarget.code"></span> ·
                        <span x-text="acceptTarget.holder"></span>
                    </p>
                </div>
                <div class="space-y-4 p-6">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center">
                        <div class="text-xs font-medium text-emerald-700">{{ __('المبلغ المستلم من') }} <span x-text="acceptTarget.source_sheet"></span></div>
                        <div class="mt-1 text-2xl font-extrabold text-emerald-900 tabular-nums">
                            <span x-text="acceptTarget.amount_fmt"></span> <span class="text-sm font-semibold" x-text="acceptTarget.currency"></span>
                        </div>
                    </div>
                    <p class="text-xs leading-5 text-slate-600">
                        {{ __('بضغطك على «تأكيد القبول والاستلام»، تقرّ باستلام هذا المبلغ في ذمتك/خزنتك الفرعية، وسيُسجّل اسمك وتاريخ الاستلام في سجل العهدة.') }}
                    </p>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ملاحظة الاستلام (اختياري)') }}</label>
                        <textarea name="accept_note" rows="2" maxlength="500" placeholder="{{ __('مثلاً: تم الاستلام نقداً بالكامل') }}" class="dms-input text-xs"></textarea>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                    <button type="button" @click="acceptTarget = null" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('إلغاء') }}</button>
                    <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">✓ {{ __('تأكيد القبول والاستلام') }}</button>
                </div>
            </form>
        </div>
    </template>

    {{-- Reject Modal --}}
    <template x-if="rejectTarget">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
             @keydown.escape.window="rejectTarget = null" @click.self="rejectTarget = null">
            <form method="POST" :action="rejectTarget.reject_url"
                  class="w-full max-w-md overflow-hidden rounded-2xl border border-rose-200 bg-white shadow-2xl">
                @csrf
                <div class="border-b border-slate-100 bg-rose-50/70 px-6 py-4">
                    <h3 class="text-base font-bold text-rose-950">✕ {{ __('رفض العهدة') }}</h3>
                    <p class="mt-0.5 text-xs text-rose-800">
                        <span class="font-mono font-bold" x-text="rejectTarget.code"></span> ·
                        <span x-text="rejectTarget.amount_fmt"></span> <span x-text="rejectTarget.currency"></span>
                    </p>
                </div>
                <div class="space-y-4 p-6">
                    <p class="text-xs leading-5 text-slate-600">
                        {{ __('عند الرفض لن تُسجّل العهدة عليك أو على خزنتك الفرعية، وسيتم عكس قيد الصرف تلقائياً في الخزنة الرئيسية وإبلاغ أمين الخزنة بالسبب.') }}
                    </p>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('سبب الرفض') }} <span class="text-rose-500">*</span></label>
                        <textarea name="rejection_reason" required rows="3" maxlength="1000"
                                  placeholder="{{ __('مثلاً: لم أستلم هذا المبلغ / المبلغ مختلف / العهدة ليست لخزنتي...') }}"
                                  class="dms-input text-xs"></textarea>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                    <button type="button" @click="rejectTarget = null" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('إلغاء') }}</button>
                    <button type="submit" class="rounded-lg bg-rose-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-rose-700">✕ {{ __('تأكيد الرفض') }}</button>
                </div>
            </form>
        </div>
    </template>

    {{-- Detail Modal --}}
    <template x-if="detailCustody">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
             @keydown.escape.window="detailCustody = null" @click.self="detailCustody = null">
            <div class="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex shrink-0 items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ __('تفاصيل العهدة:') }} <span class="font-mono text-brand" x-text="detailCustody.code"></span></h3>
                        <p class="mt-0.5 text-xs text-slate-500"><span x-text="detailCustody.holder"></span> · <span x-text="detailCustody.source_sheet"></span></p>
                    </div>
                    <button type="button" @click="detailCustody = null" class="rounded-lg px-2 py-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
                </div>
                <div class="flex-1 space-y-4 overflow-y-auto p-6 text-xs">
                    <div class="grid grid-cols-3 gap-3">
                        <div class="rounded-lg bg-slate-50 p-3 text-center">
                            <div class="text-slate-500">{{ __('المنصرف') }}</div>
                            <div class="mt-1 text-sm font-bold text-slate-900 tabular-nums" x-text="detailCustody.issued"></div>
                        </div>
                        <div class="rounded-lg bg-emerald-50 p-3 text-center">
                            <div class="text-emerald-700">{{ __('المسوّى') }}</div>
                            <div class="mt-1 text-sm font-bold text-emerald-800 tabular-nums" x-text="detailCustody.settled"></div>
                        </div>
                        <div class="rounded-lg bg-rose-50 p-3 text-center">
                            <div class="text-rose-700">{{ __('المتبقي') }}</div>
                            <div class="mt-1 text-sm font-bold text-rose-800 tabular-nums" x-text="detailCustody.remaining"></div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 space-y-1">
                        <div><strong>{{ __('حالة الاستلام:') }}</strong>
                            <span x-show="detailCustody.acceptance === 'pending'" class="font-bold text-amber-700">⏳ {{ __('بانتظار قبولك') }}</span>
                            <span x-show="detailCustody.acceptance === 'accepted'" class="font-bold text-emerald-700">✓ {{ __('مقبولة ومستلمة') }}
                                <span class="font-normal text-slate-500" x-show="detailCustody.accepted_by" x-text="'(' + detailCustody.accepted_by + ' — ' + (detailCustody.accepted_at || '') + ')'"></span>
                            </span>
                            <span x-show="detailCustody.acceptance === 'rejected'" class="font-bold text-rose-700">✕ {{ __('مرفوضة') }}
                                <span class="font-normal text-slate-500" x-show="detailCustody.rejected_by" x-text="'(' + detailCustody.rejected_by + ' — ' + (detailCustody.rejected_at || '') + ')'"></span>
                            </span>
                        </div>
                        <div x-show="detailCustody.rejection_reason" class="text-rose-700"><strong>{{ __('سبب الرفض:') }}</strong> <span x-text="detailCustody.rejection_reason"></span></div>
                        <div x-show="detailCustody.purpose"><strong>{{ __('الغرض:') }}</strong> <span x-text="detailCustody.purpose"></span></div>
                        <div x-show="detailCustody.sector_head"><strong>{{ __('المسؤول:') }}</strong> <span x-text="detailCustody.sector_head"></span></div>
                        <div x-show="detailCustody.notes" class="whitespace-pre-line"><strong>{{ __('ملاحظات:') }}</strong> <span x-text="detailCustody.notes"></span></div>
                    </div>

                    <div>
                        <h4 class="mb-2 font-bold text-slate-800">{{ __('سجل التسويات') }}</h4>
                        <template x-if="detailCustody.settlements.length === 0">
                            <div class="rounded-lg border border-dashed border-slate-200 p-4 text-center text-slate-400">{{ __('لا توجد تسويات مسجلة بعد.') }}</div>
                        </template>
                        <template x-if="detailCustody.settlements.length > 0">
                            <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                                <template x-for="(s, idx) in detailCustody.settlements" :key="idx">
                                    <div class="flex items-center justify-between gap-3 px-3 py-2.5">
                                        <div>
                                            <div class="font-semibold text-slate-800" x-text="s.type"></div>
                                            <div class="text-[11px] text-slate-500" x-text="(s.date || '') + (s.desc ? ' — ' + s.desc : '')"></div>
                                        </div>
                                        <div class="font-bold text-emerald-700 tabular-nums" x-text="s.amount"></div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection
