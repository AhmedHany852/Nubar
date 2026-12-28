@extends('layouts.dms')
@section('title', __('لوحة التحكم'))

@section('content')
@php
    $cards = [
        ['👥', __('المستخدمين'), $stats['users'], $stats['active_users'] . ' ' . __('نشط') . ' · ' . $stats['admins'] . ' ' . __('إدارة')],
        ['🏠', __('صلاحية الرئيسية'), $stats['home_users'], __('غير الإدارة')],
        ['📒', __('صلاحية الخزنة'), $stats['treasury_users'], null],
        ['🧑‍💼', __('صلاحية الموارد البشرية'), $stats['hr_users'] ?? 0, null],
        ['🚢', __('صلاحية الاستيراد'), $stats['imports_users'] ?? 0, null],
        ['🏷️', __('المجموعات'), $stats['groups'], null],
        ['💾', __('المساحة المستخدمة'), $stats['storage'], $stats['files'] . ' ' . __('ملف')],
        ['🗑️', __('في سلة المحذوفات'), $stats['trashed'], null],
    ];
@endphp

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold">📊 {{ __('لوحة الإدارة والمستخدمين') }}</h1>
        <p class="mt-0.5 text-xs text-slate-500">{{ __('إحصائيات الحسابات، الصلاحيات، المجموعات ونشاط النظام') }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.users.index') }}"
           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            👥 {{ __('إدارة المستخدمين') }}
        </a>
        <a href="{{ route('admin.groups.index') }}"
           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            🏷️ {{ __('المجموعات') }}
        </a>
    </div>
</div>

<div class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7">
    @foreach ($cards as [$icon, $label, $value, $sub])
        <div class="rounded-xl border bg-white p-4">
            <div class="text-2xl">{{ $icon }}</div>
            <div class="mt-2 text-2xl font-bold tabular-nums">{{ $value }}</div>
            <div class="text-sm text-slate-500">{{ $label }}</div>
            @if ($sub) <div class="mt-1 text-xs text-slate-400">{{ $sub }}</div> @endif
        </div>
    @endforeach
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="rounded-xl border bg-white">
        <h2 class="border-b px-4 py-3 text-sm font-semibold">🏆 {{ __('أكتر ناس رفعاً (بالحجم)') }}</h2>
        @forelse ($topUploaders as $u)
            <div class="flex items-center justify-between border-b px-4 py-3 text-sm last:border-0">
                <span>{{ $u->name }}</span>
                <span class="text-slate-500">{{ $u->uploads_count }} {{ __('ملف') }} · {{ \App\Models\StoredFile::humanSize((int) $u->uploads_sum_size) }}</span>
            </div>
        @empty
            <p class="px-4 py-8 text-center text-sm text-slate-400">{{ __('لسه مفيش رفع') }}</p>
        @endforelse
    </div>

    <div class="rounded-xl border bg-white">
        <h2 class="border-b px-4 py-3 text-sm font-semibold">📊 {{ __('أنواع الملفات') }}</h2>
        @forelse ($byType as $row)
            <div class="flex items-center justify-between border-b px-4 py-3 text-sm last:border-0">
                <span class="font-mono uppercase">{{ $row->extension ?: '—' }}</span>
                <span class="text-slate-500">{{ $row->total }}</span>
            </div>
        @empty
            <p class="px-4 py-8 text-center text-sm text-slate-400">{{ __('لسه مفيش ملفات') }}</p>
        @endforelse
    </div>

    @if ($recent->isNotEmpty() || auth()->user()->isSuperAdmin())
        <div class="rounded-xl border bg-white">
            <div class="flex items-center justify-between border-b px-4 py-3">
                <h2 class="text-sm font-semibold">📜 {{ __('آخر النشاطات') }}</h2>
                <a href="{{ route('admin.activity.index') }}" class="text-xs text-brand hover:underline">{{ __('الكل') }}</a>
            </div>
            @forelse ($recent as $log)
                <div class="border-b px-4 py-2.5 text-sm last:border-0">
                    <div>{{ $log->label() }} <span class="text-slate-500">{{ $log->meta['name'] ?? '' }}</span></div>
                    <div class="text-xs text-slate-400">{{ $log->user?->name ?? __('النظام') }} · {{ $log->created_at->diffForHumans() }}</div>
                </div>
            @empty
                <p class="px-4 py-8 text-center text-sm text-slate-400">{{ __('مفيش نشاط') }}</p>
            @endforelse
        </div>
    @endif
</div>
@endsection
