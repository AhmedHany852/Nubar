@extends('layouts.dms')
@section('title', __('إعدادات الـ CRM والكتالوج'))

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-900">⚙️ {{ __('إعدادات الـ CRM ومراحل البيع والكتالوج') }}</h1>
        <p class="mt-0.5 text-xs text-slate-500">{{ __('تخصيص مراحل الـ Pipeline، كتالوج المنتجات والخدمات، المستهدف الشهري، وشروط عروض الأسعار') }}</p>
    </div>

    {{-- General CRM Config --}}
    <form method="POST" action="{{ route('crm.settings.config') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
        @csrf @method('PUT')
        <h2 class="text-sm font-bold text-slate-900">🎯 {{ __('الإعدادات العامة للمبيعات') }}</h2>
        <div class="grid gap-4 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('العملة الافتراضية') }}</label>
                <input type="text" name="crm_default_currency" value="{{ $crm['default_currency'] }}" required dir="ltr" class="dms-input">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الضريبة الافتراضية (%)') }}</label>
                <input type="number" step="0.01" min="0" max="100" name="crm_default_tax_pct" value="{{ $crm['default_tax_pct'] }}" required dir="ltr" class="dms-input">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('مستهدف المبيعات الشهري') }}</label>
                <input type="number" step="0.01" min="0" name="crm_monthly_target" value="{{ $crm['monthly_target'] }}" required dir="ltr" class="dms-input">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('شروط عروض الأسعار الافتراضية') }}</label>
                <input type="text" name="crm_quote_terms" value="{{ $crm['quote_terms'] }}" class="dms-input">
            </div>
        </div>
        <div class="flex justify-end">
            @if (auth()->user()->isSuperAdmin())
                <button class="btn-brand h-9 rounded-lg px-5 text-xs font-semibold">💾 {{ __('حفظ الإعدادات') }}</button>
            @else
                <p class="rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-500">{{ __('التعديل متاح للسوبر أدمن فقط') }}</p>
            @endif
        </div>
    </form>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Pipeline Stages --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-900">🗂️ {{ __('مراحل مسار الصفقات (Pipeline Stages)') }}</h2>
            <div class="divide-y divide-slate-100 text-xs">
                @foreach ($stages as $st)
                    <div class="flex items-center justify-between py-2.5">
                        <div>
                            <span class="font-bold text-slate-900">{{ $st->display_name }}</span>
                            <span class="ms-2 rounded bg-slate-100 px-1.5 py-0.5 text-[10px]">{{ $st->probability }}%</span>
                            @if ($st->is_won) <span class="ms-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] text-emerald-700">Won</span> @endif
                            @if ($st->is_lost) <span class="ms-1 rounded bg-rose-50 px-1.5 py-0.5 text-[10px] text-rose-700">Lost</span> @endif
                        </div>
                        @if (auth()->user()->isSuperAdmin())
                            <form method="POST" action="{{ route('crm.settings.stages.destroy', $st) }}" onsubmit="return confirm(@js(__('حذف هذه المرحلة؟')))">
                                @csrf @method('DELETE')
                                <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>

            @if (auth()->user()->isSuperAdmin())
                <form method="POST" action="{{ route('crm.settings.stages.store') }}" class="grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
                    @csrf
                    <input type="text" name="name" required placeholder="{{ __('اسم المرحلة (عربي)') }}" class="dms-input h-9 text-xs">
                    <input type="text" name="name_en" placeholder="{{ __('اسم المرحلة (إنجليزي)') }}" dir="ltr" class="dms-input h-9 text-xs">
                    <input type="number" name="probability" min="0" max="100" value="50" required placeholder="{{ __('الاحتمالية %') }}" dir="ltr" class="dms-input h-9 text-xs">
                    <input type="number" name="sort_order" min="1" value="{{ $stages->count() + 1 }}" required placeholder="{{ __('الترتيب') }}" dir="ltr" class="dms-input h-9 text-xs">
                    <select name="color" class="dms-select h-9 text-xs">
                        @foreach (\App\Models\CrmStage::COLORS as $ck => $cl)
                            <option value="{{ $ck }}">{{ __($cl) }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="rotting_days" min="0" value="14" required placeholder="{{ __('تنبيه التأخير (أيام)') }}" dir="ltr" class="dms-input h-9 text-xs">
                    <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold sm:col-span-2">➕ {{ __('إضافة مرحلة') }}</button>
                </form>
            @endif
        </div>

        {{-- Products & Services Catalog --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-900">📦 {{ __('كتالوج المنتجات والخدمات') }}</h2>
            <div class="divide-y divide-slate-100 text-xs max-h-72 overflow-y-auto">
                @forelse ($products as $prd)
                    <div class="flex items-center justify-between py-2.5">
                        <div>
                            <span class="font-bold text-slate-900">{{ $prd->display_name }}</span>
                            <span class="ms-2 font-mono text-[10px] text-slate-400">{{ $prd->sku }}</span>
                            <div class="text-[11px] text-slate-500 tabular-nums">{{ number_format($prd->unit_price, 2) }} · {{ __('ضريبة') }} {{ number_format($prd->tax_rate, 0) }}%</div>
                        </div>
                        @if (auth()->user()->isSuperAdmin())
                            <form method="POST" action="{{ route('crm.settings.products.destroy', $prd) }}" onsubmit="return confirm(@js(__('حذف هذا الصنف؟')))">
                                @csrf @method('DELETE')
                                <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="py-6 text-center text-slate-400">{{ __('لا توجد أصناف مسجلة بعد') }}</p>
                @endforelse
            </div>

            @if (auth()->user()->isSuperAdmin())
                <form method="POST" action="{{ route('crm.settings.products.store') }}" class="grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
                    @csrf
                    <input type="text" name="name" required placeholder="{{ __('اسم المنتج / الخدمة (عربي)') }}" class="dms-input h-9 text-xs">
                    <input type="text" name="name_en" placeholder="{{ __('الاسم بالإنجليزية') }}" dir="ltr" class="dms-input h-9 text-xs">
                    <input type="text" name="sku" placeholder="{{ __('الكود SKU (تلقائي لو فارغ)') }}" dir="ltr" class="dms-input h-9 text-xs">
                    <input type="text" name="unit" value="Unit" required placeholder="{{ __('الوحدة') }}" class="dms-input h-9 text-xs">
                    <input type="number" step="0.01" min="0" name="unit_price" required placeholder="{{ __('السعر الافتراضي') }}" dir="ltr" class="dms-input h-9 text-xs">
                    <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ $crm['default_tax_pct'] }}" required placeholder="{{ __('الضريبة %') }}" dir="ltr" class="dms-input h-9 text-xs">
                    <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold sm:col-span-2">➕ {{ __('إضافة صنف للكتالوج') }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
