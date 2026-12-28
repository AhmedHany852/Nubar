<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $textDirection ?? 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $appName = \App\Models\Setting::appName();
        $logoUrl = \App\Models\Setting::logoUrl();
        $primary = \App\Models\Setting::primaryColor();
        $primaryHover = \App\Models\Setting::primaryHoverColor();
        $me = auth()->user();
    @endphp
    <title>@yield('title', __('الرئيسية')) · {{ $appName }}</title>
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <style>
        :root {
            --brand: {{ $primary }};
            --brand-hover: {{ $primaryHover }};
        }
        [x-cloak] { display: none !important; }
        body { font-family: {{ app()->getLocale() === 'ar' ? "'Cairo', sans-serif" : "'Plus Jakarta Sans', 'Cairo', sans-serif" }}; }
        .btn-brand { background-color: var(--brand); color: #ffffff; }
        .btn-brand:hover { background-color: var(--brand-hover); }
        .text-brand { color: var(--brand); }
        .border-brand { border-color: var(--brand); }
        :where(.dms-input, .dms-select) {
            width: 100%;
        }
        .dms-input, .dms-select {
            height: 2.5rem;
            border-radius: 0.5rem;
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            padding-inline: 0.75rem;
            font-size: 0.875rem;
            line-height: 1.25rem;
            color: #0f172a;
            text-align: start;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .dms-input::placeholder {
            color: #94a3b8;
            opacity: 1;
            text-align: start;
        }
        html[dir="rtl"] .dms-input:not([dir="ltr"]),
        html[dir="rtl"] .dms-input:not([dir="ltr"])::placeholder,
        [dir="rtl"] .dms-input:not([dir="ltr"]),
        [dir="rtl"] .dms-input:not([dir="ltr"])::placeholder {
            text-align: right;
        }
        html[dir="rtl"] .dms-select:not([dir="ltr"]),
        [dir="rtl"] .dms-select:not([dir="ltr"]) {
            direction: rtl;
            text-align: right;
            text-align-last: right;
        }
        html[dir="ltr"] .dms-input,
        html[dir="ltr"] .dms-input::placeholder,
        html[dir="rtl"] .dms-input[dir="ltr"],
        html[dir="rtl"] .dms-input[dir="ltr"]::placeholder,
        .dms-input[dir="ltr"],
        .dms-input[dir="ltr"]::placeholder {
            direction: ltr;
            text-align: left;
        }
        html[dir="ltr"] .dms-select,
        html[dir="rtl"] .dms-select[dir="ltr"],
        .dms-select[dir="ltr"] {
            direction: ltr;
            text-align: left;
            text-align-last: left;
        }
        .dms-select:required:invalid {
            color: #94a3b8;
        }
        .dms-select option {
            color: #0f172a;
            text-align: start;
        }
        .dms-select option[value=""] {
            color: #94a3b8;
        }
        .dms-input:focus, .dms-select:focus {
            outline: none;
            border-color: var(--brand);
            box-shadow: 0 0 0 1px var(--brand);
        }
        .dms-select {
            appearance: none;
            -webkit-appearance: none;
            padding-inline-end: 2.25rem;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%2364748b' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.75' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-size: 1.15rem 1.15rem;
            background-position: right 0.65rem center;
        }
        html[dir="rtl"] .dms-select:not([dir="ltr"]),
        [dir="rtl"] .dms-select:not([dir="ltr"]) {
            padding-right: 0.75rem;
            padding-left: 2.25rem;
            background-position: left 0.65rem center;
        }
        html[dir="rtl"] .dms-select[dir="ltr"],
        .dms-select[dir="ltr"] {
            padding-left: 0.75rem;
            padding-right: 2.25rem;
            background-position: right 0.65rem center;
        }
        [dir="rtl"] input[type="date"].dms-input {
            text-align: right;
        }
        [dir="rtl"] input[type="date"].dms-input::-webkit-datetime-edit {
            display: flex;
            justify-content: flex-end;
            text-align: right;
        }
        .viewer-html table { border-collapse: collapse; font-size: 13px; }
        .viewer-html th, .viewer-html td { border: 1px solid #cbd5e1; padding: 6px 10px; }
        .viewer-mark { background-color: #fef08a; color: #713f12; padding: 0 2px; border-radius: 2px; }
        .viewer-mark-active { background-color: #f97316; color: #ffffff; }
        .dms-sidebar-scroll { scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent; }
        .dms-sidebar-scroll section { flex-shrink: 0; }
        .dms-sidebar-scroll::-webkit-scrollbar { width: 6px; }
        .dms-sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .dms-sidebar-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        .dms-sidebar-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .dms-nav-active {
            background-color: #f1f5f9;
            background-color: color-mix(in srgb, var(--brand) 10%, #ffffff);
            color: var(--brand);
            font-weight: 700;
            border-inline-start: 3px solid var(--brand);
        }
    </style>
    <script>
        function dmsSidebarNav(visibleKeys, activeKey) {
            var ORDER_KEY = 'nubar.sidebar.order.v1';
            var OPEN_KEY = 'nubar.sidebar.open.v1';
            var DEFAULT_ORDER = ['core', 'treasury', 'hr', 'crm', 'imports', 'tasks', 'folders', 'admin', 'super'];

            var savedOrder = [];
            try {
                var raw = localStorage.getItem(ORDER_KEY);
                if (raw) {
                    var parsed = JSON.parse(raw);
                    if (Array.isArray(parsed)) {
                        savedOrder = parsed.filter(function (k) { return DEFAULT_ORDER.indexOf(k) !== -1; });
                    }
                }
            } catch (e) {}

            DEFAULT_ORDER.forEach(function (k) {
                if (savedOrder.indexOf(k) === -1) savedOrder.push(k);
            });

            var savedOpen = null;
            try {
                var rawOpen = localStorage.getItem(OPEN_KEY);
                if (rawOpen) {
                    var parsedOpen = JSON.parse(rawOpen);
                    if (parsedOpen && typeof parsedOpen === 'object') {
                        savedOpen = parsedOpen;
                    }
                }
            } catch (e) {}

            if (!savedOpen) {
                savedOpen = {};
                DEFAULT_ORDER.forEach(function (k) {
                    savedOpen[k] = (k === activeKey) || (!activeKey && k === 'core');
                });
            } else if (activeKey) {
                savedOpen[activeKey] = true;
            }

            return {
                mobileNav: false,
                orderList: savedOrder,
                openMap: savedOpen,
                visibleKeys: Array.isArray(visibleKeys) ? visibleKeys : DEFAULT_ORDER,
                activeKey: activeKey || 'core',

                persistOrder: function () {
                    try { localStorage.setItem(ORDER_KEY, JSON.stringify(this.orderList)); } catch (e) {}
                },
                persistOpen: function () {
                    try { localStorage.setItem(OPEN_KEY, JSON.stringify(this.openMap)); } catch (e) {}
                },
                visibleOrder: function () {
                    var vis = this.visibleKeys;
                    return this.orderList.filter(function (k) { return vis.indexOf(k) !== -1; });
                },
                modOrder: function (key) {
                    var idx = this.orderList.indexOf(key);
                    return idx === -1 ? 99 : idx;
                },
                isFirstVisible: function (key) {
                    var vis = this.visibleOrder();
                    return vis.length > 0 && vis[0] === key;
                },
                isLastVisible: function (key) {
                    var vis = this.visibleOrder();
                    return vis.length > 0 && vis[vis.length - 1] === key;
                },
                isOpen: function (key) {
                    return !!this.openMap[key];
                },
                toggleMod: function (key) {
                    this.openMap[key] = !this.openMap[key];
                    this.persistOpen();
                },
                moveMod: function (key, dir) {
                    var vis = this.visibleOrder();
                    var vIdx = vis.indexOf(key);
                    var targetVIdx = vIdx + dir;
                    if (vIdx === -1 || targetVIdx < 0 || targetVIdx >= vis.length) return;

                    var neighborKey = vis[targetVIdx];
                    var idxA = this.orderList.indexOf(key);
                    var idxB = this.orderList.indexOf(neighborKey);
                    if (idxA === -1 || idxB === -1) return;

                    var next = this.orderList.slice();
                    next[idxA] = neighborKey;
                    next[idxB] = key;
                    this.orderList = next;
                    this.persistOrder();
                },
                expandAll: function () {
                    var self = this;
                    this.visibleKeys.forEach(function (k) { self.openMap[k] = true; });
                    this.persistOpen();
                },
                collapseOthers: function () {
                    var self = this;
                    this.visibleKeys.forEach(function (k) { self.openMap[k] = (k === self.activeKey); });
                    this.persistOpen();
                },
                isDefaultOrder: function () {
                    var list = this.orderList;
                    return DEFAULT_ORDER.every(function (k, i) { return list[i] === k; });
                },
                resetOrder: function () {
                    this.orderList = DEFAULT_ORDER.slice();
                    this.persistOrder();
                }
            };
        }

        document.addEventListener('alpine:init', () => {
            Alpine.store('picker', {
                open: false, action: '',
                show(action) { this.action = action; this.open = true; },
                close() { this.open = false; },
            });
            Alpine.store('mover', {
                open: false, action: '', module: 'archive', itemType: 'folder',
                show(action, module = 'archive', itemType = 'folder') {
                    this.action = action;
                    this.module = module || 'archive';
                    this.itemType = itemType || 'folder';
                    this.open = true;
                },
                close() { this.open = false; },
            });
        });
    </script>
</head>
<body class="bg-slate-50 text-slate-800">

@if (session('impersonator_id'))
    <div class="bg-amber-400 px-4 py-2 text-center text-sm font-semibold text-amber-950">
        🕵️ {{ __('أنت داخل بحساب') }} «{{ $me->name }}» ({{ __('وضع المعاينة') }})
        <form method="POST" action="{{ route('impersonate.stop') }}" class="inline">
            @csrf
            <button class="ms-3 rounded bg-amber-950 px-3 py-0.5 text-amber-50 hover:bg-black">{{ __('رجوع لحسابي') }}</button>
        </form>
    </div>
@endif

@php
    $canAdminModule = $me->hasAnyPermission(['admin.dashboard', 'admin.users', 'admin.groups']);
    $canSuperModule = $me->hasAnyPermission(['admin.activity', 'admin.trash', 'admin.icons', 'admin.languages', 'admin.settings']);
    $canRootManage  = $me->isAdmin() || $me->hasPermission('files.root_manage');

    $visibleSidebarModules = ['core'];
    if ($me->canAccessTreasury()) $visibleSidebarModules[] = 'treasury';
    if ($me->canAccessHr()) $visibleSidebarModules[] = 'hr';
    if ($me->canAccessCrm()) $visibleSidebarModules[] = 'crm';
    if ($me->canAccessImports()) $visibleSidebarModules[] = 'imports';
    if ($me->canAccessTasks()) $visibleSidebarModules[] = 'tasks';
    if (isset($rootFolders) && $rootFolders->isNotEmpty()) $visibleSidebarModules[] = 'folders';
    if ($canAdminModule) $visibleSidebarModules[] = 'admin';
    if ($canSuperModule) $visibleSidebarModules[] = 'super';

    $activeSidebarModule = 'core';
    if (request()->routeIs('treasury.*')) {
        $activeSidebarModule = 'treasury';
    } elseif (request()->routeIs('hr.*')) {
        $activeSidebarModule = 'hr';
    } elseif (request()->routeIs('crm.*')) {
        $activeSidebarModule = 'crm';
    } elseif (request()->routeIs('imports.*')) {
        $activeSidebarModule = 'imports';
    } elseif (request()->routeIs('tasks.*')) {
        $activeSidebarModule = 'tasks';
    } elseif (request()->routeIs('folders.show') && request()->route('folder') && in_array('folders', $visibleSidebarModules, true)) {
        $activeSidebarModule = 'folders';
    } elseif (request()->routeIs('admin.dashboard', 'admin.users.*', 'admin.groups.*', 'admin.permissions.*')) {
        $activeSidebarModule = 'admin';
    } elseif (request()->routeIs('admin.activity.*', 'admin.trash.*', 'admin.icons.*', 'admin.languages.*', 'admin.translations.*', 'admin.settings.*')) {
        $activeSidebarModule = 'super';
    }

    $navLinkBase = 'flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-[13px] transition-colors ';
    $navLinkIdle = 'text-slate-600 hover:bg-slate-50 hover:text-slate-900';
@endphp

<div class="flex min-h-screen" x-data="dmsSidebarNav(@js($visibleSidebarModules), @js($activeSidebarModule))">
    <aside class="hidden w-[272px] shrink-0 flex-col border-e border-slate-200/80 bg-white md:sticky md:top-0 md:flex md:h-screen">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3 border-b border-slate-200/80 bg-gradient-to-b from-slate-50/80 to-white px-4 py-3.5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200/80 bg-white text-lg shadow-xs">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $appName }}" class="h-7 w-7 rounded-lg object-contain">
                @else
                    🗂️
                @endif
            </span>
            <span class="min-w-0 flex-1 truncate text-base font-bold tracking-tight text-slate-900">{{ $appName }}</span>
        </a>

        <nav class="dms-sidebar-scroll min-h-0 flex-1 overflow-y-auto p-3 text-sm">
            <div class="flex flex-col gap-2">
            <div style="order:-1" class="flex shrink-0 items-center justify-between gap-1 px-1 pb-0.5 text-[11px] font-medium text-slate-400">
                <span>{{ __('القائمة الجانبية') }}</span>
                <div class="flex items-center gap-1">
                    <button type="button" @click="expandAll()" class="rounded px-1.5 py-0.5 hover:bg-slate-100 hover:text-slate-700" title="{{ __('فتح الكل') }}">
                        {{ __('فتح الكل') }}
                    </button>
                    <button type="button" @click="collapseOthers()" class="rounded px-1.5 py-0.5 hover:bg-slate-100 hover:text-slate-700" title="{{ __('طي الكل') }}">
                        {{ __('طي الكل') }}
                    </button>
                    <button type="button" x-show="!isDefaultOrder()" x-cloak @click="resetOrder()" class="rounded px-1.5 py-0.5 text-amber-600 hover:bg-amber-50" title="{{ __('إعادة ترتيب القائمة') }}">
                        ↺
                    </button>
                </div>
            </div>

            {{-- Module: Core --}}
            <section :style="'order:' + modOrder('core')"
                     :class="isOpen('core') || activeKey === 'core' ? 'border-slate-200/90 bg-white shadow-xs' : 'border-slate-200/60 bg-slate-50/60 hover:border-slate-300/80 hover:bg-white'"
                     class="group shrink-0 overflow-hidden rounded-xl border transition-all duration-150">
                <div class="flex select-none items-center gap-1 px-2 py-2">
                    <button type="button" @click="toggleMod('core')" class="flex min-w-0 flex-1 items-center gap-2 text-start">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-100/80 text-sm">🏠</span>
                        <span class="truncate text-xs font-bold tracking-tight text-slate-800">{{ __('الأساسية والملفات') }}</span>
                        @if ($activeSidebarModule === 'core')
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: var(--brand)"></span>
                        @endif
                    </button>
                    <div class="flex shrink-0 items-center gap-0.5">
                        <div class="flex items-center rounded-md bg-slate-100/70 p-0.5 opacity-65 transition group-hover:opacity-100">
                            <button type="button" @click.stop="moveMod('core', -1)" :disabled="isFirstVisible('core')" title="{{ __('تحريك لأعلى') }}"
                                    class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>
                            </button>
                            <button type="button" @click.stop="moveMod('core', 1)" :disabled="isLastVisible('core')" title="{{ __('تحريك لأسفل') }}"
                                    class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                        <button type="button" @click="toggleMod('core')" class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:text-slate-700">
                            <svg class="h-3.5 w-3.5 transition-transform duration-150" :class="isOpen('core') ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                        </button>
                    </div>
                </div>
                <div x-show="isOpen('core')" x-cloak class="space-y-0.5 border-t border-slate-100 bg-white px-1.5 py-1.5">
                    @php $myPendingCustodiesBadge = \App\Models\TreasuryCustody::pendingCountForUser($me); @endphp
                    <a href="{{ route('my_dashboard.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('my_dashboard.*') ? 'dms-nav-active' : $navLinkIdle }} justify-between">
                        <span class="flex min-w-0 items-center gap-2"><span>🧑‍💼</span><span class="truncate">{{ __('لوحتي الشخصية') }}</span></span>
                        @if ($myPendingCustodiesBadge > 0)
                            <span class="shrink-0 rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold text-white tabular-nums">{{ $myPendingCustodiesBadge }}</span>
                        @endif
                    </a>
                    @if ($me->canAccessHome())
                        <a href="{{ route('home') }}" class="{{ $navLinkBase }} {{ request()->routeIs('home', 'home.page') ? 'dms-nav-active' : $navLinkIdle }}">
                            <span>🏠</span><span class="truncate">{{ __('الرئيسية') }}</span>
                        </a>
                    @endif
                    <a href="{{ route('folders.show') }}" class="{{ $navLinkBase }} {{ request()->routeIs('folders.show') && !request()->route('folder') ? 'dms-nav-active' : $navLinkIdle }}">
                        <span>{{ $canRootManage ? '📁' : '📂' }}</span><span class="truncate">{{ $canRootManage ? __('الملفات') : __('المشاركة معي') }}</span>
                    </a>
                    @if ($me->hasPermission('files.analytics'))
                        <a href="{{ route('files.analytics') }}" class="{{ $navLinkBase }} {{ request()->routeIs('files.analytics') ? 'dms-nav-active' : $navLinkIdle }}">
                            <span>📊</span><span class="truncate">{{ __('إحصائيات الملفات') }}</span>
                        </a>
                    @endif
                    @if ($me->hasPermission('files.search_content'))
                        <a href="{{ route('search.content') }}" class="{{ $navLinkBase }} {{ request()->routeIs('search.content') ? 'dms-nav-active' : $navLinkIdle }}">
                            <span>📄</span><span class="truncate">{{ __('البحث داخل الملفات') }}</span>
                        </a>
                    @endif
                    <a href="{{ route('my_custodies.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('my_custodies.*') ? 'dms-nav-active' : $navLinkIdle }} justify-between">
                        <span class="flex min-w-0 items-center gap-2"><span>🙋</span><span class="truncate">{{ __('عُهدي والاستلام') }}</span></span>
                        @if ($myPendingCustodiesBadge > 0)
                            <span class="shrink-0 rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold text-white tabular-nums">{{ $myPendingCustodiesBadge }}</span>
                        @endif
                    </a>
                </div>
            </section>

            {{-- Module: Treasury --}}
            @if ($me->canAccessTreasury())
                <section :style="'order:' + modOrder('treasury')"
                         :class="isOpen('treasury') || activeKey === 'treasury' ? 'border-slate-200/90 bg-white shadow-xs' : 'border-slate-200/60 bg-slate-50/60 hover:border-slate-300/80 hover:bg-white'"
                         class="group shrink-0 overflow-hidden rounded-xl border transition-all duration-150">
                    <div class="flex select-none items-center gap-1 px-2 py-2">
                        <button type="button" @click="toggleMod('treasury')" class="flex min-w-0 flex-1 items-center gap-2 text-start">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-amber-200/80 bg-amber-50 text-sm">💰</span>
                            <span class="truncate text-xs font-bold tracking-tight text-slate-800">{{ __('الخزنة والمالية') }}</span>
                            @if ($activeSidebarModule === 'treasury')
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: var(--brand)"></span>
                            @endif
                        </button>
                        <div class="flex shrink-0 items-center gap-0.5">
                            <div class="flex items-center rounded-md bg-slate-100/70 p-0.5 opacity-65 transition group-hover:opacity-100">
                                <button type="button" @click.stop="moveMod('treasury', -1)" :disabled="isFirstVisible('treasury')" title="{{ __('تحريك لأعلى') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>
                                </button>
                                <button type="button" @click.stop="moveMod('treasury', 1)" :disabled="isLastVisible('treasury')" title="{{ __('تحريك لأسفل') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd"/></svg>
                                </button>
                            </div>
                            <button type="button" @click="toggleMod('treasury')" class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:text-slate-700">
                                <svg class="h-3.5 w-3.5 transition-transform duration-150" :class="isOpen('treasury') ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </div>
                    <div x-show="isOpen('treasury')" x-cloak class="space-y-0.5 border-t border-slate-100 bg-white px-1.5 py-1.5">
                        @if ($me->hasPermission('treasury.view'))
                            <a href="{{ route('treasury.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('treasury.index') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📒</span><span class="truncate">{{ __('يومية الخزنة') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('treasury.custodies'))
                            <a href="{{ route('treasury.custodies.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('treasury.custodies.index') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🧾</span><span class="truncate">{{ __('العُهد والتسويات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasAnyPermission(['treasury.custodies', 'treasury.responsible_report']))
                            <a href="{{ route('treasury.custodies.responsible_report') }}" class="{{ $navLinkBase }} {{ request()->routeIs('treasury.custodies.responsible_report') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🧑‍💼</span><span class="truncate">{{ __('تقرير عُهد المسؤولين') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('treasury.sector_report'))
                            <a href="{{ route('treasury.sector_report') }}" class="{{ $navLinkBase }} {{ request()->routeIs('treasury.sector_report') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📊</span><span class="truncate">{{ __('تقارير القطاعات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('treasury.analytics'))
                            <a href="{{ route('treasury.analytics') }}" class="{{ $navLinkBase }} {{ request()->routeIs('treasury.analytics') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📈</span><span class="truncate">{{ __('إحصائيات الخزنة') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('treasury.archive'))
                            <a href="{{ route('treasury.archive') }}" class="{{ $navLinkBase }} {{ request()->routeIs('treasury.archive') && !request()->route('folder') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🗂️</span><span class="truncate">{{ __('أرشيف الخزنة') }}</span>
                            </a>
                            @if (isset($treasuryRootFolders) && $treasuryRootFolders->isNotEmpty())
                                <div class="ms-3 space-y-0.5 border-s-2 border-slate-100 ps-2">
                                    @foreach ($treasuryRootFolders as $tf)
                                        <a href="{{ route('treasury.archive', $tf) }}"
                                           class="flex items-center gap-2 rounded-lg px-2 py-1 text-xs transition-colors {{ request()->routeIs('treasury.archive') && request()->route('folder')?->id === $tf->id ? 'dms-nav-active' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                            @include('partials.item-icon', ['model' => $tf, 'type' => 'folder', 'size' => 'w-4 h-4', 'text' => 'text-sm'])
                                            <span class="truncate">{{ $tf->display_name }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                        @if ($me->hasPermission('treasury.settings'))
                            <a href="{{ route('treasury.settings.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('treasury.settings.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>⚙️</span><span class="truncate">{{ __('إعدادات الخزنة') }}</span>
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Module: HR & Payroll --}}
            @if ($me->canAccessHr())
                <section :style="'order:' + modOrder('hr')"
                         :class="isOpen('hr') || activeKey === 'hr' ? 'border-slate-200/90 bg-white shadow-xs' : 'border-slate-200/60 bg-slate-50/60 hover:border-slate-300/80 hover:bg-white'"
                         class="group shrink-0 overflow-hidden rounded-xl border transition-all duration-150">
                    <div class="flex select-none items-center gap-1 px-2 py-2">
                        <button type="button" @click="toggleMod('hr')" class="flex min-w-0 flex-1 items-center gap-2 text-start">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-sky-200/80 bg-sky-50 text-sm">👥</span>
                            <span class="truncate text-xs font-bold tracking-tight text-slate-800">{{ __('الموارد البشرية والمرتبات') }}</span>
                            @if ($activeSidebarModule === 'hr')
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: var(--brand)"></span>
                            @endif
                        </button>
                        <div class="flex shrink-0 items-center gap-0.5">
                            <div class="flex items-center rounded-md bg-slate-100/70 p-0.5 opacity-65 transition group-hover:opacity-100">
                                <button type="button" @click.stop="moveMod('hr', -1)" :disabled="isFirstVisible('hr')" title="{{ __('تحريك لأعلى') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>
                                </button>
                                <button type="button" @click.stop="moveMod('hr', 1)" :disabled="isLastVisible('hr')" title="{{ __('تحريك لأسفل') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd"/></svg>
                                </button>
                            </div>
                            <button type="button" @click="toggleMod('hr')" class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:text-slate-700">
                                <svg class="h-3.5 w-3.5 transition-transform duration-150" :class="isOpen('hr') ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </div>
                    <div x-show="isOpen('hr')" x-cloak class="space-y-0.5 border-t border-slate-100 bg-white px-1.5 py-1.5">
                        @if ($me->hasPermission('hr.employees'))
                            <a href="{{ route('hr.employees.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('hr.employees.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🧑‍💼</span><span class="truncate">{{ __('الموظفون والأقسام') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('hr.attendance'))
                            <a href="{{ route('hr.attendance.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('hr.attendance.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🕒</span><span class="truncate">{{ __('الحضور والانصراف') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('hr.telecom'))
                            <a href="{{ route('hr.telecom.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('hr.telecom.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📱</span><span class="truncate">{{ __('فواتير الموبيل والخطوط') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('hr.total_cards'))
                            <a href="{{ route('hr.total_cards.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('hr.total_cards.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>⛽</span><span class="truncate">{{ __('كروت توتال والوقود') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('hr.leaves'))
                            <a href="{{ route('hr.leaves.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('hr.leaves.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🧪</span><span class="truncate">{{ __('السلف والتحاليل والإجازات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('hr.payroll'))
                            <a href="{{ route('hr.payroll.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('hr.payroll.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>💵</span><span class="truncate">{{ __('مسير المرتبات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('hr.analytics'))
                            <a href="{{ route('hr.analytics') }}" class="{{ $navLinkBase }} {{ request()->routeIs('hr.analytics') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📈</span><span class="truncate">{{ __('إحصائيات الموارد البشرية') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('hr.settings'))
                            <a href="{{ route('hr.settings.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('hr.settings.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>⚙️</span><span class="truncate">{{ __('إعدادات الموارد البشرية') }}</span>
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Module: CRM --}}
            @if ($me->canAccessCrm())
                <section :style="'order:' + modOrder('crm')"
                         :class="isOpen('crm') || activeKey === 'crm' ? 'border-slate-200/90 bg-white shadow-xs' : 'border-slate-200/60 bg-slate-50/60 hover:border-slate-300/80 hover:bg-white'"
                         class="group shrink-0 overflow-hidden rounded-xl border transition-all duration-150">
                    <div class="flex select-none items-center gap-1 px-2 py-2">
                        <button type="button" @click="toggleMod('crm')" class="flex min-w-0 flex-1 items-center gap-2 text-start">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-indigo-200/80 bg-indigo-50 text-sm">💼</span>
                            <span class="truncate text-xs font-bold tracking-tight text-slate-800">{{ __('المبيعات والـ CRM') }}</span>
                            @if ($activeSidebarModule === 'crm')
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: var(--brand)"></span>
                            @endif
                        </button>
                        <div class="flex shrink-0 items-center gap-0.5">
                            <div class="flex items-center rounded-md bg-slate-100/70 p-0.5 opacity-65 transition group-hover:opacity-100">
                                <button type="button" @click.stop="moveMod('crm', -1)" :disabled="isFirstVisible('crm')" title="{{ __('تحريك لأعلى') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>
                                </button>
                                <button type="button" @click.stop="moveMod('crm', 1)" :disabled="isLastVisible('crm')" title="{{ __('تحريك لأسفل') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd"/></svg>
                                </button>
                            </div>
                            <button type="button" @click="toggleMod('crm')" class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:text-slate-700">
                                <svg class="h-3.5 w-3.5 transition-transform duration-150" :class="isOpen('crm') ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </div>
                    <div x-show="isOpen('crm')" x-cloak class="space-y-0.5 border-t border-slate-100 bg-white px-1.5 py-1.5">
                        @if ($me->hasPermission('crm.deals'))
                            <a href="{{ route('crm.deals.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('crm.deals.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🗂️</span><span class="truncate">{{ __('مسار الصفقات (Kanban)') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('crm.leads'))
                            <a href="{{ route('crm.leads.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('crm.leads.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🎯</span><span class="truncate">{{ __('العملاء المحتملون') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('crm.accounts'))
                            <a href="{{ route('crm.accounts.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('crm.accounts.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🏢</span><span class="truncate">{{ __('العملاء والحسابات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('crm.quotes'))
                            <a href="{{ route('crm.quotes.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('crm.quotes.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🧾</span><span class="truncate">{{ __('عروض الأسعار') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('crm.activities'))
                            <a href="{{ route('crm.activities.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('crm.activities.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📅</span><span class="truncate">{{ __('المتابعات والمهام') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('crm.tickets'))
                            <a href="{{ route('crm.tickets.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('crm.tickets.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🎫</span><span class="truncate">{{ __('الدعم الفني SLA') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('crm.analytics'))
                            <a href="{{ route('crm.analytics') }}" class="{{ $navLinkBase }} {{ request()->routeIs('crm.analytics') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📈</span><span class="truncate">{{ __('إحصائيات المبيعات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('crm.settings'))
                            <a href="{{ route('crm.settings.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('crm.settings.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>⚙️</span><span class="truncate">{{ __('إعدادات الـ CRM') }}</span>
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Module: Imports --}}
            @if ($me->canAccessImports())
                <section :style="'order:' + modOrder('imports')"
                         :class="isOpen('imports') || activeKey === 'imports' ? 'border-slate-200/90 bg-white shadow-xs' : 'border-slate-200/60 bg-slate-50/60 hover:border-slate-300/80 hover:bg-white'"
                         class="group shrink-0 overflow-hidden rounded-xl border transition-all duration-150">
                    <div class="flex select-none items-center gap-1 px-2 py-2">
                        <button type="button" @click="toggleMod('imports')" class="flex min-w-0 flex-1 items-center gap-2 text-start">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-cyan-200/80 bg-cyan-50 text-sm">🚢</span>
                            <span class="truncate text-xs font-bold tracking-tight text-slate-800">{{ __('الاستيراد والشحن') }}</span>
                            @if ($activeSidebarModule === 'imports')
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: var(--brand)"></span>
                            @endif
                        </button>
                        <div class="flex shrink-0 items-center gap-0.5">
                            <div class="flex items-center rounded-md bg-slate-100/70 p-0.5 opacity-65 transition group-hover:opacity-100">
                                <button type="button" @click.stop="moveMod('imports', -1)" :disabled="isFirstVisible('imports')" title="{{ __('تحريك لأعلى') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>
                                </button>
                                <button type="button" @click.stop="moveMod('imports', 1)" :disabled="isLastVisible('imports')" title="{{ __('تحريك لأسفل') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd"/></svg>
                                </button>
                            </div>
                            <button type="button" @click="toggleMod('imports')" class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:text-slate-700">
                                <svg class="h-3.5 w-3.5 transition-transform duration-150" :class="isOpen('imports') ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </div>
                    <div x-show="isOpen('imports')" x-cloak class="space-y-0.5 border-t border-slate-100 bg-white px-1.5 py-1.5">
                        @if ($me->hasPermission('imports.shipments'))
                            <a href="{{ route('imports.shipments.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('imports.shipments.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🚢</span><span class="truncate">{{ __('الشحنات وملفات الاستيراد') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('imports.bank'))
                            <a href="{{ route('imports.bank.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('imports.bank.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🏦</span><span class="truncate">{{ __('مستندات البنك والاعتمادات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('imports.suppliers'))
                            <a href="{{ route('imports.suppliers.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('imports.suppliers.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🌐</span><span class="truncate">{{ __('الموردون الخارجيون') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('imports.analytics'))
                            <a href="{{ route('imports.analytics') }}" class="{{ $navLinkBase }} {{ request()->routeIs('imports.analytics') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📊</span><span class="truncate">{{ __('إحصائيات الاستيراد') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('imports.settings'))
                            <a href="{{ route('imports.settings.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('imports.settings.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>⚙️</span><span class="truncate">{{ __('إعدادات الاستيراد') }}</span>
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Module: Tasks --}}
            @if ($me->canAccessTasks())
                <section :style="'order:' + modOrder('tasks')"
                         :class="isOpen('tasks') || activeKey === 'tasks' ? 'border-slate-200/90 bg-white shadow-xs' : 'border-slate-200/60 bg-slate-50/60 hover:border-slate-300/80 hover:bg-white'"
                         class="group shrink-0 overflow-hidden rounded-xl border transition-all duration-150">
                    <div class="flex select-none items-center gap-1 px-2 py-2">
                        <button type="button" @click="toggleMod('tasks')" class="flex min-w-0 flex-1 items-center gap-2 text-start">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-emerald-200/80 bg-emerald-50 text-sm">📋</span>
                            <span class="truncate text-xs font-bold tracking-tight text-slate-800">{{ __('المهام والتاسكات') }}</span>
                            @if ($activeSidebarModule === 'tasks')
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: var(--brand)"></span>
                            @endif
                        </button>
                        <div class="flex shrink-0 items-center gap-0.5">
                            <div class="flex items-center rounded-md bg-slate-100/70 p-0.5 opacity-65 transition group-hover:opacity-100">
                                <button type="button" @click.stop="moveMod('tasks', -1)" :disabled="isFirstVisible('tasks')" title="{{ __('تحريك لأعلى') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>
                                </button>
                                <button type="button" @click.stop="moveMod('tasks', 1)" :disabled="isLastVisible('tasks')" title="{{ __('تحريك لأسفل') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd"/></svg>
                                </button>
                            </div>
                            <button type="button" @click="toggleMod('tasks')" class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:text-slate-700">
                                <svg class="h-3.5 w-3.5 transition-transform duration-150" :class="isOpen('tasks') ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </div>
                    <div x-show="isOpen('tasks')" x-cloak class="space-y-0.5 border-t border-slate-100 bg-white px-1.5 py-1.5">
                        @if ($me->hasPermission('tasks.board'))
                            <a href="{{ route('tasks.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('tasks.index', 'tasks.show') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🗂️</span><span class="truncate">{{ __('لوحة المهام (Kanban)') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('tasks.followups'))
                            <a href="{{ route('tasks.followups') }}" class="{{ $navLinkBase }} {{ request()->routeIs('tasks.followups') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🔔</span><span class="truncate">{{ __('رادار متابعة التاسكات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('tasks.analytics'))
                            <a href="{{ route('tasks.analytics') }}" class="{{ $navLinkBase }} {{ request()->routeIs('tasks.analytics') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📊</span><span class="truncate">{{ __('إحصائيات المهام') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('tasks.settings'))
                            <a href="{{ route('tasks.settings.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('tasks.settings.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>⚙️</span><span class="truncate">{{ __('إعدادات المهام') }}</span>
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Module: Root Folders --}}
            @if (isset($rootFolders) && $rootFolders->isNotEmpty())
                <section :style="'order:' + modOrder('folders')"
                         :class="isOpen('folders') || activeKey === 'folders' ? 'border-slate-200/90 bg-white shadow-xs' : 'border-slate-200/60 bg-slate-50/60 hover:border-slate-300/80 hover:bg-white'"
                         class="group shrink-0 overflow-hidden rounded-xl border transition-all duration-150">
                    <div class="flex select-none items-center gap-1 px-2 py-2">
                        <button type="button" @click="toggleMod('folders')" class="flex min-w-0 flex-1 items-center gap-2 text-start">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-orange-200/80 bg-orange-50 text-sm">📁</span>
                            <span class="truncate text-xs font-bold tracking-tight text-slate-800">{{ __('الفولدرات الرئيسية') }}</span>
                            @if ($activeSidebarModule === 'folders')
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: var(--brand)"></span>
                            @endif
                        </button>
                        <div class="flex shrink-0 items-center gap-0.5">
                            <div class="flex items-center rounded-md bg-slate-100/70 p-0.5 opacity-65 transition group-hover:opacity-100">
                                <button type="button" @click.stop="moveMod('folders', -1)" :disabled="isFirstVisible('folders')" title="{{ __('تحريك لأعلى') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>
                                </button>
                                <button type="button" @click.stop="moveMod('folders', 1)" :disabled="isLastVisible('folders')" title="{{ __('تحريك لأسفل') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd"/></svg>
                                </button>
                            </div>
                            <button type="button" @click="toggleMod('folders')" class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:text-slate-700">
                                <svg class="h-3.5 w-3.5 transition-transform duration-150" :class="isOpen('folders') ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </div>
                    <div x-show="isOpen('folders')" x-cloak class="space-y-0.5 border-t border-slate-100 bg-white px-1.5 py-1.5">
                        @foreach ($rootFolders as $rf)
                            @php
                                $rfMod = $rf->module ?? 'archive';
                                $rfMeta = \App\Models\Folder::moduleMeta($rfMod);
                            @endphp
                            <a href="{{ route('folders.show', $rf) }}"
                               class="{{ $navLinkBase }} {{ request()->routeIs('folders.show') && request()->route('folder')?->id === $rf->id ? 'dms-nav-active' : $navLinkIdle }}">
                                @include('partials.item-icon', ['model' => $rf, 'type' => 'folder', 'size' => 'w-4 h-4', 'text' => 'text-sm'])
                                <span class="flex-1 truncate">{{ $rf->display_name }}</span>
                                @if ($rfMod !== 'archive')
                                    <span class="rounded border px-1 py-0.5 text-[10px] font-semibold {{ $rfMeta['badge'] }}" title="{{ __($rfMeta['label']) }}">{{ $rfMeta['icon'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Module: Admin --}}
            @if ($canAdminModule)
                <section :style="'order:' + modOrder('admin')"
                         :class="isOpen('admin') || activeKey === 'admin' ? 'border-slate-200/90 bg-white shadow-xs' : 'border-slate-200/60 bg-slate-50/60 hover:border-slate-300/80 hover:bg-white'"
                         class="group shrink-0 overflow-hidden rounded-xl border transition-all duration-150">
                    <div class="flex select-none items-center gap-1 px-2 py-2">
                        <button type="button" @click="toggleMod('admin')" class="flex min-w-0 flex-1 items-center gap-2 text-start">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-violet-200/80 bg-violet-50 text-sm">🛡️</span>
                            <span class="truncate text-xs font-bold tracking-tight text-slate-800">{{ __('الإدارة') }}</span>
                            @if ($activeSidebarModule === 'admin')
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: var(--brand)"></span>
                            @endif
                        </button>
                        <div class="flex shrink-0 items-center gap-0.5">
                            <div class="flex items-center rounded-md bg-slate-100/70 p-0.5 opacity-65 transition group-hover:opacity-100">
                                <button type="button" @click.stop="moveMod('admin', -1)" :disabled="isFirstVisible('admin')" title="{{ __('تحريك لأعلى') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>
                                </button>
                                <button type="button" @click.stop="moveMod('admin', 1)" :disabled="isLastVisible('admin')" title="{{ __('تحريك لأسفل') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-slate-500 hover:bg-white hover:text-slate-900 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd"/></svg>
                                </button>
                            </div>
                            <button type="button" @click="toggleMod('admin')" class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:text-slate-700">
                                <svg class="h-3.5 w-3.5 transition-transform duration-150" :class="isOpen('admin') ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </div>
                    <div x-show="isOpen('admin')" x-cloak class="space-y-0.5 border-t border-slate-100 bg-white px-1.5 py-1.5">
                        @if ($me->hasPermission('admin.dashboard'))
                            <a href="{{ route('admin.dashboard') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.dashboard') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📊</span><span class="truncate">{{ __('لوحة التحكم') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('admin.users'))
                            <a href="{{ route('admin.users.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.users.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>👥</span><span class="truncate">{{ __('المستخدمين') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('admin.groups'))
                            <a href="{{ route('admin.groups.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.groups.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🏷️</span><span class="truncate">{{ __('المجموعات') }}</span>
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Module: Super Admin --}}
            @if ($canSuperModule)
                <section :style="'order:' + modOrder('super')"
                         :class="isOpen('super') || activeKey === 'super' ? 'border-amber-200 bg-white shadow-xs' : 'border-amber-200/70 bg-amber-50/30 hover:border-amber-300 hover:bg-white'"
                         class="group shrink-0 overflow-hidden rounded-xl border transition-all duration-150">
                    <div class="flex select-none items-center gap-1 px-2 py-2">
                        <button type="button" @click="toggleMod('super')" class="flex min-w-0 flex-1 items-center gap-2 text-start">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-sm">👑</span>
                            <span class="truncate text-xs font-bold tracking-tight text-amber-800">{{ __('السوبر ادمن') }}</span>
                            @if ($activeSidebarModule === 'super')
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: var(--brand)"></span>
                            @endif
                        </button>
                        <div class="flex shrink-0 items-center gap-0.5">
                            <div class="flex items-center rounded-md bg-amber-100/70 p-0.5 opacity-65 transition group-hover:opacity-100">
                                <button type="button" @click.stop="moveMod('super', -1)" :disabled="isFirstVisible('super')" title="{{ __('تحريك لأعلى') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-amber-700 hover:bg-white hover:text-amber-950 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>
                                </button>
                                <button type="button" @click.stop="moveMod('super', 1)" :disabled="isLastVisible('super')" title="{{ __('تحريك لأسفل') }}"
                                        class="flex h-5 w-5 items-center justify-center rounded text-amber-700 hover:bg-white hover:text-amber-950 disabled:pointer-events-none disabled:opacity-25">
                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd"/></svg>
                                </button>
                            </div>
                            <button type="button" @click="toggleMod('super')" class="flex h-6 w-5 items-center justify-center rounded text-amber-600 hover:text-amber-900">
                                <svg class="h-3.5 w-3.5 transition-transform duration-150" :class="isOpen('super') ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </div>
                    <div x-show="isOpen('super')" x-cloak class="space-y-0.5 border-t border-amber-100 bg-white px-1.5 py-1.5">
                        @if ($me->hasPermission('admin.activity'))
                            <a href="{{ route('admin.activity.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.activity.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>📜</span><span class="truncate">{{ __('سجل النشاط') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('admin.trash'))
                            <a href="{{ route('admin.trash.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.trash.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🗑️</span><span class="truncate">{{ __('سلة المحذوفات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('admin.icons'))
                            <a href="{{ route('admin.icons.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.icons.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🎨</span><span class="truncate">{{ __('إدارة الأيقونات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('admin.languages'))
                            <a href="{{ route('admin.languages.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.languages.*') || request()->routeIs('admin.translations.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>🌐</span><span class="truncate">{{ __('اللغات والترجمات') }}</span>
                            </a>
                        @endif
                        @if ($me->hasPermission('admin.settings'))
                            <a href="{{ route('admin.settings.edit') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.settings.*') ? 'dms-nav-active' : $navLinkIdle }}">
                                <span>⚙️</span><span class="truncate">{{ __('إعدادات الشركة') }}</span>
                            </a>
                        @endif
                    </div>
                </section>
            @endif
            </div>
        </nav>

        <div class="shrink-0 border-t border-slate-200/80 bg-slate-50/70 p-3 text-sm">
            <div class="flex items-center gap-2 rounded-xl border border-slate-200/80 bg-white p-2 shadow-2xs">
                <a href="{{ route('profile.edit') }}" class="flex min-w-0 flex-1 items-center gap-2 hover:opacity-85">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-sm">👤</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-slate-900">{{ $me->name }}</p>
                        <p class="truncate text-[11px] text-slate-500">{{ $me->roleLabel() }}</p>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="{{ __('تسجيل الخروج') }}"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200/80 text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">
                        🚪
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-30 border-b bg-white/90 px-4 py-3 backdrop-blur">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="mobileNav = !mobileNav" class="rounded-lg border px-2.5 py-1.5 text-sm md:hidden">☰</button>
                <form method="GET" action="{{ route('search') }}" class="flex min-w-[200px] flex-1 flex-wrap items-center gap-2">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث في الملفات والفولدرات...') }}"
                           class="dms-input min-w-[180px] flex-1">
                    @if (isset($icons))
                        <select name="icon_id" class="dms-select w-auto min-w-[140px]">
                            <option value="">{{ __('كل الأيقونات') }}</option>
                            @foreach ($icons as $icon)
                                <option value="{{ $icon->id }}" @selected(request('icon_id') == $icon->id)>{{ $icon->display_name }}</option>
                            @endforeach
                        </select>
                    @endif
                    <button class="btn-brand h-10 rounded-lg px-4 text-sm font-semibold whitespace-nowrap">{{ __('بحث') }}</button>
                </form>

                @if ($me->hasPermission('files.search_content'))
                    <a href="{{ route('search.content') }}" class="hidden rounded-lg border px-3 py-2 text-sm hover:bg-slate-100 lg:inline-flex">
                        📄 {{ __('بحث المحتوى') }}
                    </a>
                @endif

                @include('partials.locale-switcher')
                <a href="{{ route('profile.edit') }}" class="text-xl md:hidden" title="{{ __('حسابي') }}">👤</a>
            </div>
        </header>

        <div x-show="mobileNav" x-cloak class="border-b bg-slate-50 p-3 text-sm md:hidden">
            <div class="flex flex-col gap-2">
                <div style="order: -1" class="flex items-center justify-between px-1 text-[11px] font-medium text-slate-500">
                    <span>{{ __('القائمة الجانبية') }}</span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="expandAll()" class="rounded bg-white px-2 py-0.5 shadow-2xs">{{ __('فتح الكل') }}</button>
                        <button type="button" @click="collapseOthers()" class="rounded bg-white px-2 py-0.5 shadow-2xs">{{ __('طي الكل') }}</button>
                        <button type="button" x-show="!isDefaultOrder()" @click="resetOrder()" class="rounded bg-amber-50 px-2 py-0.5 text-amber-700">{{ __('إعادة ضبط') }}</button>
                    </div>
                </div>

                <div :style="'order:' + modOrder('core')" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="flex items-center justify-between px-3 py-2">
                        <button type="button" @click="toggleMod('core')" class="flex flex-1 items-center gap-2 text-start text-xs font-bold text-slate-800">
                            <span>🏠</span><span>{{ __('الأساسية والملفات') }}</span>
                        </button>
                        <div class="flex items-center gap-1">
                            <button type="button" @click.stop="moveMod('core', -1)" :disabled="isFirstVisible('core')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↑</button>
                            <button type="button" @click.stop="moveMod('core', 1)" :disabled="isLastVisible('core')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↓</button>
                        </div>
                    </div>
                    <div x-show="isOpen('core')" class="grid grid-cols-2 gap-1.5 border-t border-slate-100 p-2">
                        <a href="{{ route('my_dashboard.index') }}" class="rounded-lg bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-900">
                            🧑‍💼 {{ __('لوحتي الشخصية') }}@if (($myPendingCustodiesBadge ?? 0) > 0) ({{ $myPendingCustodiesBadge }})@endif
                        </a>
                        @if ($me->canAccessHome())
                            <a href="{{ route('home') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🏠 {{ __('الرئيسية') }}</a>
                        @endif
                        <a href="{{ route('folders.show') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">{{ $canRootManage ? '📁' : '📂' }} {{ $canRootManage ? __('الملفات') : __('المشاركة معي') }}</a>
                        <a href="{{ route('my_custodies.index') }}" class="rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-900">
                            🙋 {{ __('عُهدي والاستلام') }}@if (($myPendingCustodiesBadge ?? 0) > 0) ({{ $myPendingCustodiesBadge }})@endif
                        </a>
                        @if ($me->hasPermission('files.analytics'))
                            <a href="{{ route('files.analytics') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📊 {{ __('إحصائيات الملفات') }}</a>
                        @endif
                        @if ($me->hasPermission('files.search_content'))
                            <a href="{{ route('search.content') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📄 {{ __('البحث داخل الملفات') }}</a>
                        @endif
                    </div>
                </div>

                @if ($me->canAccessTreasury())
                    <div :style="'order:' + modOrder('treasury')" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="flex items-center justify-between px-3 py-2">
                            <button type="button" @click="toggleMod('treasury')" class="flex flex-1 items-center gap-2 text-start text-xs font-bold text-slate-800">
                                <span>💰</span><span>{{ __('الخزنة والمالية') }}</span>
                            </button>
                            <div class="flex items-center gap-1">
                                <button type="button" @click.stop="moveMod('treasury', -1)" :disabled="isFirstVisible('treasury')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↑</button>
                                <button type="button" @click.stop="moveMod('treasury', 1)" :disabled="isLastVisible('treasury')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↓</button>
                            </div>
                        </div>
                        <div x-show="isOpen('treasury')" class="grid grid-cols-2 gap-1.5 border-t border-slate-100 p-2">
                            @if ($me->hasPermission('treasury.view'))
                                <a href="{{ route('treasury.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📒 {{ __('يومية الخزنة') }}</a>
                            @endif
                            @if ($me->hasPermission('treasury.custodies'))
                                <a href="{{ route('treasury.custodies.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🧾 {{ __('العُهد والتسويات') }}</a>
                            @endif
                            @if ($me->hasPermission('treasury.sector_report'))
                                <a href="{{ route('treasury.sector_report') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📊 {{ __('تقارير القطاعات') }}</a>
                            @endif
                            @if ($me->hasPermission('treasury.analytics'))
                                <a href="{{ route('treasury.analytics') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📈 {{ __('إحصائيات الخزنة') }}</a>
                            @endif
                            @if ($me->hasPermission('treasury.archive'))
                                <a href="{{ route('treasury.archive') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🗂️ {{ __('أرشيف الخزنة') }}</a>
                            @endif
                            @if ($me->hasPermission('treasury.settings'))
                                <a href="{{ route('treasury.settings.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">⚙️ {{ __('إعدادات الخزنة') }}</a>
                            @endif
                            <a href="{{ route('my_custodies.index') }}" class="rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-900">
                                🙋 {{ __('عُهدي والاستلام') }}@if (($myPendingCustodiesBadge ?? 0) > 0) ({{ $myPendingCustodiesBadge }})@endif
                            </a>
                        </div>
                    </div>
                @endif

                @if ($me->canAccessHr())
                    <div :style="'order:' + modOrder('hr')" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="flex items-center justify-between px-3 py-2">
                            <button type="button" @click="toggleMod('hr')" class="flex flex-1 items-center gap-2 text-start text-xs font-bold text-slate-800">
                                <span>👥</span><span>{{ __('الموارد البشرية والمرتبات') }}</span>
                            </button>
                            <div class="flex items-center gap-1">
                                <button type="button" @click.stop="moveMod('hr', -1)" :disabled="isFirstVisible('hr')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↑</button>
                                <button type="button" @click.stop="moveMod('hr', 1)" :disabled="isLastVisible('hr')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↓</button>
                            </div>
                        </div>
                        <div x-show="isOpen('hr')" class="grid grid-cols-2 gap-1.5 border-t border-slate-100 p-2">
                            @if ($me->hasPermission('hr.employees'))
                                <a href="{{ route('hr.employees.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🧑‍💼 {{ __('الموظفون') }}</a>
                            @endif
                            @if ($me->hasPermission('hr.attendance'))
                                <a href="{{ route('hr.attendance.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🕒 {{ __('الحضور') }}</a>
                            @endif
                            @if ($me->hasPermission('hr.telecom'))
                                <a href="{{ route('hr.telecom.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📱 {{ __('فواتير الموبيل') }}</a>
                            @endif
                            @if ($me->hasPermission('hr.total_cards'))
                                <a href="{{ route('hr.total_cards.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">⛽ {{ __('كروت توتال') }}</a>
                            @endif
                            @if ($me->hasPermission('hr.leaves'))
                                <a href="{{ route('hr.leaves.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🧪 {{ __('السلف والتحاليل') }}</a>
                            @endif
                            @if ($me->hasPermission('hr.payroll'))
                                <a href="{{ route('hr.payroll.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">💵 {{ __('مسير المرتبات') }}</a>
                            @endif
                            @if ($me->hasPermission('hr.analytics'))
                                <a href="{{ route('hr.analytics') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📈 {{ __('إحصائيات HR') }}</a>
                            @endif
                            @if ($me->hasPermission('hr.settings'))
                                <a href="{{ route('hr.settings.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">⚙️ {{ __('إعدادات HR') }}</a>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($me->canAccessCrm())
                    <div :style="'order:' + modOrder('crm')" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="flex items-center justify-between px-3 py-2">
                            <button type="button" @click="toggleMod('crm')" class="flex flex-1 items-center gap-2 text-start text-xs font-bold text-slate-800">
                                <span>💼</span><span>{{ __('المبيعات والـ CRM') }}</span>
                            </button>
                            <div class="flex items-center gap-1">
                                <button type="button" @click.stop="moveMod('crm', -1)" :disabled="isFirstVisible('crm')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↑</button>
                                <button type="button" @click.stop="moveMod('crm', 1)" :disabled="isLastVisible('crm')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↓</button>
                            </div>
                        </div>
                        <div x-show="isOpen('crm')" class="grid grid-cols-2 gap-1.5 border-t border-slate-100 p-2">
                            @if ($me->hasPermission('crm.deals'))
                                <a href="{{ route('crm.deals.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🗂️ {{ __('صفقات CRM') }}</a>
                            @endif
                            @if ($me->hasPermission('crm.leads'))
                                <a href="{{ route('crm.leads.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🎯 {{ __('العملاء المحتملون') }}</a>
                            @endif
                            @if ($me->hasPermission('crm.accounts'))
                                <a href="{{ route('crm.accounts.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🏢 {{ __('الحسابات') }}</a>
                            @endif
                            @if ($me->hasPermission('crm.quotes'))
                                <a href="{{ route('crm.quotes.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🧾 {{ __('عروض الأسعار') }}</a>
                            @endif
                            @if ($me->hasPermission('crm.activities'))
                                <a href="{{ route('crm.activities.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📅 {{ __('المتابعات') }}</a>
                            @endif
                            @if ($me->hasPermission('crm.tickets'))
                                <a href="{{ route('crm.tickets.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🎫 {{ __('الدعم الفني') }}</a>
                            @endif
                            @if ($me->hasPermission('crm.analytics'))
                                <a href="{{ route('crm.analytics') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📈 {{ __('إحصائيات CRM') }}</a>
                            @endif
                            @if ($me->hasPermission('crm.settings'))
                                <a href="{{ route('crm.settings.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">⚙️ {{ __('إعدادات الـ CRM') }}</a>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($me->canAccessImports())
                    <div :style="'order:' + modOrder('imports')" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="flex items-center justify-between px-3 py-2">
                            <button type="button" @click="toggleMod('imports')" class="flex flex-1 items-center gap-2 text-start text-xs font-bold text-slate-800">
                                <span>🚢</span><span>{{ __('الاستيراد والشحن') }}</span>
                            </button>
                            <div class="flex items-center gap-1">
                                <button type="button" @click.stop="moveMod('imports', -1)" :disabled="isFirstVisible('imports')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↑</button>
                                <button type="button" @click.stop="moveMod('imports', 1)" :disabled="isLastVisible('imports')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↓</button>
                            </div>
                        </div>
                        <div x-show="isOpen('imports')" class="grid grid-cols-2 gap-1.5 border-t border-slate-100 p-2">
                            @if ($me->hasPermission('imports.shipments'))
                                <a href="{{ route('imports.shipments.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🚢 {{ __('الشحنات') }}</a>
                            @endif
                            @if ($me->hasPermission('imports.bank'))
                                <a href="{{ route('imports.bank.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🏦 {{ __('مستندات البنك') }}</a>
                            @endif
                            @if ($me->hasPermission('imports.suppliers'))
                                <a href="{{ route('imports.suppliers.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🌐 {{ __('الموردون') }}</a>
                            @endif
                            @if ($me->hasPermission('imports.analytics'))
                                <a href="{{ route('imports.analytics') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📊 {{ __('إحصائيات الاستيراد') }}</a>
                            @endif
                            @if ($me->hasPermission('imports.settings'))
                                <a href="{{ route('imports.settings.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">⚙️ {{ __('إعدادات الاستيراد') }}</a>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($me->canAccessTasks())
                    <div :style="'order:' + modOrder('tasks')" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="flex items-center justify-between px-3 py-2">
                            <button type="button" @click="toggleMod('tasks')" class="flex flex-1 items-center gap-2 text-start text-xs font-bold text-slate-800">
                                <span>📋</span><span>{{ __('المهام والتاسكات') }}</span>
                            </button>
                            <div class="flex items-center gap-1">
                                <button type="button" @click.stop="moveMod('tasks', -1)" :disabled="isFirstVisible('tasks')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↑</button>
                                <button type="button" @click.stop="moveMod('tasks', 1)" :disabled="isLastVisible('tasks')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↓</button>
                            </div>
                        </div>
                        <div x-show="isOpen('tasks')" class="grid grid-cols-2 gap-1.5 border-t border-slate-100 p-2">
                            @if ($me->hasPermission('tasks.board'))
                                <a href="{{ route('tasks.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📋 {{ __('المهام') }}</a>
                            @endif
                            @if ($me->hasPermission('tasks.followups'))
                                <a href="{{ route('tasks.followups') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🔔 {{ __('متابعة التاسكات') }}</a>
                            @endif
                            @if ($me->hasPermission('tasks.analytics'))
                                <a href="{{ route('tasks.analytics') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📊 {{ __('إحصائيات المهام') }}</a>
                            @endif
                            @if ($me->hasPermission('tasks.settings'))
                                <a href="{{ route('tasks.settings.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">⚙️ {{ __('إعدادات المهام') }}</a>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($canAdminModule)
                    <div :style="'order:' + modOrder('admin')" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <div class="flex items-center justify-between px-3 py-2">
                            <button type="button" @click="toggleMod('admin')" class="flex flex-1 items-center gap-2 text-start text-xs font-bold text-slate-800">
                                <span>🛡️</span><span>{{ __('الإدارة') }}</span>
                            </button>
                            <div class="flex items-center gap-1">
                                <button type="button" @click.stop="moveMod('admin', -1)" :disabled="isFirstVisible('admin')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↑</button>
                                <button type="button" @click.stop="moveMod('admin', 1)" :disabled="isLastVisible('admin')" class="rounded px-1 text-xs text-slate-400 disabled:opacity-25">↓</button>
                            </div>
                        </div>
                        <div x-show="isOpen('admin')" class="grid grid-cols-2 gap-1.5 border-t border-slate-100 p-2">
                            @if ($me->hasPermission('admin.dashboard'))
                                <a href="{{ route('admin.dashboard') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📊 {{ __('لوحة التحكم') }}</a>
                            @endif
                            @if ($me->hasPermission('admin.users'))
                                <a href="{{ route('admin.users.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">👥 {{ __('المستخدمين') }}</a>
                            @endif
                            @if ($me->hasPermission('admin.groups'))
                                <a href="{{ route('admin.groups.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🏷️ {{ __('المجموعات') }}</a>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($canSuperModule)
                    <div :style="'order:' + modOrder('super')" class="overflow-hidden rounded-xl border border-amber-200 bg-white">
                        <div class="flex items-center justify-between px-3 py-2">
                            <button type="button" @click="toggleMod('super')" class="flex flex-1 items-center gap-2 text-start text-xs font-bold text-amber-800">
                                <span>👑</span><span>{{ __('السوبر ادمن') }}</span>
                            </button>
                            <div class="flex items-center gap-1">
                                <button type="button" @click.stop="moveMod('super', -1)" :disabled="isFirstVisible('super')" class="rounded px-1 text-xs text-amber-600 disabled:opacity-25">↑</button>
                                <button type="button" @click.stop="moveMod('super', 1)" :disabled="isLastVisible('super')" class="rounded px-1 text-xs text-amber-600 disabled:opacity-25">↓</button>
                            </div>
                        </div>
                        <div x-show="isOpen('super')" class="grid grid-cols-2 gap-1.5 border-t border-amber-100 p-2">
                            @if ($me->hasPermission('admin.activity'))
                                <a href="{{ route('admin.activity.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">📜 {{ __('سجل النشاط') }}</a>
                            @endif
                            @if ($me->hasPermission('admin.trash'))
                                <a href="{{ route('admin.trash.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🗑️ {{ __('سلة المحذوفات') }}</a>
                            @endif
                            @if ($me->hasPermission('admin.icons'))
                                <a href="{{ route('admin.icons.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🎨 {{ __('إدارة الأيقونات') }}</a>
                            @endif
                            @if ($me->hasPermission('admin.languages'))
                                <a href="{{ route('admin.languages.index') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">🌐 {{ __('اللغات') }}</a>
                            @endif
                            @if ($me->hasPermission('admin.settings'))
                                <a href="{{ route('admin.settings.edit') }}" class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">⚙️ {{ __('إعدادات الشركة') }}</a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <main class="p-4 md:p-6">
            @if (session('success'))
                <div x-data="{s:true}" x-show="s" x-init="setTimeout(()=>s=false,4500)"
                     class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@include('partials.icon-picker')
