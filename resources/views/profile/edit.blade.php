@extends('layouts.dms')
@section('title', 'حسابي')

@section('content')
<h1 class="mb-5 text-xl font-bold">👤 حسابي</h1>

<div class="grid max-w-4xl gap-6 md:grid-cols-2">
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-4 rounded-2xl border bg-white p-6">
        @csrf @method('PATCH')
        <h2 class="font-semibold">البيانات الشخصية</h2>
        <div class="text-xs text-slate-400">الدور: {{ $user->roleLabel() }}</div>
        <div>
            <label class="mb-1 block text-sm">الاسم</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm">الإيميل</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required dir="ltr"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">حفظ</button>
    </form>

    <form method="POST" action="{{ route('profile.password') }}" class="space-y-4 rounded-2xl border bg-white p-6">
        @csrf @method('PUT')
        <h2 class="font-semibold">تغيير كلمة السر</h2>
        <div>
            <label class="mb-1 block text-sm">كلمة السر الحالية</label>
            <input type="password" name="current_password" required dir="ltr" autocomplete="current-password"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm">كلمة السر الجديدة (8 أحرف على الأقل)</label>
            <input type="password" name="password" required minlength="8" dir="ltr" autocomplete="new-password"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm">تأكيد كلمة السر</label>
            <input type="password" name="password_confirmation" required dir="ltr" autocomplete="new-password"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button class="rounded-lg bg-slate-800 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-900">تغيير</button>
    </form>
</div>
@endsection
