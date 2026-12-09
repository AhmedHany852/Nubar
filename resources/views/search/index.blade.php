@extends('layouts.dms')
@section('title', __('نتائج البحث'))

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold">
            {{ __('نتائج البحث') }} @if ($q) {{ __('عن') }} «{{ $q }}» @endif
        </h1>
        <p class="text-sm text-slate-500">
            {{ $folders->count() }} {{ __('فولدر') }} · {{ $files->total() }} {{ __('ملف') }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <form method="GET" action="{{ route('search') }}" class="flex items-center gap-2 text-xs">
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="icon_id" value="{{ $iconId }}">
            <label class="text-slate-500">{{ __('حساسية البحث:') }}</label>
            <select name="sensitivity" onchange="this.form.submit()" class="dms-select w-auto">
                <option value="exact" @selected($sensitivity === 'exact')>{{ __('مطابقة تامة') }}</option>
                <option value="balanced" @selected($sensitivity === 'balanced')>{{ __('متوازن (تجاهل الهمزات)') }}</option>
                <option value="fuzzy" @selected($sensitivity === 'fuzzy')>{{ __('ذكي (كلمات مشابهة وأخطاء كتابة)') }}</option>
            </select>
        </form>
        @if ($q !== '')
            <a href="{{ route('search.content', ['q' => $q, 'sensitivity' => $sensitivity]) }}"
               class="rounded-lg border bg-white px-3 py-1.5 text-xs font-semibold hover:bg-slate-100">
                📄 {{ __('ابحث داخل محتوى الملفات') }}
            </a>
        @endif
    </div>
</div>

@if ($icons->isNotEmpty())
    <div class="mb-6 flex flex-wrap items-center gap-2">
        <span class="text-sm text-slate-500">{{ __('فلتر بالأيقونة:') }}</span>
        <a href="{{ route('search', array_filter(['q' => $q, 'sensitivity' => $sensitivity])) }}"
           class="rounded-lg border px-3 py-1 text-sm {{ !$iconId ? 'border-brand bg-slate-100 font-semibold text-brand' : 'bg-white hover:bg-slate-100' }}">{{ __('الكل') }}</a>
        @foreach ($icons as $icon)
            <a href="{{ route('search', array_filter(['q' => $q, 'icon_id' => $icon->id, 'sensitivity' => $sensitivity])) }}"
               class="flex items-center gap-1.5 rounded-lg border px-3 py-1 text-sm {{ $iconId == $icon->id ? 'border-brand bg-slate-100 font-semibold text-brand' : 'bg-white hover:bg-slate-100' }}">
                <img src="{{ $icon->url }}" class="h-5 w-5 object-contain" alt="">
                {{ $icon->display_name }}
            </a>
        @endforeach
    </div>
@endif

@if ($folders->isNotEmpty())
    <h2 class="mb-2 text-sm font-semibold text-slate-500">{{ __('الفولدرات') }}</h2>
    <div class="mb-8 divide-y rounded-xl border bg-white">
        @foreach ($folders as $entry)
            @php $f = $entry['model']; @endphp
            <a href="{{ route('folders.show', $f) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-50">
                @include('partials.item-icon', ['model' => $f, 'type' => 'folder', 'size' => 'w-8 h-8', 'text' => 'text-3xl'])
                <span class="font-semibold">{{ $f->display_name }}</span>
                @if (($f->module ?? \App\Models\Folder::MODULE_ARCHIVE) === \App\Models\Folder::MODULE_TREASURY)
                    <span class="rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">💰 {{ __('الخزنة') }}</span>
                @endif
                @if ($entry['match_type'] === 'similar')
                    <span class="ms-auto text-xs text-amber-600">{{ __('تطابق مشابه') }}</span>
                @endif
            </a>
        @endforeach
    </div>
@endif

<h2 class="mb-2 text-sm font-semibold text-slate-500">{{ __('الملفات') }}</h2>
@forelse ($files as $entry)
    @php $file = $entry['file']; @endphp
    @if ($loop->first) <div class="divide-y rounded-xl border bg-white"> @endif
    <div class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50">
        @include('partials.item-icon', ['model' => $file, 'type' => 'file', 'size' => 'w-8 h-8', 'text' => 'text-3xl'])
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('files.download', $file) }}"
                   @if ($file->isViewable()) @click.prevent="$store.viewer.show(@js($file->viewerPayload($q)))" @endif
                   class="truncate font-semibold hover:underline">{{ $file->display_name }}</a>
                @if (($file->module ?? \App\Models\StoredFile::MODULE_ARCHIVE) === \App\Models\StoredFile::MODULE_TREASURY)
                    <span class="rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">💰 {{ __('الخزنة') }}</span>
                @endif
                @if ($q !== '' && $entry['match_type'] === 'exact')
                    <span class="text-xs font-medium text-emerald-700">· {{ __('مطابقة تامة') }}</span>
                @elseif ($q !== '' && $entry['match_type'] === 'similar')
                    <span class="text-xs font-medium text-amber-700">· {{ __('كلمة مشابهة') }}</span>
                @endif
            </div>
            <div class="text-xs text-slate-400">
                @if ($file->folder)
                    📁 <a href="{{ route('folders.show', $file->folder) }}" class="hover:underline">{{ $file->folder->display_name }}</a> ·
                @endif
                {{ $file->size_for_humans }} · {{ $file->created_at->format('Y-m-d') }}
                @if (!empty($entry['pages']))
                    · {{ __('صفحات PDF:') }} {{ implode(', ', array_slice($entry['pages'], 0, 8)) }}
                @endif
            </div>
            @if (!empty($entry['snippets']))
                <div class="mt-1.5 space-y-1 text-xs text-slate-600">
                    @foreach (array_slice($entry['snippets'], 0, 2) as $sn)
                        <div class="rounded bg-slate-50 px-2 py-1">{{ $sn['text'] }}</div>
                    @endforeach
                </div>
            @endif
        </div>
        <a href="{{ route('files.download', $file) }}" class="rounded-lg border px-3 py-1.5 text-sm hover:bg-slate-100">{{ __('تحميل') }}</a>
    </div>
    @if ($loop->last) </div> @endif
@empty
    <div class="rounded-xl border-2 border-dashed py-16 text-center text-slate-400">
        <div class="mb-2 text-5xl">🔎</div>
        {{ __('مفيش ملفات مطابقة') }}
    </div>
@endforelse

<div class="mt-6">{{ $files->links() }}</div>
@include('partials.file-viewer')
@endsection
