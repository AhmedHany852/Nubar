<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\HrAdvance;
use App\Models\HrAttendanceLog;
use App\Models\HrDepartment;
use App\Models\HrEmployee;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollRun;
use App\Models\HrTelecomBill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class HrAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $empAgg = HrEmployee::selectRaw("
            COUNT(*) as total_employees,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_employees,
            COALESCE(SUM(CASE WHEN status = 'active' THEN (
                CASE WHEN (COALESCE(basic_salary,0) + COALESCE(housing_allowance,0) + COALESCE(transport_allowance,0) + COALESCE(other_allowance,0) - COALESCE(social_insurance,0) - COALESCE(income_tax,0)) > 0
                THEN (COALESCE(basic_salary,0) + COALESCE(housing_allowance,0) + COALESCE(transport_allowance,0) + COALESCE(other_allowance,0) - COALESCE(social_insurance,0) - COALESCE(income_tax,0))
                ELSE 0 END
            ) ELSE 0 END), 0) as expected_net_total,
            COALESCE(SUM(CASE WHEN status = 'active' THEN (COALESCE(basic_salary,0) + COALESCE(housing_allowance,0) + COALESCE(transport_allowance,0) + COALESCE(other_allowance,0)) ELSE 0 END), 0) as real_gross_total,
            COALESCE(SUM(CASE WHEN status = 'active' THEN COALESCE(insured_salary, 0) ELSE 0 END), 0) as insured_total,
            COALESCE(SUM(CASE WHEN status = 'active' THEN COALESCE(social_insurance, 0) ELSE 0 END), 0) as emp_insurance,
            COALESCE(SUM(CASE WHEN status = 'active' THEN COALESCE(company_social_insurance, 0) ELSE 0 END), 0) as company_insurance
        ")->first();

        $runs = HrPayrollRun::orderBy('payroll_month')->limit(12)->get();
        $latestRun = HrPayrollRun::orderByDesc('payroll_month')->first();

        $departmentBreakdown = HrEmployee::query()
            ->join('hr_departments', 'hr_departments.id', '=', 'hr_employees.department_id')
            ->where('hr_employees.status', 'active')
            ->whereNull('hr_employees.deleted_at')
            ->selectRaw("
                hr_departments.id,
                hr_departments.name,
                hr_departments.name_en,
                COUNT(*) as emp_count,
                COALESCE(SUM(
                    CASE WHEN (COALESCE(basic_salary,0) + COALESCE(housing_allowance,0) + COALESCE(transport_allowance,0) + COALESCE(other_allowance,0) - COALESCE(social_insurance,0) - COALESCE(income_tax,0)) > 0
                    THEN (COALESCE(basic_salary,0) + COALESCE(housing_allowance,0) + COALESCE(transport_allowance,0) + COALESCE(other_allowance,0) - COALESCE(social_insurance,0) - COALESCE(income_tax,0))
                    ELSE 0 END
                ), 0) as net_sum
            ")
            ->groupBy('hr_departments.id', 'hr_departments.name', 'hr_departments.name_en')
            ->orderBy('hr_departments.name')
            ->get()
            ->map(function ($row) {
                $displayName = (app()->getLocale() !== 'ar' && filled($row->name_en))
                    ? (string) $row->name_en
                    : (string) ($row->name ?: $row->name_en);
                return [
                    'name'  => $displayName,
                    'count' => (int) $row->emp_count,
                    'net'   => round((float) $row->net_sum, 2),
                ];
            })
            ->values();

        $monthPrefix = now()->format('Y-m');
        $attAgg = HrAttendanceLog::where('work_date', 'like', $monthPrefix . '%')
            ->selectRaw("
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_cnt,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_cnt,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_cnt,
                SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_cnt,
                COALESCE(SUM(overtime_hours), 0) as overtime_sum
            ")
            ->first();

        $attendanceSummary = [
            'present'  => (int) ($attAgg->present_cnt ?? 0),
            'late'     => (int) ($attAgg->late_cnt ?? 0),
            'absent'   => (int) ($attAgg->absent_cnt ?? 0),
            'leave'    => (int) ($attAgg->leave_cnt ?? 0),
            'overtime' => (float) ($attAgg->overtime_sum ?? 0),
        ];

        $defaultCurrency = $latestRun?->currency ?? (HrEmployee::where('status', 'active')->value('currency') ?? 'EGP');

        $hasBillTable = Schema::hasTable('hr_telecom_bills');
        $hasBillCat = $hasBillTable && Schema::hasColumn('hr_telecom_bills', 'category');
        $hasAdvComp = Schema::hasColumn('hr_advances', 'company_share');
        $hasAdvTotal = Schema::hasColumn('hr_advances', 'total_cost');

        $kpis = [
            'total_employees'       => (int) ($empAgg->total_employees ?? 0),
            'active_employees'      => (int) ($empAgg->active_employees ?? 0),
            'monthly_payroll'       => $latestRun ? (float) $latestRun->total_net : (float) ($empAgg->expected_net_total ?? 0),
            'real_gross_total'      => (float) ($empAgg->real_gross_total ?? 0),
            'insured_total'         => (float) ($empAgg->insured_total ?? 0),
            'emp_insurance'         => (float) ($empAgg->emp_insurance ?? 0),
            'company_insurance'     => (float) ($empAgg->company_insurance ?? 0),
            'pending_leaves'        => HrLeaveRequest::where('status', 'pending')->count(),
            'month_advances'        => (float) HrAdvance::where('payroll_month', $monthPrefix)->where('type', 'advance')->sum('amount'),
            'month_labs'            => (float) HrAdvance::where('payroll_month', $monthPrefix)->where('type', 'lab_test')->sum('amount'),
            'month_labs_company'    => $hasAdvComp
                ? (float) HrAdvance::where('payroll_month', $monthPrefix)->where('type', 'lab_test')->sum('company_share')
                : 0.0,
            'month_labs_total'      => $hasAdvTotal
                ? (float) HrAdvance::where('payroll_month', $monthPrefix)
                    ->where('type', 'lab_test')
                    ->selectRaw('COALESCE(SUM(CASE WHEN total_cost > 0 THEN total_cost ELSE amount END), 0) as total_sum')
                    ->value('total_sum')
                : (float) HrAdvance::where('payroll_month', $monthPrefix)->where('type', 'lab_test')->sum('amount'),
            'month_telecom'         => $hasBillTable
                ? (float) HrTelecomBill::where('payroll_month', $monthPrefix)
                    ->when($hasBillCat, fn ($q) => $q->where('category', 'telecom'))
                    ->sum('employee_deduction')
                : 0.0,
            'month_telecom_company' => $hasBillTable
                ? (float) HrTelecomBill::where('payroll_month', $monthPrefix)
                    ->when($hasBillCat, fn ($q) => $q->where('category', 'telecom'))
                    ->sum('company_share')
                : 0.0,
            'month_telecom_total'   => $hasBillTable
                ? (float) HrTelecomBill::where('payroll_month', $monthPrefix)
                    ->when($hasBillCat, fn ($q) => $q->where('category', 'telecom'))
                    ->sum('bill_amount')
                : 0.0,
            'month_fuel'            => $hasBillCat
                ? (float) HrTelecomBill::where('payroll_month', $monthPrefix)
                    ->where('category', 'total_card')
                    ->sum('employee_deduction')
                : 0.0,
            'month_fuel_company'    => $hasBillCat
                ? (float) HrTelecomBill::where('payroll_month', $monthPrefix)
                    ->where('category', 'total_card')
                    ->sum('company_share')
                : 0.0,
            'month_fuel_total'      => $hasBillCat
                ? (float) HrTelecomBill::where('payroll_month', $monthPrefix)
                    ->where('category', 'total_card')
                    ->sum('bill_amount')
                : 0.0,
            'month_bonuses'         => (float) HrAdvance::where('payroll_month', $monthPrefix)->where('type', 'bonus')->sum('amount'),
            'currency'              => $defaultCurrency,
        ];

        $payrollChart = [
            'labels'     => $runs->pluck('payroll_month')->all(),
            'gross'      => $runs->pluck('total_gross')->map(fn ($v) => (float) $v)->all(),
            'deductions' => $runs->pluck('total_deductions')->map(fn ($v) => (float) $v)->all(),
            'net'        => $runs->pluck('total_net')->map(fn ($v) => (float) $v)->all(),
        ];

        return view('hr.analytics', compact(
            'kpis',
            'departmentBreakdown',
            'attendanceSummary',
            'payrollChart',
            'runs'
        ));
    }
}
