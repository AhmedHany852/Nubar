@extends('layouts.dms')
@section('title', __('الموردون الخارجيون'))

@section('content')
<div x-data="{ modalOpen: false, editSupplier: null }" class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">🌐 {{ __('الموردون الخارجيون والمصانع') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('دليل الموردين الدوليين، بيانات التواصل والحسابات البنكية، وإجمالي حجم الاستيراد لكل مورد') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('imports.shipments.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                🚢 {{ __('مسار الشحنات') }}
            </a>
            <button type="button" @click="editSupplier = null; modalOpen = true"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
                ➕ {{ __('إضافة مورد خارجي') }}
            </button>
        </div>
    </div>

    <form method="GET" action="{{ route('imports.suppliers.index') }}" class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="min-w-[200px] flex-1">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث باسم المورد، الكود، الشخص المسؤول، أو الإيميل...') }}" class="dms-input h-9">
        </div>
        <select name="country" class="dms-select h-9 w-auto min-w-[160px]">
            <option value="">{{ __('كل الدول') }}</option>
            @foreach ($countries as $c)
                <option value="{{ $c }}" @selected(request('country') === $c)>{{ $c }}</option>
            @endforeach
        </select>
        <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('بحث') }}</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('الكود / المورد') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('الدولة / العملة') }}</th>
                        <th class="px-4 py-3 text-start font-semibold">{{ __('المسؤول والتواصل') }}</th>
                        <th class="px-4 py-3 text-center font-semibold">{{ __('عدد الشحنات') }}</th>
                        <th class="px-4 py-3 text-end font-semibold">{{ __('إجمالي التكلفة') }}</th>
                        <th class="px-4 py-3 text-end font-semibold">{{ __('إجراءات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($suppliers as $sup)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $sup->display_name }}</div>
                                <div class="font-mono text-[11px] text-slate-400">{{ $sup->code }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-700">{{ $sup->country ?: '—' }}</span>
                                <span class="ms-1 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px]">{{ $sup->currency }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div>{{ $sup->contact_person ?: '—' }}</div>
                                <div class="text-[11px] text-slate-400" dir="ltr">{{ $sup->phone ?: '' }} {{ $sup->email ? '· ' . $sup->email : '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-center font-bold tabular-nums">{{ $sup->shipments_count }}</td>
                            <td class="px-4 py-3 text-end font-mono font-bold text-emerald-700" dir="ltr">
                                {{ number_format((float) ($sup->total_landed_local ?? 0), 0, '.', '') }}
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            @click='editSupplier = @json($sup); modalOpen = true'
                                            class="rounded border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                        ✏️ {{ __('تعديل') }}
                                    </button>
                                    <form method="POST" action="{{ route('imports.suppliers.destroy', $sup) }}"
                                          onsubmit="return confirm('{{ __('تأكيد حذف المورد؟') }}')">
                                        @csrf @method('DELETE')
                                        <button class="text-rose-600 hover:underline">🗑️</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-400">{{ __('لا يوجد موردون خارجيون مسجلون بعد') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-3">{{ $suppliers->links() }}</div>
    </div>

    {{-- Create / Edit Supplier Modal --}}
    <div x-show="modalOpen" x-cloak @keydown.escape.window="modalOpen = false" @click.self="modalOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST"
              :action="editSupplier ? '/imports/suppliers/' + editSupplier.id : '{{ route('imports.suppliers.store') }}'"
              @click.stop
              class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <template x-if="editSupplier"><input type="hidden" name="_method" value="PUT"></template>
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900" x-text="editSupplier ? '✏️ {{ __('تعديل بيانات المورد') }}' : '➕ {{ __('إضافة مورد خارجي') }}'"></h3>
                <button type="button" @click="modalOpen = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-3 p-6 text-xs">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('اسم المورد / الشركة') }} *</label>
                        <input type="text" name="name" required :value="editSupplier?.name || ''" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الاسم بالإنجليزية') }}</label>
                        <input type="text" name="name_en" dir="ltr" :value="editSupplier?.name_en || ''" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الدولة') }}</label>
                        <input type="text" name="country" :value="editSupplier?.country || ''" placeholder="{{ __('مثال: الصين / تركيا / إيطاليا') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('العملة الافتراضية') }}</label>
                        <select name="currency" class="dms-select" dir="ltr">
                            @foreach (\App\Models\ImportShipment::CURRENCIES as $cur)
                                <option value="{{ $cur }}" :selected="(editSupplier?.currency || 'USD') === '{{ $cur }}'">{{ $cur }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الشخص المسؤول') }}</label>
                        <input type="text" name="contact_person" :value="editSupplier?.contact_person || ''" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الهاتف / واتساب / WeChat') }}</label>
                        <input type="text" name="phone" dir="ltr" :value="editSupplier?.phone || ''" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الإيميل') }}</label>
                        <input type="email" name="email" dir="ltr" :value="editSupplier?.email || ''" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">{{ __('الموقع الإلكتروني') }}</label>
                        <input type="text" name="website" dir="ltr" :value="editSupplier?.website || ''" class="dms-input">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">{{ __('بيانات البنك / التحويل الدولي (IBAN / SWIFT)') }}</label>
                    <textarea name="bank_details" rows="2" dir="ltr" class="w-full rounded-lg border border-slate-300 p-2.5 text-xs" x-text="editSupplier?.bank_details || ''"></textarea>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                    <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 p-2.5 text-xs" x-text="editSupplier?.notes || ''"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 font-semibold text-slate-700">
                    <input type="checkbox" name="is_active" value="1" :checked="editSupplier ? !!editSupplier.is_active : true">
                    <span>{{ __('مورد نشط') }}</span>
                </label>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="modalOpen = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">💾 {{ __('حفظ') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
