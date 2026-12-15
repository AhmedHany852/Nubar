@extends('layouts.dms')
@section('title', __('المتابعات والمهام (Activities)'))

@section('content')
<div x-data="{
        actModal: false,
        completeModal: false,
        completeAction: '',
        cf: { outcome: '', next_subject: '', next_due_at: '{{ now()->addDays(2)->format('Y-m-d\TH:i') }}' },
        openComplete(url) {
            this.completeAction = url;
            this.cf = { outcome: '', next_subject: '', next_due_at: '{{ now()->addDays(2)->format('Y-m-d\TH:i') }}' };
            this.completeModal = true;
        }
     }"
     class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">📅 {{ __('المتابعات والمكالمات والمهام (Activities)') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('إدارة المكالمات، الاجتماعات، رسائل الواتساب، وجدولة المتابعة القادمة بضغطة واحدة') }}</p>
        </div>

        <button type="button" @click="actModal = true"
                class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
            ➕ {{ __('تسجيل متابعة / مهمة') }}
        </button>
    </div>

    {{-- Bucket Tabs --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        <a href="{{ route('crm.activities.index', ['bucket' => 'overdue']) }}"
           class="rounded-xl border p-4 transition {{ $bucket === 'overdue' ? 'border-rose-500 bg-rose-50' : 'border-slate-200 bg-white hover:border-slate-300' }}">
            <div class="text-xs text-rose-700 font-semibold">{{ __('متأخرة ⚠️') }}</div>
            <div class="mt-1 text-2xl font-bold text-rose-800 tabular-nums">{{ $summary['overdue'] }}</div>
        </a>
        <a href="{{ route('crm.activities.index', ['bucket' => 'today']) }}"
           class="rounded-xl border p-4 transition {{ $bucket === 'today' ? 'border-amber-500 bg-amber-50' : 'border-slate-200 bg-white hover:border-slate-300' }}">
            <div class="text-xs text-amber-700 font-semibold">{{ __('مهام اليوم') }}</div>
            <div class="mt-1 text-2xl font-bold text-amber-800 tabular-nums">{{ $summary['today'] }}</div>
        </a>
        <a href="{{ route('crm.activities.index', ['bucket' => 'upcoming']) }}"
           class="rounded-xl border p-4 transition {{ $bucket === 'upcoming' ? 'border-sky-500 bg-sky-50' : 'border-slate-200 bg-white hover:border-slate-300' }}">
            <div class="text-xs text-sky-700 font-semibold">{{ __('القادمة') }}</div>
            <div class="mt-1 text-2xl font-bold text-sky-800 tabular-nums">{{ $summary['upcoming'] }}</div>
        </a>
        <a href="{{ route('crm.activities.index', ['bucket' => 'completed']) }}"
           class="rounded-xl border p-4 transition {{ $bucket === 'completed' ? 'border-emerald-500 bg-emerald-50' : 'border-slate-200 bg-white hover:border-slate-300' }}">
            <div class="text-xs text-emerald-700 font-semibold">{{ __('المكتملة') }}</div>
            <div class="mt-1 text-2xl font-bold text-emerald-800 tabular-nums">{{ $summary['completed'] }}</div>
        </a>
        <a href="{{ route('crm.activities.index', ['bucket' => 'all']) }}"
           class="rounded-xl border p-4 transition {{ $bucket === 'all' ? 'border-slate-900 bg-slate-50' : 'border-slate-200 bg-white hover:border-slate-300' }}">
            <div class="text-xs text-slate-600 font-semibold">{{ __('عرض الكل') }}</div>
            <div class="mt-1 text-2xl font-bold text-slate-900 tabular-nums">{{ $summary['overdue'] + $summary['today'] + $summary['upcoming'] + $summary['completed'] }}</div>
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="divide-y divide-slate-100">
            @forelse ($activities as $act)
                @php
                    $isOverdue = $act->status === 'planned' && $act->due_at && $act->due_at->isPast();
                @endphp
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 text-xs hover:bg-slate-50/70">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700">
                                {{ __(\App\Models\CrmActivity::TYPES[$act->type] ?? $act->type) }}
                            </span>
                            <span class="font-bold text-slate-900">{{ $act->subject }}</span>
                            @if ($isOverdue)
                                <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-700">{{ __('متأخرة') }}</span>
                            @endif
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $act->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                {{ __(\App\Models\CrmActivity::STATUSES[$act->status] ?? $act->status) }}
                            </span>
                        </div>
                        <div class="mt-1 text-[11px] text-slate-500">
                            @if ($act->account) 🏢 {{ $act->account->display_name }} · @endif
                            @if ($act->deal) 💼 {{ $act->deal->title }} · @endif
                            @if ($act->lead) 🎯 {{ $act->lead->name }} · @endif
                            👤 {{ $act->assignee?->name ?? '—' }} ·
                            <span dir="ltr">{{ $act->due_at?->format('Y-m-d H:i') }}</span>
                        </div>
                        @if ($act->outcome)
                            <div class="mt-1 text-[11px] font-medium text-emerald-700">{{ __('النتيجة') }}: {{ $act->outcome }}</div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        @if ($act->status === 'planned')
                            <button type="button" @click="openComplete('{{ route('crm.activities.complete', $act) }}')"
                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-emerald-700">
                                ✓ {{ __('إتمام ومتابعة') }}
                            </button>
                        @endif
                        @if (auth()->user()->isSuperAdmin() || (int) $act->created_by === (int) auth()->id())
                            <form method="POST" action="{{ route('crm.activities.destroy', $act) }}" onsubmit="return confirm(@js(__('حذف هذه المتابعة؟')))">
                                @csrf @method('DELETE')
                                <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-5 py-12 text-center text-xs text-slate-400">{{ __('لا توجد متابعات في هذا القسم') }}</p>
            @endforelse
        </div>
        @if ($activities->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $activities->links() }}</div>
        @endif
    </div>

    {{-- Create Activity Modal --}}
    <div x-show="actModal" x-cloak @keydown.escape.window="actModal = false" @click.self="actModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('crm.activities.store') }}" @click.stop
              class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">📅 {{ __('تسجيل متابعة جديدة') }}</h3>
                <button type="button" @click="actModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-3 p-6">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('النوع') }} *</label>
                        <select name="type" class="dms-select">
                            @foreach (\App\Models\CrmActivity::TYPES as $tk => $tl)
                                <option value="{{ $tk }}">{{ __($tl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الموعد') }}</label>
                        <input type="datetime-local" name="due_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="dms-input">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الموضوع') }} *</label>
                    <input type="text" name="subject" required class="dms-input">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('العميل / الحساب') }}</label>
                        <select name="account_id" class="dms-select"
                                data-quick-add-url="{{ route('crm.accounts.quick') }}"
                                data-quick-add-field="name"
                                data-quick-add-label="{{ __('إضافة عميل جديد...') }}"
                                data-quick-add-placeholder="{{ __('اكتب اسم العميل الجديد...') }}"
                                data-quick-add-sync="crm_account">
                            <option value="">{{ __('بدون') }}</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الصفقة') }}</label>
                        <select name="deal_id" class="dms-select">
                            <option value="">{{ __('بدون') }}</option>
                            @foreach ($deals as $dl)
                                <option value="{{ $dl->id }}">{{ $dl->code }} · {{ $dl->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('العميل المحتمل (Lead)') }}</label>
                        <select name="lead_id" class="dms-select">
                            <option value="">{{ __('بدون') }}</option>
                            @foreach ($leads as $ld)
                                <option value="{{ $ld->id }}">{{ $ld->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المسؤول') }}</label>
                        <select name="assigned_to" class="dms-select">
                            @foreach ($owners as $u)
                                <option value="{{ $u->id }}" @selected($u->id === auth()->id())>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="actModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>

    {{-- Complete + Schedule Next Follow-up Modal --}}
    <div x-show="completeModal" x-cloak @keydown.escape.window="completeModal = false" @click.self="completeModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" :action="completeAction" @click.stop
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf @method('PATCH')
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">✓ {{ __('إتمام المتابعة وجدولة التالية') }}</h3>
                <button type="button" @click="completeModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('نتيجة المتابعة الحالية') }}</label>
                    <input type="text" name="outcome" x-model="cf.outcome" placeholder="{{ __('مثال: طلب عرض سعر محدث') }}" class="dms-input">
                </div>
                <div class="rounded-xl border border-sky-100 bg-sky-50/50 p-3 space-y-3">
                    <div class="text-xs font-bold text-sky-900">🔁 {{ __('جدولة المتابعة القادمة تلقائياً (اختياري)') }}</div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('عنوان المتابعة القادمة') }}</label>
                        <input type="text" name="next_subject" x-model="cf.next_subject" placeholder="{{ __('اتصال للمتابعة بعد إرسال العرض') }}" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('موعد المتابعة القادمة') }}</label>
                        <input type="datetime-local" name="next_due_at" x-model="cf.next_due_at" class="dms-input">
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="completeModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white">✓ {{ __('تأكيد الإتمام') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
