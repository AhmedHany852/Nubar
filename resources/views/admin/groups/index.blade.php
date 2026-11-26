@extends('layouts.dms')
@section('title', 'المجموعات')

@section('content')
<div class="mb-5 flex items-center justify-between">
    <h1 class="text-xl font-bold">🏷️ المجموعات</h1>
    <a href="{{ route('admin.groups.create') }}"
       class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">➕ مجموعة جديدة</a>
</div>

<p class="mb-4 text-sm text-slate-500">
    المجموعة بتسهّل إدارة الصلاحيات: بدل ما تدي كل موظف صلاحية لوحده، ادي المجموعة (مثلاً «المحاسبة») مرة واحدة.
</p>

<div class="divide-y rounded-xl border bg-white">
    @forelse ($groups as $g)
        <div class="flex items-center gap-4 px-4 py-3">
            <div class="flex-1">
                <div class="font-semibold">{{ $g->name }}</div>
                <div class="text-xs text-slate-400">{{ $g->users_count }} عضو @if ($g->description) · {{ $g->description }} @endif</div>
            </div>
            <a href="{{ route('admin.groups.edit', $g) }}" class="text-sm text-indigo-600 hover:underline">تعديل</a>
            <form method="POST" action="{{ route('admin.groups.destroy', $g) }}"
                  onsubmit="return confirm('حذف المجموعة؟ هيتسحب منها كل الصلاحيات.')">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 hover:underline">حذف</button>
            </form>
        </div>
    @empty
        <div class="py-12 text-center text-slate-400">مفيش مجموعات لسه</div>
    @endforelse
</div>
@endsection
