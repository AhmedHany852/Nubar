@extends('layouts.dms')
@section('title', 'سلة المحذوفات')

@section('content')
<div class="mb-5 flex items-center justify-between">
    <h1 class="text-xl font-bold">🗑️ سلة المحذوفات</h1>
    @if ($folders->isNotEmpty() || $files->isNotEmpty())
        <form method="POST" action="{{ route('admin.trash.empty') }}"
              onsubmit="return confirm('حذف نهائي لكل محتويات السلة؟ مفيش رجعة!')">
            @csrf @method('DELETE')
            <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">إفراغ السلة</button>
        </form>
    @endif
</div>

<p class="mb-4 text-sm text-slate-500">
    لما حد يمسح ملف أو فولدر بيجي هنا. من هنا تقدر ترجّعه (مع اللي اتمسح معاه) أو تمسحه نهائياً من السيرفر.
</p>

@php
    $rows = $folders->map(fn ($f) => ['type' => 'folder', 'item' => $f, 'by' => $f->creator?->name])
        ->concat($files->map(fn ($f) => ['type' => 'file', 'item' => $f, 'by' => $f->uploader?->name]))
        ->sortByDesc(fn ($r) => $r['item']->deleted_at);
@endphp

<div class="divide-y rounded-xl border bg-white">
    @forelse ($rows as $r)
        @php $item = $r['item']; @endphp
        <div class="flex items-center gap-3 px-4 py-3">
            <span class="text-2xl">{{ $r['type'] === 'folder' ? '📁' : '📄' }}</span>
            <div class="min-w-0 flex-1">
                <div class="truncate font-semibold">{{ $item->name }}</div>
                <div class="text-xs text-slate-400">
                    {{ $r['type'] === 'folder' ? 'فولدر' : 'ملف · ' . $item->size_for_humans }}
                    · أنشأه {{ $r['by'] ?? '—' }} · اتحذف {{ $item->deleted_at->diffForHumans() }}
                </div>
            </div>
            <form method="POST" action="{{ route('admin.trash.restore', [$r['type'], $item->id]) }}">
                @csrf
                <button class="rounded-lg border px-3 py-1.5 text-sm text-emerald-700 hover:bg-emerald-50">♻️ استرجاع</button>
            </form>
            <form method="POST" action="{{ route('admin.trash.destroy', [$r['type'], $item->id]) }}"
                  onsubmit="return confirm('حذف نهائي؟ مفيش رجعة!')">
                @csrf @method('DELETE')
                <button class="rounded-lg border px-3 py-1.5 text-sm text-red-600 hover:bg-red-50">❌ حذف نهائي</button>
            </form>
        </div>
    @empty
        <div class="py-16 text-center text-slate-400">
            <div class="mb-2 text-5xl">✨</div>
            السلة فاضية
        </div>
    @endforelse
</div>
@endsection
