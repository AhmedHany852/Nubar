@extends('layouts.dms')
@section('title', __('إدارة الاستيراد والشحن'))

@section('content')
<div x-data="{
        shipmentModal: false,
        draggingShipmentId: null,
        moveShipmentStage(shipmentId, stage) {
            if (!shipmentId || !stage) return;
            fetch('/imports/shipments/' + shipmentId + '/stage', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ stage: stage })
            }).then(res => {
                if (res.ok) window.location.reload();
            });
        }
     }"
     class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">🚢 {{ __('إدارة الاستيراد والشحن والجمارك') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('تتبع ملفات الاستيراد، الشحنات البحرية والجوية، التخليص الجمركي، وحساب التكلفة الإجمالية والترحيل للخزنة') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-xs font-semibold">
                <a href="{{ route('imports.shipments.index', array_merge(request()->query(), ['view' => 'kanban'])) }}"
                   class="rounded-md px-3 py-1.5 {{ $viewMode === 'kanban' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    🗂️ {{ __('مسار الشحنات') }}
                </a>
                <a href="{{ route('imports.shipments.index', array_merge(request()->query(), ['view' => 'list'])) }}"
                   class="rounded-md px-3 py-1.5 {{ $viewMode === 'list' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    📋 {{ __('جدول الشحنات') }}
                </a>
            </div>
            @if (auth()->user()->hasPermission('imports.bank'))
                <a href="{{ route('imports.bank.index') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    🏦 {{ __('مستندات البنك') }}
                </a>
            @endif
            @if (auth()->user()->hasPermission('imports.suppliers'))
                <a href="{{ route('imports.suppliers.index') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    🌐 {{ __('الموردون الخارجيون') }}
                </a>
            @endif
            <a href="{{ route('imports.shipments.export') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                📥 CSV
            </a>
            <button type="button" @click="shipmentModal = true"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
                ➕ {{ __('شحنة استيراد جديدة') }}
            </button>
        </div>
    </div>

    {{-- KPI Summary Strip --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي الشحنات') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $summary['total_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('شحنات جارية') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-cyan-700 tabular-nums">{{ $summary['active_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('في الطريق / البحر') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-sky-700 tabular-nums">{{ $summary['in_transit_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('بالميناء والتخليص') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-amber-700 tabular-nums">{{ $summary['clearance_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('تجاوزت موعد الوصول') }}</div>
            <div class="mt-1.5 text-2xl font-bold {{ $summary['delayed_count'] > 0 ? 'text-rose-700' : 'text-emerald-700' }} tabular-nums">{{ $summary['delayed_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي التكلفة') }} ({{ $config['local_currency'] }})</div>
            <div class="mt-1.5 text-lg font-bold text-emerald-700 tabular-nums" dir="ltr">{{ number_format($summary['total_landed_local'], 0, '.', '') }}</div>
        </div>
    </div>

    {{-- Scope Tabs + Filters --}}
    <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 pb-3 text-xs font-semibold">
            @php
                $scopes = [
                    'all'       => __('جميع الشحنات'),
                    'active'    => __('الشحنات الجارية'),
                    'clearance' => __('الميناء والتخليص'),
                    'delayed'   => __('متأخرة الوصول'),
                    'unpaid'    => __('لم يُسدد') . ' (' . ($summary['unpaid_count'] ?? 0) . ')',
                    'partial'   => __('سداد جزئي') . ' (' . ($summary['partial_count'] ?? 0) . ')',
                    'paid'      => __('مسدد بالكامل'),
                    'received'  => __('تم الاستلام بالمخزن'),
                ];
            @endphp
            @foreach ($scopes as $sk => $sl)
                <a href="{{ route('imports.shipments.index', array_merge(request()->query(), ['scope' => $sk])) }}"
                   class="rounded-lg px-3 py-1.5 transition {{ $scope === $sk ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $sl }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('imports.shipments.index') }}" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <input type="hidden" name="scope" value="{{ $scope }}">
            <div class="min-w-[200px] flex-1">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث برقم الشحنة، البوليصة B/L، الحاوية، ACID، أو المورد...') }}" class="dms-input h-9">
            </div>
            <select name="supplier_id" class="dms-select h-9 w-auto min-w-[160px]">
                <option value="">{{ __('كل الموردين') }}</option>
                @foreach ($suppliers as $sup)
                    <option value="{{ $sup->id }}" @selected(request('supplier_id') == $sup->id)>{{ $sup->display_name }}</option>
                @endforeach
            </select>
            <select name="shipping_mode" class="dms-select h-9 w-auto min-w-[130px]">
                <option value="">{{ __('كل طرق الشحن') }}</option>
                @foreach (\App\Models\ImportShipment::MODES as $mk => $ml)
                    <option value="{{ $mk }}" @selected(request('shipping_mode') === $mk)>{{ __($ml) }}</option>
                @endforeach
            </select>
            <select name="stage" class="dms-select h-9 w-auto min-w-[150px]">
                <option value="">{{ __('كل المراحل') }}</option>
                @foreach (\App\Models\ImportShipment::STAGES as $sk => $sl)
                    <option value="{{ $sk }}" @selected(request('stage') === $sk)>{{ __($sl) }}</option>
                @endforeach
            </select>
            <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('عرض') }}</button>
        </form>
    </div>

    @if ($viewMode === 'kanban')
        {{-- Interactive Drag & Drop Import Pipeline Kanban --}}
        <div class="flex gap-4 overflow-x-auto pb-4">
            @foreach ($kanbanStages as $stKey)
                @php
                    $colShipments = $shipmentsByStage->get($stKey, collect());
                    $stHeader = match ($stKey) {
                        'production'        => 'border-violet-500 bg-violet-50/70',
                        'shipped'           => 'border-sky-500 bg-sky-50/70',
                        'arrived_port'      => 'border-indigo-500 bg-indigo-50/70',
                        'customs_clearance' => 'border-amber-500 bg-amber-50/70',
                        'released'          => 'border-teal-500 bg-teal-50/70',
                        'received'          => 'border-emerald-500 bg-emerald-50/70',
                        default             => 'border-slate-400 bg-slate-50/70',
                    };
                @endphp
                <div class="flex w-[300px] shrink-0 flex-col rounded-xl border border-slate-200 bg-slate-50/60"
                     @dragover.prevent
                     @drop.prevent="moveShipmentStage(draggingShipmentId, '{{ $stKey }}')">
                    <div class="rounded-t-xl border-t-4 px-3.5 py-2.5 {{ $stHeader }}">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-900">{{ __(\App\Models\ImportShipment::STAGES[$stKey]) }}</span>
                            <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-bold text-slate-700 shadow-2xs">{{ $colShipments->count() }}</span>
                        </div>
                        <div class="mt-0.5 text-[11px] font-semibold text-slate-500 tabular-nums" dir="ltr">
                            {{ number_format((float) $colShipments->sum('landed_cost_local'), 0, '.', '') }} {{ $config['local_currency'] }}
                        </div>
                    </div>

                    <div class="min-h-[260px] flex-1 space-y-2.5 p-2.5">
                        @forelse ($colShipments as $sh)
                            <div draggable="true"
                                 @dragstart="draggingShipmentId = {{ $sh->id }}"
                                 class="cursor-grab rounded-xl border {{ $sh->is_delayed ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200 bg-white' }} p-3 shadow-2xs transition hover:border-slate-300 hover:shadow">
                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                    <span class="font-mono font-semibold text-slate-400">{{ $sh->shipment_code }}</span>
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">
                                        {{ \App\Models\ImportShipment::modeIcon($sh->shipping_mode) }} {{ $sh->incoterm ?: 'CIF' }}
                                    </span>
                                </div>

                                <a href="{{ route('imports.shipments.show', $sh) }}" class="mt-1.5 block text-sm font-bold text-slate-900 hover:text-brand">
                                    {{ $sh->title }}
                                </a>

                                @if ($sh->brand_name || $sh->supplier)
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                        @if ($sh->brand_name)
                                            <span class="rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700">{{ $sh->brand_name }}</span>
                                        @endif
                                        @if ($sh->supplier)
                                            <span>🌐 {{ $sh->supplier->display_name }}</span>
                                        @endif
                                    </div>
                                @endif

                                @if ($sh->bl_number || $sh->container_number)
                                    <div class="mt-1.5 flex flex-wrap gap-1.5 text-[10px] text-slate-500" dir="ltr">
                                        @if ($sh->bl_number)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono">B/L: {{ $sh->bl_number }}</span>
                                        @endif
                                        @if ($sh->container_number)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono">📦 {{ $sh->container_number }}</span>
                                        @endif
                                    </div>
                                @endif

                                @php
                                    $shPay = $sh->paymentSummary();
                                    $shBarColor = match ($shPay['supplier_status']) {
                                        'paid'     => 'bg-emerald-500',
                                        'partial'  => 'bg-amber-500',
                                        'overpaid' => 'bg-sky-500',
                                        default    => 'bg-rose-400',
                                    };
                                @endphp
                                <div class="mt-2.5 flex items-center justify-between border-t border-slate-100 pt-2 text-[11px]">
                                    <span class="font-bold text-slate-900 tabular-nums" dir="ltr">
                                        {{ number_format($sh->goods_amount_fx, 0, '.', '') }} {{ $sh->currency }}
                                    </span>
                                    <span class="font-bold text-emerald-700 tabular-nums" dir="ltr">
                                        {{ number_format($sh->landed_cost_local, 0, '.', '') }} {{ $config['local_currency'] }}
                                    </span>
                                </div>

                                <div class="mt-1.5 space-y-1">
                                    <div class="flex items-center justify-between text-[10px]">
                                        <span class="rounded-full px-1.5 py-0.5 font-bold {{ \App\Models\ImportShipment::paymentStatusBadgeClass($shPay['supplier_status']) }}">
                                            {{ __(\App\Models\ImportShipment::PAYMENT_STATUSES[$shPay['supplier_status']] ?? $shPay['supplier_status']) }} {{ $shPay['supplier_pct'] }}%
                                        </span>
                                        @if ($shPay['remaining_supplier_fx'] > 0)
                                            <span class="font-mono font-semibold text-rose-700" dir="ltr">
                                                {{ __('باقي') }}: {{ number_format($shPay['remaining_supplier_fx'], 0, '.', '') }} {{ $shPay['currency'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full {{ $shBarColor }}" style="width: {{ $shPay['supplier_pct'] }}%"></div>
                                    </div>
                                </div>

                                @if ($sh->expected_arrival_date || $sh->bank_documents_count > 0 || $sh->attachments_count > 0)
                                    <div class="mt-1 flex items-center justify-between text-[10px]">
                                        <span class="{{ $sh->is_delayed ? 'font-bold text-rose-700' : 'text-slate-400' }}">
                                            @if ($sh->expected_arrival_date)
                                                {{ $sh->is_delayed ? '⚠️ ' . __('تأخير وصول') : __('الوصول المتوقع') }}:
                                                <span class="font-mono" dir="ltr">{{ $sh->expected_arrival_date->format('Y/m/d') }}</span>
                                            @endif
                                        </span>
                                        <span class="flex items-center gap-2 text-slate-400">
                                            @if ($sh->bank_documents_count > 0)
                                                <span class="font-semibold text-indigo-700">🏦 {{ $sh->bank_documents_count }}</span>
                                            @endif
                                            <span>📎 {{ $sh->attachments_count }}</span>
                                        </span>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="py-10 text-center text-[11px] text-slate-400">{{ __('اسحب الشحنة إلى هذه المرحلة') }}</div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @else
        {{-- List View Table --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('الكود / الشحنة') }}</th>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('المورد الخارجي') }}</th>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('الشحن / البوليصة') }}</th>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('المرحلة') }}</th>
                            <th class="px-4 py-3 text-end font-semibold">{{ __('قيمة البضاعة') }}</th>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('السداد / المتبقي') }}</th>
                            <th class="px-4 py-3 text-end font-semibold">{{ __('إجمالي التكلفة') }}</th>
                            <th class="px-4 py-3 text-start font-semibold">{{ __('الوصول المتوقع') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($shipments as $sh)
                            @php
                                $shPay = $sh->paymentSummary();
                                $shBarColor = match ($shPay['supplier_status']) {
                                    'paid'     => 'bg-emerald-500',
                                    'partial'  => 'bg-amber-500',
                                    'overpaid' => 'bg-sky-500',
                                    default    => 'bg-rose-400',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <a href="{{ route('imports.shipments.show', $sh) }}" class="font-bold text-slate-900 hover:text-brand">{{ $sh->title }}</a>
                                    <div class="mt-0.5 font-mono text-[11px] text-slate-400">{{ $sh->shipment_code }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $sh->supplier?->display_name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div>{{ \App\Models\ImportShipment::modeIcon($sh->shipping_mode) }} {{ __(\App\Models\ImportShipment::MODES[$sh->shipping_mode] ?? $sh->shipping_mode) }} · {{ $sh->incoterm }}</div>
                                    <div class="font-mono text-[10px] text-slate-400" dir="ltr">{{ $sh->bl_number ?: '—' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ \App\Models\ImportShipment::stageBadgeClass($sh->stage) }}">
                                        {{ __(\App\Models\ImportShipment::STAGES[$sh->stage] ?? $sh->stage) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-end font-mono font-semibold text-slate-800" dir="ltr">
                                    {{ number_format($sh->goods_amount_fx, 2, '.', '') }} {{ $sh->currency }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ \App\Models\ImportShipment::paymentStatusBadgeClass($shPay['supplier_status']) }}">
                                            {{ __(\App\Models\ImportShipment::PAYMENT_STATUSES[$shPay['supplier_status']] ?? $shPay['supplier_status']) }}
                                        </span>
                                        <span class="font-mono text-[10px] text-slate-500" dir="ltr">{{ $shPay['supplier_pct'] }}%</span>
                                    </div>
                                    <div class="mt-1 h-1 w-28 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full {{ $shBarColor }}" style="width: {{ $shPay['supplier_pct'] }}%"></div>
                                    </div>
                                    @if ($shPay['remaining_supplier_fx'] > 0)
                                        <div class="mt-0.5 font-mono text-[10px] text-rose-700" dir="ltr">{{ __('باقي') }}: {{ number_format($shPay['remaining_supplier_fx'], 2, '.', '') }} {{ $shPay['currency'] }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-end font-mono font-bold text-emerald-700" dir="ltr">
                                    {{ number_format($sh->landed_cost_local, 2, '.', '') }} {{ $config['local_currency'] }}
                                </td>
                                <td class="px-4 py-3 font-mono {{ $sh->is_delayed ? 'font-bold text-rose-700' : 'text-slate-500' }}" dir="ltr">
                                    {{ $sh->expected_arrival_date?->format('Y/m/d') ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-slate-400">{{ __('لا توجد شحنات استيراد مطابقة للبحث') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($shipments, 'links'))
                <div class="border-t border-slate-100 p-3">{{ $shipments->links() }}</div>
            @endif
        </div>
    @endif

    {{-- Create New Shipment Modal --}}
    <div x-show="shipmentModal" x-cloak @keydown.escape.window="shipmentModal = false" @click.self="shipmentModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('imports.shipments.store') }}" @click.stop
              class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-100 bg-white px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">🚢 {{ __('فتح ملف شحنة استيراد جديدة') }}</h3>
                <button type="button" @click="shipmentModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-4 p-6 text-xs">
                <div class="grid gap-3 sm:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('وصف / عنوان الشحنة') }} *</label>
                        <input type="text" name="title" required placeholder="{{ __('مثال: أجهزة Riello UPS الدفعة الأولى') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('التوكيل / الماركة') }}</label>
                        <input type="text" name="brand_name" placeholder="Riello UPS" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تصنيف البضاعة') }}</label>
                        <select name="cargo_category" class="dms-select">
                            <option value="">{{ __('غير محدد') }}</option>
                            @foreach (\App\Models\ImportShipment::CARGO_CATEGORIES as $ck => $cl)
                                <option value="{{ $ck }}">{{ __($cl) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">

                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المورد الخارجي') }}</label>
                        <select name="supplier_id" class="dms-select"
                                data-quick-add-url="{{ route('imports.suppliers.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-label="{{ __('إضافة مورد جديد...') }}"
                                data-quick-add-placeholder="{{ __('اسم المورد أو المصنع الخارجي...') }}"
                                data-quick-add-sync="import_supplier">
                            <option value="">{{ __('اختر المورد (اختياري)...') }}</option>
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->display_name }}{{ $sup->country ? ' (' . $sup->country . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المسؤول عن المتابعة') }}</label>
                        <select name="assigned_to" class="dms-select">
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" @selected($u->id === auth()->id())>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-4">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('طريقة الشحن') }}</label>
                        <select name="shipping_mode" class="dms-select">
                            @foreach (\App\Models\ImportShipment::MODES as $mk => $ml)
                                <option value="{{ $mk }}">{{ __($ml) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('شرط الشحن Incoterm') }}</label>
                        <select name="incoterm" class="dms-select" dir="ltr">
                            @foreach (\App\Models\ImportShipment::INCOTERMS as $inc)
                                <option value="{{ $inc }}" @selected($inc === $config['default_incoterm'])>{{ $inc }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('بلد المنشأ') }}</label>
                        <input type="text" name="origin_country" placeholder="{{ __('مثال: الصين / ألمانيا') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('ميناء الوصول') }}</label>
                        <input type="text" name="destination_port" value="{{ $config['default_port'] }}" class="dms-input">
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('رقم البوليصة (B/L أو AWB)') }}</label>
                        <input type="text" name="bl_number" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('رقم الحاوية') }}</label>
                        <input type="text" name="container_number" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('رقم التسجيل المسبق (ACID)') }}</label>
                        <input type="text" name="acid_number" dir="ltr" class="dms-input">
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="mb-2 text-xs font-bold text-slate-800">💱 {{ __('التكلفة المبدئية والعملة') }}</div>
                    <div class="grid gap-3 sm:grid-cols-4">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('العملة الأجنبية') }}</label>
                            <select name="currency" class="dms-select" dir="ltr">
                                @foreach (\App\Models\ImportShipment::CURRENCIES as $cur)
                                    <option value="{{ $cur }}" @selected($cur === $config['default_currency'])>{{ $cur }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('سعر الصرف') }}</label>
                            <input type="number" step="0.0001" min="0.0001" name="exchange_rate" value="{{ $config['default_exchange_rate'] }}" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('قيمة البضاعة بالعملة') }}</label>
                            <input type="number" step="0.01" min="0" name="goods_amount_fx" value="0" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('تاريخ الوصول المتوقع (ETA)') }}</label>
                            <input type="date" name="expected_arrival_date" class="dms-input">
                        </div>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('ربط بفولدر بالأرشيف') }}</label>
                        <select name="folder_id" class="dms-select"
                                data-quick-add-url="{{ route('folders.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-extra='{"module":"imports"}'
                                data-quick-add-label="{{ __('إنشاء فولدر استيراد جديد...') }}"
                                data-quick-add-placeholder="{{ __('اسم الفولدر الجديد...') }}"
                                data-quick-add-sync="import_folder">
                            <option value="">{{ __('بدون ربط (اختياري)') }}</option>
                            @foreach ($folders as $f)
                                <option value="{{ $f->id }}">📁 {{ $f->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                        <input type="text" name="notes" placeholder="{{ __('شروط الدفع أو ملاحظات التخليص...') }}" class="dms-input">
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="shipmentModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">🚢 {{ __('حفظ وفتح ملف الشحنة') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