@if (\App\Models\User::hasLargeDirectory())
<script>
document.addEventListener('DOMContentLoaded', function () {
    var userSelectors = 'select[name="owner_id"],select[name="assigned_to"],select[name="assignee_id"],select[name="user_id"]';
    var accountSelectors = 'select[name="crm_account_id"],select[name="account_id"]';
    var dealSelectors = 'select[name="crm_deal_id"],select[name="deal_id"]';

    function attachLookup(sel, endpoint, placeholderText) {
        if (!sel || sel.dataset.lookupEnhanced === '1') return;
        sel.dataset.lookupEnhanced = '1';

        var input = document.createElement('input');
        input.type = 'search';
        input.placeholder = placeholderText;
        input.autocomplete = 'off';
        input.className = 'dms-input mb-1.5 h-8 text-xs';
        if (sel.classList.contains('w-auto')) {
            input.style.width = '145px';
        }
        sel.parentNode.insertBefore(input, sel);

        var timer = null;
        var initialEmpty = Array.from(sel.options).find(function (o) { return o.value === ''; });

        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            timer = setTimeout(function () {
                fetch(endpoint + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!data || !Array.isArray(data.items)) return;
                    var currentVal = sel.value;
                    var currentOpt = sel.selectedOptions[0] ? sel.selectedOptions[0].cloneNode(true) : null;
                    var qaOpt = sel.querySelector('option[value="__quick_add__"]');
                    if (qaOpt) qaOpt = qaOpt.cloneNode(true);
                    sel.innerHTML = '';
                    if (initialEmpty) {
                        sel.appendChild(initialEmpty.cloneNode(true));
                    }
                    var seen = {};
                    if (currentOpt && currentVal !== '' && currentVal !== '__quick_add__') {
                        seen[currentVal] = true;
                        sel.appendChild(currentOpt);
                    }
                    data.items.forEach(function (item) {
                        var idStr = String(item.id);
                        if (seen[idStr]) return;
                        seen[idStr] = true;
                        var opt = document.createElement('option');
                        opt.value = idStr;
                        opt.textContent = item.label + (item.meta ? ' (' + item.meta + ')' : '');
                        sel.appendChild(opt);
                    });
                    if (qaOpt) sel.appendChild(qaOpt);
                    if (currentVal !== '' && currentVal !== '__quick_add__') sel.value = currentVal;
                })
                .catch(function () {});
            }, 250);
        });
    }

    document.querySelectorAll(userSelectors).forEach(function (sel) {
        attachLookup(sel, @js(route('lookup.users')), @js(__('ابحث بالاسم...')));
    });
    document.querySelectorAll(accountSelectors).forEach(function (sel) {
        if (sel.options.length >= 60) {
            attachLookup(sel, @js(route('lookup.crm-accounts')), @js(__('ابحث عن العميل...')));
        }
    });
    document.querySelectorAll(dealSelectors).forEach(function (sel) {
        if (sel.options.length >= 60) {
            attachLookup(sel, @js(route('lookup.crm-deals')), @js(__('ابحث عن الصفقة...')));
        }
    });
});
</script>
@endif

