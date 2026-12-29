@extends('layouts.dms')
@section('title', __('مستندات البنك والاعتمادات المستندية'))

@section('content')
@php
    $localCur = $config['local_currency'];
@endphp
<div x-data="{
        docModal: false,
        editDoc: null,
        treasuryDocId: null,
        openCreate() {
            this.editDoc = null;
            this.docModal = true;
        },
        openEdit(doc) {
            this.editDoc = doc;
            this.docModal = true;
        }
     }"
     class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">🏦 {{ __('مستندات البنك والاعتمادات المستندية') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('إدارة نماذج 4، الاعتمادات المستندية L/C، التحصيلات المستندية CAD، تحويلات SWIFT وتظهير المستندات وربطها بالشحنات') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if (auth()->user()->hasPermission('imports.shipments'))
                <a href="{{ route('imports.shipments.index') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    🚢 {{ __('الشحنات') }}
                </a>
            @endif
            <a href="{{ route('imports.bank.export') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                📥 CSV
            </a>
            <button type="button" @click="openCreate()"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
                ➕ {{ __('مستند بنكي جديد') }}
            </button>
        </div>
    </div>

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي المستندات') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $summary['total_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('مستندات واعتمادات سارية') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-indigo-700 tabular-nums">{{ $summary['active_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('غير مربوطة بشحنة') }}</div>
            <div class="mt-1.5 text-2xl font-bold {{ $summary['unlinked_count'] > 0 ? 'text-amber-700' : 'text-slate-700' }} tabular-nums">{{ $summary['unlinked_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('قريبة من الانتهاء / منتهية') }}</div>
            <div class="mt-1.5 text-2xl font-bold {{ $summary['expiring_count'] > 0 ? 'text-rose-700' : 'text-emerald-700' }} tabular-nums">{{ $summary['expiring_count'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي القيمة') }} ({{ $localCur }})</div>
            <div class="mt-1.5 text-lg font-bold text-emerald-700 tabular-nums" dir="ltr">{{ number_format($summary['total_local'], 0, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('عمولات ومصاريف البنك') }}</div>
            <div class="mt-1.5 text-lg font-bold text-slate-900 tabular-nums" dir="ltr">{{ number_format($summary['total_fees_local'], 0, '.', '') }}</div>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('imports.bank.index') }}" class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="min-w-[210px] flex-1">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث برقم المستند، المرجع L/C، البنك، رقم الشحنة أو البوليصة...') }}" class="dms-input h-9">
        </div>
        <select name="doc_type" class="dms-select h-9 w-auto min-w-[160px]">
            <option value="">{{ __('كل أنواع المستندات') }}</option>
            @foreach (\App\Models\ImportBankDocument::DOC_TYPES as $tk => $tl)
                <option value="{{ $tk }}" @selected(request('doc_type') === $tk)>{{ __($tl) }}</option>
            @endforeach
        </select>
        <select name="status" class="dms-select h-9 w-auto min-w-[140px]">
            <option value="">{{ __('كل الحالات') }}</option>
            @foreach (\App\Models\ImportBankDocument::STATUSES as $sk => $sl)
                <option value="{{ $sk }}" @selected(request('status') === $sk)>{{ __($sl) }}</option>
            @endforeach
        </select>
        <select name="shipment_id" class="dms-select h-9 w-auto min-w-[180px]">
            <option value="">{{ __('كل الشحنات') }}</option>
            <option value="unlinked" @selected(request('shipment_id') === 'unlinked')>⚠️ {{ __('غير مربوطة بشحنة فقط') }}</option>
            @foreach ($shipments as $sh)
                <option value="{{ $sh->id }}" @selected(request('shipment_id') == $sh->id)>{{ $sh->shipment_code }} · {{ $sh->title }}</option>
            @endforeach
        </select>
        <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('عرض') }}</button>
        @if (request()->hasAny(['q', 'doc_type', 'status', 'shipment_id']) && array_filter(request()->only(['q', 'doc_type', 'status', 'shipment_id'])))
            <a href="{{ route('imports.bank.index') }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-50">{{ __('إعادة تعيين') }}</a>
        @endif
    </form>

    {{-- Bank Documents Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('المستند / النوع') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('البنك والرقم المرجعي') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('الشحنة المرتبطة') }}</th>
                        <th class="px-4 py-3 text-end font-semibold">{{ __('القيمة والعمولة') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('التواريخ') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('الحالة والملف') }}</th>
                        <th class="px-4 py-3 text-end font-semibold">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($documents as $doc)
                        @php
                            $docPayload = [
                                'id' => $doc->id,
                                'shipment_id' => $doc->shipment_id ?? '',
                                'supplier_id' => $doc->supplier_id ?? '',
                                'doc_type' => $doc->doc_type,
                                'payment_method' => $doc->payment_method,
                                'status' => $doc->status,
                                'bank_name' => $doc->bank_name,
                                'branch_name' => $doc->branch_name ?? '',
                                'reference_no' => $doc->reference_no ?? '',
                                'currency' => $doc->currency,
                                'amount_fx' => $doc->amount_fx,
                                'exchange_rate' => $doc->exchange_rate,
                                'bank_fees_local' => $doc->bank_fees_local,
                                'issue_date' => $doc->issue_date?->format('Y-m-d') ?? '',
                                'expiry_date' => $doc->expiry_date?->format('Y-m-d') ?? '',
                                'settlement_date' => $doc->settlement_date?->format('Y-m-d') ?? '',
                                'notes' => $doc->notes ?? '',
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ __(\App\Models\ImportBankDocument::DOC_TYPES[$doc->doc_type] ?? $doc->doc_type) }}</div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                    <span class="font-mono">{{ $doc->doc_code }}</span>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700">{{ $doc->payment_method }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $doc->bank_name }}</div>
                                @if ($doc->branch_name)
                                    <div class="text-[11px] text-slate-500">{{ $doc->branch_name }}</div>
                                @endif
                                @if ($doc->reference_no)
                                    <div class="mt-0.5 font-mono text-[11px] font-semibold text-indigo-700" dir="ltr"># {{ $doc->reference_no }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($doc->shipment)
                                    <a href="{{ route('imports.shipments.show', $doc->shipment) }}" class="font-bold text-brand hover:underline">
                                        🚢 {{ $doc->shipment->shipment_code }} · {{ $doc->shipment->title }}
                                    </a>
                                    @if ($doc->shipment->bl_number)
                                        <div class="font-mono text-[10px] text-slate-400" dir="ltr">B/L: {{ $doc->shipment->bl_number }}</div>
                                    @endif
                                @else
                                    <form method="POST" action="{{ route('imports.bank.link', $doc) }}" class="flex items-center gap-1">
                                        @csrf @method('PATCH')
                                        <select name="shipment_id" class="dms-select h-7 w-44 text-[11px]">
                                            <option value="">{{ __('ربط بشحنة...') }}</option>
                                            @foreach ($shipments as $sh)
                                                <option value="{{ $sh->id }}">{{ $sh->shipment_code }} · {{ $sh->title }}</option>
                                            @endforeach
                                        </select>
                                        <button class="rounded bg-slate-900 px-2 py-1 text-[10px] font-semibold text-white hover:bg-slate-800">{{ __('ربط') }}</button>
                                    </form>
                                @endif
                                @if ($doc->supplier)
                                    <div class="mt-0.5 text-[11px] text-slate-500">🌐 {{ $doc->supplier->display_name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="font-mono font-bold text-slate-900" dir="ltr">{{ number_format($doc->amount_fx, 2, '.', '') }} {{ $doc->currency }}</div>
                                <div class="font-mono text-[11px] text-emerald-700" dir="ltr">{{ number_format($doc->amount_local, 2, '.', '') }} {{ $localCur }}</div>
                                @if ($doc->bank_fees_local > 0)
                                    <div class="font-mono text-[10px] text-amber-700" dir="ltr">{{ __('عمولة') }}: {{ number_format($doc->bank_fees_local, 2, '.', '') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]" dir="ltr">
                                <div>{{ __('إصدار') }}: {{ $doc->issue_date?->format('Y/m/d') ?? '—' }}</div>
                                @if ($doc->expiry_date)
                                    <div class="{{ $doc->is_expired ? 'font-bold text-rose-700' : ($doc->is_expiring_soon ? 'font-bold text-amber-700' : 'text-slate-500') }}">
                                        {{ $doc->is_expired ? '⚠️' : ($doc->is_expiring_soon ? '⏰' : '') }} {{ __('انتهاء') }}: {{ $doc->expiry_date->format('Y/m/d') }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ \App\Models\ImportBankDocument::statusBadgeClass($doc->status) }}">
                                    {{ __(\App\Models\ImportBankDocument::STATUSES[$doc->status] ?? $doc->status) }}
                                </span>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    @if ($doc->file_path)
                                        <a href="{{ route('imports.bank.download', $doc) }}" class="inline-flex items-center gap-1 rounded border border-slate-200 px-2 py-0.5 text-[10px] font-semibold text-slate-700 hover:bg-slate-100">
                                            📎 {{ __('تحميل المرفق') }}
                                        </a>
                                    @endif
                                    @if ($doc->treasury_line_id)
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">💰 {{ __('مُرحّل للخزنة') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if (!$doc->treasury_line_id && auth()->user()->canAccessTreasury() && $sheets->isNotEmpty())
                                        <button type="button" @click="treasuryDocId = {{ $doc->id }}"
                                                class="rounded bg-emerald-600 px-2 py-1 text-[10px] font-semibold text-white hover:bg-emerald-700"
                                                title="{{ __('ترحيل للخزنة') }}">
                                            💰
                                        </button>
                                    @endif
                                    <button type="button" @click='openEdit(@js($docPayload))'
                                            class="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                        {{ __('تعديل') }}
                                    </button>
                                    @if (!$doc->treasury_line_id)
                                        <form method="POST" action="{{ route('imports.bank.destroy', $doc) }}"
                                              onsubmit="return confirm('{{ __('تأكيد حذف المستند البنكي؟') }}')">
                                            @csrf @method('DELETE')
                                            <button class="rounded border border-rose-200 px-2 py-1 text-[11px] text-rose-700 hover:bg-rose-50">✕</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-slate-400">{{ __('لا توجد مستندات بنكية مسجلة بعد — أضف نموذج 4 أو فتح اعتماد L/C واربطه بالشحنة') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($documents->hasPages())
            <div class="border-t border-slate-100 p-3">{{ $documents->links() }}</div>
        @endif
    </div>

    {{-- Treasury Post Modal --}}
    @if (auth()->user()->canAccessTreasury() && $sheets->isNotEmpty())
        <div x-show="treasuryDocId !== null" x-cloak @keydown.escape.window="treasuryDocId = null" @click.self="treasuryDocId = null"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
            <form method="POST" :action="'/imports/bank-documents/' + treasuryDocId + '/treasury'" @click.stop
                  class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                @csrf
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">💰 {{ __('ترحيل المستند البنكي ليومية الخزنة') }}</h3>
                    <button type="button" @click="treasuryDocId = null" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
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
                    <button type="button" @click="treasuryDocId = null" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                    <button class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">💰 {{ __('ترحيل للخزنة') }}</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Create / Edit Bank Document Modal --}}
    <div x-show="docModal" x-cloak @keydown.escape.window="docModal = false" @click.self="docModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST"
              :action="editDoc ? ('/imports/bank-documents/' + editDoc.id) : '{{ route('imports.bank.store') }}'"
              enctype="multipart/form-data"
              @click.stop
              class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <template x-if="editDoc">
                <input type="hidden" name="_method" value="PUT">
            </template>

            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-100 bg-white px-6 py-4">
                <h3 class="text-base font-bold text-slate-900" x-text="editDoc ? '✏️ {{ __('تعديل مستند بنكي') }}' : '🏦 {{ __('تسجيل مستند بنكي جديد') }}'"></h3>
                <button type="button" @click="docModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>

            <div class="space-y-4 p-6 text-xs">
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('نوع المستند البنكي') }} *</label>
                        <select name="doc_type" required :value="editDoc ? editDoc.doc_type : 'form4'" class="dms-select">
                            @foreach (\App\Models\ImportBankDocument::DOC_TYPES as $tk => $tl)
                                <option value="{{ $tk }}">{{ __($tl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('طريقة الدفع البنكي') }}</label>
                        <select name="payment_method" :value="editDoc ? editDoc.payment_method : 'LC'" class="dms-select">
                            @foreach (\App\Models\ImportBankDocument::PAYMENT_METHODS as $pk => $pl)
                                <option value="{{ $pk }}">{{ __($pl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الحالة') }}</label>
                        <select name="status" :value="editDoc ? editDoc.status : 'submitted'" class="dms-select">
                            @foreach (\App\Models\ImportBankDocument::STATUSES as $sk => $sl)
                                <option value="{{ $sk }}">{{ __($sl) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('اسم البنك') }} *</label>
                        <input type="text" name="bank_name" required :value="editDoc ? editDoc.bank_name : ''" placeholder="{{ __('مثال: CIB / QNB / البنك الأهلي') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الفرع') }}</label>
                        <input type="text" name="branch_name" :value="editDoc ? editDoc.branch_name : ''" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الرقم المرجعي (L/C / Form 4 / SWIFT)') }}</label>
                        <input type="text" name="reference_no" :value="editDoc ? editDoc.reference_no : ''" dir="ltr" class="dms-input">
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('ربط بشحنة استيراد') }}</label>
                        <select name="shipment_id" :value="editDoc ? editDoc.shipment_id : ''" class="dms-select">
                            <option value="">{{ __('بدون ربط حالياً (يمكن الربط لاحقاً)') }}</option>
                            @foreach ($shipments as $sh)
                                <option value="{{ $sh->id }}">{{ $sh->shipment_code }} · {{ $sh->title }} ({{ $sh->currency }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('المورد / التوكيل') }}</label>
                        <select name="supplier_id" :value="editDoc ? editDoc.supplier_id : ''" class="dms-select">
                            <option value="">{{ __('تلقائي من الشحنة أو بدون مورد') }}</option>
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="mb-2 text-xs font-bold text-slate-800">💱 {{ __('القيمة والعملة ومصاريف البنك') }}</div>
                    <div class="grid gap-3 sm:grid-cols-4">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('العملة') }}</label>
                            <select name="currency" :value="editDoc ? editDoc.currency : '{{ $config['default_currency'] }}'" class="dms-select" dir="ltr">
                                @foreach (\App\Models\ImportShipment::CURRENCIES as $cur)
                                    <option value="{{ $cur }}">{{ $cur }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('المبلغ بالعملة') }}</label>
                            <input type="number" step="0.01" min="0" name="amount_fx" :value="editDoc ? editDoc.amount_fx : 0" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('سعر الصرف') }}</label>
                            <input type="number" step="0.0001" min="0.0001" name="exchange_rate" :value="editDoc ? editDoc.exchange_rate : '{{ $config['default_exchange_rate'] }}'" dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">{{ __('عمولة ومصاريف البنك') }} ({{ $localCur }})</label>
                            <input type="number" step="0.01" min="0" name="bank_fees_local" :value="editDoc ? editDoc.bank_fees_local : 0" dir="ltr" class="dms-input">
                        </div>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تاريخ الإصدار / التقديم') }}</label>
                        <input type="date" name="issue_date" :value="editDoc ? editDoc.issue_date : '{{ now()->toDateString() }}'" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تاريخ الانتهاء / الصلاحية') }}</label>
                        <input type="date" name="expiry_date" :value="editDoc ? editDoc.expiry_date : ''" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('تاريخ التسوية / السداد') }}</label>
                        <input type="date" name="settlement_date" :value="editDoc ? editDoc.settlement_date : ''" class="dms-input">
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('صورة / PDF المستند البنكي') }}</label>
                        <input type="file" name="file" class="dms-input py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                        <input type="text" name="notes" :value="editDoc ? editDoc.notes : ''" class="dms-input">
                    </div>
                </div>

                <template x-if="!editDoc">
                    <div class="flex flex-wrap items-center gap-4 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                            <input type="checkbox" name="sync_fees_to_shipment" value="1" checked>
                            <span>{{ __('إضافة مصاريف البنك تلقائياً لتكلفة الشحنة المرتبطة') }}</span>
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
                </template>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="docModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">💾 {{ __('حفظ المستند البنكي') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
