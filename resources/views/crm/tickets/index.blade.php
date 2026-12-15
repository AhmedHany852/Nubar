@extends('layouts.dms')
@section('title', __('تذاكر الدعم الفني وخدمة العملاء'))

@section('content')
<div x-data="{ ticketModal: false }" class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">🎫 {{ __('تذاكر الدعم الفني وخدمة العملاء (SLA)') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('متابعة شكاوى وطلبات الدعم الفني لما بعد البيع مع مؤقت مستوى الخدمة SLA') }}</p>
        </div>

        <button type="button" @click="ticketModal = true"
                class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
            ➕ {{ __('فتح تذكرة جديدة') }}
        </button>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('تذاكر مفتوحة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-sky-700 tabular-nums">{{ $summary['open'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('تذاكر عاجلة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-amber-700 tabular-nums">{{ $summary['urgent'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('تجاوزت وقت الـ SLA') }}</div>
            <div class="mt-1.5 text-2xl font-bold {{ $summary['overdue_sla'] > 0 ? 'text-rose-700' : 'text-emerald-700' }} tabular-nums">{{ $summary['overdue_sla'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('تم حلها / مغلقة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ $summary['resolved'] }}</div>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('رقم التذكرة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الموضوع والعميل') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('التصنيف والأولوية') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('موعد SLA') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الحالة') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('تحديث') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tickets as $t)
                        @php
                            $slaOverdue = $t->sla_due_at && $t->sla_due_at->isPast() && !in_array($t->status, ['resolved', 'closed'], true);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono font-bold text-slate-800" dir="ltr">{{ $t->ticket_number }}</td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $t->subject }}</div>
                                <div class="text-[11px] text-slate-400">
                                    {{ $t->account?->display_name ?? '—' }} · {{ $t->assignee?->name ?? '—' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span>{{ __(\App\Models\CrmTicket::CATEGORIES[$t->category] ?? $t->category) }}</span> ·
                                <span class="font-bold {{ $t->priority === 'urgent' ? 'text-rose-700' : 'text-slate-700' }}">
                                    {{ __(\App\Models\CrmTicket::PRIORITIES[$t->priority] ?? $t->priority) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] {{ $slaOverdue ? 'font-bold text-rose-700' : 'text-slate-500' }}" dir="ltr">
                                {{ $t->sla_due_at?->format('Y-m-d H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('crm.tickets.status', $t) }}">
                                    @csrf @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" class="dms-select h-8 w-auto text-xs">
                                        @foreach (\App\Models\CrmTicket::STATUSES as $sk => $sl)
                                            <option value="{{ $sk }}" @selected($t->status === $sk)>{{ __($sl) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-end">
                                @if (auth()->user()->isSuperAdmin() || (int) $t->created_by === (int) auth()->id())
                                    <form method="POST" action="{{ route('crm.tickets.destroy', $t) }}" onsubmit="return confirm(@js(__('حذف هذه التذكرة؟')))">
                                        @csrf @method('DELETE')
                                        <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-xs text-slate-400">{{ __('لا توجد تذاكر دعم فني مسجلة') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($tickets->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $tickets->links() }}</div>
        @endif
    </div>

    {{-- New Ticket Modal --}}
    <div x-show="ticketModal" x-cloak @keydown.escape.window="ticketModal = false" @click.self="ticketModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('crm.tickets.store') }}" @click.stop
              class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">🎫 {{ __('فتح تذكرة دعم فني') }}</h3>
                <button type="button" @click="ticketModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-3 p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('موضوع التذكرة') }} *</label>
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
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المسؤول') }}</label>
                        <select name="assigned_to" class="dms-select">
                            @foreach ($owners as $u)
                                <option value="{{ $u->id }}" @selected($u->id === auth()->id())>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('التصنيف') }}</label>
                        <select name="category" class="dms-select">
                            @foreach (\App\Models\CrmTicket::CATEGORIES as $ck => $cl)
                                <option value="{{ $ck }}">{{ __($cl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الأولوية') }}</label>
                        <select name="priority" class="dms-select">
                            @foreach (\App\Models\CrmTicket::PRIORITIES as $pk => $pl)
                                <option value="{{ $pk }}" @selected($pk === 'medium')>{{ __($pl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('SLA (ساعات)') }}</label>
                        <input type="number" min="1" max="720" name="sla_hours" placeholder="24" dir="ltr" class="dms-input">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('التفاصيل') }}</label>
                    <textarea name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="ticketModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('فتح التذكرة') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