<script>
(function () {
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
    var i18n = {
        addShort: @js(__('إضافة')),
        addNew: @js(__('إضافة جديد...')),
        placeholder: @js(__('اكتب الاسم الجديد...')),
        save: @js(__('حفظ')),
        cancel: @js(__('إلغاء')),
        saving: @js(__('جاري الحفظ...')),
        errorGeneric: @js(__('تعذر الحفظ، تأكد من الاسم وحاول مرة أخرى.')),
        sheetMain: @js(__('خزنة رئيسية')),
        sheetSub: @js(__('خزنة فرعية'))
    };

    function ensureQuickOption(sel) {
        if (!sel || sel.querySelector('option[value="__quick_add__"]')) return;
        var opt = document.createElement('option');
        opt.value = '__quick_add__';
        opt.textContent = '+ ' + (sel.dataset.quickAddLabel || i18n.addNew);
        sel.appendChild(opt);
    }

    function insertOptionSorted(targetSel, id, label) {
        var idStr = String(id);
        var existing = Array.from(targetSel.options).find(function (o) { return o.value === idStr; });
        if (existing) {
            existing.textContent = label;
            return existing;
        }
        var opt = document.createElement('option');
        opt.value = idStr;
        opt.textContent = label;
        var qaOpt = targetSel.querySelector('option[value="__quick_add__"]');
        if (qaOpt) {
            targetSel.insertBefore(opt, qaOpt);
        } else {
            targetSel.appendChild(opt);
        }
        return opt;
    }

    function enhanceSelect(sel) {
        if (!sel || !sel.dataset.quickAddUrl || sel.dataset.quickAddInit === '1') return;
        sel.dataset.quickAddInit = '1';
        sel.dataset.prevVal = sel.value === '__quick_add__' ? '' : sel.value;

        ensureQuickOption(sel);

        var activeBox = null;

        function closeBox() {
            if (activeBox && activeBox.parentNode) {
                activeBox.parentNode.removeChild(activeBox);
            }
            activeBox = null;
        }

        function openBox() {
            if (activeBox) {
                var existingInput = activeBox.querySelector('input[type="text"]');
                if (existingInput) existingInput.focus();
                return;
            }

            var box = document.createElement('div');
            box.className = 'mt-1.5 rounded-lg border border-indigo-200 bg-indigo-50/70 p-2';
            box.setAttribute('data-quick-add-box', '1');

            var row = document.createElement('div');
            row.className = 'flex flex-wrap items-center gap-1.5';

            var input = document.createElement('input');
            input.type = 'text';
            input.maxLength = 150;
            input.placeholder = sel.dataset.quickAddPlaceholder || i18n.placeholder;
            input.className = 'dms-input h-8 min-w-[140px] flex-1 bg-white text-xs';
            row.appendChild(input);

            var typeSelect = null;
            if (sel.dataset.quickAddTypeField) {
                typeSelect = document.createElement('select');
                typeSelect.className = 'dms-select h-8 w-auto min-w-[110px] bg-white text-xs';
                var optSub = document.createElement('option');
                optSub.value = 'sub';
                optSub.textContent = i18n.sheetSub;
                var optMain = document.createElement('option');
                optMain.value = 'main';
                optMain.textContent = i18n.sheetMain;
                typeSelect.appendChild(optSub);
                typeSelect.appendChild(optMain);
                typeSelect.value = sel.dataset.quickAddTypeDefault || 'sub';
                row.appendChild(typeSelect);
            }

            var saveBtn = document.createElement('button');
            saveBtn.type = 'button';
            saveBtn.className = 'btn-brand h-8 shrink-0 rounded-lg px-3 text-xs font-semibold';
            saveBtn.textContent = i18n.save;
            row.appendChild(saveBtn);

            var cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'h-8 shrink-0 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-600 hover:bg-slate-100';
            cancelBtn.textContent = i18n.cancel;
            row.appendChild(cancelBtn);

            var errEl = document.createElement('p');
            errEl.className = 'mt-1 hidden text-[11px] font-semibold text-rose-600';

            box.appendChild(row);
            box.appendChild(errEl);
            sel.insertAdjacentElement('afterend', box);
            activeBox = box;

            setTimeout(function () { input.focus(); }, 10);

            function submitQuickAdd() {
                var val = input.value.trim();
                if (!val) {
                    errEl.textContent = sel.dataset.quickAddPlaceholder || i18n.placeholder;
                    errEl.classList.remove('hidden');
                    input.focus();
                    return;
                }

                errEl.classList.add('hidden');
                saveBtn.disabled = true;
                saveBtn.textContent = i18n.saving;

                var body = {};
                if (sel.dataset.quickAddExtra) {
                    try {
                        body = JSON.parse(sel.dataset.quickAddExtra);
                    } catch (e) {}
                }
                body[sel.dataset.quickAddField || 'name'] = val;
                if (typeSelect && sel.dataset.quickAddTypeField) {
                    body[sel.dataset.quickAddTypeField] = typeSelect.value;
                }

                fetch(sel.dataset.quickAddUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(body)
                })
                .then(function (resp) {
                    return resp.json().then(function (data) {
                        return { ok: resp.ok, data: data };
                    });
                })
                .then(function (res) {
                    saveBtn.disabled = false;
                    saveBtn.textContent = i18n.save;
                    if (!res.ok || !res.data || !res.data.id) {
                        var msg = i18n.errorGeneric;
                        if (res.data && res.data.errors) {
                            var firstKey = Object.keys(res.data.errors)[0];
                            if (firstKey && res.data.errors[firstKey][0]) {
                                msg = res.data.errors[firstKey][0];
                            }
                        } else if (res.data && res.data.message) {
                            msg = res.data.message;
                        }
                        errEl.textContent = msg;
                        errEl.classList.remove('hidden');
                        return;
                    }

                    var syncKey = sel.dataset.quickAddSync;
                    var targets = syncKey
                        ? document.querySelectorAll('select[data-quick-add-sync="' + syncKey + '"]')
                        : [sel];

                    targets.forEach(function (t) {
                        insertOptionSorted(t, res.data.id, res.data.label);
                    });

                    sel.dataset.qaIgnoring = '1';
                    sel.value = String(res.data.id);
                    sel.dataset.prevVal = String(res.data.id);
                    if (typeof sel.setCustomValidity === 'function') sel.setCustomValidity('');
                    sel.dispatchEvent(new Event('input', { bubbles: true }));
                    sel.dispatchEvent(new Event('change', { bubbles: true }));
                    delete sel.dataset.qaIgnoring;

                    closeBox();
                })
                .catch(function () {
                    saveBtn.disabled = false;
                    saveBtn.textContent = i18n.save;
                    errEl.textContent = i18n.errorGeneric;
                    errEl.classList.remove('hidden');
                });
            }

            saveBtn.addEventListener('click', submitQuickAdd);
            cancelBtn.addEventListener('click', closeBox);
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    e.stopPropagation();
                    submitQuickAdd();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    closeBox();
                }
            });
        }

        var parent = sel.parentElement;
        var lbl = parent ? parent.querySelector(':scope > label') : null;
        if (lbl && !lbl.querySelector('.dms-qa-btn')) {
            lbl.classList.remove('block');
            lbl.classList.add('flex', 'items-center', 'justify-between', 'gap-2');
            var wrap = document.createElement('span');
            wrap.className = 'inline-flex items-center gap-1';
            while (lbl.firstChild) {
                wrap.appendChild(lbl.firstChild);
            }
            lbl.appendChild(wrap);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'dms-qa-btn shrink-0 rounded px-1.5 py-0.5 text-[11px] font-semibold text-brand hover:bg-indigo-50';
            btn.textContent = '+ ' + i18n.addShort;
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                openBox();
            });
            lbl.appendChild(btn);
        }

        sel.addEventListener('focus', function () {
            if (sel.value !== '__quick_add__') {
                sel.dataset.prevVal = sel.value;
            }
            ensureQuickOption(sel);
        });

        sel.addEventListener('change', function () {
            if (sel.dataset.qaIgnoring === '1') return;
            if (sel.value === '__quick_add__') {
                sel.dataset.qaIgnoring = '1';
                sel.value = sel.dataset.prevVal || '';
                sel.dispatchEvent(new Event('input', { bubbles: true }));
                sel.dispatchEvent(new Event('change', { bubbles: true }));
                delete sel.dataset.qaIgnoring;
                openBox();
            } else {
                sel.dataset.prevVal = sel.value;
            }
        });
    }

    function scanQuickAdds(root) {
        (root || document).querySelectorAll('select[data-quick-add-url]').forEach(enhanceSelect);
    }

    document.addEventListener('DOMContentLoaded', function () {
        scanQuickAdds(document);
        if (window.MutationObserver && document.body) {
            var observer = new MutationObserver(function (mutations) {
                mutations.forEach(function (m) {
                    m.addedNodes.forEach(function (node) {
                        if (node.nodeType !== 1) return;
                        if (node.matches && node.matches('select[data-quick-add-url]')) {
                            enhanceSelect(node);
                        } else if (node.querySelectorAll) {
                            scanQuickAdds(node);
                        }
                    });
                });
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }
    });
})();
</script>
</body>
</html>
