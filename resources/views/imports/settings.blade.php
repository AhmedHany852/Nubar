@extends('layouts.dms')
@section('title', __('إعدادات الاستيراد والشحن'))

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">⚙️ {{ __('إعدادات مديول الاستيراد والشحن') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('تحديد العملة الافتراضية، سعر الصرف، وميناء الوصول وشرط الشحن المبدئي للشحنات الجديدة') }}</p>
        </div>
        <a href="{{ route('imports.shipments.index') }}" class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            ← {{ __('العودة للشحنات') }}
        </a>
    </div>

    <form method="POST" action="{{ route('imports.settings.update') }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm text-xs">
        @csrf @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block font-semibold text-slate-700">{{ __('العملة الأجنبية الافتراضية') }} *</label>
                <select name="imports_default_currency" class="dms-select" dir="ltr">
                    @foreach ($currencies as $cur)
                        <option value="{{ $cur }}" @selected($config['default_currency'] === $cur)>{{ $cur }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block font-semibold text-slate-700">{{ __('العملة المحلية للتقييم') }} *</label>
                <input type="text" name="imports_local_currency" value="{{ $config['local_currency'] }}" required dir="ltr" class="dms-input">
            </div>
            <div>
                <label class="mb-1 block font-semibold text-slate-700">{{ __('سعر الصرف الافتراضي') }} *</label>
                <input type="number" step="0.0001" min="0.0001" name="imports_default_exchange_rate" value="{{ $config['default_exchange_rate'] }}" required dir="ltr" class="dms-input">
            </div>
            <div>
                <label class="mb-1 block font-semibold text-slate-700">{{ __('شرط الشحن الافتراضي (Incoterm)') }} *</label>
                <select name="imports_default_incoterm" class="dms-select" dir="ltr">
                    @foreach ($incoterms as $inc)
                        <option value="{{ $inc }}" @selected($config['default_incoterm'] === $inc)>{{ $inc }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block font-semibold text-slate-700">{{ __('ميناء الوصول الافتراضي') }}</label>
                <input type="text" name="imports_default_port" value="{{ $config['default_port'] }}" class="dms-input">
            </div>
        </div>

        <div class="flex justify-end border-t border-slate-100 pt-4">
            <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">💾 {{ __('حفظ الإعدادات') }}</button>
        </div>
    </form>
</div>
@endsection
