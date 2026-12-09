@extends('layouts.dms')
@section('title', __('سجل النشاط'))

@section('content')
<h1 class="mb-5 text-xl font-bold">📜 {{ __('سجل النشاط') }}</h1>

<form method="GET" class="mb-5 flex flex-wrap gap-2">
    <select name="user_id" class="dms-select w-auto min-w-[160px]">
        <option value="">{{ __('كل المستخدمين') }}</option>
        @foreach ($users as $u)
            <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
        @endforeach
    </select>
    <select name="action" class="dms-select w-auto min-w-[160px]">
        <option value="">{{ __('كل العمليات') }}</option>
        @foreach ($actions as $key => $label)
            <option value="{{ $key }}" @selected(request('action') === $key)>{{ __($label) }}</option>
        @endforeach
    </select>
    <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white hover:bg-slate-900">{{ __('فلترة') }}</button>
    @if (request()->hasAny(['user_id', 'action']))
        <a href="{{ route('admin.activity.index') }}" class="rounded-lg px-4 py-2 text-sm hover:bg-slate-100">{{ __('مسح الفلتر') }}</a>
    @endif
</form>

<div class="overflow-x-auto rounded-xl border bg-white">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500">
            <tr>
                <th class="px-4 py-3 text-start">{{ __('الوقت') }}</th>
                <th class="px-4 py-3 text-start">{{ __('المستخدم') }}</th>
                <th class="px-4 py-3 text-start">{{ __('العملية') }}</th>
                <th class="px-4 py-3 text-start">{{ __('على') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse ($logs as $log)
                <tr class="hover:bg-slate-50">
                    <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-400" title="{{ $log->created_at }}">
                        {{ $log->created_at->format('Y-m-d H:i') }}
                    </td>
                    <td class="px-4 py-2.5">{{ $log->user?->name ?? __('النظام') }}</td>
                    <td class="px-4 py-2.5">{{ $log->label() }}</td>
                    <td class="px-4 py-2.5 text-slate-600">
                        {{ $log->meta['name'] ?? $log->subject?->name ?? '' }}
                        @if (!empty($log->meta['from'])) <span class="text-xs text-slate-400">({{ $log->meta['from'] }})</span> @endif
                        @if (!empty($log->meta['role'])) <span class="text-xs text-slate-400">({{ $log->meta['role'] }})</span> @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-12 text-center text-slate-400">{{ __('مفيش نشاط مطابق') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $logs->links() }}</div>
@endsection
