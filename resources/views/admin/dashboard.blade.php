@extends('layouts.dms')
@section('title', 'لوحة التحكم')

@section('content')
@php
    $cards = [
        ['👥', 'المستخدمين', $stats['users'], $stats['active_users'] . ' نشط · ' . $stats['admins'] . ' إدارة'],
        ['🏷️', 'المجموعات', $stats['groups'], null],
        ['📁', 'الفولدرات', $stats['folders'], null],
        ['📄', 'الملفات', $stats['files'], null],
        ['💾', 'المساحة المستخدمة', $stats['storage'], null],
        ['🗑️', 'في سلة المحذوفات', $stats['trashed'], null],
    ];
@endphp

<h1 class="mb-5 text-xl font-bold">📊 لوحة التحكم</h1>

<div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
    @foreach ($cards as [$icon, $label, $value, $sub])
        <div class="rounded-xl border bg-white p-4">
            <div class="text-2xl">{{ $icon }}</div>
            <div class="mt-2 text-2xl font-bold">{{ $value }}</div>
            <div class="text-sm text-slate-500">{{ $label }}</div>
            @if ($sub) <div class="mt-1 text-xs text-slate-400">{{ $sub }}</div> @endif
        </div>
    @endforeach
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="rounded-xl border bg-white">
        <h2 class="border-b px-4 py-3 text-sm font-semibold">🏆 أكتر ناس رفعاً (بالحجم)</h2>
        @forelse ($topUploaders as $u)
            <div class="flex items-center justify-between border-b px-4 py-3 text-sm last:border-0">
                <span>{{ $u->name }}</span>
                <span class="text-slate-500">{{ $u->uploads_count }} ملف · {{ \App\Models\StoredFile::humanSize((int) $u->uploads_sum_size) }}</span>
            </div>
        @empty
            <p class="px-4 py-8 text-center text-sm text-slate-400">لسه مفيش رفع</p>
        @endforelse
    </div>

    <div class="rounded-xl border bg-white">
        <h2 class="border-b px-4 py-3 text-sm font-semibold">📊 أنواع الملفات</h2>
        @forelse ($byType as $row)
            <div class="flex items-center justify-between border-b px-4 py-3 text-sm last:border-0">
                <span class="uppercase">{{ $row->extension ?: '—' }}</span>
                <span class="text-slate-500">{{ $row->total }}</span>
            </div>
        @empty
            <p class="px-4 py-8 text-center text-sm text-slate-400">لسه مفيش ملفات</p>
        @endforelse
    </div>

    @if (auth()->user()->isSuperAdmin())
        <div class="rounded-xl border bg-white">
            <div class="flex items-center justify-between border-b px-4 py-3">
                <h2 class="text-sm font-semibold">📜 آخر النشاطات</h2>
                <a href="{{ route('admin.activity.index') }}" class="text-xs text-indigo-600 hover:underline">الكل</a>
            </div>
            @forelse ($recent as $log)
                <div class="border-b px-4 py-2.5 text-sm last:border-0">
                    <div>{{ $log->label() }} <span class="text-slate-500">{{ $log->meta['name'] ?? '' }}</span></div>
                    <div class="text-xs text-slate-400">{{ $log->user?->name ?? 'النظام' }} · {{ $log->created_at->diffForHumans() }}</div>
                </div>
            @empty
                <p class="px-4 py-8 text-center text-sm text-slate-400">مفيش نشاط</p>
            @endforelse
        </div>
    @endif
</div>
@endsection
