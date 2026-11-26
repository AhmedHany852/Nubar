@extends('layouts.dms')
@section('title', $user->exists ? 'تعديل مستخدم' : 'مستخدم جديد')

@section('content')
@php
    $actor  = auth()->user();
    $isSelf = $user->exists && $user->is($actor);
    $selectedGroups = old('groups', $user->exists ? $user->groups->pluck('id')->all() : []);
    $canGroups = !$isSelf || $actor->isSuperAdmin();
@endphp

<h1 class="mb-5 text-xl font-bold">{{ $user->exists ? '✏️ تعديل: ' . $user->name : '➕ مستخدم جديد' }}</h1>

<form method="POST"
      action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
      class="max-w-xl space-y-5 rounded-2xl border bg-white p-6">
    @csrf
    @if ($user->exists) @method('PUT') @endif

    <div>
        <label class="mb-1 block text-sm font-semibold">الاسم</label>
        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold">الإيميل</label>
        <input type="email" name="email" value="{{ old('email', $user->email) }}" required dir="ltr"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold">
            كلمة السر @if ($user->exists) <span class="font-normal text-slate-400">(سيبها فاضية لو مش عاوز تغيرها)</span> @endif
        </label>
        <input type="password" name="password" minlength="8" autocomplete="new-password" dir="ltr"
               @required(!$user->exists)
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>

    @if ($actor->isSuperAdmin())
        <div>
            <label class="mb-1 block text-sm font-semibold">الدور</label>
            <select name="role" @disabled($isSelf) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="user"        @selected(old('role', $user->role ?? 'user') === 'user')>مستخدم (يشوف اللي اتشارك معاه بس)</option>
                <option value="admin"       @selected(old('role', $user->role) === 'admin')>ادمن (يشوف كل الملفات ويدير المستخدمين والصلاحيات)</option>
                <option value="super_admin" @selected(old('role', $user->role) === 'super_admin')>👑 سوبر ادمن (تحكم كامل في كل حاجة)</option>
            </select>
        </div>
    @endif

    @unless ($isSelf)
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->exists ? $user->is_active : true))>
            الحساب نشط (يقدر يسجل دخول)
        </label>
    @else
        <p class="text-xs text-slate-400">مينفعش تغيّر دورك أو توقف حسابك بنفسك.</p>
    @endunless

    @if ($canGroups)
        <div>
            <p class="mb-2 text-sm font-semibold">المجموعات</p>
            @forelse ($groups as $g)
                <label class="me-4 inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="groups[]" value="{{ $g->id }}" @checked(in_array($g->id, $selectedGroups))>
                    {{ $g->name }}
                </label>
            @empty
                <p class="text-sm text-slate-400">لسه مفيش مجموعات. <a class="text-indigo-600 underline" href="{{ route('admin.groups.create') }}">اعمل واحدة</a></p>
            @endforelse
        </div>
    @endif

    <div class="flex gap-2 pt-2">
        <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">حفظ</button>
        <a href="{{ route('admin.users.index') }}" class="rounded-lg px-5 py-2 text-sm hover:bg-slate-100">إلغاء</a>
    </div>
</form>
@endsection
