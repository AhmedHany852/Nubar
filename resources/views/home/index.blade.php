@extends('layouts.dms')
@section('title', __('الرئيسية'))

@section('content')
@php
    $currency = $treasuryOverview['currency'] ?? 'EGP';
    $greetingHour = (int) now()->format('H');
    $greeting = $greetingHour < 12 ? __('صباح الخير') : __('مساء الخير');
@endphp

<div class="space-y-6">
    {{-- Executive Welcome Banner --}}
    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                        {{ $user->roleLabel() }}
                    </span>
                    <span class="text-xs text-slate-400 tabular-nums" dir="ltr">{{ now()->format('Y/m/d') }}</span>
                </div>
                <h1 class="mt-2 text-2xl font-bold text-slate-900">
                    {{ $greeting }}، {{ $user->name }} 👋
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('ملخص سريع لأقسام النظام والملفات والحركة اليومية حسب صلاحياتك') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('folders.show') }}"
                   class="btn-brand inline-flex h-10 items-center gap-2 rounded-xl px-4 text-xs font-semibold shadow-sm">
                    <span>📁</span>
                    <span>{{ ($isAdmin || $user->hasPermission('files.root_manage')) ? __('الملفات') : __('المشاركة معي') }}</span>
                </a>
                @if ($user->hasPermission('treasury.view'))
                    <a href="{{ route('treasury.index') }}"
                       class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <span>📒</span>
                        <span>{{ __('يومية الخزنة') }}</span>
                    </a>
                @endif
                @if ($user->hasPermission('hr.payroll'))
                    <a href="{{ route('hr.payroll.index') }}"
                       class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <span>💵</span>
                        <span>{{ __('مسير المرتبات') }}</span>
                    </a>
                @endif
                @if ($user->hasPermission('crm.deals'))
                    <a href="{{ route('crm.deals.index') }}"
                       class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <span>💼</span>
                        <span>{{ __('مسار الصفقات CRM') }}</span>
                    </a>
                @endif
                @if ($user->hasPermission('imports.shipments'))
                    <a href="{{ route('imports.shipments.index') }}"
                       class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <span>🚢</span>
                        <span>{{ __('الاستيراد والشحن') }}</span>
                    </a>
                @endif
                @if ($user->hasPermission('tasks.followups'))
                    <a href="{{ route('tasks.followups') }}"
                       class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <span>📋</span>
                        <span>{{ __('المهام والمتابعة') }}</span>
                    </a>
                @endif
                @if ($user->hasPermission('files.search_content'))
                    <a href="{{ route('search.content') }}"
                       class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <span>📄</span>
                        <span>{{ __('البحث داخل الملفات') }}</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Top KPI Summary Cards --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @if ($canTreasury && $treasuryOverview)
            <a href="{{ route('treasury.analytics') }}"
               class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('رصيد الخزنة الحالي') }}</span>
                    <span class="rounded-lg bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700" dir="ltr">{{ $currency }}</span>
                </div>
                <div class="mt-3 text-2xl font-bold tabular-nums {{ $treasuryOverview['current_balance'] >= 0 ? 'text-slate-900' : 'text-rose-700' }}">
                    {{ number_format($treasuryOverview['current_balance'], 2, '.', '') }}
                </div>
                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                    <span>{{ __('الدفاتر') }}: {{ $treasuryOverview['sheets_count'] }} · {{ __('القيود') }}: {{ number_format($treasuryOverview['entries_count'], 0, '.', '') }}</span>
                    <span class="font-semibold text-brand group-hover:underline">{{ __('التفاصيل') }}</span>
                </div>
            </a>

            <a href="{{ route('treasury.index') }}"
               class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('حركة هذا الشهر') }}</span>
                    <span>📒</span>
                </div>
                <div class="mt-3 flex items-baseline gap-3 tabular-nums">
                    <span class="text-lg font-bold text-emerald-700">+{{ number_format($treasuryOverview['month_in'], 0, '.', '') }}</span>
                    <span class="text-sm font-semibold text-rose-600">-{{ number_format($treasuryOverview['month_out'], 0, '.', '') }}</span>
                </div>
                <div class="mt-2 text-[11px] text-slate-400">
                    {{ __('الوارد والصادر خلال الشهر الحالي') }}
                </div>
            </a>
        @endif

        <a href="{{ route('files.analytics') }}"
           class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>{{ __('الأرشيف والملفات') }}</span>
                <span>📁</span>
            </div>
            <div class="mt-3 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($filesCount, 0, '.', '') }}</div>
            <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                <span>{{ number_format($foldersCount, 0, '.', '') }} {{ __('فولدر') }} · {{ $storageHuman }}</span>
                <span class="font-semibold text-brand group-hover:underline">{{ __('الإحصائيات') }}</span>
            </div>
        </a>

        @if ($canHr && $hrOverview)
            <a href="{{ route('hr.payroll.index') }}"
               class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('الموارد البشرية والمرتبات') }}</span>
                    <span class="rounded-lg bg-sky-50 px-2 py-0.5 text-[11px] font-bold text-sky-700" dir="ltr">{{ $hrOverview['currency'] }}</span>
                </div>
                <div class="mt-3 text-2xl font-bold text-slate-900 tabular-nums" dir="ltr">
                    {{ number_format($hrOverview['monthly_payroll'], 2, '.', '') }}
                </div>
                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                    <span>{{ $hrOverview['active_count'] }} {{ __('موظف نشط') }} · {{ $hrOverview['pending_leaves'] }} {{ __('إجازة معلقة') }}</span>
                    <span class="font-semibold text-brand group-hover:underline">{{ __('المرتبات') }}</span>
                </div>
            </a>
        @endif

        @if (($canCrm ?? false) && ($crmOverview ?? null))
            <a href="{{ route('crm.deals.index') }}"
               class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('المبيعات والـ CRM') }}</span>
                    <span class="rounded-lg bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700" dir="ltr">{{ $crmOverview['currency'] }}</span>
                </div>
                <div class="mt-3 text-2xl font-bold text-slate-900 tabular-nums" dir="ltr">
                    {{ number_format($crmOverview['open_pipeline'], 0, '.', '') }}
                </div>
                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                    <span>{{ $crmOverview['accounts_count'] }} {{ __('عميل') }} · {{ $crmOverview['leads_count'] }} Leads</span>
                    <span class="font-semibold text-brand group-hover:underline">{{ __('الـ Kanban') }}</span>
                </div>
            </a>
        @endif

        @if (($canImports ?? false) && ($importsOverview ?? null))
            <a href="{{ route('imports.shipments.index') }}"
               class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('الاستيراد والشحن') }}</span>
                    <span class="rounded-lg bg-cyan-50 px-2 py-0.5 text-[11px] font-bold text-cyan-700" dir="ltr">{{ $importsOverview['local_currency'] }}</span>
                </div>
                <div class="mt-3 text-2xl font-bold text-slate-900 tabular-nums" dir="ltr">
                    {{ number_format($importsOverview['total_landed_local'], 0, '.', '') }}
                </div>
                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                    <span>{{ $importsOverview['active_count'] }} {{ __('شحنة جارية') }} · {{ $importsOverview['clearance_count'] }} {{ __('تخليص') }}</span>
                    <span class="font-semibold text-brand group-hover:underline">{{ __('الشحنات') }}</span>
                </div>
            </a>
        @endif

        @if (($canTasks ?? false) && ($tasksOverview ?? null))
            <a href="{{ route('tasks.followups') }}"
               class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('المهام والتاسكات') }}</span>
                    <span class="rounded-lg {{ $tasksOverview['overdue_count'] > 0 ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }} px-2 py-0.5 text-[11px] font-bold">
                        {{ $tasksOverview['overdue_count'] }} {{ __('متأخرة') }}
                    </span>
                </div>
                <div class="mt-3 text-2xl font-bold text-slate-900 tabular-nums">
                    {{ number_format($tasksOverview['open_count'], 0, '.', '') }}
                </div>
                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                    <span>{{ __('مهامي') }}: {{ $tasksOverview['my_open_count'] }} · {{ __('متابعة') }}: {{ $tasksOverview['followup_due'] }}</span>
                    <span class="font-semibold text-brand group-hover:underline">{{ __('الرادار') }}</span>
                </div>
            </a>
        @endif

        @if ($user->hasPermission('admin.dashboard') && $adminOverview)
            <a href="{{ route('admin.dashboard') }}"
               class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('المستخدمون والإدارة') }}</span>
                    <span>👥</span>
                </div>
                <div class="mt-3 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($adminOverview['active_users'], 0, '.', '') }} <span class="text-sm font-medium text-slate-400">/ {{ number_format($adminOverview['users'], 0, '.', '') }}</span></div>
                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                    <span>{{ $adminOverview['groups'] }} {{ __('مجموعات') }} · {{ $adminOverview['trashed'] }} {{ __('محذوف') }}</span>
                    <span class="font-semibold text-brand group-hover:underline">{{ __('لوحة الإدارة') }}</span>
                </div>
            </a>
        @elseif (!$canTreasury && !$canHr && !($canCrm ?? false) && !($canTasks ?? false) && $user->hasPermission('files.search_content'))
            <a href="{{ route('search.content') }}"
               class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow">
                <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                    <span>{{ __('البحث الذكي') }}</span>
                    <span>🔎</span>
                </div>
                <div class="mt-3 text-lg font-bold text-slate-900">{{ __('ابحث داخل المستندات') }}</div>
                <div class="mt-2 text-[11px] text-slate-400">PDF · Word · Excel · TXT</div>
            </a>
        @endif
    </div>

    {{-- Module Launcher Grid --}}
    @php
        $moduleCardsCount = 1
            + ($canTreasury && $treasuryOverview ? 1 : 0)
            + ($canHr && $hrOverview ? 1 : 0)
            + (($canCrm ?? false) && ($crmOverview ?? null) ? 1 : 0)
            + (($canImports ?? false) && ($importsOverview ?? null) ? 1 : 0)
            + (($canTasks ?? false) && ($tasksOverview ?? null) ? 1 : 0)
            + ($adminOverview ? 1 : 0);
    @endphp
    <div class="grid gap-5 md:grid-cols-2 {{ $moduleCardsCount === 3 ? 'xl:grid-cols-3' : '' }}">
        {{-- Files & Archive Module Card --}}
        <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-xl">📁</span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">{{ __('إدارة الملفات والأرشيف') }}</h2>
                            <p class="text-xs text-slate-400">{{ $foldersCount }} {{ __('فولدر') }} · {{ $filesCount }} {{ __('ملف') }}</p>
                        </div>
                    </div>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 tabular-nums">{{ $storageHuman }}</span>
                </div>
                <p class="mt-3 text-xs leading-5 text-slate-500">
                    {{ __('تنظيم الفولدرات والملفات في شجرة واحدة مع صلاحيات مخصصة والبحث داخل المحتوى.') }}
                </p>
            </div>
            <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('folders.show') }}"
                   class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold">
                    {{ __('فتح الملفات') }}
                </a>
                @if ($user->hasPermission('files.analytics'))
                    <a href="{{ route('files.analytics') }}"
                       class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                        📊 {{ __('إحصائيات الملفات') }}
                    </a>
                @endif
            </div>
        </div>

        {{-- Treasury Module Card --}}
        @if ($canTreasury && $treasuryOverview)
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-xl">💰</span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">{{ __('الخزنة والمالية') }}</h2>
                                <p class="text-xs text-slate-400">{{ $treasuryOverview['sheets_count'] }} {{ __('دفاتر') }} · {{ $treasuryFilesCount }} {{ __('ملف أرشيف') }}</p>
                            </div>
                        </div>
                        <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 tabular-nums" dir="ltr">
                            {{ number_format($treasuryOverview['current_balance'], 2, '.', '') }} {{ $currency }}
                        </span>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-slate-500">
                        {{ __('متابعة قيود اليومية، المرفقات، أرصدة الدفاتر، والتحليلات المالية التفصيلية.') }}
                    </p>
                </div>
                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    @if ($user->hasPermission('treasury.view'))
                        <a href="{{ route('treasury.index') }}"
                           class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold">
                            📒 {{ __('يومية الخزنة') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('treasury.analytics'))
                        <a href="{{ route('treasury.analytics') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            📈 {{ __('إحصائيات الخزنة') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('treasury.archive'))
                        <a href="{{ route('treasury.archive') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            🗂️ {{ __('الأرشيف') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- HR & Payroll Module Card --}}
        @if ($canHr && $hrOverview)
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-xl">👥</span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">{{ __('الموارد البشرية والمرتبات') }}</h2>
                                <p class="text-xs text-slate-400">{{ $hrOverview['active_count'] }} {{ __('موظف نشط') }} · {{ $hrOverview['pending_leaves'] }} {{ __('طلب إجازة') }}</p>
                            </div>
                        </div>
                        <span class="rounded-lg bg-sky-50 px-2.5 py-1 text-xs font-bold text-sky-700 tabular-nums" dir="ltr">
                            {{ number_format($hrOverview['monthly_payroll'], 2, '.', '') }} {{ $hrOverview['currency'] }}
                        </span>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-slate-500">
                        {{ __('إدارة ملفات الموظفين والأقسام، الحضور والانصراف، الإجازات والسلف، وحساب مسير المرتبات الشهري.') }}
                    </p>
                </div>
                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    @if ($user->hasPermission('hr.employees'))
                        <a href="{{ route('hr.employees.index') }}"
                           class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold">
                            🧑‍💼 {{ __('الموظفون') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('hr.payroll'))
                        <a href="{{ route('hr.payroll.index') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            💵 {{ __('المرتبات') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('hr.analytics'))
                        <a href="{{ route('hr.analytics') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            📈 {{ __('إحصائيات HR') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- CRM Module Card --}}
        @if (($canCrm ?? false) && ($crmOverview ?? null))
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-xl">💼</span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">{{ __('إدارة العملاء والمبيعات (CRM)') }}</h2>
                                <p class="text-xs text-slate-400">{{ $crmOverview['accounts_count'] }} {{ __('عميل') }} · {{ $crmOverview['leads_count'] }} {{ __('فرصة محتملة') }}</p>
                            </div>
                        </div>
                        <span class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700 tabular-nums" dir="ltr">
                            {{ number_format($crmOverview['open_pipeline'], 0, '.', '') }} {{ $crmOverview['currency'] }}
                        </span>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-slate-500">
                        {{ __('لوحة صفقات Kanban، تقييم العملاء المحتملين، عروض الأسعار، المتابعات اليومية، تذاكر الدعم والترحيل للخزنة.') }}
                    </p>
                </div>
                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    @if ($user->hasPermission('crm.deals'))
                        <a href="{{ route('crm.deals.index') }}"
                           class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold">
                            🗂️ {{ __('مسار الصفقات') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('crm.leads'))
                        <a href="{{ route('crm.leads.index') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            🎯 Leads
                        </a>
                    @endif
                    @if ($user->hasPermission('crm.analytics'))
                        <a href="{{ route('crm.analytics') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            📈 {{ __('إحصائيات CRM') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Imports Module Card --}}
        @if (($canImports ?? false) && ($importsOverview ?? null))
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-cyan-50 text-xl">🚢</span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">{{ __('إدارة الاستيراد والشحن والجمارك') }}</h2>
                                <p class="text-xs text-slate-400">{{ $importsOverview['active_count'] }} {{ __('شحنة جارية') }} · {{ $importsOverview['suppliers_count'] }} {{ __('مورد خارجي') }}</p>
                            </div>
                        </div>
                        <span class="rounded-lg bg-cyan-50 px-2.5 py-1 text-xs font-bold text-cyan-700 tabular-nums" dir="ltr">
                            {{ number_format($importsOverview['total_landed_local'], 0, '.', '') }} {{ $importsOverview['local_currency'] }}
                        </span>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-slate-500">
                        {{ __('متابعة الشحنات البحرية والجوية، البوليصة والـ ACID، التخليص الجمركي، حساب التكلفة الإجمالية، والترحيل للخزنة.') }}
                    </p>
                </div>
                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    @if ($user->hasPermission('imports.shipments'))
                        <a href="{{ route('imports.shipments.index') }}"
                           class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold">
                            🚢 {{ __('مسار الشحنات') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('imports.suppliers'))
                        <a href="{{ route('imports.suppliers.index') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            🌐 {{ __('الموردون') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('imports.analytics'))
                        <a href="{{ route('imports.analytics') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            📊 {{ __('إحصائيات الاستيراد') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Tasks & Follow-up Module Card --}}
        @if (($canTasks ?? false) && ($tasksOverview ?? null))
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-xl">📋</span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">{{ __('إدارة المهام ومتابعة التاسكات') }}</h2>
                                <p class="text-xs text-slate-400">{{ $tasksOverview['open_count'] }} {{ __('مهمة مفتوحة') }} · {{ $tasksOverview['followup_due'] }} {{ __('مطلوب متابعة') }}</p>
                            </div>
                        </div>
                        <span class="rounded-lg {{ $tasksOverview['overdue_count'] > 0 ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }} px-2.5 py-1 text-xs font-bold tabular-nums">
                            {{ $tasksOverview['overdue_count'] }} {{ __('متأخرة') }}
                        </span>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-slate-500">
                        {{ __('لوحة مهام Kanban، قوائم تحقق فرعية، رادار متابعة التاسكات المتأخرة، ساعات العمل، وتقارير إنتاجية الفريق.') }}
                    </p>
                </div>
                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    @if ($user->hasPermission('tasks.board'))
                        <a href="{{ route('tasks.index') }}"
                           class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold">
                            🗂️ {{ __('لوحة المهام') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('tasks.followups'))
                        <a href="{{ route('tasks.followups') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            🔔 {{ __('رادار المتابعة') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('tasks.analytics'))
                        <a href="{{ route('tasks.analytics') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            📊 {{ __('إحصائيات المهام') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Admin Module Card --}}
        @if ($adminOverview)
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-xl">🛡️</span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">{{ __('الإدارة والصلاحيات') }}</h2>
                                <p class="text-xs text-slate-400">{{ $adminOverview['users'] }} {{ __('مستخدم') }} · {{ $adminOverview['groups'] }} {{ __('مجموعات') }}</p>
                            </div>
                        </div>
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                            {{ $adminOverview['active_users'] }} {{ __('نشط') }}
                        </span>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-slate-500">
                        {{ __('إدارة حسابات الموظفين، صلاحيات الدخول للخزنة والرئيسية، وسجل النشاط وسلة المحذوفات.') }}
                    </p>
                </div>
                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    @if ($user->hasPermission('admin.dashboard'))
                        <a href="{{ route('admin.dashboard') }}"
                           class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold">
                            📊 {{ __('إحصائيات الإدارة') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('admin.users'))
                        <a href="{{ route('admin.users.index') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            👥 {{ __('المستخدمين') }}
                        </a>
                    @endif
                    @if ($user->hasPermission('admin.groups'))
                        <a href="{{ route('admin.groups.index') }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            🏷️ {{ __('المجموعات') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- Bottom Live Activity Grid --}}
    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Top Folders & Latest Files --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">📂 {{ __('الوصول السريع للفولدرات') }}</h2>
                    <a href="{{ route('folders.show') }}" class="text-xs font-semibold text-brand hover:underline">{{ __('عرض الكل') }}</a>
                </div>
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                    @forelse ($topFolders as $tf)
                        <a href="{{ route('folders.show', $tf) }}"
                           class="flex items-center gap-2 rounded-xl border border-slate-100 bg-slate-50/70 p-2.5 text-xs transition hover:border-slate-200 hover:bg-slate-100">
                            @include('partials.item-icon', ['model' => $tf, 'type' => 'folder', 'size' => 'w-5 h-5', 'text' => 'text-base'])
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-semibold text-slate-800">{{ $tf->display_name }}</div>
                                @if (($tf->module ?? \App\Models\Folder::MODULE_ARCHIVE) === \App\Models\Folder::MODULE_TREASURY)
                                    <span class="text-[10px] font-semibold text-amber-700">💰 {{ __('الخزنة') }}</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <p class="col-span-full py-6 text-center text-xs text-slate-400">{{ __('لا توجد فولدرات بعد') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">📄 {{ __('أحدث الملفات المرفوعة') }}</h2>
                    <a href="{{ route('files.analytics') }}" class="text-xs font-semibold text-brand hover:underline">{{ __('إحصائيات الملفات') }}</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($recentFiles as $rf)
                        <div class="flex items-center justify-between gap-3 py-2.5 text-xs">
                            <div class="flex min-w-0 items-center gap-2.5">
                                @include('partials.item-icon', ['model' => $rf, 'type' => 'file', 'size' => 'w-6 h-6', 'text' => 'text-base'])
                                <div class="min-w-0">
                                    <a href="{{ route('files.download', $rf) }}" class="block truncate font-semibold text-slate-800 hover:text-brand">
                                        {{ $rf->display_name }}
                                    </a>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $rf->folder?->display_name ?? __('الرئيسية') }} · {{ $rf->size_for_humans }}
                                    </div>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                @if (($rf->module ?? \App\Models\StoredFile::MODULE_ARCHIVE) === \App\Models\StoredFile::MODULE_TREASURY)
                                    <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">💰</span>
                                @endif
                                <span class="text-[11px] text-slate-400">{{ $rf->created_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">{{ __('لسه مفيش ملفات') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Treasury Feed or System Activity --}}
        <div class="space-y-6">
            @if ($canTreasury && $treasuryOverview)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">📒 {{ __('أرصدة دفاتر الخزنة') }}</h2>
                        <a href="{{ route('treasury.analytics') }}" class="text-xs font-semibold text-brand hover:underline">{{ __('إحصائيات الخزنة') }}</a>
                    </div>
                    <div class="space-y-2.5">
                        @forelse ($sheetSummaries as $row)
                            <a href="{{ route('treasury.index', ['sheet_id' => $row['sheet']->id]) }}"
                               class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-2.5 text-xs transition hover:bg-slate-100">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $row['sheet']->display_title }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $row['count'] }} {{ __('قيد') }}</div>
                                </div>
                                <div class="text-end tabular-nums">
                                    <div class="font-bold {{ $row['balance'] >= 0 ? 'text-slate-900' : 'text-rose-700' }}" dir="ltr">
                                        {{ number_format($row['balance'], 2, '.', '') }} {{ $row['sheet']->currency }}
                                    </div>
                                </div>
                            </a>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد دفاتر بعد') }}</p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">🕒 {{ __('أحدث قيود الخزنة') }}</h2>
                        <a href="{{ route('treasury.index') }}" class="text-xs font-semibold text-brand hover:underline">{{ __('فتح الخزنة') }}</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($recentLines as $line)
                            <div class="flex items-center justify-between gap-2 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-slate-800">
                                        {{ $line->accountOption?->display_label ?: ($line->account_name_label ?: __('قيد خزنة')) }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">{{ $line->entry_date?->format('Y/m/d') }} · {{ $line->sheet?->display_title }}</div>
                                </div>
                                <div class="text-end tabular-nums">
                                    @if ((float) $line->incoming_amount > 0)
                                        <span class="font-bold text-emerald-700">+{{ number_format($line->incoming_amount, 2, '.', '') }}</span>
                                    @elseif ((float) $line->outgoing_amount > 0)
                                        <span class="font-bold text-rose-700">-{{ number_format($line->outgoing_amount, 2, '.', '') }}</span>
                                    @else
                                        <span class="text-slate-400">0.00</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد بيانات') }}</p>
                        @endforelse
                    </div>
                </div>
            @elseif ($recentActivities->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">📜 {{ __('آخر النشاطات') }}</h2>
                        <a href="{{ route('admin.activity.index') }}" class="text-xs font-semibold text-brand hover:underline">{{ __('الكل') }}</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($recentActivities as $log)
                            <div class="py-2.5 text-xs">
                                <div class="font-medium text-slate-800">{{ $log->label() }} <span class="text-slate-500">{{ $log->meta['name'] ?? '' }}</span></div>
                                <div class="text-[11px] text-slate-400">{{ $log->user?->name ?? __('النظام') }} · {{ $log->created_at->diffForHumans() }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
