@extends('layouts.dms')
@section('title', __('العملاء المحتملون (Leads)'))

@section('content')
<div x-data="{
        leadModal: false,
        convertModal: false,
        leadAction: '{{ route('crm.leads.store') }}',
        leadMethod: 'POST',
        convertAction: '',
        lf: {
            id: null, name: '', company_name: '', job_title: '', phone: '', mobile: '',
            whatsapp: '', email: '', source: 'website', status: 'new', rating: 'warm',
            estimated_value: '', lost_reason: '', owner_id: '{{ auth()->id() }}', notes: ''
        },
        cf: {
            account_name: '', deal_title: '',
            stage_id: '{{ $stages->first()?->id ?? '' }}',
            amount: 0,
            expected_close_date: '{{ now()->addDays(14)->toDateString() }}',
            owner_id: '{{ auth()->id() }}'
        },
        openNewLead() {
            this.leadAction = '{{ route('crm.leads.store') }}';
            this.leadMethod = 'POST';
            this.lf = {
                id: null, name: '', company_name: '', job_title: '', phone: '', mobile: '',
                whatsapp: '', email: '', source: 'website', status: 'new', rating: 'warm',
                estimated_value: '', lost_reason: '', owner_id: '{{ auth()->id() }}', notes: ''
            };
            this.leadModal = true;
        },
        openEditLead(payload) {
            this.leadAction = payload.update_url;
            this.leadMethod = 'PUT';
            this.lf = { ...payload };
            this.leadModal = true;
        },
        openConvert(payload) {
            this.convertAction = payload.convert_url;
            this.cf = {
                account_name: payload.company_name || payload.name,
                deal_title: @js(__('صفقة')) + ' - ' + (payload.company_name || payload.name),
                stage_id: '{{ $stages->where('is_won', false)->where('is_lost', false)->first()?->id ?? $stages->first()?->id ?? '' }}',
                amount: payload.estimated_value || 0,
                expected_close_date: '{{ now()->addDays(14)->toDateString() }}',
                owner_id: payload.owner_id || '{{ auth()->id() }}'
            };
            this.convertModal = true;
        }
     }"
     class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">🎯 {{ __('العملاء المحتملون (Leads)') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('التقاط وتقييم العملاء المحتملين آلياً مع التحويل بضغطة واحدة إلى حساب وصفقة مبيعات') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('crm.deals.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                💼 {{ __('مسار الصفقات') }}
            </a>
            <a href="{{ route('crm.leads.export') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                📥 {{ __('تصدير CSV') }}
            </a>
            <button type="button" @click="openNewLead()"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
                ➕ {{ __('إضافة عميل محتمل') }}
            </button>
        </div>
    </div>

    {{-- KPI Summary --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي الـ Leads') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $summary['total'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('جديد') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-sky-700 tabular-nums">{{ $summary['new'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('مؤهل') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-indigo-700 tabular-nums">{{ $summary['qualified'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('عملاء ساخنون 🔥') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-rose-700 tabular-nums">{{ $summary['hot'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('تم تحويلهم') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ $summary['converted'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('القيمة التقديرية المفتوحة') }}</div>
            <div class="mt-1.5 text-xl font-bold text-slate-900 tabular-nums">{{ number_format($summary['est_value'], 0, '.', '') }}</div>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('crm.leads.index') }}" class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="min-w-[200px] flex-1">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث بالاسم، الشركة، الهاتف، البريد...') }}" class="dms-input h-9">
        </div>
        <select name="status" class="dms-select h-9 w-auto min-w-[140px]">
            <option value="">{{ __('كل الحالات') }}</option>
            @foreach (\App\Models\CrmLead::STATUSES as $sk => $sl)
                <option value="{{ $sk }}" @selected(request('status') === $sk)>{{ __($sl) }}</option>
            @endforeach
        </select>
        <select name="source" class="dms-select h-9 w-auto min-w-[140px]">
            <option value="">{{ __('كل المصادر') }}</option>
            @foreach (\App\Models\CrmLead::SOURCES as $srk => $srl)
                <option value="{{ $srk }}" @selected(request('source') === $srk)>{{ __($srl) }}</option>
            @endforeach
        </select>
        <select name="rating" class="dms-select h-9 w-auto min-w-[120px]">
            <option value="">{{ __('كل التقييمات') }}</option>
            @foreach (\App\Models\CrmAccount::RATINGS as $rk => $rl)
                <option value="{{ $rk }}" @selected(request('rating') === $rk)>{{ __($rl) }}</option>
            @endforeach
        </select>
        <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('عرض') }}</button>
    </form>

    {{-- Leads Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('العميل المحتمل') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('التواصل السريع') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('المصدر') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('التقييم والدرجة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('القيمة التقديرية') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الحالة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('المسؤول') }}</th>
                        <th class="px-4 py-3 text-end">{{ __('إجراء') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($leads as $lead)
                        @php
                            $payload = [
                                'id'              => $lead->id,
                                'update_url'      => route('crm.leads.update', $lead),
                                'convert_url'     => route('crm.leads.convert', $lead),
                                'name'            => $lead->name,
                                'company_name'    => $lead->company_name ?? '',
                                'job_title'       => $lead->job_title ?? '',
                                'phone'           => $lead->phone ?? '',
                                'mobile'          => $lead->mobile ?? '',
                                'whatsapp'        => $lead->whatsapp ?? '',
                                'email'           => $lead->email ?? '',
                                'source'          => $lead->source,
                                'status'          => $lead->status,
                                'rating'          => $lead->rating,
                                'estimated_value' => (float) $lead->estimated_value,
                                'lost_reason'     => $lead->lost_reason ?? '',
                                'owner_id'        => $lead->owner_id ?? auth()->id(),
                                'notes'           => $lead->notes ?? '',
                            ];
                            $statusBadge = match ($lead->status) {
                                'converted' => 'bg-emerald-50 text-emerald-700',
                                'qualified' => 'bg-indigo-50 text-indigo-700',
                                'contacted' => 'bg-sky-50 text-sky-700',
                                'lost'      => 'bg-rose-50 text-rose-700',
                                default     => 'bg-amber-50 text-amber-800',
                            };
                            $ratingBadge = match ($lead->rating) {
                                'hot'  => 'bg-rose-50 text-rose-700',
                                'warm' => 'bg-amber-50 text-amber-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                            $waNum = preg_replace('/[^\d]/', '', (string) ($lead->whatsapp ?: $lead->mobile ?: $lead->phone));
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $lead->name }} <span class="font-mono text-[10px] text-slate-400">{{ $lead->code }}</span></div>
                                <div class="text-[11px] text-slate-500">{{ $lead->company_name ?: '—' }} @if ($lead->job_title) · {{ $lead->job_title }} @endif</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-[11px] text-slate-700" dir="ltr">{{ $lead->mobile ?: ($lead->phone ?: '—') }}</div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-2 text-[10px]">
                                    @if ($waNum)
                                        <a href="https://wa.me/{{ str_starts_with($waNum, '0') ? '20' . substr($waNum, 1) : $waNum }}" target="_blank"
                                           class="rounded bg-emerald-50 px-1.5 py-0.5 font-semibold text-emerald-700 hover:bg-emerald-100">💬 WhatsApp</a>
                                    @endif
                                    @if ($lead->email)
                                        <span class="text-slate-400" dir="ltr">{{ $lead->email }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">{{ __(\App\Models\CrmLead::SOURCES[$lead->source] ?? $lead->source) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $ratingBadge }}">
                                        {{ __(\App\Models\CrmAccount::RATINGS[$lead->rating] ?? $lead->rating) }}
                                    </span>
                                    <span class="font-bold tabular-nums text-slate-700">{{ $lead->score }}/100</span>
                                </div>
                                <div class="mt-1 h-1.5 w-24 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full {{ $lead->score >= 70 ? 'bg-emerald-500' : ($lead->score >= 45 ? 'bg-amber-500' : 'bg-slate-400') }}"
                                         style="width: {{ min(100, $lead->score) }}%"></div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-bold tabular-nums text-slate-900">
                                {{ number_format($lead->estimated_value, 2, '.', '') }} <span class="text-[10px] font-normal text-slate-400">{{ $lead->currency }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusBadge }}">
                                    {{ __(\App\Models\CrmLead::STATUSES[$lead->status] ?? $lead->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $lead->owner?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-end">
                                @if ($lead->status !== 'converted')
                                    <button type="button" @click="openConvert(@js($payload))"
                                            class="me-2 rounded bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700">
                                        ⚡ {{ __('تحويل لصفقة') }}
                                    </button>
                                @elseif ($lead->convertedDeal)
                                    <a href="{{ route('crm.deals.show', $lead->convertedDeal) }}"
                                       class="me-2 font-semibold text-emerald-700 hover:underline">💼 {{ $lead->convertedDeal->code }}</a>
                                @endif
                                <button type="button" @click="openEditLead(@js($payload))" class="font-semibold text-brand hover:underline">{{ __('تعديل') }}</button>
                                @if (auth()->user()->isSuperAdmin() || (int) $lead->created_by === (int) auth()->id())
                                    <form method="POST" action="{{ route('crm.leads.destroy', $lead) }}" class="ms-2 inline"
                                          onsubmit="return confirm(@js(__('حذف هذا العميل المحتمل؟')))">
                                        @csrf @method('DELETE')
                                        <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-xs text-slate-400">{{ __('لا يوجد عملاء محتملون مطابقون للبحث') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($leads->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $leads->links() }}</div>
        @endif
    </div>

    {{-- Lead Create/Edit Modal --}}
    <div x-show="leadModal" x-cloak @keydown.escape.window="leadModal = false" @click.self="leadModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" :action="leadAction" @click.stop
              class="w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <template x-if="leadMethod === 'PUT'"><input type="hidden" name="_method" value="PUT"></template>
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">🎯 {{ __('بيانات العميل المحتمل') }}</h3>
                <button type="button" @click="leadModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="max-h-[75vh] space-y-4 overflow-y-auto p-6">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('اسم العميل / الشخص') }} *</label>
                        <input type="text" name="name" x-model="lf.name" required class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('اسم الشركة / النشاط') }}</label>
                        <input type="text" name="company_name" x-model="lf.company_name" class="dms-input">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الموبايل') }}</label>
                        <input type="text" name="mobile" x-model="lf.mobile" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('واتساب') }}</label>
                        <input type="text" name="whatsapp" x-model="lf.whatsapp" dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('البريد الإلكتروني') }}</label>
                        <input type="email" name="email" x-model="lf.email" dir="ltr" class="dms-input">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المصدر') }} *</label>
                        <select name="source" x-model="lf.source" class="dms-select">
                            @foreach (\App\Models\CrmLead::SOURCES as $srk => $srl)
                                <option value="{{ $srk }}">{{ __($srl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('التقييم') }} *</label>
                        <select name="rating" x-model="lf.rating" class="dms-select">
                            @foreach (\App\Models\CrmAccount::RATINGS as $rk => $rl)
                                <option value="{{ $rk }}">{{ __($rl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('القيمة التقديرية') }}</label>
                        <input type="number" step="0.01" min="0" name="estimated_value" x-model="lf.estimated_value" dir="ltr" class="dms-input">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الحالة') }}</label>
                        <select name="status" x-model="lf.status" class="dms-select">
                            @foreach (\App\Models\CrmLead::STATUSES as $sk => $sl)
                                <option value="{{ $sk }}">{{ __($sl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المسؤول عن المتابعة') }}</label>
                        <select name="owner_id" x-model="lf.owner_id" class="dms-select">
                            @foreach ($owners as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('ملاحظات') }}</label>
                    <textarea name="notes" x-model="lf.notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="leadModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>

    {{-- Convert Lead Modal --}}
    <div x-show="convertModal" x-cloak @keydown.escape.window="convertModal = false" @click.self="convertModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" :action="convertAction" @click.stop
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">⚡ {{ __('تحويل إلى حساب وصفقة') }}</h3>
                <button type="button" @click="convertModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('اسم حساب العميل') }} *</label>
                    <input type="text" name="account_name" x-model="cf.account_name" required class="dms-input">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('عنوان الصفقة') }} *</label>
                    <input type="text" name="deal_title" x-model="cf.deal_title" required class="dms-input">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('قيمة الصفقة') }} *</label>
                        <input type="number" step="0.01" min="0" name="amount" x-model="cf.amount" required dir="ltr" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المرحلة') }} *</label>
                        <select name="stage_id" x-model="cf.stage_id" required class="dms-select"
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
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('تاريخ الإغلاق المتوقع') }}</label>
                        <input type="date" name="expected_close_date" x-model="cf.expected_close_date" class="dms-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المسؤول') }}</label>
                        <select name="owner_id" x-model="cf.owner_id" class="dms-select">
                            @foreach ($owners as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="convertModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">⚡ {{ __('تحويل الآن') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
