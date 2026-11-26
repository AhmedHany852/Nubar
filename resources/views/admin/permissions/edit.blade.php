@extends('layouts.dms')
@section('title', 'الصلاحيات')

@section('content')
@php
    $levelLabel = ['view' => '👁️ عرض فقط', 'edit' => '✏️ عرض وتعديل'];
    $granteeName = fn ($p) => $p->grantee?->name ?? '(محذوف)';
@endphp

<div class="mb-6">
    <a href="{{ $type === 'folder' ? route('folders.show', $item) : route('folders.show', $item->folder_id) }}"
       class="text-sm text-slate-500 hover:text-indigo-600">← رجوع</a>
    <h1 class="mt-1 text-xl font-bold">
        🔐 صلاحيات {{ $type === 'folder' ? 'الفولدر' : 'الملف' }}: {{ $item->name }}
    </h1>
    <p class="mt-1 text-sm text-slate-500">
        الادمن ومن أنشأ العنصر عندهم وصول دايماً. اللي مش مذكور تحت مالوش وصول.
        @if ($type === 'folder') الصلاحية على الفولدر بتنطبق على كل اللي جواه. @endif
    </p>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="rounded-xl border bg-white">
            <h2 class="border-b px-4 py-3 text-sm font-semibold">الصلاحيات المباشرة</h2>
            @forelse ($direct as $p)
                <div class="flex items-center gap-3 border-b px-4 py-3 last:border-0">
                    <span class="text-xl">{{ $p->grantee_type === 'group' ? '🏷️' : '👤' }}</span>
                    <div class="flex-1">
                        <div class="font-semibold">{{ $granteeName($p) }}</div>
                        <div class="text-xs text-slate-400">{{ $p->grantee_type === 'group' ? 'مجموعة' : 'مستخدم' }}</div>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs">{{ $levelLabel[$p->level] ?? $p->level }}</span>
                    <form method="POST" action="{{ route('admin.permissions.destroy', $p) }}" onsubmit="return confirm('سحب الصلاحية؟')">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-600 hover:underline">سحب</button>
                    </form>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-sm text-slate-400">محدش اتدى صلاحية مباشرة على العنصر ده</div>
            @endforelse
        </div>

        @if ($inherited->isNotEmpty())
            <div class="rounded-xl border bg-white">
                <h2 class="border-b px-4 py-3 text-sm font-semibold">موروثة من فولدرات أعلى</h2>
                @foreach ($inherited as $p)
                    <div class="flex items-center gap-3 border-b px-4 py-3 text-sm last:border-0">
                        <span>{{ $p->grantee_type === 'group' ? '🏷️' : '👤' }}</span>
                        <span class="flex-1">{{ $granteeName($p) }}</span>
                        <span class="text-xs text-slate-400">من 📁 {{ $p->permissible?->name }}</span>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs">{{ $levelLabel[$p->level] ?? $p->level }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.permissions.store', [$type, $item->id]) }}"
          class="h-fit space-y-4 rounded-xl border bg-white p-5">
        @csrf
        <h2 class="text-sm font-semibold">➕ إضافة / تعديل صلاحية</h2>

        <div>
            <label class="mb-1 block text-sm">لمين؟</label>
            <select name="grantee" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">— اختر —</option>
                <optgroup label="المجموعات">
                    @foreach ($groups as $g)
                        <option value="group:{{ $g->id }}">🏷️ {{ $g->name }}</option>
                    @endforeach
                </optgroup>
                <optgroup label="المستخدمين">
                    @foreach ($users as $u)
                        <option value="user:{{ $u->id }}">👤 {{ $u->name }}</option>
                    @endforeach
                </optgroup>
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm">المستوى</label>
            <select name="level" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="view">👁️ عرض فقط (يشوف ويحمّل)</option>
                <option value="edit">✏️ عرض وتعديل (رفع، نقل، حذف، تغيير أيقونة)</option>
            </select>
        </div>

        <button class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">حفظ الصلاحية</button>
    </form>
</div>
@endsection
