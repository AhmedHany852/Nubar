<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HrAttendanceLog;
use App\Models\HrEmployee;
use App\Models\Setting;
use Illuminate\Http\Request;

class HrAttendanceController extends Controller
{
    public function index(Request $request)
    {
        $workDate = (string) $request->query('date', now()->toDateString());
        $month = substr($workDate, 0, 7);

        $employees = HrEmployee::with('department')
            ->whereIn('status', ['active', 'on_leave'])
            ->orderBy('employee_code')
            ->get();

        $logsByEmployee = HrAttendanceLog::whereDate('work_date', $workDate)
            ->get()
            ->keyBy('employee_id');

        $monthLogs = HrAttendanceLog::where('work_date', 'like', $month . '%')
            ->get();

        $summary = [
            'present'  => $logsByEmployee->whereIn('status', ['present', 'late'])->count(),
            'late'     => $logsByEmployee->where('status', 'late')->count(),
            'absent'   => $logsByEmployee->where('status', 'absent')->count(),
            'leave'    => $logsByEmployee->where('status', 'leave')->count(),
            'overtime' => (float) $monthLogs->sum('overtime_hours'),
        ];

        return view('hr.attendance.index', compact('workDate', 'month', 'employees', 'logsByEmployee', 'summary'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'work_date'              => 'required|date',
            'records'                => 'required|array',
            'records.*.employee_id'  => 'required|exists:hr_employees,id',
            'records.*.status'       => 'required|in:present,late,absent,leave,weekend',
            'records.*.check_in'     => 'nullable|string|max:10',
            'records.*.check_out'    => 'nullable|string|max:10',
            'records.*.late_minutes' => 'nullable|integer|min:0|max:600',
            'records.*.overtime_hours' => 'nullable|numeric|min:0|max:24',
            'records.*.notes'        => 'nullable|string|max:255',
        ]);

        foreach ($data['records'] as $rec) {
            HrAttendanceLog::updateOrCreate(
                [
                    'employee_id' => $rec['employee_id'],
                    'work_date'   => $data['work_date'],
                ],
                [
                    'status'         => $rec['status'],
                    'check_in'       => $rec['check_in'] ?? null,
                    'check_out'      => $rec['check_out'] ?? null,
                    'late_minutes'   => (int) ($rec['late_minutes'] ?? 0),
                    'overtime_hours' => (float) ($rec['overtime_hours'] ?? 0),
                    'notes'          => $rec['notes'] ?? null,
                    'recorded_by'    => $request->user()->id,
                ]
            );
        }

        ActivityLog::record('hr_attendance_saved', null, ['name' => $data['work_date']]);

        return back()->with('success', __('تم حفظ سجل الحضور والانصراف'));
    }

    public function markAllPresent(Request $request)
    {
        $data = $request->validate([
            'work_date' => 'required|date',
        ]);

        $hr = Setting::hrConfig();
        $activeIds = HrEmployee::where('status', 'active')->pluck('id');
        foreach ($activeIds as $empId) {
            HrAttendanceLog::updateOrCreate(
                ['employee_id' => $empId, 'work_date' => $data['work_date']],
                [
                    'status'         => 'present',
                    'check_in'       => $hr['default_check_in'],
                    'check_out'      => $hr['default_check_out'],
                    'late_minutes'   => 0,
                    'overtime_hours' => 0,
                    'recorded_by'    => $request->user()->id,
                ]
            );
        }

        ActivityLog::record('hr_attendance_saved', null, ['name' => $data['work_date']]);

        return back()->with('success', __('تم تسجيل حضور جميع الموظفين النشطين'));
    }
}
