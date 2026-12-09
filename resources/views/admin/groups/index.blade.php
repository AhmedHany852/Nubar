@extends('layouts.dms')
@section('title', __('المجموعات'))

@section('content')
<div class="mb-5 flex items-center justify-between">
    <h1 class="text-xl font-bold">🏷️ {{ __('المجموعات') }}</h1>
    <a href="{{ route('admin.groups.create') }}"
       class="btn-brand rounded-lg px-4 py-2 text-sm font-semibold">➕ {{ __('مجموعة جديدة') }}</a>
</div>

<p class="mb-4 text-sm text-slate-500">
    {{ __('المجموعة بتسهّل إدارة الصلاحيات: بدل ما تدي كل موظف صلاحية لوحده، ادي المجموعة مرة واحدة.') }}
</p>

<div class="divide-y rounded-xl border bg-white">
    @forelse ($groups as $g)
        <div class="flex items-center gap-4 px-4 py-3">
            <div class="flex-1">
                <div class="font-semibold">{{ $g->display_name }}</div>
                <div class="text-xs text-slate-400">{{ $g->users_count }} {{ __('عضو') }} @if ($g->description) · {{ $g->description }} @endif</div>
            </div>
            <a href="{{ route('admin.groups.edit', $g) }}" class="text-sm text-brand hover:underline">{{ __('تعديل') }}</a>
            <form method="POST" action="{{ route('admin.groups.destroy', $g) }}"
                  onsubmit="return confirm(@js(__('حذف المجموعة؟ هيتسحب منها كل الصلاحيات.')))">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 hover:underline">{{ __('حذف') }}</button>
            </form>
        </div>
    @empty
        <div class="py-12 text-center text-slate-400">{{ __('مفيش مجموعات لسه') }}</div>
    @endforelse
</div>
@endsection
