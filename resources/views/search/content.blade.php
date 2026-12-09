@extends('layouts.dms')
@section('title', __('البحث داخل محتوى الملفات'))

@section('content')
<div class="mb-5">
    <h1 class="text-xl font-bold">📄 {{ __('البحث داخل محتوى الملفات') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('ابحث بالكلمة أو العبارة أو الكلمات المشابهة داخل ملفات PDF و Word و Excel والنصوص.') }}</p>
</div>

<form method="GET" action="{{ route('search.content') }}" class="mb-6 grid gap-3 rounded-xl border bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
    <input type="search" name="q" value="{{ $q }}" required autofocus
           placeholder="{{ __('اكتب كلمة أو جملة للبحث داخل المستندات...') }}"
           class="dms-input sm:col-span-2">

    <select name="ext" class="dms-select">
        <option value="">{{ __('كل الأنواع') }}</option>
        @foreach (['pdf', 'docx', 'doc', 'xlsx', 'xls', 'pptx', 'txt', 'csv'] as $t)
            <option value="{{ $t }}" @selected($ext === $t)>{{ strtoupper($t) }}</option>
        @endforeach
    </select>

    <select name="sensitivity" class="dms-select">
        <option value="fuzzy" @selected($sensitivity === 'fuzzy')>{{ __('ذكي (كلمات مشابهة)') }}</option>
        <option value="balanced" @selected($sensitivity === 'balanced')>{{ __('متوازن (تجاهل الهمزات)') }}</option>
        <option value="exact" @selected($sensitivity === 'exact')>{{ __('الكلمة نفسها بالضبط') }}</option>
    </select>

    <button class="btn-brand h-10 rounded-lg px-4 text-sm font-semibold">🔍 {{ __('بحث في المحتوى') }}</button>
</form>

@if ($q !== '')
    <div class="mb-4 flex flex-wrap items-center gap-4 text-sm text-slate-600">
        <span>{{ __('إجمالي النتائج:') }} <b>{{ $stats['total'] }}</b></span>
        <span class="text-emerald-700">{{ __('مطابقة تامة:') }} <b>{{ $stats['exact'] }}</b></span>
        <span class="text-amber-700">{{ __('كلمات مشابهة:') }} <b>{{ $stats['similar'] }}</b></span>
    </div>

    @forelse ($results as $entry)
        @php $file = $entry['file']; @endphp
        @if ($loop->first) <div class="space-y-3"> @endif
        <div class="rounded-xl border bg-white p-4">
            <div class="flex flex-wrap items-start gap-3">
                @include('partials.item-icon', ['model' => $file, 'type' => 'file', 'size' => 'w-8 h-8', 'text' => 'text-3xl'])
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('files.download', $file) }}"
                           @if ($file->isViewable()) @click.prevent="$store.viewer.show(@js($file->viewerPayload($q)))" @endif
                           class="truncate font-bold text-slate-900 hover:underline">{{ $file->display_name }}</a>
                        @if ($entry['match_type'] === 'exact')
                            <span class="text-xs font-semibold text-emerald-700">· {{ __('مطابقة تامة') }}</span>
                        @else
                            <span class="text-xs font-semibold text-amber-700">· {{ __('كلمة مشابهة') }}</span>
                        @endif
                    </div>

                    <div class="mt-0.5 text-xs text-slate-400">
                        @if ($file->folder)
                            📁 <a href="{{ route('folders.show', $file->folder) }}" class="hover:underline">{{ $file->folder->display_name }}</a> ·
                        @endif
                        {{ strtoupper((string) $file->extension) }} · {{ $file->size_for_humans }}
                        @if (!empty($entry['pages']))
                            · <span class="font-semibold text-slate-600">{{ __('صفحات PDF:') }} {{ implode(', ', $entry['pages']) }}</span>
                        @endif
                    </div>

                    @if (!empty($entry['snippets']))
                        <div class="mt-3 space-y-2">
                            @foreach ($entry['snippets'] as $sn)
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-6 text-slate-700">
                                    <span class="font-semibold {{ $sn['exact'] ? 'text-emerald-700' : 'text-amber-700' }}">
                                        [{{ $sn['exact'] ? __('الكلمة نفسها') : __('كلمة مشابهة') }}: {{ $sn['term'] }}]
                                    </span>
                                    {{ $sn['text'] }}
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex shrink-0 gap-2">
                    @if ($file->isViewable())
                        <button type="button"
                                @click="$store.viewer.show(@js($file->viewerPayload($entry['matched_terms'][0] ?? $q)))"
                                class="btn-brand rounded-lg px-3 py-1.5 text-xs font-semibold">👁️ {{ __('فتح والبحث بالداخل') }}</button>
                    @endif
                    <a href="{{ route('files.download', $file) }}" class="rounded-lg border px-3 py-1.5 text-xs hover:bg-slate-100">⬇️ {{ __('تحميل') }}</a>
                </div>
            </div>
        </div>
        @if ($loop->last) </div> @endif
    @empty
        <div class="rounded-xl border-2 border-dashed py-16 text-center text-slate-400">
            <div class="mb-2 text-5xl">📄</div>
            {{ __('مفيش مستندات بتحتوي على الكلمة دي أو ما يشابهها.') }}
        </div>
    @endforelse

    <div class="mt-6">{{ $results->links() }}</div>
@endif

@include('partials.file-viewer')
@endsection
