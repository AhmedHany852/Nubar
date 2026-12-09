@extends('layouts.dms')
@section('title', __('صلاحيات') . ': ' . $item->display_name)

@section('content')
@php
    $levelLabel = ['view' => __('👁️ عرض فقط'), 'edit' => __('✏️ عرض وتعديل')];
    $granteeName = fn ($p) => $p->grantee?->display_name ?? $p->grantee?->name ?? __('محذوف');
@endphp

<div class="mb-5">
    <a href="{{ $type === 'folder' ? route('folders.show', $item) : route('folders.show', $item->folder_id) }}"
       class="text-sm text-brand hover:underline">← {{ __('رجوع') }}</a>
    <h1 class="mt-2 flex flex-wrap items-center gap-2 text-xl font-bold">
        <span>🔐 {{ __('صلاحيات') }} {{ $type === 'folder' ? __('الفولدر') : __('الملف') }}: {{ $item->display_name }}</span>
        @if (($item->module ?? \App\Models\Folder::MODULE_ARCHIVE) === \App\Models\Folder::MODULE_TREASURY)
            <span class="rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">💰 {{ __('الخزنة والمالية') }}</span>
        @endif
    </h1>
    <p class="text-sm text-slate-500">
        {{ __('الادمن والسوبر ادمن ومنشئ العنصر ليهم وصول كامل دايماً.') }}
        @if ($type === 'folder') {{ __('الصلاحيات على الفولدر بتنطبق على كل اللي جواه.') }} @endif
    </p>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="rounded-xl border bg-white">
            <h2 class="border-b px-4 py-3 text-sm font-semibold">{{ __('الصلاحيات المباشرة') }}</h2>
            @forelse ($direct as $p)
                <div class="flex items-center gap-3 border-b px-4 py-3 last:border-0">
                    <span class="text-xl">{{ $p->grantee_type === 'group' ? '🏷️' : '👤' }}</span>
                    <div class="flex-1">
                        <div class="font-semibold">{{ $granteeName($p) }}</div>
                        <div class="text-xs text-slate-400">{{ $p->grantee_type === 'group' ? __('مجموعة') : __('مستخدم') }}</div>
                    </div>
                    <span class="text-xs text-slate-600">{{ $levelLabel[$p->level] ?? $p->level }}</span>
                    <form method="POST" action="{{ route('admin.permissions.destroy', $p) }}" onsubmit="return confirm(@js(__('سحب الصلاحية؟')))">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-600 hover:underline">{{ __('سحب') }}</button>
                    </form>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-sm text-slate-400">{{ __('محدش اتدى صلاحية مباشرة على العنصر ده') }}</div>
            @endforelse
        </div>

        @if ($inherited->isNotEmpty())
            <div class="rounded-xl border bg-white">
                <h2 class="border-b px-4 py-3 text-sm font-semibold">{{ __('موروثة من فولدرات أعلى') }}</h2>
                @foreach ($inherited as $p)
                    <div class="flex items-center gap-3 border-b px-4 py-3 text-sm last:border-0">
                        <span>{{ $p->grantee_type === 'group' ? '🏷️' : '👤' }}</span>
                        <span class="flex-1">{{ $granteeName($p) }}</span>
                        <span class="text-xs text-slate-400">📁 {{ $p->permissible?->display_name ?? $p->permissible?->name }}</span>
                        <span class="text-xs text-slate-600">{{ $levelLabel[$p->level] ?? $p->level }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.permissions.store', [$type, $item->id]) }}"
          class="h-fit space-y-4 rounded-xl border bg-white p-5">
        @csrf
        <h2 class="text-sm font-semibold">➕ {{ __('إضافة / تعديل صلاحية') }}</h2>
        <div>
            <label class="mb-1 block text-sm">{{ __('لمين؟') }}</label>
            <select name="grantee" required class="dms-select">
                <option value="">— {{ __('اختر') }} —</option>
                <optgroup label="{{ __('المجموعات') }}">
                    @foreach ($groups as $g)
                        <option value="group:{{ $g->id }}">🏷️ {{ $g->display_name }}</option>
                    @endforeach
                </optgroup>
                <optgroup label="{{ __('المستخدمين') }}">
                    @foreach ($users as $u)
                        <option value="user:{{ $u->id }}">👤 {{ $u->name }}</option>
                    @endforeach
                </optgroup>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm">{{ __('المستوى') }}</label>
            <select name="level" class="dms-select">
                <option value="view">👁️ {{ __('عرض فقط (يشوف ويحمّل)') }}</option>
                <option value="edit">✏️ {{ __('عرض وتعديل (رفع، نقل، حذف، تغيير أيقونة)') }}</option>
            </select>
        </div>
        <button class="btn-brand w-full rounded-lg px-4 py-2 text-sm font-semibold">{{ __('حفظ الصلاحية') }}</button>
    </form>
</div>
@endsection
