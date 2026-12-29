@extends('layouts.dms')
@section('title', __('مسار الصفقات (Kanban Pipeline)'))

@section('content')
<div x-data="{
        dealModal: false,
        draggingDealId: null,
        moveDealToStage(dealId, stageId) {
            if (!dealId || !stageId) return;
            fetch('/crm/deals/' + dealId + '/move', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ stage_id: stageId })
            }).then(res => {
                if (res.ok) window.location.reload();
            });
        }
     }"
     class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">💼 {{ __('مسار الصفقات والمبيعات (Pipeline)') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('لوحة Kanban تفاعلية بالسحب والإفلات، التوقعات الموزونة (Weighted Forecast)، وتنبيهات الصفقات المتأخرة') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-xs font-semibold">
                <a href="{{ route('crm.deals.index', array_merge(request()->query(), ['view' => 'kanban'])) }}"
                   class="rounded-md px-3 py-1.5 {{ $viewMode === 'kanban' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    🗂️ Kanban
                </a>
                <a href="{{ route('crm.deals.index', array_merge(request()->query(), ['view' => 'list'])) }}"
                   class="rounded-md px-3 py-1.5 {{ $viewMode === 'list' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    📋 {{ __('جدول') }}
                </a>
            </div>
            <a href="{{ route('crm.deals.export') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                📥 CSV
            </a>
            <button type="button" @click="dealModal = true"
                    class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-semibold shadow-sm">
                ➕ {{ __('صفقة جديدة') }}
            </button>
        </div>
    </div>

    {{-- Pipeline KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي الفرص المفتوحة') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($summary['open_pipeline'], 0, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('التوقع الموزون (Weighted)') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-indigo-700 tabular-nums">{{ number_format($summary['weighted'], 0, '.', '') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('الصفقات الفائزة (Won)') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format($summary['won_revenue'], 0, '.', '') }}</div>
            <div class="text-[11px] text-slate-400">{{ $summary['won_count'] }} {{ __('صفقة') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجمالي الصفقات') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ $summary['total_deals'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('صفقات متأخرة (بدون متابعة)') }}</div>
            <div class="mt-1.5 text-2xl font-bold {{ $summary['rotting_count'] > 0 ? 'text-rose-700' : 'text-emerald-700' }} tabular-nums">{{ $summary['rotting_count'] }}</div>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('crm.deals.index') }}" class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <input type="hidden" name="view" value="{{ $viewMode }}">
        <div class="min-w-[200px] flex-1">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث بعنوان الصفقة، الكود، أو اسم العميل...') }}" class="dms-input h-9">
        </div>
        <select name="owner_id" class="dms-select h-9 w-auto min-w-[150px]">
            <option value="">{{ __('كل مسؤولي المبيعات') }}</option>
            @foreach ($owners as $u)
                <option value="{{ $u->id }}" @selected(request('owner_id') == $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
        <select name="priority" class="dms-select h-9 w-auto min-w-[130px]">
            <option value="">{{ __('كل الأولويات') }}</option>
            @foreach (\App\Models\CrmDeal::PRIORITIES as $pk => $pl)
                <option value="{{ $pk }}" @selected(request('priority') === $pk)>{{ __($pl) }}</option>
            @endforeach
        </select>
        <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('عرض') }}</button>
    </form>

    @if ($viewMode === 'kanban')
        {{-- Interactive Drag & Drop Kanban Board --}}
        <div class="flex gap-4 overflow-x-auto pb-4">
            @foreach ($stages as $stage)
                @php
                    $stageDeals = $dealsByStage->get($stage->id, collect());
                    $stageSum = (float) $stageDeals->sum('amount');
                    $headerAccent = match ($stage->color) {
                        'emerald' => 'border-emerald-500 bg-emerald-50/70',
                        'rose'    => 'border-rose-500 bg-rose-50/70',
                        'amber'   => 'border-amber-500 bg-amber-50/70',
                        'sky'     => 'border-sky-500 bg-sky-50/70',
                        'indigo'  => 'border-indigo-500 bg-indigo-50/70',
                        'purple'  => 'border-purple-500 bg-purple-50/70',
                        default   => 'border-slate-400 bg-slate-100/70',
                    };
                @endphp
                <div @dragover.prevent
                     @drop.prevent="moveDealToStage(draggingDealId, {{ $stage->id }})"
                     class="flex w-72 shrink-0 flex-col rounded-xl border border-slate-200 bg-slate-100/60">
                    <div class="rounded-t-xl border-t-4 px-3.5 py-3 {{ $headerAccent }}">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-900">{{ $stage->display_name }}</span>
                            <span class="rounded-full bg-white px-2 py-0.5 text-[10px] font-bold text-slate-700 tabular-nums">{{ $stageDeals->count() }}</span>
                        </div>
                        <div class="mt-1 flex items-center justify-between text-[11px] text-slate-600 tabular-nums">
                            <span class="font-bold">{{ number_format($stageSum, 0, '.', '') }} {{ $crmConfig['default_currency'] }}</span>
                            <span>{{ $stage->probability }}%</span>
                        </div>
                    </div>

                    <div class="flex-1 space-y-2.5 p-2.5">
                        @forelse ($stageDeals as $d)
                            <div draggable="true"
                                 @dragstart="draggingDealId = {{ $d->id }}"
                                 class="cursor-grab rounded-xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-brand hover:shadow active:cursor-grabbing">
                                <div class="flex items-start justify-between gap-2">
                                    <a href="{{ route('crm.deals.show', $d) }}" class="text-xs font-bold text-slate-900 hover:text-brand">
                                        {{ $d->title }}
                                    </a>
                                    @if ($d->is_rotting)
                                        <span class="shrink-0 rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-700" title="{{ __('لم تسجل متابعة منذ فترة') }}">⚠️</span>
                                    @endif
                                </div>

                                <div class="mt-1 text-[11px] text-slate-500">
                                    {{ $d->account?->display_name ?? __('بدون حساب') }}
                                </div>

                                <div class="mt-2.5 flex items-center justify-between text-xs tabular-nums">
                                    <span class="font-bold text-slate-900">{{ number_format($d->amount, 2, '.', '') }} <span class="text-[10px] font-normal text-slate-400">{{ $d->currency }}</span></span>
                                    @if ($d->treasury_line_id)
                                        <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">💰 {{ __('محصلة') }}</span>
                                    @endif
                                </div>

                                <div class="mt-2.5 flex items-center justify-between border-t border-slate-100 pt-2 text-[10px] text-slate-400">
                                    <span>{{ $d->owner?->name ?? '—' }}</span>
                                    <span dir="ltr">{{ $d->expected_close_date?->format('m/d') ?? '—' }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-lg border border-dashed border-slate-300 py-8 text-center text-[11px] text-slate-400">
                                {{ __('اسحب الصفقة هنا') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @else
        {{-- List View --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-start">{{ __('الصفقة') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('العميل') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('المرحلة') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('القيمة') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('الموزونة') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('الإغلاق المتوقع') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('المسؤول') }}</th>
                            <th class="px-4 py-3 text-end">{{ __('إجراء') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($deals as $d)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <a href="{{ route('crm.deals.show', $d) }}" class="font-bold text-slate-900 hover:text-brand">{{ $d->title }}</a>
                                    <div class="font-mono text-[10px] text-slate-400">{{ $d->code }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $d->account?->display_name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold">{{ $d->stage?->display_name }} ({{ $d->probability }}%)</span>
                                </td>
                                <td class="px-4 py-3 font-bold tabular-nums">{{ number_format($d->amount, 2, '.', '') }}</td>
                                <td class="px-4 py-3 text-indigo-700 tabular-nums">{{ number_format($d->weighted_amount, 2, '.', '') }}</td>
                                <td class="px-4 py-3 font-mono" dir="ltr">{{ $d->expected_close_date?->format('Y/m/d') ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $d->owner?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-end">
                                    <a href="{{ route('crm.deals.show', $d) }}" class="font-semibold text-brand hover:underline">{{ __('عرض 360°') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-xs text-slate-400">{{ __('لا توجد صفقات مسجلة بعد') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($deals instanceof \Illuminate\Pagination\AbstractPaginator && $deals->hasPages())
            <div class="mt-4">
                {{ $deals->links() }}
            </div>
        @endif
    @endif

    {{-- New Deal Modal --}}
    <div x-show="dealModal" x-cloak @keydown.escape.window="dealModal = false" @click.self="dealModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('crm.deals.store') }}" @click.stop
              class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">💼 {{ __('إضافة صفقة مبيعات جديدة') }}</h3>
                <button type="button" @click="dealModal = false" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('عنوان الصفقة') }} *</label>
                    <input type="text" name="title" required class="dms-input">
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
                            <option value="">{{ __('بدون حساب') }}</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->display_name }}</option>
                            @endforeach
                        </select>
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
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('قيمة الصفقة') }} *</label>
                        <input type="number" step="0.01" min="0" name="amount" required dir="ltr" class="dms-input">
                    </div>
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
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('المسؤول') }}</label>
                        <select name="owner_id" class="dms-select">
                            @foreach ($owners as $u)
                                <option value="{{ $u->id }}" @selected($u->id === auth()->id())>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الخطوة التالية') }}</label>
                        <input type="text" name="next_step" class="dms-input">
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3.5">
                <button type="button" @click="dealModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
