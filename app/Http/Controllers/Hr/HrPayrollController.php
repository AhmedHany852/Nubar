<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HrAdvance;
use App\Models\HrAttendanceLog;
use App\Models\HrEmployee;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollItem;
use App\Models\HrPayrollRun;
use App\Models\HrTelecomBill;
use App\Models\Setting;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrPayrollController extends Controller
{
    public function index(Request $request)
    {
        $runs = HrPayrollRun::orderByDesc('payroll_month')->get();
        $runId = $request->query('run_id');
        $activeRun = $runId
            ? $runs->firstWhere('id', (int) $runId)
            : $runs->first();

        if ($activeRun) {
            $activeRun->load(['items.employee.department', 'treasurySheet', 'approver']);
        }

        $sheets = $request->user()->canAccessTreasury()
            ? TreasurySheet::orderBy('id')->get()
            : collect();

        $defaultMonth = now()->format('Y-m');

        return view('hr.payroll.index', compact('runs', 'activeRun', 'sheets', 'defaultMonth'));
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'payroll_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'title'         => 'nullable|string|max:160',
            'title_en'      => 'nullable|string|max:160',
        ]);

        $month = $data['payroll_month'];
        $existing = HrPayrollRun::where('payroll_month', $month)->first();
        if ($existing && $existing->status !== 'draft') {
            return redirect()->route('hr.payroll.index', ['run_id' => $existing->id])
                ->withErrors(['payroll_month' => __('مسير الرواتب لهذا الشهر معتمد أو مصروف بالفعل ولا يمكن إعادة توليده.')]);
        }

        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = (clone $monthStart)->endOfMonth();

        $employees = HrEmployee::whereIn('status', ['active', 'on_leave'])
            ->orderBy('employee_code')
            ->get();

        $hr = Setting::hrConfig();

        $run = DB::transaction(function () use ($request, $data, $month, $monthStart, $monthEnd, $employees, $existing, $hr) {
            $run = $existing ?: HrPayrollRun::create([
                'payroll_month' => $month,
                'title'         => filled($data['title'] ?? null) ? trim($data['title']) : __('مسير رواتب شهر') . ' ' . $month,
                'title_en'      => filled($data['title_en'] ?? null) ? trim($data['title_en']) : 'Payroll Run ' . $month,
                'status'        => 'draft',
                'currency'      => $employees->first()?->currency ?? $hr['default_currency'],
                'created_by'    => $request->user()->id,
            ]);

            if ($existing) {
                $run->items()->delete();
            }

            $attendanceByEmp = HrAttendanceLog::whereDate('work_date', '>=', $monthStart->toDateString())
                ->whereDate('work_date', '<=', $monthEnd->toDateString())
                ->get()
                ->groupBy('employee_id');

            $advancesByEmp = HrAdvance::where('payroll_month', $month)
                ->where('status', 'approved')
                ->get()
                ->groupBy('employee_id');

            $telecomByEmp = Schema::hasTable('hr_telecom_bills')
                ? HrTelecomBill::where('payroll_month', $month)
                    ->where('status', 'approved')
                    ->get()
                    ->groupBy('employee_id')
                : collect();

            $unpaidLeavesByEmp = HrLeaveRequest::where('status', 'approved')
                ->where('leave_type', 'unpaid')
                ->whereDate('start_date', '<=', $monthEnd->toDateString())
                ->whereDate('end_date', '>=', $monthStart->toDateString())
                ->get()
                ->groupBy('employee_id');

            foreach ($employees as $emp) {
                $basic = (float) $emp->basic_salary;
                $insured = (float) ($emp->insured_salary ?? 0);
                $allowances = $emp->allowances_total;

                $dailyRate = $basic / $hr['work_days_per_month'];
                $hourlyRate = $dailyRate / $hr['work_hours_per_day'];
                $minuteRate = $hourlyRate / 60.0;

                $empLogs = $attendanceByEmp->get($emp->id, collect());
                $absentDays = $empLogs->where('status', 'absent')->count();

                $unpaidLeaveDays = 0;
                foreach ($unpaidLeavesByEmp->get($emp->id, collect()) as $lv) {
                    $s = $lv->start_date->greaterThan($monthStart) ? $lv->start_date : $monthStart;
                    $e = $lv->end_date->lessThan($monthEnd) ? $lv->end_date : $monthEnd;
                    if ($e->greaterThanOrEqualTo($s)) {
                        $unpaidLeaveDays += $s->diffInDays($e) + 1;
                    }
                }
                $totalAbsenceDays = $absentDays + $unpaidLeaveDays;

                $lateMinutes = (int) $empLogs->sum('late_minutes');
                $overtimeHours = (float) $empLogs->sum('overtime_hours');

                $overtimeAmount = round($overtimeHours * $hourlyRate * $hr['overtime_multiplier'], 2);
                $absenceDeduction = round($totalAbsenceDays * $dailyRate * $hr['absence_deduction_multiplier'], 2);
                $lateDeduction = round($lateMinutes * $minuteRate * $hr['late_deduction_multiplier'], 2);

                $empAdvances = $advancesByEmp->get($emp->id, collect());
                $bonuses = round((float) $empAdvances->where('type', 'bonus')->sum('amount'), 2);
                $advances = round((float) $empAdvances->where('type', 'advance')->sum('amount'), 2);
                $labDeduction = round((float) $empAdvances->where('type', 'lab_test')->sum('amount'), 2);
                $otherDeductions = round((float) $empAdvances->where('type', 'deduction')->sum('amount'), 2);

                $hasBillCat = Schema::hasColumn('hr_telecom_bills', 'category');
                $empBills = $telecomByEmp->get($emp->id, collect());
                $telecomDeduction = $hasBillCat
                    ? round((float) $empBills->where('category', 'telecom')->sum('employee_deduction'), 2)
                    : round((float) $empBills->sum('employee_deduction'), 2);
                $fuelDeduction = $hasBillCat
                    ? round((float) $empBills->where('category', 'total_card')->sum('employee_deduction'), 2)
                    : 0.0;

                $gross = round($basic + $allowances + $overtimeAmount + $bonuses, 2);
                $insurance = (float) $emp->social_insurance;
                $companyInsurance = (float) ($emp->company_social_insurance ?? 0);
                $tax = (float) $emp->income_tax;
                $totalDeductions = round(
                    $insurance
                    + $tax
                    + $absenceDeduction
                    + $lateDeduction
                    + $advances
                    + $telecomDeduction
                    + $fuelDeduction
                    + $labDeduction
                    + $otherDeductions,
                    2
                );
                $net = round(max(0, $gross - $totalDeductions), 2);

                $itemPayload = [
                    'payroll_run_id'           => $run->id,
                    'employee_id'              => $emp->id,
                    'basic_salary'             => $basic,
                    'insured_salary'           => $insured,
                    'allowances_total'         => $allowances,
                    'overtime_amount'          => $overtimeAmount,
                    'bonuses_amount'           => $bonuses,
                    'gross_salary'             => $gross,
                    'social_insurance'         => $insurance,
                    'company_social_insurance' => $companyInsurance,
                    'income_tax'               => $tax,
                    'absence_days'             => $totalAbsenceDays,
                    'absence_deduction'        => $absenceDeduction,
                    'late_minutes'             => $lateMinutes,
                    'late_deduction'           => $lateDeduction,
                    'advances_deduction'       => $advances,
                    'telecom_deduction'        => $telecomDeduction,
                    'lab_deduction'            => $labDeduction,
                    'other_deductions'         => $otherDeductions,
                    'total_deductions'         => $totalDeductions,
                    'net_salary'               => $net,
                    'payment_status'           => 'pending',
                ];
                if (Schema::hasColumn('hr_payroll_items', 'fuel_deduction')) {
                    $itemPayload['fuel_deduction'] = $fuelDeduction;
                }

                HrPayrollItem::create($itemPayload);
            }

            $this->recalculateTotals($run);

            return $run;
        });

        ActivityLog::record('hr_payroll_generated', null, ['name' => $run->title]);

        return redirect()->route('hr.payroll.index', ['run_id' => $run->id])
            ->with('success', __('تم توليد مسير الرواتب بنجاح'));
    }

    public function updateItem(Request $request, HrPayrollItem $item)
    {
        $run = $item->payrollRun;
        abort_if($run->status !== 'draft', 422, __('لا يمكن تعديل مسير بعد اعتماده أو صرفه.'));

        $data = $request->validate([
            'overtime_amount'    => 'required|numeric|min:0|max:99999999.99',
            'bonuses_amount'     => 'required|numeric|min:0|max:99999999.99',
            'absence_deduction'  => 'required|numeric|min:0|max:99999999.99',
            'late_deduction'     => 'required|numeric|min:0|max:99999999.99',
            'advances_deduction' => 'required|numeric|min:0|max:99999999.99',
            'telecom_deduction'  => 'nullable|numeric|min:0|max:99999999.99',
            'fuel_deduction'     => 'nullable|numeric|min:0|max:99999999.99',
            'lab_deduction'      => 'nullable|numeric|min:0|max:99999999.99',
            'other_deductions'   => 'required|numeric|min:0|max:99999999.99',
            'notes'              => 'nullable|string|max:255',
        ]);

        $telecom = (float) ($data['telecom_deduction'] ?? $item->telecom_deduction ?? 0);
        $fuel = (float) ($data['fuel_deduction'] ?? $item->fuel_deduction ?? 0);
        $lab = (float) ($data['lab_deduction'] ?? $item->lab_deduction ?? 0);

        $gross = round((float) $item->basic_salary + (float) $item->allowances_total + (float) $data['overtime_amount'] + (float) $data['bonuses_amount'], 2);
        $totalDeductions = round(
            (float) $item->social_insurance
            + (float) $item->income_tax
            + (float) $data['absence_deduction']
            + (float) $data['late_deduction']
            + (float) $data['advances_deduction']
            + $telecom
            + $fuel
            + $lab
            + (float) $data['other_deductions'],
            2
        );
        $net = round(max(0, $gross - $totalDeductions), 2);

        $updatePayload = [
            'overtime_amount'    => $data['overtime_amount'],
            'bonuses_amount'     => $data['bonuses_amount'],
            'gross_salary'       => $gross,
            'absence_deduction'  => $data['absence_deduction'],
            'late_deduction'     => $data['late_deduction'],
            'advances_deduction' => $data['advances_deduction'],
            'telecom_deduction'  => $telecom,
            'lab_deduction'      => $lab,
            'other_deductions'   => $data['other_deductions'],
            'total_deductions'   => $totalDeductions,
            'net_salary'         => $net,
            'notes'              => $data['notes'] ?? null,
        ];
        if (Schema::hasColumn('hr_payroll_items', 'fuel_deduction')) {
            $updatePayload['fuel_deduction'] = $fuel;
        }

        $item->update($updatePayload);

        $this->recalculateTotals($run);

        return back()->with('success', __('تم تحديث مفردات راتب الموظف'));
    }

    public function approve(Request $request, HrPayrollRun $run)
    {
        abort_if($run->status !== 'draft', 422);

        $run->update([
            'status'      => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        ActivityLog::record('hr_payroll_approved', null, ['name' => $run->title]);

        return back()->with('success', __('تم اعتماد مسير الرواتب للصرف'));
    }

    public function markPaid(Request $request, HrPayrollRun $run)
    {
        abort_if($run->status === 'paid', 422);

        $data = $request->validate([
            'treasury_sheet_id' => 'nullable|exists:treasury_sheets,id',
        ]);

        DB::transaction(function () use ($request, $run, $data) {
            $treasuryLineId = $run->treasury_line_id;
            $sheetId = $data['treasury_sheet_id'] ?? null;

            if ($sheetId && $request->user()->canAccessTreasury() && !$treasuryLineId && (float) $run->total_net > 0) {
                $line = TreasuryLine::create([
                    'sheet_id'             => $sheetId,
                    'entry_date'           => now()->toDateString(),
                    'sector'               => __('الموارد البشرية'),
                    'management'           => __('الموارد البشرية والمرتبات'),
                    'department'           => __('المرتبات'),
                    'responsible_name'     => $request->user()->name,
                    'executor_name'        => $request->user()->name,
                    'receiver_name'        => __('موظفي الشركة'),
                    'document_number'      => 'PAY-' . $run->payroll_month,
                    'incoming_amount'      => 0,
                    'outgoing_amount'      => $run->total_net,
                    'nubar_party_label'    => __('إدارة الموارد البشرية'),
                    'client_party_label'   => __('طاقم العمل'),
                    'account_name_label'   => __('صرف رواتب شهر') . ' ' . $run->payroll_month,
                    'payment_method_label' => __('تحويل / خزنة'),
                    'notes'                => $run->title,
                    'created_by'           => $request->user()->id,
                ]);
                $treasuryLineId = $line->id;
            }

            $run->items()->update(['payment_status' => 'paid']);

            HrAdvance::where('payroll_month', $run->payroll_month)
                ->where('status', 'approved')
                ->update(['status' => 'settled']);

            if (Schema::hasTable('hr_telecom_bills')) {
                HrTelecomBill::where('payroll_month', $run->payroll_month)
                    ->where('status', 'approved')
                    ->update(['status' => 'settled']);
            }

            $run->update([
                'status'            => 'paid',
                'approved_by'       => $run->approved_by ?: $request->user()->id,
                'approved_at'       => $run->approved_at ?: now(),
                'paid_at'           => now(),
                'treasury_sheet_id' => $sheetId ?: $run->treasury_sheet_id,
                'treasury_line_id'  => $treasuryLineId,
            ]);
        });

        ActivityLog::record('hr_payroll_paid', null, ['name' => $run->title]);

        return back()->with('success', __('تم تأكيد صرف مسير الرواتب بنجاح'));
    }

    public function payslip(HrPayrollRun $run, HrPayrollItem $item)
    {
        abort_unless($item->payroll_run_id === $run->id, 404);
        $item->load(['employee.department']);

        $allCardBills = Schema::hasTable('hr_telecom_bills')
            ? HrTelecomBill::where('employee_id', $item->employee_id)
                ->where('payroll_month', $run->payroll_month)
                ->orderBy('mobile_number')
                ->get()
            : collect();

        $hasBillCat = Schema::hasColumn('hr_telecom_bills', 'category');
        $telecomBills = $hasBillCat ? $allCardBills->where('category', 'telecom') : $allCardBills;
        $totalBills = $hasBillCat ? $allCardBills->where('category', 'total_card') : collect();

        $monthEntries = HrAdvance::where('employee_id', $item->employee_id)
            ->where('payroll_month', $run->payroll_month)
            ->orderBy('type')
            ->get();

        return view('hr.payroll.payslip', compact('run', 'item', 'telecomBills', 'totalBills', 'monthEntries'));
    }

    public function exportCsv(HrPayrollRun $run)
    {
        $run->load(['items.employee.department']);
        $filename = 'payroll-' . $run->payroll_month . '.csv';

        return response()->streamDownload(function () use ($run) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Employee Code', 'Employee Name', 'Department',
                'Real Basic Salary', 'Insured Salary', 'Allowances', 'Overtime', 'Bonuses', 'Gross Salary',
                'Employee Insurance', 'Company Insurance', 'Income Tax', 'Absence Deduction', 'Late Deduction',
                'Advances Deduction', 'Telecom Deduction', 'Total Cards Deduction', 'Lab Tests Deduction', 'Other Deductions',
                'Total Deductions', 'Net Salary', 'Status',
            ]);
            foreach ($run->items as $it) {
                fputcsv($out, [
                    $it->employee?->employee_code,
                    $it->employee?->display_name,
                    $it->employee?->department?->display_name,
                    $it->basic_salary,
                    $it->insured_salary,
                    $it->allowances_total,
                    $it->overtime_amount,
                    $it->bonuses_amount,
                    $it->gross_salary,
                    $it->social_insurance,
                    $it->company_social_insurance,
                    $it->income_tax,
                    $it->absence_deduction,
                    $it->late_deduction,
                    $it->advances_deduction,
                    $it->telecom_deduction,
                    $it->fuel_deduction ?? 0,
                    $it->lab_deduction,
                    $it->other_deductions,
                    $it->total_deductions,
                    $it->net_salary,
                    $it->payment_status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function recalculateTotals(HrPayrollRun $run): void
    {
        $items = $run->items()->get();
        $run->update([
            'employees_count'  => $items->count(),
            'total_gross'      => round((float) $items->sum('gross_salary'), 2),
            'total_deductions' => round((float) $items->sum('total_deductions'), 2),
            'total_net'        => round((float) $items->sum('net_salary'), 2),
        ]);
    }
}
