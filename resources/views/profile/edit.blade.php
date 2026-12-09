@extends('layouts.dms')
@section('title', __('حسابي'))

@section('content')
<h1 class="mb-5 text-xl font-bold">👤 {{ __('حسابي') }}</h1>

<div class="grid max-w-4xl gap-6 md:grid-cols-2">
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-4 rounded-2xl border bg-white p-6">
        @csrf @method('PATCH')
        <h2 class="font-semibold">{{ __('البيانات الشخصية') }}</h2>
        <div class="text-xs text-slate-400">{{ __('الدور:') }} {{ $user->roleLabel() }}</div>
        <div>
            <label class="mb-1 block text-sm">{{ __('الاسم') }}</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm">{{ __('الإيميل') }}</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required dir="ltr"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        @if (isset($activeLanguages) && $activeLanguages->isNotEmpty())
            <div>
                <label class="mb-1 block text-sm">{{ __('لغة الواجهة') }}</label>
                <select name="locale" class="dms-select">
                    @foreach ($activeLanguages as $lang)
                        <option value="{{ $lang->code }}" @selected(($user->locale ?? app()->getLocale()) === $lang->code)>{{ $lang->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <button class="btn-brand rounded-lg px-5 py-2 text-sm font-semibold">{{ __('حفظ') }}</button>
    </form>

    <form method="POST" action="{{ route('profile.password') }}" class="space-y-4 rounded-2xl border bg-white p-6">
        @csrf @method('PUT')
        <h2 class="font-semibold">{{ __('تغيير كلمة السر') }}</h2>
        <div>
            <label class="mb-1 block text-sm">{{ __('كلمة السر الحالية') }}</label>
            <input type="password" name="current_password" required dir="ltr" autocomplete="current-password"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm">{{ __('كلمة السر الجديدة (8 أحرف على الأقل)') }}</label>
            <input type="password" name="password" required minlength="8" dir="ltr" autocomplete="new-password"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm">{{ __('تأكيد كلمة السر') }}</label>
            <input type="password" name="password_confirmation" required dir="ltr" autocomplete="new-password"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button class="rounded-lg bg-slate-800 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-900">{{ __('تغيير') }}</button>
    </form>
</div>
@endsection
