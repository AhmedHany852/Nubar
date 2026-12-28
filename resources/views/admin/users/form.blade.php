@extends('layouts.dms')
@section('title', $user->exists ? __('تعديل مستخدم') : __('مستخدم جديد'))

@section('content')
@php
    $actor = auth()->user();
    $isSelf = $user->exists && $user->is($actor);
    $selectedGroups = old('groups', $user->exists ? $user->groups->pluck('id')->all() : []);
    $canGroups = !$isSelf || $actor->isSuperAdmin();
    $selectedPermissions = old('permissions', $user->exists ? $user->directConfiguredPermissions() : []);
    $inheritedPermissions = $user->exists ? $user->groupPermissions() : [];
    $inheritedGroupNames = $user->exists ? $user->groups->map(fn ($g) => $g->display_name)->all() : [];
@endphp

<h1 class="mb-5 text-xl font-bold">{{ $user->exists ? '✏️ ' . __('تعديل') . ': ' . $user->name : '➕ ' . __('مستخدم جديد') }}</h1>

<form method="POST"
      action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
      class="max-w-4xl space-y-5 rounded-2xl border bg-white p-6">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <div>
            <label class="mb-1 block text-sm font-semibold">{{ __('الاسم') }}</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">{{ __('المسمى الوظيفي / المنصب') }}</label>
            <input type="text" name="job_title" value="{{ old('job_title', $user->exists ? $user->resolved_job_title : '') }}" maxlength="150"
                   placeholder="{{ __('مثلاً: مدير الـ IT / مدير الصيانة') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <p class="mt-1 text-[11px] text-slate-400">{{ __('يظهر تلقائياً عند اختياره كمسؤول عن عُهد الخزنة.') }}</p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">{{ __('الإيميل') }}</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required dir="ltr"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-semibold">
                {{ __('كلمة السر') }} @if ($user->exists) <span class="font-normal text-slate-400">({{ __('سيبها فاضية لو مش عاوز تغيرها') }})</span> @endif
            </label>
            <input type="password" name="password" minlength="8" autocomplete="new-password" dir="ltr"
                   @required(!$user->exists)
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        @if ($actor->isSuperAdmin())
            <div>
                <label class="mb-1 block text-sm font-semibold">{{ __('الدور') }}</label>
                <select name="role" @disabled($isSelf) class="dms-select">
                    <option value="user" @selected(old('role', $user->role ?? 'user') === 'user')>{{ __('مستخدم (يشوف اللي اتشارك معاه والمديولات المسموحة فقط)') }}</option>
                    <option value="admin" @selected(old('role', $user->role) === 'admin')>{{ __('ادمن (يشوف كل الملفات ويدير المستخدمين والصلاحيات)') }}</option>
                    <option value="super_admin" @selected(old('role', $user->role) === 'super_admin')>👑 {{ __('سوبر ادمن (تحكم كامل في كل حاجة)') }}</option>
                </select>
            </div>
        @endif
    </div>

    @unless ($isSelf)
        <input type="hidden" name="permissions_matrix_submitted" value="1">
        <div class="space-y-4">
            <label class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->exists ? $user->is_active : true))>
                {{ __('الحساب نشط (يقدر يسجل دخول)') }}
            </label>

            @include('partials.permission-matrix', [
                'permissionModules'    => $permissionModules,
                'selectedPermissions'  => $selectedPermissions,
                'inheritedPermissions' => $inheritedPermissions,
                'inheritedGroupNames'  => $inheritedGroupNames,
                'matrixTitle'          => __('صلاحيات المستخدم على النظام'),
                'matrixHint'           => __('حدد الشاشات والأقسام المسموح للمستخدم ده يدخلها بشكل مباشر (تُضاف تلقائياً مع صلاحيات المجموعات المشترك فيها).'),
            ])
        </div>
    @else
        <p class="text-xs text-slate-400">{{ __('مينفعش تغيّر دورك أو توقف حسابك بنفسك.') }}</p>
    @endunless

    @if ($canGroups)
        <div>
            <p class="mb-2 text-sm font-semibold">{{ __('المجموعات') }}</p>
            <div class="flex flex-wrap gap-3 rounded-xl border border-slate-200 p-3">
                @forelse ($groups as $g)
                    <label class="inline-flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-1.5 text-sm hover:bg-slate-100">
                        <input type="checkbox" name="groups[]" value="{{ $g->id }}" @checked(in_array($g->id, $selectedGroups))>
                        <span>{{ $g->display_name }}</span>
                    </label>
                @empty
                    <p class="text-sm text-slate-400">{{ __('لسه مفيش مجموعات.') }} <a class="text-brand underline" href="{{ route('admin.groups.create') }}">{{ __('اعمل واحدة') }}</a></p>
                @endforelse
            </div>
        </div>
    @endif

    <div class="flex gap-2 pt-2">
        <button class="btn-brand rounded-lg px-5 py-2 text-sm font-semibold">{{ __('حفظ') }}</button>
        <a href="{{ route('admin.users.index') }}" class="rounded-lg px-5 py-2 text-sm hover:bg-slate-100">{{ __('إلغاء') }}</a>
    </div>
</form>
@endsection
