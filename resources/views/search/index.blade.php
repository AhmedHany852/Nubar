@extends('layouts.dms')

@section('title', 'نتائج البحث')

@section('content')
<div class="mb-5">
    <h1 class="text-xl font-bold">
        نتائج البحث @if ($q) عن «{{ $q }}» @endif
    </h1>
    <p class="text-sm text-slate-500">{{ $folders->count() }} فولدر · {{ $files->total() }} ملف</p>
</div>

{{-- فلتر الأيقونات السريع --}}
@if ($icons->isNotEmpty())
    <div class="mb-6 flex flex-wrap items-center gap-2">
        <span class="text-sm text-slate-500">فلتر بالأيقونة:</span>
        <a href="{{ route('search', array_filter(['q' => $q])) }}"
           class="rounded-full border px-3 py-1 text-sm {{ !$iconId ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'bg-white hover:bg-slate-100' }}">الكل</a>
        @foreach ($icons as $icon)
            <a href="{{ route('search', array_filter(['q' => $q, 'icon_id' => $icon->id])) }}"
               class="flex items-center gap-1.5 rounded-full border px-3 py-1 text-sm {{ $iconId == $icon->id ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'bg-white hover:bg-slate-100' }}">
                <img src="{{ $icon->url }}" class="h-5 w-5 object-contain" alt="">
                {{ $icon->name }}
            </a>
        @endforeach
    </div>
@endif

{{-- فولدرات --}}
@if ($folders->isNotEmpty())
    <h2 class="mb-2 text-sm font-semibold text-slate-500">الفولدرات</h2>
    <div class="mb-8 divide-y rounded-xl border bg-white">
        @foreach ($folders as $f)
            <a href="{{ route('folders.show', $f) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-50">
                @include('partials.item-icon', ['model' => $f, 'type' => 'folder', 'size' => 'w-8 h-8', 'text' => 'text-3xl'])
                <span class="font-semibold">{{ $f->name }}</span>
            </a>
        @endforeach
    </div>
@endif

{{-- ملفات --}}
<h2 class="mb-2 text-sm font-semibold text-slate-500">الملفات</h2>
@forelse ($files as $file)
    @if ($loop->first) <div class="divide-y rounded-xl border bg-white"> @endif
    <div class="flex items-center gap-3 px-4 py-3 hover:bg-slate-50">
        @include('partials.item-icon', ['model' => $file, 'type' => 'file', 'size' => 'w-8 h-8', 'text' => 'text-3xl'])
        <div class="min-w-0 flex-1">
            <a href="{{ route('files.download', $file) }}"
               @if ($file->isViewable()) @click.prevent="$store.viewer.show(@js($file->viewerPayload()))" @endif
               class="block truncate font-semibold hover:text-indigo-600">{{ $file->name }}</a>
            <div class="text-xs text-slate-400">
                @if ($file->folder)
                    📁 <a href="{{ route('folders.show', $file->folder) }}" class="hover:underline">{{ $file->folder->name }}</a> ·
                @endif
                {{ $file->size_for_humans }} · {{ $file->created_at->format('Y-m-d') }}
            </div>
            @if ($q !== '' && $file->content_text && mb_stripos($file->content_text, $q) !== false)
                <div class="mt-1 line-clamp-2 text-xs text-slate-500">
                    …{{ \Illuminate\Support\Str::excerpt($file->content_text, $q, ['radius' => 70]) }}…
                </div>
            @endif
        </div>
        <a href="{{ route('files.download', $file) }}" class="rounded-lg border px-3 py-1.5 text-sm hover:bg-slate-100">تحميل</a>
    </div>
    @if ($loop->last) </div> @endif
@empty
    <div class="rounded-xl border-2 border-dashed py-16 text-center text-slate-400">
        <div class="mb-2 text-5xl">🔎</div>
        مفيش ملفات مطابقة
    </div>
@endforelse

<div class="mt-6">{{ $files->links() }}</div>

@include('partials.file-viewer')
@endsection
