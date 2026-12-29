@extends('layouts.dms')
@section('title', $shipment->shipment_code . ' · ' . $shipment->title)

@section('content')
@php
    $localCur = $config['local_currency'];
    $goodsLocal = $shipment->goods_amount_local;
    $chargesLocal = $shipment->total_charges_local;
    $pay = $payment ?? $shipment->paymentSummary();
    $payBarColor = match ($pay['supplier_status']) {
        'paid'     => 'bg-emerald-500',
        'partial'  => 'bg-amber-500',
        'overpaid' => 'bg-sky-500',
        default    => 'bg-rose-400',
    };
@endphp
<div x-data="{
        editModal: false,
        treasuryCostId: null,
        costType: 'goods_payment',
        costCurrency: '{{ $shipment->currency }}',
        costRate: '{{ $shipment->exchange_rate }}',
        costDesc: '',
        costAmount: '',
        syncCost: false,
        onCostTypeChange() {
            if (this.costType === 'goods_payment') {
                this.costCurrency = '{{ $shipment->currency }}';
                this.costRate = '{{ $shipment->exchange_rate }}';
                this.syncCost = false;
            } else {
                this.costCurrency = '{{ $localCur }}';
                this.costRate = '1';
                this.syncCost = true;
            }
        },
        onCurrencyChange() {
            if (this.costCurrency === '{{ $localCur }}') {
                this.costRate = '1';
            } else if (this.costCurrency === '{{ $shipment->currency }}') {
                this.costRate = '{{ $shipment->exchange_rate }}';
            }
        },
        jumpToSupplierPayment(amount) {
            this.costType = 'goods_payment';
            this.costCurrency = '{{ $shipment->currency }}';
            this.costRate = '{{ $shipment->exchange_rate }}';
            this.syncCost = false;
            this.costDesc = '{{ __('دفعة للمورد') }} - {{ $shipment->shipment_code }}';
            this.costAmount = amount > 0 ? amount : '';
            const el = document.getElementById('import-cost-form');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => {
                    const inp = el.querySelector('input[name=amount_fx]');
                    if (inp) inp.focus();
                }, 350);
            }
        }
     }" class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('imports.shipments.index') }}" class="font-semibold text-slate-400 hover:text-slate-700">← {{ __('كل الشحنات') }}</a>
                <span class="font-mono font-bold text-slate-500">{{ $shipment->shipment_code }}</span>
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ \App\Models\ImportShipment::stageBadgeClass($shipment->stage) }}">
                    {{ __(\App\Models\ImportShipment::STAGES[$shipment->stage] ?? $shipment->stage) }}
                </span>
                @if ($shipment->is_delayed)
                    <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">⚠️ {{ __('تأخير عن موعد الوصول') }}</span>
                @endif
            </div>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">
                {{ \App\Models\ImportShipment::modeIcon($shipment->shipping_mode) }} {{ $shipment->title }}
            </h1>
            <p class="mt-0.5 text-xs text-slate-500">
                @if ($shipment->brand_name)
                    <span class="me-1 rounded bg-indigo-50 px-2 py-0.5 font-bold text-indigo-700">{{ $shipment->brand_name }}</span>
                @endif
                @if ($shipment->cargo_category)
                    <span class="me-1 rounded bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">{{ __(\App\Models\ImportShipment::CARGO_CATEGORIES[$shipment->cargo_category] ?? $shipment->cargo_category) }}</span>
                @endif
                @if ($shipment->supplier)
                    🌐 {{ __('المورد') }}: <strong class="text-slate-800">{{ $shipment->supplier->display_name }}</strong> ·
                @endif
                {{ __('المسؤول') }}: {{ $shipment->assignee?->name ?? '—' }}
                @if ($shipment->folder)
                    · <a href="{{ route('folders.show', $shipment->folder) }}" class="font-semibold text-brand hover:underline">📁 {{ $shipment->folder->display_name }}</a>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="editModal = true"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                ✏️ {{ __('تعديل بيانات وتكاليف الشحنة') }}
            </button>
            @if (auth()->user()->isAdmin() || (int) $shipment->created_by === (int) auth()->id())
                <form method="POST" action="{{ route('imports.shipments.destroy', $shipment) }}"
                      onsubmit="return confirm('{{ __('تأكيد حذف ملف الشحنة؟') }}')">
                    @csrf @method('DELETE')
                    <button class="inline-flex h-9 items-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                        🗑️ {{ __('حذف') }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Interactive Stage Stepper --}}
    <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
        <div class="flex flex-wrap gap-1.5">
            @foreach (\App\Models\ImportShipment::STAGES as $stKey => $stLabel)
                @php
                    $isCurrent = $shipment->stage === $stKey;
                    $btnClass = $isCurrent
                        ? ($stKey === 'received' ? 'bg-emerald-600 text-white' : ($stKey === 'cancelled' ? 'bg-rose-600 text-white' : 'btn-brand'))
                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200';
                @endphp
                <form method="POST" action="{{ route('imports.shipments.stage', $shipment) }}" class="min-w-[110px] flex-1">
                    @csrf @method('PATCH')
                    <input type="hidden" name="stage" value="{{ $stKey }}">
                    <button class="w-full rounded-lg px-2.5 py-2 text-center text-[11px] font-bold transition {{ $btnClass }}">
                        {{ __($stLabel) }}
                    </button>
                </form>
            @endforeach
        </div>
    </div>

    {{-- Top Cost KPI Summary --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('قيمة البضاعة') }} ({{ $shipment->currency }})</div>
            <div class="mt-1 text-xl font-bold text-slate-900 tabular-nums" dir="ltr">{{ number_format($shipment->goods_amount_fx, 2, '.', '') }}</div>
            <div class="text-[11px] text-slate-400" dir="ltr">Rate: {{ number_format($shipment->exchange_rate, 4, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('قيمة البضاعة بالمصري/المحلي') }}</div>
            <div class="mt-1 text-xl font-bold text-indigo-700 tabular-nums" dir="ltr">{{ number_format($goodsLocal, 2, '.', '') }} <span class="text-xs">{{ $localCur }}</span></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('مصاريف الشحن والجمارك') }}</div>
            <div class="mt-1 text-xl font-bold text-amber-700 tabular-nums" dir="ltr">{{ number_format($chargesLocal, 2, '.', '') }} <span class="text-xs">{{ $localCur }}</span></div>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4 shadow-sm">
            <div class="text-xs font-semibold text-emerald-800">{{ __('التكلفة الإجمالية (Landed Cost)') }}</div>
            <div class="mt-1 text-xl font-bold text-emerald-700 tabular-nums" dir="ltr">{{ number_format($shipment->landed_cost_local, 2, '.', '') }} <span class="text-xs">{{ $localCur }}</span></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between gap-1 text-xs text-slate-500">
                <span>{{ __('المتبقي للمورد') }}</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ \App\Models\ImportShipment::paymentStatusBadgeClass($pay['supplier_status']) }}">
                    {{ __(\App\Models\ImportShipment::PAYMENT_STATUSES[$pay['supplier_status']] ?? $pay['supplier_status']) }}
                </span>
            </div>
            <div class="mt-1 text-xl font-bold tabular-nums {{ $pay['remaining_supplier_fx'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}" dir="ltr">
                {{ number_format($pay['remaining_supplier_fx'], 2, '.', '') }} <span class="text-xs">{{ $pay['currency'] }}</span>
            </div>
            <div class="text-[11px] text-slate-500" dir="ltr">{{ __('سُدد') }}: {{ number_format($pay['paid_supplier_fx'], 2, '.', '') }} ({{ $pay['supplier_pct'] }}%)</div>
        </div>
    </div>

    {{-- Payment & Remaining Position Panel --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm font-bold text-slate-900">💳 {{ __('موقف السداد والمتبقي من الشحنة') }}</h2>
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ \App\Models\ImportShipment::paymentStatusBadgeClass($pay['supplier_status']) }}">
                    {{ __(\App\Models\ImportShipment::PAYMENT_STATUSES[$pay['supplier_status']] ?? $pay['supplier_status']) }} · {{ $pay['supplier_pct'] }}%
                </span>
                @if ($pay['overpaid_supplier_fx'] > 0)
                    <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold text-sky-700" dir="ltr">
                        +{{ number_format($pay['overpaid_supplier_fx'], 2, '.', '') }} {{ $pay['currency'] }}
                    </span>
                @endif
            </div>
            @if (auth()->user()->hasPermission('imports.costs'))
                <div class="flex flex-wrap items-center gap-2">
                    @if ($pay['remaining_supplier_fx'] > 0)
                        <button type="button" @click="jumpToSupplierPayment({{ json_encode($pay['remaining_supplier_fx']) }})"
                                class="btn-brand inline-flex h-8 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold">
                            ➕ {{ __('تسجيل دفعة / سداد للمورد') }}
                        </button>
                    @else
                        <button type="button" @click="jumpToSupplierPayment(0)"
                                class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            ➕ {{ __('تسجيل دفعة إضافية') }}
                        </button>
                    @endif
                </div>
            @endif
        </div>

        <div class="mt-4 grid gap-4 lg:grid-cols-3">
            {{-- Supplier / Goods FX --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <div class="flex items-center justify-between text-xs font-bold text-slate-800">
                    <span>🌐 {{ __('سداد قيمة البضاعة للمورد') }}</span>
                    <span class="font-mono text-[11px] text-slate-500" dir="ltr">{{ $pay['supplier_pct'] }}%</span>
                </div>
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full transition-all {{ $payBarColor }}" style="width: {{ $pay['supplier_pct'] }}%"></div>
                </div>
                <dl class="mt-3 space-y-1.5 text-xs">
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('إجمالي البضاعة') }}</dt><dd class="font-mono font-semibold" dir="ltr">{{ number_format($pay['goods_fx'], 2, '.', '') }} {{ $pay['currency'] }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('المسدد للمورد') }} ({{ $pay['supplier_payment_count'] }})</dt><dd class="font-mono font-bold text-emerald-700" dir="ltr">{{ number_format($pay['paid_supplier_fx'], 2, '.', '') }} {{ $pay['currency'] }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-1.5 font-bold">
                        <dt class="{{ $pay['remaining_supplier_fx'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ __('المتبقي للمورد') }}</dt>
                        <dd class="font-mono {{ $pay['remaining_supplier_fx'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}" dir="ltr">{{ number_format($pay['remaining_supplier_fx'], 2, '.', '') }} {{ $pay['currency'] }}</dd>
                    </div>
                </dl>
                @if ($pay['bank_count'] > 0)
                    <div class="mt-2.5 rounded-lg border border-indigo-200 bg-indigo-50/60 px-2.5 py-1.5 text-[11px] text-indigo-800">
                        🏦 {{ __('مستندات البنك المرتبطة') }} ({{ $pay['bank_count'] }}):
                        <span class="font-mono font-bold" dir="ltr">{{ number_format($pay['bank_covered_fx'], 2, '.', '') }} {{ $pay['currency'] }}</span>
                        @if ($pay['bank_settled_fx'] > 0)
                            · {{ __('مسوى/مظهر') }}: <span class="font-mono font-bold" dir="ltr">{{ number_format($pay['bank_settled_fx'], 2, '.', '') }}</span>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Shipping & Customs Charges --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <div class="flex items-center justify-between text-xs font-bold text-slate-800">
                    <span>⚓ {{ __('مصاريف الشحن والجمارك والتخليص') }}</span>
                    <span class="font-mono text-[11px] text-slate-500" dir="ltr">{{ $pay['charges_pct'] }}%</span>
                </div>
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-indigo-500 transition-all" style="width: {{ $pay['charges_pct'] }}%"></div>
                </div>
                <dl class="mt-3 space-y-1.5 text-xs">
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('إجمالي المصاريف المقدّرة/المسجلة') }}</dt><dd class="font-mono font-semibold" dir="ltr">{{ number_format($pay['charges_local'], 2, '.', '') }} {{ $localCur }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('المدفوع فعلياً من المصاريف') }}</dt><dd class="font-mono font-bold text-emerald-700" dir="ltr">{{ number_format($pay['paid_charges_local'], 2, '.', '') }} {{ $localCur }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-1.5 font-bold">
                        <dt class="{{ $pay['remaining_charges_local'] > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ __('المتبقي من المصاريف') }}</dt>
                        <dd class="font-mono {{ $pay['remaining_charges_local'] > 0 ? 'text-amber-700' : 'text-emerald-700' }}" dir="ltr">{{ number_format($pay['remaining_charges_local'], 2, '.', '') }} {{ $localCur }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Overall Landed Cost & Treasury --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <div class="flex items-center justify-between text-xs font-bold text-slate-800">
                    <span>💰 {{ __('الملخص المالي الكلي للشحنة') }}</span>
                    <span class="font-mono text-[11px] text-slate-500" dir="ltr">{{ $pay['overall_pct'] }}%</span>
                </div>
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $pay['overall_pct'] }}%"></div>
                </div>
                <dl class="mt-3 space-y-1.5 text-xs">
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('التكلفة الكلية (Landed Cost)') }}</dt><dd class="font-mono font-semibold" dir="ltr">{{ number_format($pay['landed_local'], 2, '.', '') }} {{ $localCur }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('إجمالي المسدد الفعلي') }}</dt><dd class="font-mono font-bold text-emerald-700" dir="ltr">{{ number_format($pay['paid_total_local'], 2, '.', '') }} {{ $localCur }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('مُرحّل ليومية الخزنة') }}</dt><dd class="font-mono font-semibold text-indigo-700" dir="ltr">{{ number_format($pay['posted_treasury_local'], 2, '.', '') }} {{ $localCur }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-1.5 font-bold">
                        <dt class="{{ $pay['remaining_total_local'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ __('إجمالي المتبقي') }}</dt>
                        <dd class="font-mono {{ $pay['remaining_total_local'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}" dir="ltr">{{ number_format($pay['remaining_total_local'], 2, '.', '') }} {{ $localCur }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Left Column: Logistics + Landed Cost Breakdown --}}
        <div class="space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">⚓ {{ __('بيانات الشحن والجمارك') }}</h2>
                <dl class="space-y-2 text-xs">
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('طريقة الشحن / Incoterm') }}</dt><dd class="font-semibold">{{ __(\App\Models\ImportShipment::MODES[$shipment->shipping_mode] ?? $shipment->shipping_mode) }} · {{ $shipment->incoterm ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('بلد / ميناء الشحن') }}</dt><dd>{{ $shipment->origin_country ?: '—' }} {{ $shipment->origin_port ? '· ' . $shipment->origin_port : '' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('ميناء الوصول') }}</dt><dd class="font-semibold">{{ $shipment->destination_port ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('الخط الملاحي / الناقل') }}</dt><dd>{{ $shipment->shipping_line ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('رقم البوليصة B/L') }}</dt><dd class="font-mono font-bold" dir="ltr">{{ $shipment->bl_number ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('رقم الحاوية / النوع') }}</dt><dd class="font-mono" dir="ltr">{{ $shipment->container_number ?: '—' }} {{ $shipment->container_type ? '(' . $shipment->container_type . ')' : '' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('رقم ACID') }}</dt><dd class="font-mono font-bold text-indigo-700" dir="ltr">{{ $shipment->acid_number ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('البيان الجمركي') }}</dt><dd class="font-mono" dir="ltr">{{ $shipment->customs_declaration_no ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('المخلص الجمركي') }}</dt><dd>{{ $shipment->customs_broker ?: '—' }}</dd></div>
                    <div class="border-t border-slate-100 pt-2 flex justify-between gap-2"><dt class="text-slate-400">{{ __('تاريخ الطلب') }}</dt><dd class="font-mono" dir="ltr">{{ $shipment->order_date?->format('Y/m/d') ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('تاريخ الشحن ETD') }}</dt><dd class="font-mono" dir="ltr">{{ $shipment->etd_date?->format('Y/m/d') ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('الوصول المتوقع ETA') }}</dt><dd class="font-mono {{ $shipment->is_delayed ? 'font-bold text-rose-700' : '' }}" dir="ltr">{{ $shipment->expected_arrival_date?->format('Y/m/d') ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('الوصول الفعلي') }}</dt><dd class="font-mono" dir="ltr">{{ $shipment->actual_arrival_date?->format('Y/m/d') ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('الإفراج / الاستلام') }}</dt><dd class="font-mono" dir="ltr">{{ $shipment->customs_release_date?->format('Y/m/d') ?? '—' }} / {{ $shipment->received_date?->format('Y/m/d') ?? '—' }}</dd></div>
                </dl>
                @if ($shipment->notes)
                    <p class="mt-3 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">{{ $shipment->notes }}</p>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🧮 {{ __('تفصيل التكلفة الإجمالية (Landed Cost)') }}</h2>
                <dl class="space-y-2 text-xs">
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('قيمة البضاعة') }}</dt><dd class="font-mono font-bold" dir="ltr">{{ number_format($goodsLocal, 2, '.', '') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('الشحن الدولي والنولون') }}</dt><dd class="font-mono" dir="ltr">{{ number_format($shipment->freight_amount_local, 2, '.', '') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('التأمين') }}</dt><dd class="font-mono" dir="ltr">{{ number_format($shipment->insurance_amount_local, 2, '.', '') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('الجمارك والضرائب') }}</dt><dd class="font-mono" dir="ltr">{{ number_format($shipment->customs_duty_amount, 2, '.', '') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('أتعاب التخليص والأرضيات') }}</dt><dd class="font-mono" dir="ltr">{{ number_format($shipment->clearance_fees_amount, 2, '.', '') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('النقل الداخلي') }}</dt><dd class="font-mono" dir="ltr">{{ number_format($shipment->inland_transport_amount, 2, '.', '') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('مصروفات أخرى') }}</dt><dd class="font-mono" dir="ltr">{{ number_format($shipment->other_costs_amount, 2, '.', '') }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-sm font-bold text-emerald-700">
                        <dt>{{ __('الإجمالي الكلي') }}</dt>
                        <dd class="font-mono" dir="ltr">{{ number_format($shipment->landed_cost_local, 2, '.', '') }} {{ $localCur }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Right Column: Items + Costs/Treasury + Attachments --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Items & Unit Cost --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900">📦 {{ __('أصناف الشحنة وتكلفة الوحدة الفعلية') }}</h2>
                    <span class="text-[11px] text-slate-400">{{ __('إضافة الأصناف تحسب إجمالي الفاتورة وتوزع التكاليف على كل وحدة تلقائياً') }}</span>
                </div>

                <form method="POST" action="{{ route('imports.shipments.items.store', $shipment) }}"
                      class="mb-4 grid gap-2 rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs sm:grid-cols-6">
                    @csrf
                    <input type="text" name="item_name" required placeholder="{{ __('اسم الصنف / البند *') }}" class="dms-input h-9 sm:col-span-2">
                    <input type="text" name="hs_code" placeholder="{{ __('البند الجمركي HS') }}" dir="ltr" class="dms-input h-9">
                    <input type="number" step="0.001" min="0.001" name="quantity" required placeholder="{{ __('الكمية *') }}" dir="ltr" class="dms-input h-9">
                    <input type="number" step="0.0001" min="0" name="unit_price_fx" required placeholder="{{ __('السعر بالعملة *') }}" dir="ltr" class="dms-input h-9">
                    <button class="btn-brand h-9 rounded-lg px-3 text-xs font-semibold">➕ {{ __('إضافة') }}</button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-3 py-2 text-start font-semibold">{{ __('الصنف / HS') }}</th>
                                <th class="px-3 py-2 text-end font-semibold">{{ __('الكمية') }}</th>
                                <th class="px-3 py-2 text-end font-semibold">{{ __('سعر الوحدة') }} ({{ $shipment->currency }})</th>
                                <th class="px-3 py-2 text-end font-semibold">{{ __('الإجمالي') }} ({{ $shipment->currency }})</th>
                                <th class="px-3 py-2 text-end font-semibold">{{ __('تكلفة الوحدة واصل') }} ({{ $localCur }})</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($shipment->items as $item)
                                <tr>
                                    <td class="px-3 py-2">
                                        <div class="font-bold text-slate-900">{{ $item->item_name }}</div>
                                        @if ($item->hs_code)
                                            <div class="font-mono text-[10px] text-slate-400">HS: {{ $item->hs_code }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-end font-mono" dir="ltr">{{ number_format($item->quantity, 2, '.', '') }} {{ $item->unit }}</td>
                                    <td class="px-3 py-2 text-end font-mono" dir="ltr">{{ number_format($item->unit_price_fx, 2, '.', '') }}</td>
                                    <td class="px-3 py-2 text-end font-mono font-semibold" dir="ltr">{{ number_format($item->total_fx, 2, '.', '') }}</td>
                                    <td class="px-3 py-2 text-end font-mono font-bold text-emerald-700" dir="ltr">{{ number_format($item->landedUnitCostLocal($shipment), 2, '.', '') }}</td>
                                    <td class="px-3 py-2 text-end">
                                        <form method="POST" action="{{ route('imports.shipments.items.destroy', [$shipment, $item]) }}">
                                            @csrf @method('DELETE')
                                            <button class="text-rose-600 hover:underline">✕</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-3 py-6 text-center text-slate-400">{{ __('لا توجد أصناف مسجلة بعد — يمكنك إضافتها لحساب تكلفة كل وحدة') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Costs & Treasury Ledger --}}
            @if (auth()->user()->hasPermission('imports.costs'))
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-3 text-sm font-bold text-slate-900">💰 {{ __('المدفوعات والمصاريف والترحيل للخزنة') }}</h2>

                    <form id="import-cost-form" method="POST" action="{{ route('imports.shipments.costs.store', $shipment) }}"
                          class="mb-4 space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-xs">
                        @csrf
                        <div class="grid gap-2 sm:grid-cols-5">
                            <select name="cost_type" x-model="costType" @change="onCostTypeChange()" class="dms-select h-9">
                                @foreach (\App\Models\ImportShipmentCost::COST_TYPES as $ck => $cl)
                                    <option value="{{ $ck }}">{{ __($cl) }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="description" x-model="costDesc" required placeholder="{{ __('البيان / اسم الجهة أو المخلص *') }}" class="dms-input h-9 sm:col-span-2">
                            <input type="number" step="0.01" min="0.01" name="amount_fx" x-model="costAmount" required placeholder="{{ __('المبلغ *') }}" dir="ltr" class="dms-input h-9">
                            <input type="date" name="cost_date" value="{{ now()->toDateString() }}" required class="dms-input h-9">
                        </div>
                        <div x-show="costType === 'goods_payment'" class="rounded-lg border border-indigo-200 bg-indigo-50/60 px-3 py-1.5 text-[11px] text-indigo-800">
                            💡 {{ __('سيتم خصم هذا المبلغ من رصيد المورد تلقائياً دون تكرار إضافته على قيمة البضاعة.') }}
                            <strong class="font-mono" dir="ltr">{{ __('المتبقي حالياً') }}: {{ number_format($pay['remaining_supplier_fx'], 2, '.', '') }} {{ $pay['currency'] }}</strong>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-500">{{ __('العملة') }}:</span>
                                    <select name="currency" x-model="costCurrency" @change="onCurrencyChange()" class="dms-select h-8 w-24" dir="ltr">
                                        @foreach (\App\Models\ImportShipment::CURRENCIES as $cur)
                                            <option value="{{ $cur }}">{{ $cur }}</option>
                                        @endforeach
                                    </select>
                                    <span class="text-slate-500">{{ __('الصرف') }}:</span>
                                    <input type="number" step="0.0001" min="0.0001" name="exchange_rate" x-model="costRate" dir="ltr" class="dms-input h-8 w-24">
                                </div>
                                <label x-show="costType !== 'goods_payment'" class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                                    <input type="checkbox" name="sync_to_shipment_cost" value="1" x-model="syncCost">
                                    <span>{{ __('إضافة تلقائياً لتكلفة الشحنة') }}</span>
                                </label>
                                @if (auth()->user()->canAccessTreasury() && $sheets->isNotEmpty())
                                    <label class="inline-flex items-center gap-1.5 font-semibold text-emerald-700">
                                        <input type="checkbox" name="post_to_treasury" value="1">
                                        <span>{{ __('ترحيل للخزنة:') }}</span>
                                    </label>
                                    <select name="treasury_sheet_id" class="dms-select h-8 w-auto min-w-[140px]">
                                        @foreach ($sheets as $sh)
                                            <option value="{{ $sh->id }}">{{ $sh->display_title }} ({{ $sh->currency }})</option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                            <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold" x-text="costType === 'goods_payment' ? '➕ {{ __('تسجيل دفعة للمورد') }}' : '➕ {{ __('تسجيل مصروف') }}'"></button>
                        </div>
                    </form>

                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse ($shipment->costs as $cost)
                            @php
                                $isGoodsPay = $cost->cost_type === 'goods_payment';
                            @endphp
                            <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ $isGoodsPay ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $isGoodsPay ? '💳 ' : '' }}{{ __(\App\Models\ImportShipmentCost::COST_TYPES[$cost->cost_type] ?? $cost->cost_type) }}
                                        </span>
                                        <span class="font-bold text-slate-900">{{ $cost->description }}</span>
                                        @if ($cost->treasury_line_id)
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                                💰 {{ __('مُرحّل للخزنة') }} ({{ $cost->treasurySheet?->display_title }})
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-slate-400" dir="ltr">
                                        {{ $cost->cost_date?->format('Y/m/d') }} · {{ number_format($cost->amount_fx, 2, '.', '') }} {{ $cost->currency }}
                                        @if ($cost->currency !== $localCur)
                                            (Rate: {{ number_format($cost->exchange_rate, 4, '.', '') }})
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-sm font-bold text-slate-900" dir="ltr">
                                        {{ number_format($cost->amount_local, 2, '.', '') }} {{ $localCur }}
                                    </span>
                                    @if (!$cost->treasury_line_id && auth()->user()->canAccessTreasury() && $sheets->isNotEmpty())
                                        <button type="button" @click="treasuryCostId = {{ $cost->id }}"
                                                class="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700">
                                            💰 {{ __('ترحيل للخزنة') }}
                                        </button>
                                    @endif
                                    @if (!$cost->treasury_line_id)
                                        <form method="POST" action="{{ route('imports.shipments.costs.destroy', [$shipment, $cost]) }}">
                                            @csrf @method('DELETE')
                                            <button class="text-rose-600 hover:underline">✕</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-slate-400">{{ __('لا توجد مصروفات أو دفعات مسجلة على هذه الشحنة بعد') }}</p>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Shipment Documents --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">📎 {{ __('مستندات الشحنة (بوليصة / فواتير / شهادة منشأ)') }}</h2>

                <form method="POST" action="{{ route('imports.shipments.attachments.store', $shipment) }}" enctype="multipart/form-data"
                      class="mb-4 grid gap-2 rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs sm:grid-cols-4">
                    @csrf
                    <select name="kind" class="dms-select h-9">
                        @foreach (\App\Models\ImportShipmentAttachment::KINDS as $kk => $kl)
                            <option value="{{ $kk }}">{{ __($kl) }}</option>
                        @endforeach
                    </select>
                    <input type="file" name="file" required class="dms-input h-9 py-1.5 text-xs">
                    <input type="text" name="notes" placeholder="{{ __('ملاحظة (اختياري)') }}" class="dms-input h-9">
                    <button class="btn-brand h-9 rounded-lg px-3 text-xs font-semibold">⬆️ {{ __('رفع مستند') }}</button>
                </form>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($shipment->attachments as $att)
                        <div class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-cyan-50 px-2 py-0.5 text-[10px] font-bold text-cyan-800">
                                        {{ __(\App\Models\ImportShipmentAttachment::KINDS[$att->kind] ?? $att->kind) }}
                                    </span>
                                    <a href="{{ route('imports.shipments.attachments.download', [$shipment, $att]) }}" class="truncate font-bold text-slate-900 hover:text-brand">
                                        {{ $att->original_name }}
                                    </a>
                                </div>
                                <div class="mt-0.5 text-[11px] text-slate-400">
                                    {{ $att->size_for_humans }} · {{ $att->uploader?->name }} {{ $att->notes ? '· ' . $att->notes : '' }}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('imports.shipments.attachments.download', [$shipment, $att]) }}"
                                   class="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                    ⬇️ {{ __('تحميل') }}
                                </a>
                                <form method="POST" action="{{ route('imports.shipments.attachments.destroy', [$shipment, $att]) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:underline">✕</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-slate-400">{{ __('لا توجد مستندات مرفوعة لهذه الشحنة بعد') }}</p>
                    @endforelse
                </div>
            </div>

            {{-- Linked Bank Documents & L/C Operations --}}
            @if (auth()->user()->hasPermission('imports.bank'))
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-slate-900">🏦 {{ __('مستندات البنك والاعتمادات المرتبطة بالشحنة') }}</h2>
                        <a href="{{ route('imports.bank.index', ['shipment_id' => $shipment->id]) }}" class="text-xs font-semibold text-brand hover:underline">
                            {{ __('فتح سجل المستندات البنكية') }} ←
                        </a>
                    </div>

                    {{-- Quick link an existing unlinked bank document --}}
                    @if ($unlinkedBankDocs->isNotEmpty())
                        <form method="POST" action="" id="quickLinkBankDocForm"
                              onsubmit="var id = this.querySelector('select').value; if(!id) return false; this.action = '/imports/bank-documents/' + id + '/link';"
                              class="mb-4 flex flex-wrap items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50/50 p-3 text-xs">
                            @csrf @method('PATCH')
                            <input type="hidden" name="shipment_id" value="{{ $shipment->id }}">
                            <span class="font-bold text-indigo-900">🔗 {{ __('ربط مستند بنكي مسجل مسبقاً:') }}</span>
                            <select class="dms-select h-8 min-w-[240px] flex-1" required>
                                <option value="">{{ __('اختر مستند بنكي غير مربوط...') }}</option>
                                @foreach ($unlinkedBankDocs as $ubd)
                                    <option value="{{ $ubd->id }}">
                                        {{ $ubd->doc_code }} · {{ __(\App\Models\ImportBankDocument::DOC_TYPES[$ubd->doc_type] ?? $ubd->doc_type) }} — {{ $ubd->bank_name }} {{ $ubd->reference_no ? '(#' . $ubd->reference_no . ')' : '' }} ({{ number_format($ubd->amount_fx, 0, '.', '') }} {{ $ubd->currency }})
                                    </option>
                                @endforeach
                            </select>
                            <button class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">{{ __('ربط بهذه الشحنة') }}</button>
                        </form>
                    @endif

                    {{-- Add New Bank Document directly linked to this shipment --}}
                    <form method="POST" action="{{ route('imports.bank.store') }}" enctype="multipart/form-data"
                          class="mb-4 space-y-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 text-xs">
                        @csrf
                        <input type="hidden" name="shipment_id" value="{{ $shipment->id }}">
                        <input type="hidden" name="supplier_id" value="{{ $shipment->supplier_id }}">
                        <div class="grid gap-2 sm:grid-cols-4">
                            <select name="doc_type" class="dms-select h-9">
                                @foreach (\App\Models\ImportBankDocument::DOC_TYPES as $tk => $tl)
                                    <option value="{{ $tk }}">{{ __($tl) }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="bank_name" required placeholder="{{ __('اسم البنك *') }}" class="dms-input h-9">
                            <input type="text" name="reference_no" placeholder="{{ __('رقم المرجع / L/C / نموذج 4') }}" dir="ltr" class="dms-input h-9">
                            <select name="status" class="dms-select h-9">
                                @foreach (\App\Models\ImportBankDocument::STATUSES as $sk => $sl)
                                    <option value="{{ $sk }}" @selected($sk === 'submitted')>{{ __($sl) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-5">
                            <select name="payment_method" class="dms-select h-9">
                                @foreach (\App\Models\ImportBankDocument::PAYMENT_METHODS as $pk => $pl)
                                    <option value="{{ $pk }}">{{ __($pl) }}</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.01" min="0" name="amount_fx" placeholder="{{ __('المبلغ بالعملة') }} ({{ $shipment->currency }})" dir="ltr" class="dms-input h-9">
                            <input type="number" step="0.01" min="0" name="bank_fees_local" placeholder="{{ __('مصاريف البنك') }} ({{ $localCur }})" dir="ltr" class="dms-input h-9">
                            <input type="date" name="issue_date" value="{{ now()->toDateString() }}" class="dms-input h-9" title="{{ __('تاريخ الإصدار') }}">
                            <input type="file" name="file" class="dms-input h-9 py-1 text-xs">
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-3">
                                <input type="hidden" name="currency" value="{{ $shipment->currency }}">
                                <input type="hidden" name="exchange_rate" value="{{ $shipment->exchange_rate }}">
                                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                                    <input type="checkbox" name="sync_fees_to_shipment" value="1" checked>
                                    <span>{{ __('إضافة عمولة البنك لتكلفة الشحنة') }}</span>
                                </label>
                                <input type="text" name="notes" placeholder="{{ __('ملاحظة (اختياري)') }}" class="dms-input h-8 w-52">
                            </div>
                            <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">🏦 {{ __('إضافة وربط بالشحنة') }}</button>
                        </div>
                    </form>

                    {{-- Linked Bank Documents List --}}
                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse ($shipment->bankDocuments as $bdoc)
                            <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-800">
                                            {{ __(\App\Models\ImportBankDocument::DOC_TYPES[$bdoc->doc_type] ?? $bdoc->doc_type) }}
                                        </span>
                                        <span class="font-bold text-slate-900">{{ $bdoc->bank_name }}</span>
                                        @if ($bdoc->reference_no)
                                            <span class="font-mono text-[11px] font-semibold text-indigo-700" dir="ltr">#{{ $bdoc->reference_no }}</span>
                                        @endif
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ \App\Models\ImportBankDocument::statusBadgeClass($bdoc->status) }}">
                                            {{ __(\App\Models\ImportBankDocument::STATUSES[$bdoc->status] ?? $bdoc->status) }}
                                        </span>
                                        @if ($bdoc->treasury_line_id)
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">💰 {{ __('مُرحّل للخزنة') }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-slate-400" dir="ltr">
                                        {{ $bdoc->doc_code }} · {{ $bdoc->payment_method }} · {{ number_format($bdoc->amount_fx, 2, '.', '') }} {{ $bdoc->currency }}
                                        @if ($bdoc->bank_fees_local > 0)
                                            · Fees: {{ number_format($bdoc->bank_fees_local, 2, '.', '') }} {{ $localCur }}
                                        @endif
                                        @if ($bdoc->expiry_date)
                                            · Exp: {{ $bdoc->expiry_date->format('Y/m/d') }}
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if ($bdoc->file_path)
                                        <a href="{{ route('imports.bank.download', $bdoc) }}"
                                           class="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                            ⬇️ {{ __('المرفق') }}
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('imports.bank.link', $bdoc) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="shipment_id" value="">
                                        <button class="rounded border border-slate-200 px-2 py-1 text-[11px] text-slate-500 hover:bg-slate-50" title="{{ __('فك الارتباط بالشحنة') }}">
                                            {{ __('فك الربط') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-slate-400">{{ __('لا توجد مستندات بنكية مربوطة بهذه الشحنة بعد') }}</p>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Post Cost to Treasury Modal --}}
    @if (auth()->user()->canAccessTreasury() && $sheets->isNotEmpty())
        <div x-show="treasuryCostId !== null" x-cloak @keydown.escape.window="treasuryCostId = null" @click.self="treasuryCostId = null"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
            <form method="POST" :action="'/imports/shipments/{{ $shipment->id }}/costs/' + treasuryCostId + '/treasury'" @click.stop
                  class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                @csrf
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">💰 {{ __('ترحيل المصروف ليومية الخزنة') }}</h3>
                    <button type="button" @click="treasuryCostId = null" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <div class="p-6">
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('اختر دفتر الخزنة') }} *</label>
                    <select name="treasury_sheet_id" required class="dms-select">
                        @foreach ($sheets as $sh)
                            <option value="{{ $sh->id }}">{{ $sh->display_title }} ({{ $sh->currency }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                    <button type="button" @click="treasuryCostId = null" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                    <button class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">💰 {{ __('ترحيل للخزنة') }}</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Edit Shipment Modal --}}
    <div x-show="editModal" x-cloak @keydown.escape.window="editModal = false" @click.self="editModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('imports.shipments.update', $shipment) }}" @click.stop
              class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf @method('PUT')
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-100 bg-white px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">✏️ {{ __('تعديل ملف الشحنة والتكاليف') }}</h3>
                <button type="button" @click="editModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-4 p-6 text-xs">
                <div class="grid gap-3 sm:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('عنوان الشحنة') }} *</label>
                        <input type="text" name="title" value="{{ $shipment->title }}" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('التوكيل / الماركة') }}</label>
                        <input type="text" name="brand_name" value="{{ $shipment->brand_name }}" placeholder="Riello UPS" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المرحلة') }}</label>
                        <select name="stage" class="dms-select">
                            @foreach (\App\Models\ImportShipment::STAGES as $sk => $sl)
                                <option value="{{ $sk }}" @selected($shipment->stage === $sk)>{{ __($sl) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تصنيف البضاعة') }}</label>
                        <select name="cargo_category" class="dms-select">
                            <option value="">{{ __('غير محدد') }}</option>
                            @foreach (\App\Models\ImportShipment::CARGO_CATEGORIES as $ck => $cl)
                                <option value="{{ $ck }}" @selected($shipment->cargo_category === $ck)>{{ __($cl) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المورد الخارجي') }}</label>
                        <select name="supplier_id" class="dms-select"
                                data-quick-add-url="{{ route('imports.suppliers.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-label="{{ __('إضافة مورد جديد...') }}"
                                data-quick-add-placeholder="{{ __('اسم المورد الخارجي...') }}"
                                data-quick-add-sync="import_supplier">
                            <option value="">{{ __('بدون مورد') }}</option>
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}" @selected($shipment->supplier_id === $sup->id)>{{ $sup->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المسؤول') }}</label>
                        <select name="assigned_to" class="dms-select">
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" @selected($shipment->assigned_to === $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('فولدر الأرشيف') }}</label>
                        <select name="folder_id" class="dms-select">
                            <option value="">{{ __('بدون ربط') }}</option>
                            @foreach ($folders as $f)
                                <option value="{{ $f->id }}" @selected($shipment->folder_id === $f->id)>📁 {{ $f->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-4">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('طريقة الشحن') }}</label>
                        <select name="shipping_mode" class="dms-select">
                            @foreach (\App\Models\ImportShipment::MODES as $mk => $ml)
                                <option value="{{ $mk }}" @selected($shipment->shipping_mode === $mk)>{{ __($ml) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Incoterm</label>
                        <select name="incoterm" class="dms-select" dir="ltr">
                            @foreach (\App\Models\ImportShipment::INCOTERMS as $inc)
                                <option value="{{ $inc }}" @selected($shipment->incoterm === $inc)>{{ $inc }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('بلد المنشأ') }}</label>
                        <input type="text" name="origin_country" value="{{ $shipment->origin_country }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('ميناء الشحن') }}</label>
                        <input type="text" name="origin_port" value="{{ $shipment->origin_port }}" class="dms-input">
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-4">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('ميناء الوصول') }}</label>
                        <input type="text" name="destination_port" value="{{ $shipment->destination_port }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الخط الملاحي') }}</label>
                        <input type="text" name="shipping_line" value="{{ $shipment->shipping_line }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('رقم البوليصة B/L') }}</label>
                        <input type="text" name="bl_number" value="{{ $shipment->bl_number }}" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('رقم الحاوية') }}</label>
                        <input type="text" name="container_number" value="{{ $shipment->container_number }}" dir="ltr" class="dms-input">
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-4">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('نوع الحاوية') }}</label>
                        <input type="text" name="container_type" value="{{ $shipment->container_type }}" placeholder="40HQ / 20FT / LCL" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('رقم ACID') }}</label>
                        <input type="text" name="acid_number" value="{{ $shipment->acid_number }}" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('البيان الجمركي') }}</label>
                        <input type="text" name="customs_declaration_no" value="{{ $shipment->customs_declaration_no }}" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المخلص الجمركي') }}</label>
                        <input type="text" name="customs_broker" value="{{ $shipment->customs_broker }}" class="dms-input">
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="mb-2 text-xs font-bold text-slate-800">🧮 {{ __('التكاليف بالعملة والمحلي') }} ({{ $localCur }})</div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('العملة') }}</label>
                            <select name="currency" class="dms-select" dir="ltr">
                                @foreach (\App\Models\ImportShipment::CURRENCIES as $cur)
                                    <option value="{{ $cur }}" @selected($shipment->currency === $cur)>{{ $cur }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('سعر الصرف') }}</label>
                            <input type="number" step="0.0001" min="0.0001" name="exchange_rate" value="{{ $shipment->exchange_rate }}" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('قيمة البضاعة بالعملة') }}</label>
                            <input type="number" step="0.01" min="0" name="goods_amount_fx" value="{{ $shipment->goods_amount_fx }}" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('الشحن الدولي والنولون') }}</label>
                            <input type="number" step="0.01" min="0" name="freight_amount_local" value="{{ $shipment->freight_amount_local }}" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('التأمين') }}</label>
                            <input type="number" step="0.01" min="0" name="insurance_amount_local" value="{{ $shipment->insurance_amount_local }}" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('الجمارك والضرائب') }}</label>
                            <input type="number" step="0.01" min="0" name="customs_duty_amount" value="{{ $shipment->customs_duty_amount }}" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('أتعاب التخليص والأرضيات') }}</label>
                            <input type="number" step="0.01" min="0" name="clearance_fees_amount" value="{{ $shipment->clearance_fees_amount }}" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('النقل الداخلي') }}</label>
                            <input type="number" step="0.01" min="0" name="inland_transport_amount" value="{{ $shipment->inland_transport_amount }}" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('مصروفات أخرى') }}</label>
                            <input type="number" step="0.01" min="0" name="other_costs_amount" value="{{ $shipment->other_costs_amount }}" dir="ltr" class="dms-input">
                        </div>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تاريخ الطلب') }}</label>
                        <input type="date" name="order_date" value="{{ $shipment->order_date?->format('Y-m-d') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تاريخ الشحن ETD') }}</label>
                        <input type="date" name="etd_date" value="{{ $shipment->etd_date?->format('Y-m-d') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الوصول المتوقع ETA') }}</label>
                        <input type="date" name="expected_arrival_date" value="{{ $shipment->expected_arrival_date?->format('Y-m-d') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الوصول الفعلي') }}</label>
                        <input type="date" name="actual_arrival_date" value="{{ $shipment->actual_arrival_date?->format('Y-m-d') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تاريخ الإفراج الجمركي') }}</label>
                        <input type="date" name="customs_release_date" value="{{ $shipment->customs_release_date?->format('Y-m-d') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تاريخ الاستلام بالمخزن') }}</label>
                        <input type="date" name="received_date" value="{{ $shipment->received_date?->format('Y-m-d') }}" class="dms-input">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                    <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm">{{ $shipment->notes }}</textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="editModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">💾 {{ __('حفظ التعديلات') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
