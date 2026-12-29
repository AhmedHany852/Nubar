@extends('layouts.dms')
@section('title', $account->display_name)

@section('content')
<div x-data="{ tab: 'overview', editModal: false, contactModal: false, dealModal: false }" class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('crm.accounts.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-700">← {{ __('العملاء والحسابات') }}</a>
                <span class="font-mono text-xs text-slate-400">{{ $account->code }}</span>
                <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700">
                    {{ __(\App\Models\CrmAccount::TYPES[$account->account_type] ?? $account->account_type) }}
                </span>
            </div>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">🏢 {{ $account->display_name }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ $account->industry ?: '—' }} · {{ $account->city ?: '—' }} · {{ __('المسؤول') }}: {{ $account->owner?->name ?? '—' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($account->folder)
                <a href="{{ route('folders.show', $account->folder) }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 text-xs font-semibold text-amber-900 hover:bg-amber-100">
                    📁 {{ __('أرشيف العميل في DMS') }}
                </a>
            @endif
            <button type="button" @click="contactModal = true"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                👤 {{ __('إضافة جهة اتصال') }}
            </button>
            <button type="button" @click="dealModal = true"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold">
                ➕ {{ __('صفقة جديدة') }}
            </button>
            <button type="button" @click="editModal = true"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                ✏️ {{ __('تعديل') }}
            </button>
        </div>
    </div>

    {{-- Account 360 KPI Strip --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي الصفقات الفائزة (LTV)') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($wonTotal, 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('صفقات مفتوحة حالياً') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-sky-700 tabular-nums">{{ number_format($openTotal, 2, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('جهات الاتصال') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $account->contacts->count() }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('عروض الأسعار') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-indigo-700 tabular-nums">{{ $account->quotes->count() }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('تذاكر الدعم الفني') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-amber-700 tabular-nums">{{ $account->tickets->count() }}</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Left: Contacts & Info --}}
        <div class="space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">📋 {{ __('بيانات الحساب') }}</h2>
                <dl class="space-y-2 text-xs">
                    <div class="flex justify-between"><dt class="text-slate-400">{{ __('الموبايل') }}</dt><dd class="font-mono font-semibold" dir="ltr">{{ $account->mobile ?: ($account->phone ?: '—') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">{{ __('البريد') }}</dt><dd class="font-mono" dir="ltr">{{ $account->email ?: '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">{{ __('الرقم الضريبي') }}</dt><dd class="font-mono" dir="ltr">{{ $account->tax_number ?: '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">{{ __('الحد الائتماني') }}</dt><dd class="font-semibold tabular-nums">{{ number_format($account->credit_limit, 2, '.', '') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">{{ __('العنوان') }}</dt><dd>{{ $account->address ?: '—' }}</dd></div>
                </dl>
                @if ($account->notes)
                    <p class="mt-3 rounded-lg bg-slate-50 p-2.5 text-xs text-slate-600">{{ $account->notes }}</p>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">👥 {{ __('جهات الاتصال') }}</h2>
                    <button type="button" @click="contactModal = true" class="text-xs font-semibold text-brand hover:underline">+ {{ __('إضافة') }}</button>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($account->contacts as $c)
                        <div class="py-2.5">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">
                                    {{ $c->name }}
                                    @if ($c->is_primary)
                                        <span class="ms-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] text-emerald-700">{{ __('رئيسي') }}</span>
                                    @endif
                                </span>
                                <form method="POST" action="{{ route('crm.contacts.destroy', $c) }}" onsubmit="return confirm(@js(__('حذف جهة الاتصال؟')))">
                                    @csrf @method('DELETE')
                                    <button class="text-[11px] text-rose-600 hover:underline">{{ __('حذف') }}</button>
                                </form>
                            </div>
                            <div class="text-[11px] text-slate-400">{{ $c->job_title ?: '' }}</div>
                            <div class="mt-0.5 font-mono text-[11px] text-slate-600" dir="ltr">{{ $c->mobile ?: $c->phone }} @if ($c->email) · {{ $c->email }} @endif</div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-400">{{ __('لا توجد جهات اتصال مضافة') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right: Deals, Quotes & Activities Timeline --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">💼 {{ __('الصفقات والفرص البيعية') }}</h2>
                    <button type="button" @click="dealModal = true" class="text-xs font-semibold text-brand hover:underline">+ {{ __('صفقة جديدة') }}</button>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($account->deals as $d)
                        <div class="flex items-center justify-between gap-3 py-3">
                            <div>
                                <a href="{{ route('crm.deals.show', $d) }}" class="font-bold text-slate-900 hover:text-brand">{{ $d->title }}</a>
                                <div class="text-[11px] text-slate-400">{{ $d->code }} · {{ $d->stage?->display_name }} ({{ $d->probability }}%)</div>
                            </div>
                            <div class="text-end tabular-nums">
                                <div class="font-bold text-slate-900">{{ number_format($d->amount, 2, '.', '') }} {{ $d->currency }}</div>
                                <div class="text-[10px] text-slate-400">{{ $d->expected_close_date?->format('Y/m/d') ?? '—' }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-slate-400">{{ __('لا توجد صفقات مسجلة لهذا العميل') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🧾 {{ __('عروض الأسعار المرتبطة') }}</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($account->quotes as $qt)
                        <div class="flex items-center justify-between py-2.5">
                            <div>
                                <a href="{{ route('crm.quotes.show', $qt) }}" class="font-mono font-bold text-brand hover:underline">{{ $qt->quote_number }}</a>
                                <span class="ms-2 rounded bg-slate-100 px-1.5 py-0.5 text-[10px]">{{ __(\App\Models\CrmQuote::STATUSES[$qt->status] ?? $qt->status) }}</span>
                            </div>
                            <span class="font-bold tabular-nums">{{ number_format($qt->total_amount, 2, '.', '') }} {{ $qt->currency }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-400">{{ __('لا توجد عروض أسعار') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🕒 {{ __('سجل المتابعات والأنشطة') }}</h2>
                <form method="POST" action="{{ route('crm.activities.store') }}" class="mb-4 flex flex-wrap gap-2 rounded-xl bg-slate-50 p-3">
                    @csrf
                    <input type="hidden" name="account_id" value="{{ $account->id }}">
                    <select name="type" class="dms-select h-9 w-auto">
                        @foreach (\App\Models\CrmActivity::TYPES as $tk => $tl)
                            <option value="{{ $tk }}">{{ __($tl) }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="subject" required placeholder="{{ __('ملخص المكالمة أو الملاحظة أو المهمة القادمة...') }}" class="dms-input h-9 flex-1">
                    <input type="datetime-local" name="due_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="dms-input h-9 w-auto">
                    <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('إضافة') }}</button>
                </form>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($account->activities as $act)
                        <div class="flex items-center justify-between gap-2 py-2.5">
                            <div>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold">{{ __(\App\Models\CrmActivity::TYPES[$act->type] ?? $act->type) }}</span>
                                <span class="ms-1 font-semibold text-slate-900">{{ $act->subject }}</span>
                                @if ($act->outcome)
                                    <span class="ms-1 text-emerald-700">· {{ $act->outcome }}</span>
                                @endif
                            </div>
                            <span class="text-[11px] text-slate-400" dir="ltr">{{ $act->due_at?->format('Y/m/d H:i') }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-400">{{ __('لا توجد أنشطة مسجلة بعد') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Contact Modal --}}
    <div x-show="contactModal" x-cloak @keydown.escape.window="contactModal = false" @click.self="contactModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('crm.accounts.contacts.store', $account) }}" @click.stop
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">👤 {{ __('إضافة جهة اتصال') }}</h3>
                <button type="button" @click="contactModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-3 p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الاسم') }} *</label>
                    <input type="text" name="name" required class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المنصب الوظيفي') }}</label>
                    <input type="text" name="job_title" class="dms-input">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الموبايل') }}</label>
                        <input type="text" name="mobile" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('البريد') }}</label>
                        <input type="email" name="email" dir="ltr" class="dms-input">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs">
                    <input type="checkbox" name="is_primary" value="1">
                    {{ __('جهة الاتصال الرئيسية للحساب') }}
                </label>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="contactModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>

    {{-- Deal Modal --}}
    <div x-show="dealModal" x-cloak @keydown.escape.window="dealModal = false" @click.self="dealModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('crm.deals.store') }}" @click.stop
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <input type="hidden" name="account_id" value="{{ $account->id }}">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">💼 {{ __('صفقة جديدة للعميل') }}</h3>
                <button type="button" @click="dealModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-3 p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('عنوان الصفقة') }} *</label>
                    <input type="text" name="title" required class="dms-input">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('القيمة') }} *</label>
                        <input type="number" step="0.01" min="0" name="amount" required dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المرحلة') }} *</label>
                        <select name="stage_id" required class="dms-select"
                                data-quick-add-url="{{ route('crm.stages.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-label="{{ __('إضافة مرحلة جديدة...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم المرحلة الجديدة...') }}"
                                data-quick-add-sync="crm_stage">
                            @foreach ($stages as $st)
                                <option value="{{ $st->id }}">{{ $st->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الأولوية') }}</label>
                        <select name="priority" class="dms-select">
                            @foreach (\App\Models\CrmDeal::PRIORITIES as $pk => $pl)
                                <option value="{{ $pk }}" @selected($pk === 'medium')>{{ __($pl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('تاريخ الإغلاق المتوقع') }}</label>
                        <input type="date" name="expected_close_date" value="{{ now()->addDays(14)->toDateString() }}" class="dms-input">
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="dealModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>

    {{-- Edit Account Modal --}}
    <div x-show="editModal" x-cloak @keydown.escape.window="editModal = false" @click.self="editModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('crm.accounts.update', $account) }}" @click.stop
              class="w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">✏️ {{ __('تعديل بيانات الحساب') }}</h3>
                <button type="button" @click="editModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="max-h-[75vh] space-y-3 overflow-y-auto p-6">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الاسم (عربي)') }} *</label>
                        <input type="text" name="name" value="{{ $account->name }}" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الاسم (إنجليزي)') }}</label>
                        <input type="text" name="name_en" value="{{ $account->name_en }}" dir="ltr" class="dms-input">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الموبايل') }}</label>
                        <input type="text" name="mobile" value="{{ $account->mobile }}" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('البريد') }}</label>
                        <input type="email" name="email" value="{{ $account->email }}" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الرقم الضريبي') }}</label>
                        <input type="text" name="tax_number" value="{{ $account->tax_number }}" dir="ltr" class="dms-input">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('النوع') }}</label>
                        <select name="account_type" class="dms-select">
                            @foreach (\App\Models\CrmAccount::TYPES as $tk => $tl)
                                <option value="{{ $tk }}" @selected($account->account_type === $tk)>{{ __($tl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('التقييم') }}</label>
                        <select name="rating" class="dms-select">
                            @foreach (\App\Models\CrmAccount::RATINGS as $rk => $rl)
                                <option value="{{ $rk }}" @selected($account->rating === $rk)>{{ __($rl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('فولدر DMS') }}</label>
                        <select name="folder_id" class="dms-select"
                                data-quick-add-url="{{ route('folders.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-extra='@json(["module" => "crm"])'
                                data-quick-add-label="{{ __('إضافة فولدر جديد...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم الفولدر الجديد...') }}"
                                data-quick-add-sync="dms_folder">
                            <option value="">{{ __('بدون ربط') }}</option>
                            @foreach ($folders as $f)
                                <option value="{{ $f->id }}" @selected($account->folder_id === $f->id)>{{ $f->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المسؤول') }}</label>
                        <select name="owner_id" class="dms-select">
                            @foreach ($owners as $u)
                                <option value="{{ $u->id }}" @selected($account->owner_id === $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الحد الائتماني') }}</label>
                        <input type="number" step="0.01" min="0" name="credit_limit" value="{{ $account->credit_limit }}" dir="ltr" class="dms-input">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                    <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $account->notes }}</textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="editModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
