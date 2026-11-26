<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php $appName = \App\Models\Setting::appName(); $me = auth()->user(); @endphp
    <title>@yield('title', 'الرئيسية') · {{ $appName }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    {{-- بدون build: Tailwind + Alpine من CDN. في الإنتاج الأفضل تعمل لهم bundle محلي. --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important} body{font-family:'Cairo',sans-serif}</style>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('picker', {
                open: false, action: '',
                show(action) { this.action = action; this.open = true; },
                close() { this.open = false; },
            });
            Alpine.store('mover', {
                open: false, action: '',
                show(action) { this.action = action; this.open = true; },
                close() { this.open = false; },
            });
        });
    </script>
</head>
<body class="bg-slate-50 text-slate-800">

@if (session('impersonator_id'))
    <div class="bg-amber-400 px-4 py-2 text-center text-sm font-semibold text-amber-950">
        🕵️ أنت داخل بحساب «{{ $me->name }}» (وضع المعاينة)
        <form method="POST" action="{{ route('impersonate.stop') }}" class="inline">
            @csrf
            <button class="ms-3 rounded bg-amber-950 px-3 py-0.5 text-amber-50 hover:bg-black">رجوع لحسابي</button>
        </form>
    </div>
@endif

<div class="flex min-h-screen">

    {{-- ===== الشريط الجانبي ===== --}}
    <aside class="hidden w-64 shrink-0 flex-col border-e bg-white md:flex">
        <a href="{{ route('folders.show') }}" class="flex items-center gap-2 border-b px-5 py-4 text-lg font-bold">
            🗂️ <span class="truncate">{{ $appName }}</span>
        </a>

        <nav class="flex-1 space-y-1 overflow-y-auto p-3 text-sm">
            <a href="{{ route('folders.show') }}"
               class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100 {{ request()->routeIs('folders.show') && !request()->route('folder') ? 'bg-slate-100 font-semibold' : '' }}">
                {{ $me->isAdmin() ? '🏠 الرئيسية' : '🏠 المشاركة معي' }}
            </a>

            @foreach ($rootFolders as $rf)
                <div>
                    <a href="{{ route('folders.show', $rf) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100">
                        @include('partials.item-icon', ['model' => $rf, 'type' => 'folder', 'size' => 'w-5 h-5', 'text' => 'text-lg'])
                        <span class="truncate">{{ $rf->name }}</span>
                    </a>
                    @foreach ($rf->children as $child)
                        <a href="{{ route('folders.show', $child) }}"
                           class="flex items-center gap-2 rounded-lg py-1.5 ps-9 pe-3 text-slate-600 hover:bg-slate-100">
                            <span class="truncate">↳ {{ $child->name }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach

            @if ($me->isAdmin())
                <div class="mt-4 space-y-1 border-t pt-3">
                    <p class="px-3 text-xs font-semibold text-slate-400">الإدارة</p>
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100 {{ request()->routeIs('admin.dashboard') ? 'bg-slate-100 font-semibold' : '' }}">📊 لوحة التحكم</a>
                    <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100 {{ request()->routeIs('admin.users.*') ? 'bg-slate-100 font-semibold' : '' }}">👥 المستخدمين</a>
                    <a href="{{ route('admin.groups.index') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100 {{ request()->routeIs('admin.groups.*') ? 'bg-slate-100 font-semibold' : '' }}">🏷️ المجموعات</a>
                </div>
            @endif

            @if ($me->isSuperAdmin())
                <div class="mt-4 space-y-1 border-t pt-3">
                    <p class="px-3 text-xs font-semibold text-amber-600">👑 السوبر ادمن</p>
                    <a href="{{ route('admin.activity.index') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100 {{ request()->routeIs('admin.activity.*') ? 'bg-slate-100 font-semibold' : '' }}">📜 سجل النشاط</a>
                    <a href="{{ route('admin.trash.index') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100 {{ request()->routeIs('admin.trash.*') ? 'bg-slate-100 font-semibold' : '' }}">🗑️ سلة المحذوفات</a>
                    <a href="{{ route('admin.icons.index') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100 {{ request()->routeIs('admin.icons.*') ? 'bg-slate-100 font-semibold' : '' }}">🎨 إدارة الأيقونات</a>
                    <a href="{{ route('admin.settings.edit') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100 {{ request()->routeIs('admin.settings.*') ? 'bg-slate-100 font-semibold' : '' }}">⚙️ الإعدادات</a>
                </div>
            @endif
        </nav>

        <div class="space-y-1 border-t p-3 text-sm">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-slate-100">
                👤 <span class="truncate">{{ $me->name }}</span>
                <span class="ms-auto rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-500">{{ $me->roleLabel() }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="w-full rounded-lg px-3 py-2 text-start text-slate-500 hover:bg-slate-100">🚪 تسجيل الخروج</button>
            </form>
        </div>
    </aside>

    {{-- ===== المحتوى ===== --}}
    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-30 border-b bg-white/90 px-4 py-3 backdrop-blur">
            <form method="GET" action="{{ route('search') }}" class="flex flex-wrap items-center gap-2">
                <a href="{{ route('folders.show') }}" class="text-xl md:hidden">🗂️</a>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="🔍 ابحث في كل الملفات (الاسم أو المحتوى)..."
                       class="min-w-[200px] flex-1 rounded-lg border border-slate-300 px-4 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                <select name="icon_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">كل الأيقونات</option>
                    @foreach ($icons as $icon)
                        <option value="{{ $icon->id }}" @selected(request('icon_id') == $icon->id)>{{ $icon->name }}</option>
                    @endforeach
                </select>
                <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">بحث</button>
                <a href="{{ route('profile.edit') }}" class="text-xl md:hidden" title="حسابي">👤</a>
            </form>
        </header>

        <main class="p-4 md:p-6">
            @if (session('success'))
                <div x-data="{s:true}" x-show="s" x-init="setTimeout(()=>s=false,4000)"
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

</body>
</html>
