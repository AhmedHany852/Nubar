@extends('layouts.dms')
@section('title', __('اللغات والترجمات'))

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold">🌐 {{ __('إدارة اللغات') }}</h1>
        <p class="text-sm text-slate-500">{{ __('إجمالي نصوص الواجهة:') }} {{ $totalKeys }}</p>
    </div>
    <a href="{{ route('admin.translations.index') }}" class="btn-brand rounded-lg px-4 py-2 text-sm font-semibold">
        ✏️ {{ __('محرر الترجمات') }}
    </a>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="overflow-x-auto rounded-xl border bg-white lg:col-span-2">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-start">{{ __('الرمز') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('اسم اللغة') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('الاتجاه') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('الحالة') }}</th>
                    <th class="px-4 py-3 text-end">{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($languages as $lang)
                    <tr>
                        <td class="px-4 py-3 font-mono font-semibold" dir="ltr">{{ $lang->code }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.languages.update', $lang) }}" class="flex flex-wrap items-center gap-2">
                                @csrf @method('PATCH')
                                <input type="text" name="name" value="{{ $lang->name }}" required
                                       class="w-32 rounded border border-slate-300 px-2 py-1 text-xs">
                                <select name="direction" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    <option value="rtl" @selected($lang->direction === 'rtl')>RTL</option>
                                    <option value="ltr" @selected($lang->direction === 'ltr')>LTR</option>
                                </select>
                                <label class="flex items-center gap-1 text-xs">
                                    <input type="checkbox" name="is_active" value="1" @checked($lang->is_active)>
                                    {{ __('نشطة') }}
                                </label>
                                <button class="rounded border px-2 py-1 text-xs hover:bg-slate-100">{{ __('حفظ') }}</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 uppercase text-xs text-slate-500">{{ $lang->direction }}</td>
                        <td class="px-4 py-3 text-xs">
                            @if ($lang->is_default)
                                <span class="font-semibold text-emerald-700">{{ __('الافتراضية') }}</span>
                            @elseif ($lang->is_active)
                                <span class="text-slate-600">{{ __('مفعّلة') }}</span>
                            @else
                                <span class="text-red-500">{{ __('معطّلة') }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-end text-xs">
                            <a href="{{ route('admin.translations.index', ['lang' => $lang->code]) }}" class="text-brand hover:underline">{{ __('ترجمة') }}</a>
                            @unless ($lang->is_default)
                                <form method="POST" action="{{ route('admin.languages.default', $lang) }}" class="ms-2 inline">
                                    @csrf
                                    <button class="text-slate-600 hover:underline">{{ __('تعيين كافتراضية') }}</button>
                                </form>
                            @endunless
                            @unless ($lang->isCore() || $lang->is_default)
                                <form method="POST" action="{{ route('admin.languages.destroy', $lang) }}" class="ms-2 inline"
                                      onsubmit="return confirm(@js(__('حذف اللغة نهائياً؟')))">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline">{{ __('حذف') }}</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <form method="POST" action="{{ route('admin.languages.store') }}" class="h-fit space-y-4 rounded-xl border bg-white p-5">
        @csrf
        <h2 class="text-base font-bold">➕ {{ __('إضافة لغة جديدة') }}</h2>
        <div>
            <label class="mb-1 block text-xs font-semibold">{{ __('رمز اللغة (مثل fr, tr, de)') }}</label>
            <input type="text" name="code" required dir="ltr" placeholder="fr"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold">{{ __('اسم اللغة (كما يظهر للمستخدم)') }}</label>
            <input type="text" name="name" required placeholder="Français"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-xs font-semibold">{{ __('اتجاه الكتابة') }}</label>
            <select name="direction" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="ltr">{{ __('من اليسار لليمين (LTR)') }}</option>
                <option value="rtl">{{ __('من اليمين لليسار (RTL)') }}</option>
            </select>
        </div>
        <button class="btn-brand w-full rounded-lg py-2 text-sm font-semibold">{{ __('إضافة اللغة') }}</button>
    </form>
</div>
@endsection
