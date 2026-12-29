@extends('layouts.dms')
@section('title', __('العملاء والحسابات (360°)'))

@section('content')
<div x-data="{ accountModal: false }" class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">🏢 {{ __('العملاء والحسابات (360°)') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('دليل شركات وعملاء الشركة، جهات الاتصال، قيمة الصفقات والربط المباشر بأرشيف الملفات') }}</p>
        </div>

        <button type="button" @click="accountModal = true"
                class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
            ➕ {{ __('إضافة عميل / شركة') }}
        </button>
    </div>

    <form method="GET" action="{{ route('crm.accounts.index') }}" class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="min-w-[220px] flex-1">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث باسم العميل، الكود، الهاتف، البريد...') }}" class="dms-input h-9">
        </div>
        <select name="account_type" class="dms-select h-9 w-auto min-w-[150px]">
            <option value="">{{ __('كل الأنواع') }}</option>
            @foreach (\App\Models\CrmAccount::TYPES as $tk => $tl)
                <option value="{{ $tk }}" @selected(request('account_type') === $tk)>{{ __($tl) }}</option>
            @endforeach
        </select>
        <select name="rating" class="dms-select h-9 w-auto min-w-[130px]">
            <option value="">{{ __('كل التقييمات') }}</option>
            @foreach (\App\Models\CrmAccount::RATINGS as $rk => $rl)
                <option value="{{ $rk }}" @selected(request('rating') === $rk)>{{ __($rl) }}</option>
            @endforeach
        </select>
        <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('عرض') }}</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('العميل / الشركة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('النوع والتصنيف') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('التواصل') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('إيراد الصفقات الفائزة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('صفقات مفتوحة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الأرشيف والنشاط') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($accounts as $acc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <a href="{{ route('crm.accounts.show', $acc) }}" class="font-bold text-slate-900 hover:text-brand">
                                    {{ $acc->display_name }}
                                </a>
                                <div class="text-[11px] text-slate-400">{{ $acc->code }} @if ($acc->industry) · {{ $acc->industry }} @endif @if ($acc->city) · {{ $acc->city }} @endif</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">
                                    {{ __(\App\Models\CrmAccount::TYPES[$acc->account_type] ?? $acc->account_type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-[11px]" dir="ltr">{{ $acc->mobile ?: ($acc->phone ?: '—') }}</div>
                                <div class="text-[10px] text-slate-400" dir="ltr">{{ $acc->email ?: '' }}</div>
                            </td>
                            <td class="px-4 py-3 font-bold text-emerald-700 tabular-nums">{{ number_format((float) ($acc->won_revenue ?? 0), 2, '.', '') }}</td>
                            <td class="px-4 py-3 font-semibold text-sky-700 tabular-nums">{{ number_format((float) ($acc->open_pipeline ?? 0), 2, '.', '') }}</td>
                            <td class="px-4 py-3 text-[11px] text-slate-600">
                                <span>{{ $acc->contacts_count }} {{ __('جهات اتصال') }} · {{ $acc->deals_count }} {{ __('صفقات') }}</span>
                                @if ($acc->folder)
                                    <div>
                                        <a href="{{ route('folders.show', $acc->folder) }}" class="text-brand hover:underline">📁 {{ $acc->folder->display_name }}</a>
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-end">
                                <a href="{{ route('crm.accounts.show', $acc) }}" class="font-semibold text-brand hover:underline">{{ __('ملف 360°') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-xs text-slate-400">{{ __('لا يوجد عملاء مسجلون بعد') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($accounts->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $accounts->links() }}</div>
        @endif
    </div>

    {{-- New Account Modal --}}
    <div x-show="accountModal" x-cloak @keydown.escape.window="accountModal = false" @click.self="accountModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('crm.accounts.store') }}" @click.stop
              class="w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">🏢 {{ __('إضافة حساب عميل جديد') }}</h3>
                <button type="button" @click="accountModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="max-h-[75vh] space-y-4 overflow-y-auto p-6">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الاسم (عربي)') }} *</label>
                        <input type="text" name="name" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الاسم (إنجليزي)') }}</label>
                        <input type="text" name="name_en" dir="ltr" class="dms-input">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الموبايل') }}</label>
                        <input type="text" name="mobile" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('البريد الإلكتروني') }}</label>
                        <input type="email" name="email" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('النشاط / الصناعة') }}</label>
                        <input type="text" name="industry" class="dms-input">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('النوع') }}</label>
                        <select name="account_type" class="dms-select">
                            @foreach (\App\Models\CrmAccount::TYPES as $tk => $tl)
                                <option value="{{ $tk }}">{{ __($tl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('التقييم') }}</label>
                        <select name="rating" class="dms-select">
                            @foreach (\App\Models\CrmAccount::RATINGS as $rk => $rl)
                                <option value="{{ $rk }}">{{ __($rl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الرقم الضريبي') }}</label>
                        <input type="text" name="tax_number" dir="ltr" class="dms-input">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ربط بفولدر أرشيف DMS') }}</label>
                        <select name="folder_id" class="dms-select"
                                data-quick-add-url="{{ route('folders.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-extra='@json(["module" => "crm"])'
                                data-quick-add-label="{{ __('إضافة فولدر جديد...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم الفولدر الجديد...') }}"
                                data-quick-add-sync="dms_folder">
                            <option value="">{{ __('بدون ربط') }}</option>
                            @foreach ($folders as $f)
                                <option value="{{ $f->id }}">{{ $f->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('مسؤول الحساب') }}</label>
                        <select name="owner_id" class="dms-select">
                            @foreach ($owners as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المدينة') }}</label>
                        <input type="text" name="city" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الحد الائتماني') }}</label>
                        <input type="number" step="0.01" min="0" name="credit_limit" value="0" dir="ltr" class="dms-input">
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="accountModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
