@extends('layouts.dms')
@section('title', __('المستخدمين'))

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-xl font-bold">👥 {{ __('المستخدمين') }} <span class="text-sm font-normal text-slate-500">({{ $users->total() }})</span></h1>
    <a href="{{ route('admin.users.create') }}"
       class="btn-brand rounded-lg px-4 py-2 text-sm font-semibold">➕ {{ __('مستخدم جديد') }}</a>
</div>

<form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border bg-white p-3">
    <div class="min-w-[220px] flex-1">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث بالاسم أو المنصب أو الإيميل...') }}" class="dms-input h-9">
    </div>
    <select name="role" class="dms-select h-9 w-auto min-w-[140px]">
        <option value="">{{ __('كل الأدوار') }}</option>
        <option value="super_admin" @selected(request('role') === 'super_admin')>{{ __('سوبر ادمن') }}</option>
        <option value="admin" @selected(request('role') === 'admin')>{{ __('ادمن') }}</option>
        <option value="user" @selected(request('role') === 'user')>{{ __('مستخدم') }}</option>
    </select>
    <select name="status" class="dms-select h-9 w-auto min-w-[130px]">
        <option value="">{{ __('كل الحالات') }}</option>
        <option value="active" @selected(request('status') === 'active')>{{ __('نشط') }}</option>
        <option value="inactive" @selected(request('status') === 'inactive')>{{ __('موقوف') }}</option>
    </select>
    <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('عرض') }}</button>
    @if (request()->hasAny(['q', 'role', 'status']) && (request('q') || request('role') || request('status')))
        <a href="{{ route('admin.users.index') }}" class="rounded-lg border px-3 py-1.5 text-xs text-slate-600 hover:bg-slate-50">{{ __('إعادة تعيين') }}</a>
    @endif
</form>

<div class="overflow-x-auto rounded-xl border bg-white">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500">
            <tr>
                <th class="px-4 py-3 text-start">{{ __('الاسم') }}</th>
                <th class="px-4 py-3 text-start">{{ __('الإيميل') }}</th>
                <th class="px-4 py-3 text-start">{{ __('الدور') }}</th>
                <th class="px-4 py-3 text-start">{{ __('الرئيسية') }}</th>
                <th class="px-4 py-3 text-start">{{ __('الخزنة') }}</th>
                <th class="px-4 py-3 text-start">{{ __('الموارد البشرية') }}</th>
                <th class="px-4 py-3 text-start">{{ __('CRM') }}</th>
                <th class="px-4 py-3 text-start">{{ __('المهام') }}</th>
                <th class="px-4 py-3 text-start">{{ __('الاستيراد') }}</th>
                <th class="px-4 py-3 text-start">{{ __('المجموعات') }}</th>
                <th class="px-4 py-3 text-start">{{ __('آخر دخول') }}</th>
                <th class="px-4 py-3 text-start">{{ __('الحالة') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @foreach ($users as $u)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3">
                        <div class="font-semibold">{{ $u->name }}</div>
                        @if ($u->resolved_job_title !== '')
                            <div class="mt-0.5 text-[11px] text-slate-500">{{ $u->resolved_job_title }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-slate-500" dir="ltr">{{ $u->email }}</td>
                    <td class="px-4 py-3 text-xs">{{ $u->roleLabel() }}</td>
                    <td class="px-4 py-3 text-xs">
                        @if ($u->canAccessHome())
                            <span class="text-emerald-700">{{ __('مسموح') }}</span>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs">
                        @if ($u->canAccessTreasury())
                            <span class="text-emerald-700">{{ __('مسموح') }}</span>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs">
                        @if ($u->canAccessHr())
                            <span class="text-emerald-700">{{ __('مسموح') }}</span>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs">
                        @if ($u->canAccessCrm())
                            <span class="text-emerald-700">{{ __('مسموح') }}</span>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs">
                        @if ($u->canAccessTasks())
                            <span class="text-emerald-700">{{ __('مسموح') }}</span>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs">
                        @if ($u->canAccessImports())
                            <span class="text-emerald-700">{{ __('مسموح') }}</span>
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-600">
                        {{ $u->groups->map(fn ($g) => $g->display_name)->implode(' · ') ?: '—' }}
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $u->last_login_at?->diffForHumans() ?? __('لم يدخل بعد') }}</td>
                    <td class="px-4 py-3 text-xs">
                        @if ($u->is_active)
                            <span class="text-emerald-600">● {{ __('نشط') }}</span>
                        @else
                            <span class="text-red-500">● {{ __('موقوف') }}</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-end">
                        @if ($actor->canManage($u) || $u->is($actor))
                            <a href="{{ route('admin.users.edit', $u) }}" class="text-brand hover:underline">{{ __('تعديل') }}</a>
                        @endif
                        @if ($actor->isSuperAdmin() && !$u->is($actor))
                            @if (!$u->isSuperAdmin() && $u->is_active)
                                <form method="POST" action="{{ route('admin.users.impersonate', $u) }}" class="ms-3 inline">
                                    @csrf
                                    <button class="text-amber-600 hover:underline">🕵️ {{ __('دخول بحسابه') }}</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="ms-3 inline"
                                  onsubmit="return confirm(@js(__('حذف المستخدم :name؟ ملفاته هتتحول لحسابك.', ['name' => $u->name])))">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:underline">{{ __('حذف') }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            @if ($users->isEmpty())
                <tr>
                    <td colspan="12" class="px-4 py-10 text-center text-sm text-slate-400">{{ __('لا يوجد مستخدمون مطابقون') }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>

@if ($users->hasPages())
    <div class="mt-4">
        {{ $users->links() }}
    </div>
@endif
@endsection
