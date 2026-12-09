<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HrEmployee;
use App\Models\Setting;
use Illuminate\Http\Request;

class HrSettingsController extends Controller
{
    public function index()
    {
        $hr = Setting::hrConfig();
        $insuredEmployeesCount = HrEmployee::where('insured_salary', '>', 0)->count();

        return view('hr.settings', compact('hr', 'insuredEmployeesCount'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'hr_emp_insurance_pct'            => 'required|numeric|min:0|max:100',
            'hr_company_insurance_pct'        => 'required|numeric|min:0|max:100',
            'hr_income_tax_pct'               => 'required|numeric|min:0|max:100',
            'hr_auto_calc_insurance'          => 'nullable|boolean',
            'hr_work_days_per_month'          => 'required|numeric|min:1|max:31',
            'hr_work_hours_per_day'           => 'required|numeric|min:1|max:24',
            'hr_overtime_multiplier'          => 'required|numeric|min:0|max:10',
            'hr_absence_deduction_multiplier' => 'required|numeric|min:0|max:10',
            'hr_late_deduction_multiplier'    => 'required|numeric|min:0|max:10',
            'hr_default_annual_leave'         => 'required|integer|min:0|max:365',
            'hr_default_currency'             => 'required|string|max:12',
            'hr_default_check_in'             => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'hr_default_check_out'            => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'hr_telecom_default_mode'         => 'required|in:company,full,excess,fixed_employee,percentage',
            'hr_telecom_default_limit'        => 'required|numeric|min:0|max:9999999.99',
            'hr_total_default_mode'           => 'required|in:company,full,excess,fixed_employee,percentage',
            'hr_total_default_limit'          => 'required|numeric|min:0|max:9999999.99',
            'hr_lab_default_mode'             => 'required|in:company,full,excess,fixed_employee,percentage',
            'hr_lab_default_limit'            => 'required|numeric|min:0|max:9999999.99',
        ]);

        $data['hr_auto_calc_insurance'] = $request->boolean('hr_auto_calc_insurance') ? '1' : '0';
        $data['hr_default_currency'] = strtoupper(trim($data['hr_default_currency']));

        foreach ($data as $key => $val) {
            Setting::write($key, $val);
        }

        ActivityLog::record('hr_settings_updated', null, [
            'emp_pct'     => $data['hr_emp_insurance_pct'],
            'company_pct' => $data['hr_company_insurance_pct'],
        ]);

        return back()->with('success', __('تم حفظ إعدادات ونسب الموارد البشرية بنجاح'));
    }

    public function recalculateInsurance()
    {
        $hr = Setting::hrConfig();
        $empRate = $hr['emp_insurance_pct'] / 100.0;
        $compRate = $hr['company_insurance_pct'] / 100.0;

        $employees = HrEmployee::where('insured_salary', '>', 0)->get();
        $updated = 0;

        foreach ($employees as $emp) {
            $insured = (float) $emp->insured_salary;
            $emp->update([
                'social_insurance'         => round($insured * $empRate, 2),
                'company_social_insurance' => round($insured * $compRate, 2),
            ]);
            $updated++;
        }

        ActivityLog::record('hr_settings_updated', null, ['recalculated_employees' => $updated]);

        return back()->with('success', __('تمت إعادة احتساب التأمينات لـ :count موظف وفق النسب الحالية', ['count' => $updated]));
    }
}
