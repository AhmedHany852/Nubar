@extends('layouts.dms')
@section('title', __('عروض الأسعار (Quotations)'))

@section('content')
@php
    $productsMap = $products->mapWithKeys(fn ($p) => [
        $p->id => [
            'name'  => $p->display_name,
            'price' => (float) $p->unit_price,
            'tax'   => (float) $p->tax_rate,
        ],
    ]);
@endphp

<div x-data="{
        quoteModal: false,
        catalog: @js($productsMap),
        defaultTax: {{ (float) $crmConfig['default_tax_pct'] }},
        extraDiscount: 0,
        rows: [{ product_id: '', item_name: '', qty: 1, unit_price: 0, discount_pct: 0, tax_pct: {{ (float) $crmConfig['default_tax_pct'] }} }],
        addRow() {
            this.rows.push({ product_id: '', item_name: '', qty: 1, unit_price: 0, discount_pct: 0, tax_pct: this.defaultTax });
        },
        removeRow(idx) {
            if (this.rows.length > 1) this.rows.splice(idx, 1);
        },
        pickProduct(idx) {
            const pid = this.rows[idx].product_id;
            if (pid && this.catalog[pid]) {
                this.rows[idx].item_name = this.catalog[pid].name;
                this.rows[idx].unit_price = this.catalog[pid].price;
                this.rows[idx].tax_pct = this.catalog[pid].tax;
            }
        },
        rowTotal(r) {
            const net = Number(r.qty || 0) * Number(r.unit_price || 0) * (1 - Number(r.discount_pct || 0) / 100);
            return net + net * (Number(r.tax_pct || 0) / 100);
        },
        grandTotal() {
            const sum = this.rows.reduce((acc, r) => acc + this.rowTotal(r), 0);
            return Math.max(0, sum - Number(this.extraDiscount || 0)).toFixed(2);
        }
     }"
     class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">🧾 {{ __('عروض الأسعار (Quotations)') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('إصدار عروض أسعار احترافية متعددة البنود، حساب الضريبة والخصم تلقائياً، والطباعة والترحيل للخزنة') }}</p>
        </div>

        <button type="button" @click="quoteModal = true"
                class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
            ➕ {{ __('إنشاء عرض سعر جديد') }}
        </button>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('رقم العرض') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('العميل') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الصفقة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('التاريخ') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الإجمالي') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الحالة') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($quotes as $qt)
                        @php
                            $stBadge = match ($qt->status) {
                                'accepted' => 'bg-emerald-50 text-emerald-700',
                                'sent'     => 'bg-sky-50 text-sky-700',
                                'rejected' => 'bg-rose-50 text-rose-700',
                                default    => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <a href="{{ route('crm.quotes.show', $qt) }}" class="font-mono font-bold text-brand hover:underline">{{ $qt->quote_number }}</a>
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ $qt->account?->display_name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $qt->deal?->title ?? '—' }}</td>
                            <td class="px-4 py-3 font-mono" dir="ltr">{{ $qt->quote_date?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 font-bold tabular-nums">{{ number_format($qt->total_amount, 2) }} {{ $qt->currency }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $stBadge }}">
                                    {{ __(\App\Models\CrmQuote::STATUSES[$qt->status] ?? $qt->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-end">
                                <a href="{{ route('crm.quotes.show', $qt) }}" class="font-semibold text-brand hover:underline">{{ __('عرض / طباعة') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-xs text-slate-400">{{ __('لا توجد عروض أسعار مسجلة بعد') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($quotes->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $quotes->links() }}</div>
        @endif
    </div>

    {{-- Interactive Quotation Builder Modal --}}
    <div x-show="quoteModal" x-cloak @keydown.escape.window="quoteModal = false" @click.self="quoteModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('crm.quotes.store') }}" @click.stop
              class="w-full max-w-4xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">🧾 {{ __('إنشاء عرض سعر متعدد البنود') }}</h3>
                <button type="button" @click="quoteModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="max-h-[75vh] space-y-4 overflow-y-auto p-6">
                <div class="grid gap-3 sm:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('العميل / الحساب') }} *</label>
                        <select name="account_id" required class="dms-select"
                                data-quick-add-url="{{ route('crm.accounts.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-label="{{ __('إضافة عميل جديد...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم العميل الجديد...') }}"
                                data-quick-add-sync="crm_account">
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الصفقة المرتبطة') }}</label>
                        <select name="deal_id" class="dms-select">
                            <option value="">{{ __('بدون ربط') }}</option>
                            @foreach ($deals as $dl)
                                <option value="{{ $dl->id }}">{{ $dl->code }} · {{ $dl->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('تاريخ العرض') }} *</label>
                        <input type="date" name="quote_date" value="{{ now()->toDateString() }}" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('صالح حتى') }}</label>
                        <input type="date" name="valid_until" value="{{ now()->addDays(15)->toDateString() }}" class="dms-input">
                    </div>
                </div>

                {{-- Items Table --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-800">{{ __('بنود العرض') }}</span>
                        <button type="button" @click="addRow()" class="rounded-lg bg-white px-2.5 py-1 text-xs font-semibold text-brand border border-slate-200 hover:bg-slate-50">
                            ➕ {{ __('إضافة بند') }}
                        </button>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(row, idx) in rows" :key="idx">
                            <div class="grid items-center gap-2 rounded-lg bg-white p-2 border border-slate-200 sm:grid-cols-12">
                                <div class="sm:col-span-3">
                                    <select :name="'items['+idx+'][product_id]'" x-model="row.product_id" @change="pickProduct(idx)" class="dms-select h-8 text-xs">
                                        <option value="">{{ __('اختر من الكتالوج أو اكتب') }}</option>
                                        @foreach ($products as $prd)
                                            <option value="{{ $prd->id }}">{{ $prd->display_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-3">
                                    <input type="text" :name="'items['+idx+'][item_name]'" x-model="row.item_name" required placeholder="{{ __('اسم البند / الخدمة') }}" class="dms-input h-8 text-xs">
                                </div>
                                <div class="sm:col-span-1">
                                    <input type="number" step="0.01" min="0.01" :name="'items['+idx+'][qty]'" x-model="row.qty" required placeholder="{{ __('الكمية') }}" dir="ltr" class="dms-input h-8 text-xs">
                                </div>
                                <div class="sm:col-span-2">
                                    <input type="number" step="0.01" min="0" :name="'items['+idx+'][unit_price]'" x-model="row.unit_price" required placeholder="{{ __('السعر') }}" dir="ltr" class="dms-input h-8 text-xs">
                                </div>
                                <div class="sm:col-span-1">
                                    <input type="number" step="0.01" min="0" max="100" :name="'items['+idx+'][discount_pct]'" x-model="row.discount_pct" placeholder="%" dir="ltr" class="dms-input h-8 text-xs" title="{{ __('خصم %') }}">
                                </div>
                                <div class="sm:col-span-1">
                                    <input type="number" step="0.01" min="0" max="100" :name="'items['+idx+'][tax_pct]'" x-model="row.tax_pct" placeholder="%" dir="ltr" class="dms-input h-8 text-xs" title="{{ __('ضريبة %') }}">
                                </div>
                                <div class="flex items-center justify-between gap-1 sm:col-span-1">
                                    <span class="text-[11px] font-bold tabular-nums text-slate-900" x-text="rowTotal(row).toFixed(0)"></span>
                                    <button type="button" @click="removeRow(idx)" class="text-rose-600 hover:text-rose-800">✕</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الشروط والأحكام') }}</label>
                        <input type="text" name="terms" value="{{ $crmConfig['quote_terms'] }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('خصم إضافي على الإجمالي') }}</label>
                        <input type="number" step="0.01" min="0" name="discount_amount" x-model="extraDiscount" dir="ltr" class="dms-input">
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl bg-slate-900 px-5 py-3 text-white">
                    <span class="text-xs font-semibold">{{ __('إجمالي عرض السعر شامل الضريبة') }}</span>
                    <span class="text-xl font-bold tabular-nums" dir="ltr"><span x-text="grandTotal()"></span> {{ $crmConfig['default_currency'] }}</span>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="quoteModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ وإصدار العرض') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
