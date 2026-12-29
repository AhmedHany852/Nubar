@extends('layouts.dms')
@section('title', $deal->title)

@section('content')
<div x-data="{ editModal: false, treasuryModal: false }" class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('crm.deals.index') }}" class="font-semibold text-slate-400 hover:text-slate-700">← {{ __('مسار الصفقات') }}</a>
                <span class="font-mono text-slate-400">{{ $deal->code }}</span>
                @if ($deal->is_rotting)
                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700">⚠️ {{ __('صفقة متأخرة المتابعة') }}</span>
                @endif
                @if ($deal->treasury_line_id)
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">💰 {{ __('تم التحصيل والترحيل للخزنة') }}</span>
                @endif
            </div>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">💼 {{ $deal->title }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                @if ($deal->account)
                    <a href="{{ route('crm.accounts.show', $deal->account) }}" class="font-semibold text-brand hover:underline">🏢 {{ $deal->account->display_name }}</a> ·
                @endif
                {{ __('المسؤول') }}: {{ $deal->owner?->name ?? '—' }} · {{ __('الاحتمالية') }}: {{ $deal->probability }}%
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if (auth()->user()->canAccessTreasury() && !$deal->treasury_line_id)
                <button type="button" @click="treasuryModal = true"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700">
                    💰 {{ __('تحصيل وترحيل للخزنة') }}
                </button>
            @endif
            <a href="{{ route('crm.quotes.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                🧾 {{ __('عروض الأسعار') }}
            </a>
            <button type="button" @click="editModal = true"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                ✏️ {{ __('تعديل') }}
            </button>
        </div>
    </div>

    {{-- Interactive Clickable Stage Pipeline Stepper (Odoo-style) --}}
    <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
        <div class="flex flex-wrap gap-2">
            @foreach ($stages as $st)
                @php
                    $isCurrent = $deal->stage_id === $st->id;
                    $btnStyle = $isCurrent
                        ? ($st->is_won ? 'bg-emerald-600 text-white' : ($st->is_lost ? 'bg-rose-600 text-white' : 'btn-brand'))
                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200';
                @endphp
                <form method="POST" action="{{ route('crm.deals.move', $deal) }}" class="flex-1 min-w-[120px]">
                    @csrf @method('PATCH')
                    <input type="hidden" name="stage_id" value="{{ $st->id }}">
                    <button class="w-full rounded-lg px-3 py-2 text-center text-xs font-bold transition {{ $btnStyle }}">
                        {{ $st->display_name }}
                        <span class="ms-1 text-[10px] opacity-80">({{ $st->probability }}%)</span>
                    </button>
                </form>
            @endforeach
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Left Column: Deal Info --}}
        <div class="space-y-6">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">📊 {{ __('تفاصيل الصفقة') }}</h2>
                <dl class="space-y-2.5 text-xs">
                    <div class="flex justify-between">
                        <dt class="text-slate-400">{{ __('قيمة الصفقة') }}</dt>
                        <dd class="text-base font-bold text-slate-900 tabular-nums">{{ number_format($deal->amount, 2, '.', '') }} {{ $deal->currency }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">{{ __('القيمة الموزونة') }}</dt>
                        <dd class="font-bold text-indigo-700 tabular-nums">{{ number_format($deal->weighted_amount, 2, '.', '') }} {{ $deal->currency }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">{{ __('تاريخ الإغلاق المتوقع') }}</dt>
                        <dd class="font-mono" dir="ltr">{{ $deal->expected_close_date?->format('Y/m/d') ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">{{ __('الأولوية') }}</dt>
                        <dd>{{ __(\App\Models\CrmDeal::PRIORITIES[$deal->priority] ?? $deal->priority) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">{{ __('الخطوة التالية') }}</dt>
                        <dd class="font-semibold text-amber-700">{{ $deal->next_step ?: '—' }}</dd>
                    </div>
                </dl>
                @if ($deal->notes)
                    <p class="mt-3 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">{{ $deal->notes }}</p>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🧾 {{ __('عروض أسعار الصفقة') }}</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($deal->quotes as $qt)
                        <div class="flex items-center justify-between py-2.5">
                            <a href="{{ route('crm.quotes.show', $qt) }}" class="font-mono font-bold text-brand hover:underline">{{ $qt->quote_number }}</a>
                            <span class="font-bold tabular-nums">{{ number_format($qt->total_amount, 2, '.', '') }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-400">{{ __('لا توجد عروض أسعار مرتبطة') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column: Timeline & Follow-ups --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🕒 {{ __('سجل المتابعات والأنشطة') }}</h2>

                <form method="POST" action="{{ route('crm.activities.store') }}" class="mb-5 grid gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-4">
                    @csrf
                    <input type="hidden" name="deal_id" value="{{ $deal->id }}">
                    <input type="hidden" name="account_id" value="{{ $deal->account_id }}">
                    <select name="type" class="dms-select h-9">
                        @foreach (\App\Models\CrmActivity::TYPES as $tk => $tl)
                            <option value="{{ $tk }}">{{ __($tl) }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="subject" required placeholder="{{ __('موضوع المكالمة / الاجتماع / المهمة...') }}" class="dms-input h-9 sm:col-span-2">
                    <input type="datetime-local" name="due_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="dms-input h-9">
                    <input type="text" name="outcome" placeholder="{{ __('النتيجة / ملاحظات سريعة (اختياري)') }}" class="dms-input h-9 sm:col-span-3">
                    <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">➕ {{ __('تسجيل متابعة') }}</button>
                </form>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($deal->activities as $act)
                        <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold">{{ __(\App\Models\CrmActivity::TYPES[$act->type] ?? $act->type) }}</span>
                                    <span class="font-bold text-slate-900">{{ $act->subject }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] {{ $act->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                        {{ __(\App\Models\CrmActivity::STATUSES[$act->status] ?? $act->status) }}
                                    </span>
                                </div>
                                @if ($act->outcome)
                                    <div class="mt-1 text-emerald-700">{{ $act->outcome }}</div>
                                @endif
                                <div class="mt-0.5 text-[11px] text-slate-400" dir="ltr">
                                    {{ $act->due_at?->format('Y/m/d H:i') }} · {{ $act->assignee?->name }}
                                </div>
                            </div>
                            @if ($act->status === 'planned')
                                <form method="POST" action="{{ route('crm.activities.complete', $act) }}">
                                    @csrf @method('PATCH')
                                    <button class="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700">✓ {{ __('إتمام') }}</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="py-8 text-center text-slate-400">{{ __('لا توجد أنشطة مسجلة لهذه الصفقة بعد') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Post to Treasury Modal --}}
    @if (auth()->user()->canAccessTreasury() && !$deal->treasury_line_id)
        <div x-show="treasuryModal" x-cloak @keydown.escape.window="treasuryModal = false" @click.self="treasuryModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
            <form method="POST" action="{{ route('crm.deals.treasury', $deal) }}" @click.stop
                  class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                @csrf
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">💰 {{ __('تحصيل الصفقة في يومية الخزنة') }}</h3>
                    <button type="button" @click="treasuryModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <div class="space-y-4 p-6">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('دفتر الخزنة') }} *</label>
                        <select name="treasury_sheet_id" required class="dms-select"
                                data-quick-add-url="{{ route('treasury.quick_sheet') }}"
                                data-quick-add-field="title"
                                data-quick-add-label="{{ __('إضافة خزنة جديدة...') }}"
                                data-quick-add-placeholder="{{ __('اسم الخزنة الجديدة...') }}"
                                data-quick-add-sync="treasury_sheet">
                            @foreach ($sheets as $sh)
                                <option value="{{ $sh->id }}">{{ $sh->display_title }} ({{ $sh->currency }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المبلغ المحصل') }} *</label>
                            <input type="number" step="0.01" min="0.01" name="collected_amount" value="{{ $deal->amount }}" required dir="ltr" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('تاريخ التحصيل') }} *</label>
                            <input type="date" name="entry_date" value="{{ now()->toDateString() }}" required class="dms-input">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ملاحظات القيد') }}</label>
                        <input type="text" name="notes" value="{{ $deal->title }}" class="dms-input">
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                    <button type="button" @click="treasuryModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                    <button class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700">💰 {{ __('ترحيل للخزنة') }}</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Edit Deal Modal --}}
    <div x-show="editModal" x-cloak @keydown.escape.window="editModal = false" @click.self="editModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('crm.deals.update', $deal) }}" @click.stop
              class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">✏️ {{ __('تعديل الصفقة') }}</h3>
                <button type="button" @click="editModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-3 p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('عنوان الصفقة') }} *</label>
                    <input type="text" name="title" value="{{ $deal->title }}" required class="dms-input">
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('القيمة') }} *</label>
                        <input type="number" step="0.01" min="0" name="amount" value="{{ $deal->amount }}" required dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الاحتمالية %') }} *</label>
                        <input type="number" min="0" max="100" name="probability" value="{{ $deal->probability }}" required dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المرحلة') }}</label>
                        <select name="stage_id" class="dms-select"
                                data-quick-add-url="{{ route('crm.stages.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-label="{{ __('إضافة مرحلة جديدة...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم المرحلة الجديدة...') }}"
                                data-quick-add-sync="crm_stage">
                            @foreach ($stages as $st)
                                <option value="{{ $st->id }}" @selected($deal->stage_id === $st->id)>{{ $st->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الأولوية') }}</label>
                        <select name="priority" class="dms-select">
                            @foreach (\App\Models\CrmDeal::PRIORITIES as $pk => $pl)
                                <option value="{{ $pk }}" @selected($deal->priority === $pk)>{{ __($pl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('تاريخ الإغلاق المتوقع') }}</label>
                        <input type="date" name="expected_close_date" value="{{ $deal->expected_close_date?->format('Y-m-d') }}" class="dms-input">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الخطوة التالية') }}</label>
                    <input type="text" name="next_step" value="{{ $deal->next_step }}" class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                    <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $deal->notes }}</textarea>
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
