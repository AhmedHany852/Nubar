@extends('layouts.dms')
@section('title', __('الحضور والانصراف'))

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">⏱️ {{ __('الحضور والانصراف') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('تسجيل الحضور اليومي والتأخير وساعات العمل الإضافي المرتبطة بالرواتب') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('hr.attendance.index') }}" class="flex items-center gap-2">
                <input type="date" name="date" value="{{ $workDate }}" onchange="this.form.submit()" class="dms-input h-9 w-auto text-xs">
            </form>
            <form method="POST" action="{{ route('hr.attendance.markAll') }}">
                @csrf
                <input type="hidden" name="work_date" value="{{ $workDate }}">
                <button class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                    ✓ {{ __('تحضير الكل اليوم') }}
                </button>
            </form>
            <a href="{{ route('hr.payroll.index') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                💵 {{ __('مسير الرواتب') }}
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('حضور اليوم') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums">{{ $summary['present'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('تأخير اليوم') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-amber-600 tabular-nums">{{ $summary['late'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('غياب اليوم') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-rose-600 tabular-nums">{{ $summary['absent'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إجازات اليوم') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-indigo-600 tabular-nums">{{ $summary['leave'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="text-xs text-slate-500">{{ __('إضافي الشهر (ساعة)') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($summary['overtime'], 1, '.', '') }}</div>
        </div>
    </div>

    <form method="POST" action="{{ route('hr.attendance.store') }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @csrf
        <input type="hidden" name="work_date" value="{{ $workDate }}">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
            <h2 class="text-sm font-bold text-slate-900">{{ __('سجل يوم') }}: <span dir="ltr">{{ $workDate }}</span></h2>
            <button class="btn-brand h-9 rounded-lg px-4 text-xs font-semibold">{{ __('حفظ سجل اليوم') }}</button>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('الموظف') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('الحالة') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('وقت الحضور') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('وقت الانصراف') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('تأخير (دقيقة)') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('إضافي (ساعة)') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('ملاحظات') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($employees as $idx => $emp)
                        @php $log = $logsByEmployee->get($emp->id); @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-2.5">
                                <input type="hidden" name="records[{{ $idx }}][employee_id]" value="{{ $emp->id }}">
                                <div class="font-semibold text-slate-900">{{ $emp->display_name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $emp->employee_code }} · {{ $emp->department?->display_name ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-2.5">
                                <select name="records[{{ $idx }}][status]" class="dms-select h-9 min-w-[120px] text-xs">
                                    @foreach (\App\Models\HrAttendanceLog::STATUSES as $sk => $sl)
                                        <option value="{{ $sk }}" @selected(($log?->status ?? 'present') === $sk)>{{ __($sl) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="time" name="records[{{ $idx }}][check_in]" value="{{ $log?->check_in ?? '09:00' }}" class="dms-input h-9 w-28 text-xs">
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="time" name="records[{{ $idx }}][check_out]" value="{{ $log?->check_out ?? '17:00' }}" class="dms-input h-9 w-28 text-xs">
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="number" min="0" name="records[{{ $idx }}][late_minutes]" value="{{ $log?->late_minutes ?? 0 }}" class="dms-input h-9 w-24 text-xs">
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="number" step="0.5" min="0" name="records[{{ $idx }}][overtime_hours]" value="{{ $log?->overtime_hours ?? 0 }}" class="dms-input h-9 w-24 text-xs">
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="text" name="records[{{ $idx }}][notes]" value="{{ $log?->notes ?? '' }}" placeholder="{{ __('ملاحظة...') }}" class="dms-input h-9 min-w-[150px] text-xs">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">{{ __('لا يوجد موظفين نشطين بعد') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>
</div>
@endsection
