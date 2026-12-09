@extends('layouts.dms')
@section('title', __('محرر الترجمات'))

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold">🌐 {{ __('محرر الترجمات') }} ({{ $selected?->name }})</h1>
        <p class="text-sm text-slate-500">{{ __('مترجم:') }} {{ $translatedCount }} / {{ $totalCount }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.languages.index') }}" class="rounded-lg border bg-white px-3 py-2 text-xs font-semibold hover:bg-slate-100">
            🌐 {{ __('إدارة اللغات') }}
        </a>
        <a href="{{ route('admin.translations.export', $targetCode) }}" class="rounded-lg border bg-white px-3 py-2 text-xs font-semibold hover:bg-slate-100">
            ⬇️ {{ __('تصدير JSON') }}
        </a>
        <form method="POST" action="{{ route('admin.translations.import', $targetCode) }}" enctype="multipart/form-data" class="flex items-center gap-1.5">
            @csrf
            <input type="file" name="file" accept=".json" required class="w-44 text-xs">
            <button class="rounded-lg border bg-white px-3 py-1.5 text-xs font-semibold hover:bg-slate-100">⬆️ {{ __('استيراد JSON') }}</button>
        </form>
    </div>
</div>

<form method="GET" action="{{ route('admin.translations.index') }}" class="mb-4 flex flex-wrap items-center gap-2 rounded-xl border bg-white p-3">
    <select name="lang" onchange="this.form.submit()" class="dms-select w-auto min-w-[160px]">
        @foreach ($languages as $lang)
            <option value="{{ $lang->code }}" @selected($lang->code === $targetCode)>{{ $lang->name }} ({{ $lang->code }})</option>
        @endforeach
    </select>

    <select name="filter" onchange="this.form.submit()" class="dms-select w-auto min-w-[140px]">
        <option value="all" @selected($filter === 'all')>{{ __('الكل') }}</option>
        <option value="untranslated" @selected($filter === 'untranslated')>{{ __('غير مترجم') }}</option>
        <option value="modified" @selected($filter === 'modified')>{{ __('معدّل يدوياً') }}</option>
    </select>

    <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('ابحث في النصوص...') }}"
           class="dms-input min-w-[200px] flex-1">

    <button class="btn-brand rounded-lg px-4 py-2 text-sm font-semibold">{{ __('تصفية') }}</button>
</form>

<form method="POST" action="{{ route('admin.translations.update') }}" class="rounded-xl border bg-white">
    @csrf
    <input type="hidden" name="language_code" value="{{ $targetCode }}">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-start w-1/3">{{ __('النص الأصلي') }}</th>
                    <th class="px-4 py-3 text-start w-1/4">{{ __('المرجع (EN)') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('الترجمة') }} ({{ strtoupper($targetCode) }})</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($rows as $idx => $row)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 text-xs text-slate-700">
                            {{ $row['key'] }}
                            <input type="hidden" name="items[{{ $idx }}][key]" value="{{ $row['key'] }}">
                        </td>
                        <td class="px-4 py-2.5 text-xs text-slate-500" dir="ltr">{{ $row['en_ref'] ?: '—' }}</td>
                        <td class="px-4 py-2">
                            <input type="text" name="items[{{ $idx }}][value]" value="{{ $row['value'] }}"
                                   dir="{{ $selected?->direction ?? 'ltr' }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-brand focus:outline-none">
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-10 text-center text-slate-400">{{ __('لا توجد نصوص مطابقة.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($rows->isNotEmpty())
        <div class="sticky bottom-0 flex justify-end border-t bg-slate-50 px-4 py-3">
            <button class="btn-brand rounded-lg px-6 py-2 text-sm font-semibold">💾 {{ __('حفظ جميع التعديلات') }}</button>
        </div>
    @endif
</form>
@endsection
