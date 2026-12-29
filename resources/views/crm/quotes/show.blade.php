@extends('layouts.dms')
@section('title', $quote->quote_number)

@section('content')
@php
    $appName = \App\Models\Setting::appName();
    $logoUrl = \App\Models\Setting::logoUrl();
@endphp

<div x-data="{ treasuryModal: false }" class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ route('crm.quotes.index') }}"
           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            ← {{ __('رجوع لعروض الأسعار') }}
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @foreach (['sent' => __('تم الإرسال'), 'accepted' => __('اعتماد / قبول'), 'rejected' => __('رفض')] as $stKey => $stLabel)
                @if ($quote->status !== $stKey)
                    <form method="POST" action="{{ route('crm.quotes.status', $quote) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $stKey }}">
                        <button class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            {{ $stLabel }}
                        </button>
                    </form>
                @endif
            @endforeach

            @if (auth()->user()->canAccessTreasury() && !$quote->treasury_line_id)
                <button type="button" @click="treasuryModal = true"
                        class="h-9 rounded-lg bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700">
                    💰 {{ __('تحصيل بالخزنة') }}
                </button>
            @endif

            <button type="button" onclick="window.print()"
                    class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">
                🖨️ {{ __('طباعة / PDF') }}
            </button>
        </div>
    </div>

    {{-- Printable Proposal Document --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
            <div class="flex items-center gap-3">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $appName }}" class="h-12 w-12 rounded-xl object-contain">
                @endif
                <div>
                    <h1 class="text-xl font-bold text-slate-900">{{ $appName }}</h1>
                    <p class="text-xs text-slate-500">{{ \App\Models\Setting::read('company_address') }} {{ \App\Models\Setting::read('company_phone') }}</p>
                </div>
            </div>
            <div class="text-end">
                <div class="text-lg font-bold text-brand">{{ __('عرض سعر رسمي') }}</div>
                <div class="font-mono text-sm font-bold text-slate-800" dir="ltr">{{ $quote->quote_number }}</div>
                <div class="mt-1 text-xs text-slate-500">
                    {{ __('الحالة') }}: <strong>{{ __(\App\Models\CrmQuote::STATUSES[$quote->status] ?? $quote->status) }}</strong>
                </div>
            </div>
        </div>

        <div class="grid gap-4 border-b border-slate-200 py-5 text-xs sm:grid-cols-3">
            <div>
                <span class="text-slate-400">{{ __('موجه إلى العميل') }}:</span>
                <div class="mt-1 text-sm font-bold text-slate-900">{{ $quote->account?->display_name ?? '—' }}</div>
                <div class="text-slate-500">{{ $quote->account?->address }}</div>
                <div class="font-mono text-slate-500" dir="ltr">{{ $quote->account?->mobile ?: $quote->account?->phone }}</div>
            </div>
            <div>
                <span class="text-slate-400">{{ __('تاريخ الإصدار') }}:</span>
                <div class="mt-1 font-mono font-semibold" dir="ltr">{{ $quote->quote_date?->format('Y/m/d') }}</div>
                @if ($quote->valid_until)
                    <div class="text-slate-500">{{ __('صالح حتى') }}: <span class="font-mono" dir="ltr">{{ $quote->valid_until->format('Y/m/d') }}</span></div>
                @endif
            </div>
            <div>
                <span class="text-slate-400">{{ __('مسؤول المبيعات') }}:</span>
                <div class="mt-1 font-semibold">{{ $quote->owner?->name ?? '—' }}</div>
                @if ($quote->deal)
                    <div class="text-slate-500">{{ $quote->deal->title }}</div>
                @endif
            </div>
        </div>

        <div class="my-6 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-600">
                    <tr>
                        <th class="px-3 py-2.5 text-start">#</th>
                        <th class="px-3 py-2.5 text-start">{{ __('البند / الخدمة') }}</th>
                        <th class="px-3 py-2.5 text-start">{{ __('الكمية') }}</th>
                        <th class="px-3 py-2.5 text-start">{{ __('سعر الوحدة') }}</th>
                        <th class="px-3 py-2.5 text-start">{{ __('الخصم %') }}</th>
                        <th class="px-3 py-2.5 text-start">{{ __('الضريبة %') }}</th>
                        <th class="px-3 py-2.5 text-end">{{ __('الإجمالي') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($quote->items as $idx => $it)
                        <tr>
                            <td class="px-3 py-2.5 text-slate-400">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $it->item_name }}</td>
                            <td class="px-3 py-2.5 tabular-nums">{{ number_format($it->qty, 2, '.', '') }}</td>
                            <td class="px-3 py-2.5 tabular-nums">{{ number_format($it->unit_price, 2, '.', '') }}</td>
                            <td class="px-3 py-2.5 tabular-nums">{{ number_format($it->discount_pct, 1, '.', '') }}%</td>
                            <td class="px-3 py-2.5 tabular-nums">{{ number_format($it->tax_pct, 1, '.', '') }}%</td>
                            <td class="px-3 py-2.5 text-end font-bold tabular-nums">{{ number_format($it->line_total, 2, '.', '') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap justify-between gap-6 border-t border-slate-200 pt-5">
            <div class="max-w-md text-xs text-slate-600">
                @if ($quote->terms)
                    <div class="font-bold text-slate-800">{{ __('الشروط والأحكام') }}:</div>
                    <p class="mt-1">{{ $quote->terms }}</p>
                @endif
            </div>
            <div class="w-full max-w-xs space-y-2 text-xs">
                <div class="flex justify-between"><span>{{ __('الإجمالي الفرعي') }}</span><span class="tabular-nums">{{ number_format($quote->subtotal, 2, '.', '') }}</span></div>
                <div class="flex justify-between"><span>{{ __('الضريبة') }}</span><span class="tabular-nums">{{ number_format($quote->tax_amount, 2, '.', '') }}</span></div>
                @if ((float) $quote->discount_amount > 0)
                    <div class="flex justify-between text-rose-700"><span>{{ __('خصم إضافي') }}</span><span class="tabular-nums">-{{ number_format($quote->discount_amount, 2, '.', '') }}</span></div>
                @endif
                <div class="flex justify-between rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white">
                    <span>{{ __('الإجمالي النهائي') }}</span>
                    <span class="tabular-nums" dir="ltr">{{ number_format($quote->total_amount, 2, '.', '') }} {{ $quote->currency }}</span>
                </div>
            </div>
        </div>
    </div>

    @if (auth()->user()->canAccessTreasury() && !$quote->treasury_line_id)
        <div x-show="treasuryModal" x-cloak @keydown.escape.window="treasuryModal = false" @click.self="treasuryModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px] print:hidden">
            <form method="POST" action="{{ route('crm.quotes.treasury', $quote) }}" @click.stop
                  class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                @csrf
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">💰 {{ __('تحصيل عرض السعر بالخزنة') }}</h3>
                    <button type="button" @click="treasuryModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <div class="space-y-4 p-6">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('دفتر الخزنة') }} *</label>
                        <select name="treasury_sheet_id" required class="dms-select"
                                data-quick-add-url="{{ route('treasury.quick_sheet') }}"
                                data-quick-add-field="title"
                                data-quick-add-label="{{ __('إضافة خزنة جديدة...') }}"
                                data-quick-add-placeholder="{{ __('اسم الخزنة الجديدة...') }}"
                                data-quick-add-sync="treasury_sheet">
                            @foreach ($sheets as $sh)
                                <option value="{{ $sh->id }}">{{ $sh->display_title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('تاريخ التحصيل') }} *</label>
                        <input type="date" name="entry_date" value="{{ now()->toDateString() }}" required class="dms-input">
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                    <button type="button" @click="treasuryModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                    <button class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white">💰 {{ __('تأكيد التحصيل') }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
