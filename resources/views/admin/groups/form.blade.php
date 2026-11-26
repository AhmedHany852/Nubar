@extends('layouts.dms')
@section('title', $group->exists ? 'تعديل مجموعة' : 'مجموعة جديدة')

@section('content')
@php $members = old('users', $group->exists ? $group->users->pluck('id')->all() : []); @endphp

<h1 class="mb-5 text-xl font-bold">{{ $group->exists ? '✏️ تعديل: ' . $group->name : '➕ مجموعة جديدة' }}</h1>

<form method="POST"
      action="{{ $group->exists ? route('admin.groups.update', $group) : route('admin.groups.store') }}"
      class="max-w-xl space-y-5 rounded-2xl border bg-white p-6">
    @csrf
    @if ($group->exists) @method('PUT') @endif

    <div>
        <label class="mb-1 block text-sm font-semibold">اسم المجموعة</label>
        <input type="text" name="name" value="{{ old('name', $group->name) }}" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold">وصف (اختياري)</label>
        <input type="text" name="description" value="{{ old('description', $group->description) }}"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>

    <div>
        <p class="mb-2 text-sm font-semibold">الأعضاء</p>
        <div class="grid max-h-64 grid-cols-1 gap-1 overflow-y-auto rounded-lg border p-3 sm:grid-cols-2">
            @foreach ($users as $u)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="users[]" value="{{ $u->id }}" @checked(in_array($u->id, $members))>
                    {{ $u->name }}
                </label>
            @endforeach
        </div>
    </div>

    <div class="flex gap-2 pt-2">
        <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">حفظ</button>
        <a href="{{ route('admin.groups.index') }}" class="rounded-lg px-5 py-2 text-sm hover:bg-slate-100">إلغاء</a>
    </div>
</form>
@endsection
