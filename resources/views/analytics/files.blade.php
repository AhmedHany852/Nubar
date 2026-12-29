@extends('layouts.dms')
@section('title', __('إحصائيات الملفات'))

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">📊 {{ __('إحصائيات الملفات') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('تفاصيل الفولدرات والملفات والمساحة المستخدمة وتوزيع الصيغ') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
            <a href="{{ route('folders.show') }}"
               class="btn-brand inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold">
                📁 {{ $isAdmin ? __('الملفات') : __('المشاركة معي') }}
            </a>
            <a href="{{ route('search.content') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                📄 {{ __('البحث داخل الملفات') }}
            </a>
            <button type="button" onclick="window.print()"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                🖨️ {{ __('طباعة التقرير') }}
            </button>
        </div>
    </div>

    {{-- Archive KPIs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>{{ __('إجمالي الفولدرات') }}</span>
                <span>📁</span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($archiveStats['total_folders'], 0, '.', '') }}</div>
            <div class="mt-1 text-[11px] text-slate-400">
                {{ __('عام') }}: {{ $archiveStats['archive_folders'] }}@if ($canTreasury) · {{ __('الخزنة') }}: {{ $archiveStats['treasury_folders'] }}@endif
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>{{ __('إجمالي الملفات') }}</span>
                <span>📄</span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($archiveStats['total_files'], 0, '.', '') }}</div>
            <div class="mt-1 text-[11px] text-slate-400">
                {{ __('عام') }}: {{ $archiveStats['archive_files'] }}@if ($canTreasury) · {{ __('الخزنة') }}: {{ $archiveStats['treasury_files'] }}@endif
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>{{ __('المساحة المستخدمة') }}</span>
                <span>💾</span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ $archiveStats['total_storage'] }}</div>
            <div class="mt-1 text-[11px] text-slate-400">
                {{ __('عام') }}: {{ $archiveStats['archive_storage'] }}@if ($canTreasury) · {{ __('الخزنة') }}: {{ $archiveStats['treasury_storage'] }}@endif
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
                <span>{{ $isAdmin ? __('في سلة المحذوفات') : __('أنواع الملفات') }}</span>
                <span>{{ $isAdmin ? '🗑️' : '🧩' }}</span>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">
                {{ $isAdmin ? number_format($archiveStats['trashed'], 0, '.', '') : $fileTypes->count() }}
            </div>
            <div class="mt-1 text-[11px] text-slate-400">
                {{ $isAdmin ? __('عناصر قابلة للاسترجاع') : __('صيغ مختلفة في الأرشيف') }}
            </div>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">{{ __('توزيع أنواع الملفات') }}</h2>
                <p class="text-xs text-slate-400">{{ __('صيغ الملفات المخزنة بالنظام') }}</p>
            </div>
            @if ($fileTypes->isNotEmpty())
                <div class="h-64">
                    <canvas id="fileTypesChart"></canvas>
                </div>
            @else
                <div class="flex h-56 items-center justify-center rounded-lg border border-dashed border-slate-200 text-sm text-slate-400">
                    {{ __('لسه مفيش ملفات') }}
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">🗂️ {{ __('تفصيل الأرشيف والملفات') }}</h2>
                <p class="text-xs text-slate-400">{{ __('توزيع الفولدرات والملفات بين الأرشيف العام والخزنة') }}</p>
            </div>
            <div class="space-y-3">
                <a href="{{ route('folders.show') }}" class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 hover:bg-slate-100">
                    <div>
                        <div class="text-xs font-bold text-slate-900">📁 {{ __('الملفات') }} ({{ __('عام') }})</div>
                        <div class="mt-0.5 text-[11px] text-slate-500">{{ $archiveStats['archive_folders'] }} {{ __('فولدر') }} · {{ $archiveStats['archive_files'] }} {{ __('ملف') }}</div>
                    </div>
                    <span class="rounded-lg bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 tabular-nums shadow-sm">{{ $archiveStats['archive_storage'] }}</span>
                </a>

                @if ($canTreasury)
                    <a href="{{ route('treasury.archive') }}" class="flex items-center justify-between rounded-xl border border-amber-100 bg-amber-50/50 p-3.5 hover:bg-amber-50">
                        <div>
                            <div class="text-xs font-bold text-slate-900">💰 {{ __('أرشيف الخزنة') }}</div>
                            <div class="mt-0.5 text-[11px] text-slate-500">{{ $archiveStats['treasury_folders'] }} {{ __('فولدر') }} · {{ $archiveStats['treasury_files'] }} {{ __('ملف') }}</div>
                        </div>
                        <span class="rounded-lg bg-white px-2.5 py-1 text-xs font-semibold text-amber-800 tabular-nums shadow-sm">{{ $archiveStats['treasury_storage'] }}</span>
                    </a>
                @endif

                <div class="divide-y divide-slate-100 rounded-xl border border-slate-100 px-3.5">
                    @foreach ($fileTypes->take(5) as $ft)
                        <div class="flex items-center justify-between py-2 text-xs">
                            <span class="font-mono font-semibold uppercase text-slate-700">{{ $ft->extension ?: '—' }}</span>
                            <span class="text-slate-500 tabular-nums">{{ $ft->total }} {{ __('ملف') }} · {{ \App\Models\StoredFile::humanSize((int) $ft->total_size) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Top Folders, Top Uploaders & Recent Files --}}
    <div class="grid gap-6 {{ $isAdmin ? 'lg:grid-cols-3' : 'lg:grid-cols-2' }}">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">📂 {{ __('أكثر الفولدرات احتواءً للملفات') }}</h2>
            <div class="divide-y divide-slate-100">
                @forelse ($topFolders as $tf)
                    <a href="{{ route('folders.show', $tf) }}" class="flex items-center justify-between py-2.5 text-xs hover:text-brand">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="truncate font-semibold text-slate-800">{{ $tf->display_name }}</span>
                            @if (($tf->module ?? \App\Models\Folder::MODULE_ARCHIVE) === \App\Models\Folder::MODULE_TREASURY)
                                <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">💰</span>
                            @endif
                        </div>
                        <span class="shrink-0 text-slate-500 tabular-nums">{{ $tf->files_count }} {{ __('ملف') }} · {{ \App\Models\StoredFile::humanSize((int) $tf->files_sum_size) }}</span>
                    </a>
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد بيانات') }}</p>
                @endforelse
            </div>
        </div>

        @if ($isAdmin)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🏆 {{ __('أكتر ناس رفعاً (بالحجم)') }}</h2>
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
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-sm font-bold text-slate-900">🕒 {{ __('أحدث الملفات المرفوعة') }}</h2>
            <div class="divide-y divide-slate-100">
                @forelse ($recentFiles as $rf)
                    <div class="flex items-center justify-between gap-2 py-2.5 text-xs">
                        <div class="min-w-0">
                            <a href="{{ route('files.download', $rf) }}" class="block truncate font-semibold text-slate-800 hover:text-brand">{{ $rf->display_name }}</a>
                            <div class="text-[11px] text-slate-400">{{ $rf->folder?->display_name ?? __('الرئيسية') }} · {{ $rf->size_for_humans }}</div>
                        </div>
                        <span class="shrink-0 text-[11px] text-slate-400">{{ $rf->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">{{ __('لسه مفيش ملفات') }}</p>
                @endforelse
            </div>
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

    const fileTypesData = @json($fileTypes->values());
    const fileTypesEl = document.getElementById('fileTypesChart');
    if (fileTypesEl && fileTypesData.length) {
        new Chart(fileTypesEl, {
            type: 'doughnut',
            data: {
                labels: fileTypesData.map(f => (f.extension || 'other').toUpperCase()),
                datasets: [{ data: fileTypesData.map(f => f.total), backgroundColor: palette, borderWidth: 2, borderColor: '#fff' }]
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } }
        });
    }
});
</script>
@endsection
