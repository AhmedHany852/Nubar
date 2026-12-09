@extends('layouts.dms')
@section('title', __('إحصائيات النظام ERP'))

@section('content')
@php
    $currency = $activeCurrency ?? 'EGP';
    $periodLabels = [
        'all'           => __('كل الفترات'),
        'this_month'    => __('هذا الشهر'),
        'last_3_months' => __('آخر 3 شهور'),
        'this_year'     => __('هذه السنة'),
    ];
    $maxAccountVol = max(1, (float) ($accountBreakdown->max('volume') ?? 1));
    $maxSectorVol = max(1, (float) ($sectorBreakdown->max('volume') ?? 1));
@endphp

<div class="space-y-6">
    {{-- Page Header & Filters --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">📈 {{ __('إحصائيات النظام ERP') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('نظرة تحليلية شاملة للتدفقات المالية للخزنة وأرشيف الملفات والمستخدمين') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            @if ($canTreasury)
                <a href="{{ route('treasury.index') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    📒 {{ __('يومية الخزنة') }}
                </a>
                <a href="{{ route('treasury.archive') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    🗂️ {{ __('أرشيف الخزنة') }}
                </a>
            @endif
            <button type="button" onclick="window.print()"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                🖨️ {{ __('طباعة التقرير') }}
            </button>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('analytics.index') }}"
          class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm print:hidden">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($periodLabels as $key => $label)
                    <a href="{{ route('analytics.index', array_filter(['period' => $key, 'sheet_id' => $sheetId])) }}"
                       class="inline-flex h-9 items-center rounded-lg border px-3 text-xs font-semibold transition {{ $period === $key ? 'border-transparent btn-brand shadow-sm' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            @if ($canTreasury && $sheets->isNotEmpty())
                <div class="min-w-[180px]">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('الدفتر') }}</label>
                    <select name="sheet_id" class="dms-select h-9 text-xs">
                        <option value="">{{ __('كل الدفاتر') }}</option>
                        @foreach ($sheets as $sh)
                            <option value="{{ $sh->id }}" @selected($sheetId === $sh->id)>{{ $sh->display_title }} ({{ $sh->currency }})</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('من تاريخ') }}</label>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="dms-input h-9 w-auto text-xs">
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('إلى تاريخ') }}</label>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="dms-input h-9 w-auto text-xs">
            </div>
            <input type="hidden" name="period" value="custom">

            <div class="flex items-center gap-2">
                <button type="submit" class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('تطبيق الفلتر') }}</button>
                <a href="{{ route('analytics.index') }}" class="inline-flex h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-600 hover:bg-slate-50">{{ __('إعادة ضبط') }}</a>
            </div>
        </div>
    </form>

    {{-- Executive KPI Cards --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        @if ($canTreasury)
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('إجمالي الوارد') }}</span>
                    <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700">IN</span>
                </div>
                <div class="mt-2 text-xl font-bold text-emerald-700 tabular-nums">{{ number_format($treasuryStats['total_in'], 2) }}</div>
                <div class="mt-1 text-[11px] text-slate-400">{{ $currency }} · {{ __('رصيد افتتاحي') }}: {{ number_format($treasuryStats['opening_balance'], 2) }}</div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('إجمالي الصادر') }}</span>
                    <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[11px] font-bold text-rose-700">OUT</span>
                </div>
                <div class="mt-2 text-xl font-bold text-rose-700 tabular-nums">{{ number_format($treasuryStats['total_out'], 2) }}</div>
                <div class="mt-1 text-[11px] text-slate-400">{{ __('نسبة الصرف للوارد') }}: <span class="font-semibold text-slate-600 tabular-nums">{{ $treasuryStats['outflow_ratio'] }}%</span></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('الرصيد الحالي') }}</span>
                    <span class="rounded bg-indigo-50 px-1.5 py-0.5 text-[11px] font-bold text-indigo-700">NET</span>
                </div>
                <div class="mt-2 text-xl font-bold tabular-nums {{ $treasuryStats['current_balance'] >= 0 ? 'text-slate-900' : 'text-rose-700' }}">
                    {{ number_format($treasuryStats['current_balance'], 2) }}
                </div>
                <div class="mt-1 text-[11px] text-slate-400">{{ __('صافي حركة الفترة') }}: <span class="tabular-nums {{ $treasuryStats['net_flow'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ number_format($treasuryStats['net_flow'], 2) }}</span></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('قيود اليومية') }}</span>
                    <span>🧾</span>
                </div>
                <div class="mt-2 text-xl font-bold text-slate-900 tabular-nums">{{ number_format($treasuryStats['entries_count']) }}</div>
                <div class="mt-1 text-[11px] text-slate-400">{{ __('المرفقات') }}: {{ number_format($treasuryStats['attachments_count']) }} · {{ __('متوسط الحركة') }}: {{ number_format($treasuryStats['avg_transaction'], 0) }}</div>
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>{{ __('إجمالي الملفات') }}</span>
                <span>📁</span>
            </div>
            <div class="mt-2 text-xl font-bold text-slate-900 tabular-nums">{{ number_format($archiveStats['total_files']) }}</div>
            <div class="mt-1 text-[11px] text-slate-400">{{ __('الملفات') }}: {{ $archiveStats['archive_files'] }} · {{ __('الخزنة') }}: {{ $archiveStats['treasury_files'] }}</div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>{{ __('المساحة والمستخدمين') }}</span>
                <span>💾</span>
            </div>
            <div class="mt-2 text-xl font-bold text-slate-900 tabular-nums">{{ $archiveStats['total_storage'] }}</div>
            <div class="mt-1 text-[11px] text-slate-400">{{ $systemStats['active_users'] }}/{{ $systemStats['users'] }} {{ __('نشط') }} · {{ $systemStats['groups'] }} {{ __('مجموعات') }}</div>
        </div>
    </div>

    @if ($canTreasury)
        {{-- Charts Grid Row 1 --}}
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ __('التدفق النقدي الشهري (الوارد مقابل الصادر)') }}</h2>
                        <p class="text-xs text-slate-400">{{ __('مقارنة شهرية لإجمالي المقبوضات والمدفوعات وصافي الحركة') }}</p>
                    </div>
                    <span class="rounded-md bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600" dir="ltr">{{ $currency }}</span>
                </div>
                @if (count($monthlySeries['labels']) > 0)
                    <div class="h-72">
                        <canvas id="cashflowChart"></canvas>
                    </div>
                @else
                    <div class="flex h-64 items-center justify-center rounded-lg border border-dashed border-slate-200 text-sm text-slate-400">
                        {{ __('لا توجد قيود مالية في الفترة المحددة لعرض الرسم البياني') }}
                    </div>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('توزيع الحركة حسب الحسابات') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('نسبة حجم المعاملات على أعلى الحسابات') }}</p>
                </div>
                @if ($accountBreakdown->isNotEmpty())
                    <div class="h-72">
                        <canvas id="accountsChart"></canvas>
                    </div>
                @else
                    <div class="flex h-64 items-center justify-center rounded-lg border border-dashed border-slate-200 text-sm text-slate-400">
                        {{ __('لا توجد بيانات حسابات بعد') }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Charts Grid Row 2 --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('تحليل القطاعات والإدارات') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('أعلى القطاعات من حيث الوارد والصادر') }}</p>
                </div>
                @if ($sectorBreakdown->isNotEmpty())
                    <div class="h-64">
                        <canvas id="sectorsChart"></canvas>
                    </div>
                @else
                    <div class="flex h-56 items-center justify-center rounded-lg border border-dashed border-slate-200 text-sm text-slate-400">
                        {{ __('لا توجد بيانات قطاعات بعد') }}
                    </div>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4 grid grid-cols-2 gap-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ __('طرق الدفع') }}</h2>
                        <p class="text-xs text-slate-400">{{ __('توزيع وسائل التحصيل والصرف') }}</p>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ __('توزيع أنواع الملفات') }}</h2>
                        <p class="text-xs text-slate-400">{{ __('صيغ الملفات المخزنة بالنظام') }}</p>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="h-56">
                        @if ($paymentBreakdown->isNotEmpty())
                            <canvas id="paymentsChart"></canvas>
                        @else
                            <div class="flex h-full items-center justify-center rounded-lg border border-dashed border-slate-200 text-xs text-slate-400">{{ __('لا توجد بيانات') }}</div>
                        @endif
                    </div>
                    <div class="h-56">
                        @if ($fileTypes->isNotEmpty())
                            <canvas id="fileTypesChart"></canvas>
                        @else
                            <div class="flex h-full items-center justify-center rounded-lg border border-dashed border-slate-200 text-xs text-slate-400">{{ __('لسه مفيش ملفات') }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Treasury Sheets Comparison Table --}}
        @if ($sheetSummaries->isNotEmpty())
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                    <h2 class="text-sm font-bold text-slate-900">📒 {{ __('ملخص وأرصدة دفاتر الخزنة') }}</h2>
                    <a href="{{ route('treasury.index') }}" class="text-xs font-semibold text-brand hover:underline">{{ __('فتح الخزنة') }}</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-start">{{ __('الدفتر') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('العملة') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('الرصيد الافتتاحي') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('الوارد') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('الصادر') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('الرصيد الحالي') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('القيود') }}</th>
                                <th class="px-4 py-3 text-end print:hidden">{{ __('إجراء') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($sheetSummaries as $row)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $row['sheet']->display_title }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-500" dir="ltr">{{ $row['sheet']->currency }}</td>
                                    <td class="px-4 py-3 tabular-nums text-slate-600">{{ number_format($row['opening'], 2) }}</td>
                                    <td class="px-4 py-3 tabular-nums font-medium text-emerald-700">{{ number_format($row['in'], 2) }}</td>
                                    <td class="px-4 py-3 tabular-nums font-medium text-rose-700">{{ number_format($row['out'], 2) }}</td>
                                    <td class="px-4 py-3 tabular-nums font-bold {{ $row['net'] >= 0 ? 'text-slate-900' : 'text-rose-700' }}">{{ number_format($row['net'], 2) }}</td>
                                    <td class="px-4 py-3 tabular-nums text-slate-600">{{ number_format($row['count']) }}</td>
                                    <td class="px-4 py-3 text-end print:hidden">
                                        <a href="{{ route('treasury.index', ['sheet_id' => $row['sheet']->id]) }}"
                                           class="inline-flex rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                            {{ __('عرض') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Accounts & Parties Breakdown --}}
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🏦 {{ __('أعلى الحسابات حركة') }}</h2>
                <div class="space-y-3">
                    @forelse ($accountBreakdown as $item)
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="truncate font-semibold text-slate-800">{{ $item['label'] }}</span>
                                <span class="tabular-nums text-slate-500">{{ number_format($item['volume'], 2) }}</span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full btn-brand" style="width: {{ min(100, round(($item['volume'] / $maxAccountVol) * 100)) }}%"></div>
                            </div>
                            <div class="mt-1 flex justify-between text-[11px] text-slate-400 tabular-nums">
                                <span class="text-emerald-600">+{{ number_format($item['in'], 0) }}</span>
                                <span class="text-rose-600">-{{ number_format($item['out'], 0) }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد بيانات') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🏢 {{ __('أكثر جهات نوبار') }}</h2>
                <div class="divide-y divide-slate-100">
                    @forelse ($nubarPartyBreakdown as $item)
                        <div class="flex items-center justify-between py-2.5 text-xs">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-slate-800">{{ $item['label'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $item['count'] }} {{ __('قيد') }}</div>
                            </div>
                            <div class="text-end tabular-nums">
                                <div class="font-bold text-slate-900">{{ number_format($item['volume'], 2) }}</div>
                                <div class="text-[11px] {{ $item['net'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ __('صافي') }}: {{ number_format($item['net'], 0) }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد بيانات') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🤝 {{ __('أكثر جهات العملاء') }}</h2>
                <div class="divide-y divide-slate-100">
                    @forelse ($clientPartyBreakdown as $item)
                        <div class="flex items-center justify-between py-2.5 text-xs">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-slate-800">{{ $item['label'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $item['count'] }} {{ __('قيد') }}</div>
                            </div>
                            <div class="text-end tabular-nums">
                                <div class="font-bold text-slate-900">{{ number_format($item['volume'], 2) }}</div>
                                <div class="text-[11px] {{ $item['net'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ __('صافي') }}: {{ number_format($item['net'], 0) }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد بيانات') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- Archive Modules & System Intelligence --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">🗂️ {{ __('تفصيل الأرشيف والملفات') }}</h2>
            <div class="space-y-3">
                <a href="{{ route('folders.show') }}" class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/70 p-3 hover:bg-slate-100">
                    <div>
                        <div class="text-xs font-bold text-slate-900">📁 {{ __('الملفات') }}</div>
                        <div class="mt-0.5 text-[11px] text-slate-500">{{ $archiveStats['archive_folders'] }} {{ __('فولدر') }} · {{ $archiveStats['archive_files'] }} {{ __('ملف') }}</div>
                    </div>
                    <span class="rounded-md bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 tabular-nums shadow-sm">{{ $archiveStats['archive_storage'] }}</span>
                </a>

                @if ($canTreasury)
                    <a href="{{ route('treasury.archive') }}" class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/70 p-3 hover:bg-slate-100">
                        <div>
                            <div class="text-xs font-bold text-slate-900">🗂️ {{ __('أرشيف الخزنة') }}</div>
                            <div class="mt-0.5 text-[11px] text-slate-500">{{ $archiveStats['treasury_folders'] }} {{ __('فولدر') }} · {{ $archiveStats['treasury_files'] }} {{ __('ملف') }}</div>
                        </div>
                        <span class="rounded-md bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 tabular-nums shadow-sm">{{ $archiveStats['treasury_storage'] }}</span>
                    </a>
                @endif

                <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-xs text-slate-500">
                    <span>🗑️ {{ __('في سلة المحذوفات') }}</span>
                    <span class="font-semibold text-slate-700 tabular-nums">{{ $archiveStats['trashed'] }}</span>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">
                {{ $isAdmin ? '🏆 ' . __('أكتر ناس رفعاً (بالحجم)') : '📄 ' . __('أنواع الملفات') }}
            </h2>
            @if ($isAdmin)
                <div class="divide-y divide-slate-100">
                    @forelse ($topUploaders as $u)
                        <div class="flex items-center justify-between py-2.5 text-xs">
                            <span class="font-semibold text-slate-800">{{ $u->name }}</span>
                            <span class="text-slate-500 tabular-nums">{{ $u->uploads_count }} {{ __('ملف') }} · {{ \App\Models\StoredFile::humanSize((int) $u->uploads_sum_size) }}</span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">{{ __('لسه مفيش رفع') }}</p>
                    @endforelse
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @forelse ($fileTypes as $ft)
                        <div class="flex items-center justify-between py-2.5 text-xs">
                            <span class="font-mono font-semibold uppercase text-slate-700">{{ $ft->extension ?: '—' }}</span>
                            <span class="text-slate-500 tabular-nums">{{ $ft->total }} {{ __('ملف') }} · {{ \App\Models\StoredFile::humanSize((int) $ft->total_size) }}</span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">{{ __('لسه مفيش ملفات') }}</p>
                    @endforelse
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">
                {{ $recentLines->isNotEmpty() ? '🕒 ' . __('أحدث قيود الخزنة') : '📜 ' . __('آخر النشاطات') }}
            </h2>
            @if ($recentLines->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($recentLines as $line)
                        <div class="flex items-center justify-between gap-2 py-2.5 text-xs">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-slate-800">
                                    {{ $line->accountOption?->display_label ?: ($line->account_name_label ?: __('قيد خزنة')) }}
                                </div>
                                <div class="text-[11px] text-slate-400">{{ $line->entry_date?->format('Y-m-d') }} · {{ $line->sheet?->display_title }}</div>
                            </div>
                            <div class="text-end tabular-nums">
                                @if ((float) $line->incoming_amount > 0)
                                    <span class="font-bold text-emerald-700">+{{ number_format($line->incoming_amount, 2) }}</span>
                                @elseif ((float) $line->outgoing_amount > 0)
                                    <span class="font-bold text-rose-700">-{{ number_format($line->outgoing_amount, 2) }}</span>
                                @else
                                    <span class="text-slate-400">0.00</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif ($recentActivities->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($recentActivities as $log)
                        <div class="py-2 text-xs">
                            <div class="font-medium text-slate-800">{{ $log->label() }} <span class="text-slate-500">{{ $log->meta['name'] ?? '' }}</span></div>
                            <div class="text-[11px] text-slate-400">{{ $log->user?->name ?? __('النظام') }} · {{ $log->created_at->diffForHumans() }}</div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد بيانات') }}</p>
            @endif
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const palette = ['#4f46e5', '#10b981', '#f59e0b', '#ec4899', '#06b6d4', '#8b5cf6', '#f97316', '#64748b'];
    Chart.defaults.font.family = document.documentElement.lang === 'ar'
        ? "'Cairo', sans-serif"
        : "'Plus Jakarta Sans', 'Cairo', sans-serif";

    const monthlyData = @json($monthlySeries);
    const cashflowEl = document.getElementById('cashflowChart');
    if (cashflowEl && monthlyData.labels && monthlyData.labels.length) {
        new Chart(cashflowEl, {
            type: 'bar',
            data: {
                labels: monthlyData.labels,
                datasets: [
                    {
                        label: @json(__('الوارد')),
                        data: monthlyData.in,
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderRadius: 6,
                    },
                    {
                        label: @json(__('الصادر')),
                        data: monthlyData.out,
                        backgroundColor: 'rgba(244, 63, 94, 0.85)',
                        borderRadius: 6,
                    },
                    {
                        label: @json(__('صافي الحركة')),
                        data: monthlyData.net,
                        type: 'line',
                        borderColor: '#4f46e5',
                        backgroundColor: 'rgba(79, 70, 229, 0.12)',
                        tension: 0.3,
                        borderWidth: 2.5,
                        pointRadius: 3,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    const accountsData = @json($accountBreakdown->values());
    const accountsEl = document.getElementById('accountsChart');
    if (accountsEl && accountsData.length) {
        new Chart(accountsEl, {
            type: 'doughnut',
            data: {
                labels: accountsData.map(a => a.label),
                datasets: [{
                    data: accountsData.map(a => a.volume),
                    backgroundColor: palette,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
            }
        });
    }

    const sectorsData = @json($sectorBreakdown->values());
    const sectorsEl = document.getElementById('sectorsChart');
    if (sectorsEl && sectorsData.length) {
        new Chart(sectorsEl, {
            type: 'bar',
            data: {
                labels: sectorsData.map(s => s.label),
                datasets: [
                    { label: @json(__('الوارد')), data: sectorsData.map(s => s.in), backgroundColor: 'rgba(16, 185, 129, 0.85)', borderRadius: 4 },
                    { label: @json(__('الصادر')), data: sectorsData.map(s => s.out), backgroundColor: 'rgba(244, 63, 94, 0.85)', borderRadius: 4 }
                ]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { x: { beginAtZero: true } }
            }
        });
    }

    const paymentsData = @json($paymentBreakdown->values());
    const paymentsEl = document.getElementById('paymentsChart');
    if (paymentsEl && paymentsData.length) {
        new Chart(paymentsEl, {
            type: 'doughnut',
            data: {
                labels: paymentsData.map(p => p.label),
                datasets: [{ data: paymentsData.map(p => p.volume), backgroundColor: palette, borderWidth: 2, borderColor: '#fff' }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } }
            }
        });
    }

    const fileTypesData = @json($fileTypes->values());
    const fileTypesEl = document.getElementById('fileTypesChart');
    if (fileTypesEl && fileTypesData.length) {
        new Chart(fileTypesEl, {
            type: 'doughnut',
            data: {
                labels: fileTypesData.map(f => (f.extension || 'other').toUpperCase()),
                datasets: [{ data: fileTypesData.map(f => f.total), backgroundColor: palette, borderWidth: 2, borderColor: '#fff' }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } }
            }
        });
    }
});
</script>
@endsection
