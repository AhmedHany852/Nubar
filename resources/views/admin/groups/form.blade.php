@extends('layouts.dms')
@section('title', $group->exists ? __('تعديل مجموعة') : __('مجموعة جديدة'))

@section('content')
@php
    $members = old('users', $group->exists ? $group->users->pluck('id')->all() : []);
    $selectedPermissions = old('permissions', $group->exists ? (array) ($group->permissions ?? []) : []);
@endphp

<h1 class="mb-5 text-xl font-bold">{{ $group->exists ? '✏️ ' . __('تعديل') . ': ' . $group->display_name : '➕ ' . __('مجموعة جديدة') }}</h1>

<form method="POST"
      action="{{ $group->exists ? route('admin.groups.update', $group) : route('admin.groups.store') }}"
      class="max-w-4xl space-y-5 rounded-2xl border bg-white p-6">
    @csrf
    @if ($group->exists) @method('PUT') @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-semibold">{{ __('اسم المجموعة (عربي)') }} <span class="text-rose-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $group->name) }}" required
                   class="dms-input">
        </div>
        <div>
            <label class="mb-1 block text-sm font-semibold">{{ __('اسم المجموعة (إنجليزي)') }}</label>
            <input type="text" name="name_en" value="{{ old('name_en', $group->name_en) }}" dir="ltr" placeholder="Group name in English"
                   class="dms-input">
        </div>
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold">{{ __('وصف (اختياري)') }}</label>
        <input type="text" name="description" value="{{ old('description', $group->description) }}"
               class="dms-input">
    </div>

    @include('partials.permission-matrix', [
        'permissionModules'   => $permissionModules,
        'selectedPermissions' => $selectedPermissions,
        'matrixTitle'         => __('صلاحيات المجموعة على النظام'),
        'matrixHint'          => __('أي مستخدم داخل المجموعة دي هياخد الصلاحيات المحددة هنا تلقائياً على مستوى النظام بالكامل (بالإضافة لصلاحيات الفولدرات).'),
    ])

    <div>
        <p class="mb-2 text-sm font-semibold">{{ __('الأعضاء') }}</p>
        <div class="grid max-h-64 grid-cols-1 gap-1 overflow-y-auto rounded-lg border p-3 sm:grid-cols-2 md:grid-cols-3">
            @foreach ($users as $u)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="users[]" value="{{ $u->id }}" @checked(in_array($u->id, $members))>
                    {{ $u->name }}
                </label>
            @endforeach
        </div>
    </div>

    <div class="flex gap-2 pt-2">
        <button class="btn-brand rounded-lg px-5 py-2 text-sm font-semibold">{{ __('حفظ') }}</button>
        <a href="{{ route('admin.groups.index') }}" class="rounded-lg px-5 py-2 text-sm hover:bg-slate-100">{{ __('إلغاء') }}</a>
    </div>
</form>
@endsection
