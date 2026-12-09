@extends('layouts.dms')
@section('title', $user->exists ? __('تعديل مستخدم') : __('مستخدم جديد'))

@section('content')
@php
    $actor = auth()->user();
    $isSelf = $user->exists && $user->is($actor);
    $selectedGroups = old('groups', $user->exists ? $user->groups->pluck('id')->all() : []);
    $canGroups = !$isSelf || $actor->isSuperAdmin();
@endphp

<h1 class="mb-5 text-xl font-bold">{{ $user->exists ? '✏️ ' . __('تعديل') . ': ' . $user->name : '➕ ' . __('مستخدم جديد') }}</h1>

<form method="POST"
      action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
      class="max-w-xl space-y-5 rounded-2xl border bg-white p-6">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div>
        <label class="mb-1 block text-sm font-semibold">{{ __('الاسم') }}</label>
        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold">{{ __('الإيميل') }}</label>
        <input type="email" name="email" value="{{ old('email', $user->email) }}" required dir="ltr"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>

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
                <option value="user" @selected(old('role', $user->role ?? 'user') === 'user')>{{ __('مستخدم (يشوف اللي اتشارك معاه بس)') }}</option>
                <option value="admin" @selected(old('role', $user->role) === 'admin')>{{ __('ادمن (يشوف كل الملفات ويدير المستخدمين والصلاحيات)') }}</option>
                <option value="super_admin" @selected(old('role', $user->role) === 'super_admin')>👑 {{ __('سوبر ادمن (تحكم كامل في كل حاجة)') }}</option>
            </select>
        </div>
    @endif

    @unless ($isSelf)
        <div class="space-y-2">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->exists ? $user->is_active : true))>
                {{ __('الحساب نشط (يقدر يسجل دخول)') }}
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="can_access_treasury" value="1" @checked(old('can_access_treasury', $user->exists ? $user->can_access_treasury : false))>
                📒 {{ __('صلاحية الدخول على يومية الخزنة') }}
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="can_access_home" value="1" @checked(old('can_access_home', $user->exists ? $user->can_access_home : false))>
                🏠 {{ __('صلاحية الدخول على الصفحة الرئيسية') }}
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="can_access_hr" value="1" @checked(old('can_access_hr', $user->exists ? $user->can_access_hr : false))>
                👥 {{ __('صلاحية الدخول على الموارد البشرية والمرتبات') }}
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="can_access_crm" value="1" @checked(old('can_access_crm', $user->exists ? $user->can_access_crm : false))>
                💼 {{ __('صلاحية الدخول على إدارة العملاء والمبيعات (CRM)') }}
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="can_access_tasks" value="1" @checked(old('can_access_tasks', $user->exists ? $user->can_access_tasks : false))>
                📋 {{ __('صلاحية الدخول على المهام ومتابعة التاسكات (Tasks)') }}
            </label>
        </div>
    @else
        <p class="text-xs text-slate-400">{{ __('مينفعش تغيّر دورك أو توقف حسابك بنفسك.') }}</p>
    @endunless

    @if ($canGroups)
        <div>
            <p class="mb-2 text-sm font-semibold">{{ __('المجموعات') }}</p>
            @forelse ($groups as $g)
                <label class="me-4 inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="groups[]" value="{{ $g->id }}" @checked(in_array($g->id, $selectedGroups))>
                    {{ $g->display_name }}
                </label>
            @empty
                <p class="text-sm text-slate-400">{{ __('لسه مفيش مجموعات.') }} <a class="text-brand underline" href="{{ route('admin.groups.create') }}">{{ __('اعمل واحدة') }}</a></p>
            @endforelse
        </div>
    @endif

    <div class="flex gap-2 pt-2">
        <button class="btn-brand rounded-lg px-5 py-2 text-sm font-semibold">{{ __('حفظ') }}</button>
        <a href="{{ route('admin.users.index') }}" class="rounded-lg px-5 py-2 text-sm hover:bg-slate-100">{{ __('إلغاء') }}</a>
    </div>
</form>
@endsection
