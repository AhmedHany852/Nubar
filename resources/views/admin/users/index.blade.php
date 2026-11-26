@extends('layouts.dms')
@section('title', 'المستخدمين')

@section('content')
<div class="mb-5 flex items-center justify-between">
    <h1 class="text-xl font-bold">👥 المستخدمين</h1>
    <a href="{{ route('admin.users.create') }}"
       class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">➕ مستخدم جديد</a>
</div>

<div class="overflow-x-auto rounded-xl border bg-white">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500">
            <tr>
                <th class="px-4 py-3 text-start">الاسم</th>
                <th class="px-4 py-3 text-start">الإيميل</th>
                <th class="px-4 py-3 text-start">الدور</th>
                <th class="px-4 py-3 text-start">المجموعات</th>
                <th class="px-4 py-3 text-start">آخر دخول</th>
                <th class="px-4 py-3 text-start">الحالة</th>
                <th></th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @foreach ($users as $u)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-semibold">{{ $u->name }}</td>
                    <td class="px-4 py-3 text-slate-500" dir="ltr">{{ $u->email }}</td>
                    <td class="px-4 py-3">
                        @if ($u->isSuperAdmin())
                            <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs text-rose-800">👑 سوبر ادمن</span>
                        @elseif ($u->isAdmin())
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">ادمن</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">مستخدم</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @forelse ($u->groups as $g)
                            <span class="me-1 rounded-full bg-indigo-50 px-2 py-0.5 text-xs text-indigo-700">{{ $g->name }}</span>
                        @empty
                            <span class="text-slate-300">—</span>
                        @endforelse
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $u->last_login_at?->diffForHumans() ?? 'لم يدخل بعد' }}</td>
                    <td class="px-4 py-3">
                        @if ($u->is_active)
                            <span class="text-emerald-600">● نشط</span>
                        @else
                            <span class="text-red-500">● موقوف</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-end">
                        @if ($actor->canManage($u) || $u->is($actor))
                            <a href="{{ route('admin.users.edit', $u) }}" class="text-indigo-600 hover:underline">تعديل</a>
                        @endif

                        @if ($actor->isSuperAdmin() && !$u->is($actor))
                            @if (!$u->isSuperAdmin() && $u->is_active)
                                <form method="POST" action="{{ route('admin.users.impersonate', $u) }}" class="ms-3 inline">
                                    @csrf
                                    <button class="text-amber-600 hover:underline" title="ادخل بحسابه عشان تشوف اللي هو شايفه">🕵️ دخول بحسابه</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="ms-3 inline"
                                  onsubmit="return confirm(@js('حذف المستخدم ' . $u->name . '؟ ملفاته هتتحول لحسابك.'))">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:underline">حذف</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
