<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HrAdvance;
use App\Models\HrEmployee;
use App\Models\HrEmployeeMobileLine;
use App\Models\HrLeaveRequest;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class HrLeaveAdvanceController extends Controller
{
    public function index(Request $request)
    {
        $employees = HrEmployee::with('department')->orderBy('name')->get();
        $leaves = HrLeaveRequest::with(['employee.department', 'approver'])
            ->latest('id')
            ->paginate(20, ['*'], 'leaves_page')
            ->withQueryString();

        $typeFilter = $request->query('type');
        $monthFilter = $request->query('payroll_month');

        $advances = HrAdvance::with('employee')
            ->when(in_array($typeFilter, array_keys(HrAdvance::TYPES), true), fn ($q) => $q->where('type', $typeFilter))
            ->when(preg_match('/^\d{4}-\d{2}$/', (string) $monthFilter), fn ($q) => $q->where('payroll_month', $monthFilter))
            ->latest('request_date')
            ->latest('id')
            ->paginate(25, ['*'], 'advances_page')
            ->withQueryString();

        $currentMonth = now()->format('Y-m');
        $hasCompanyShareCol = Schema::hasColumn('hr_advances', 'company_share');
        $hasTotalCostCol = Schema::hasColumn('hr_advances', 'total_cost');
        $summary = [
            'pending_leaves'     => HrLeaveRequest::where('status', 'pending')->count(),
            'approved_leaves'    => HrLeaveRequest::where('status', 'approved')->count(),
            'month_advances'     => (float) HrAdvance::where('payroll_month', $currentMonth)->where('type', 'advance')->sum('amount'),
            'month_labs'         => (float) HrAdvance::where('payroll_month', $currentMonth)->where('type', 'lab_test')->sum('amount'),
            'month_labs_company' => $hasCompanyShareCol
                ? (float) HrAdvance::where('payroll_month', $currentMonth)->where('type', 'lab_test')->sum('company_share')
                : 0.0,
            'month_labs_total'   => $hasTotalCostCol
                ? (float) HrAdvance::where('payroll_month', $currentMonth)
                    ->where('type', 'lab_test')
                    ->selectRaw('COALESCE(SUM(CASE WHEN total_cost > 0 THEN total_cost ELSE amount END), 0) as total_sum')
                    ->value('total_sum')
                : (float) HrAdvance::where('payroll_month', $currentMonth)->where('type', 'lab_test')->sum('amount'),
            'month_bonuses'      => (float) HrAdvance::where('payroll_month', $currentMonth)->where('type', 'bonus')->sum('amount'),
        ];

        $hrConfig = Setting::hrConfig();

        $labTestPresets = HrAdvance::where('type', 'lab_test')
            ->whereNotNull('reason')
            ->latest('id')
            ->limit(120)
            ->get(['reason', 'total_cost', 'amount'])
            ->reduce(function (array $carry, HrAdvance $item): array {
                $clean = preg_replace('/\s*—\s*قسط\s+\d+\/\d+\s*$/u', '', (string) $item->reason) ?? '';
                if (str_contains($clean, ' + ')) {
                    foreach (explode(' + ', $clean) as $part) {
                        if (preg_match('/^(.+?)\s*\((\d+(?:\.\d+)?)\)\s*$/u', trim($part), $m)) {
                            $name = trim($m[1]);
                            if ($name !== '' && !isset($carry[$name])) {
                                $carry[$name] = round((float) $m[2], 2);
                            }
                        }
                    }
                } else {
                    $name = trim($clean);
                    $price = (float) ($item->total_cost > 0 ? $item->total_cost : $item->amount);
                    if ($name !== '' && $price > 0 && !isset($carry[$name])) {
                        $carry[$name] = round($price, 2);
                    }
                }

                return $carry;
            }, []);

        return view('hr.leaves.index', compact(
            'employees',
            'leaves',
            'advances',
            'summary',
            'typeFilter',
            'monthFilter',
            'hrConfig',
            'labTestPresets'
        ));
    }

    public function storeLeave(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:hr_employees,id',
            'leave_type'  => 'required|in:annual,sick,casual,unpaid',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'reason'      => 'nullable|string|max:1000',
        ]);

        $days = Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1;

        $leave = HrLeaveRequest::create([
            'employee_id' => $data['employee_id'],
            'leave_type'  => $data['leave_type'],
            'start_date'  => $data['start_date'],
            'end_date'    => $data['end_date'],
            'days_count'  => $days,
            'reason'      => $data['reason'] ?? null,
            'status'      => 'pending',
            'created_by'  => $request->user()->id,
        ]);

        ActivityLog::record('hr_leave_updated', $leave, ['name' => $leave->employee?->name]);

        return back()->with('success', __('تم تسجيل طلب الإجازة'));
    }

    public function updateLeaveStatus(Request $request, HrLeaveRequest $leave)
    {
        $data = $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        if ($leave->status !== 'approved' && $data['status'] === 'approved' && $leave->leave_type === 'annual') {
            $emp = $leave->employee;
            if ($emp) {
                $emp->update([
                    'annual_leave_balance' => max(0, (int) $emp->annual_leave_balance - (int) $leave->days_count),
                ]);
            }
        }

        $leave->update([
            'status'      => $data['status'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        ActivityLog::record('hr_leave_updated', $leave, ['name' => $leave->employee?->name]);

        return back()->with('success', __('تم تحديث حالة الإجازة'));
    }

    public function storeAdvance(Request $request)
    {
        $data = $request->validate([
            'employee_id'           => 'required|exists:hr_employees,id',
            'request_date'          => 'required|date',
            'payroll_month'         => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'type'                  => 'required|in:advance,lab_test,bonus,deduction',
            'amount'                => 'nullable|numeric|min:0.01|max:99999999.99',
            'lab_test_names'        => 'nullable|array|max:30',
            'lab_test_names.*'      => 'nullable|string|max:120',
            'lab_test_prices'       => 'nullable|array|max:30',
            'lab_test_prices.*'     => 'nullable|numeric|min:0|max:99999999.99',
            'deduction_mode'        => 'nullable|in:company,full,excess,fixed_employee,percentage',
            'split_value'           => 'nullable|numeric|min:0|max:99999999.99',
            'emp_deduction_total'   => 'nullable|numeric|min:0|max:99999999.99',
            'installments_count'    => 'nullable|integer|min:1|max:36',
            'installment_amounts'   => 'nullable|array|max:36',
            'installment_amounts.*' => 'nullable|numeric|min:0|max:99999999.99',
            'partner_name'          => 'nullable|string|max:150',
            'reference_no'          => 'nullable|string|max:80',
            'reason'                => 'nullable|string|max:255',
        ]);

        [$totalCost, $resolvedReason] = $this->resolveAdvanceTotalAndReason($data);
        if ($totalCost <= 0) {
            return back()->withErrors(['amount' => __('يرجى إدخال مبلغ أو سعر تحليل صحيح أكبر من صفر.')])->withInput();
        }

        $mode = 'full';
        $splitVal = 0.0;
        $employeeTotal = $totalCost;
        $companyTotal = 0.0;

        if ($data['type'] === 'lab_test') {
            $mode = $data['deduction_mode'] ?? 'full';
            $splitVal = max(0.0, (float) ($data['split_value'] ?? 0));
            if ($mode === 'percentage') {
                $splitVal = min(100.0, $splitVal);
            }

            $overrideRaw = $data['emp_deduction_total'] ?? null;
            if ($overrideRaw !== null && $overrideRaw !== '' && is_numeric($overrideRaw)) {
                $employeeTotal = min($totalCost, max(0.0, round((float) $overrideRaw, 2)));
                $companyTotal = round(max(0.0, $totalCost - $employeeTotal), 2);
            } else {
                $calc = HrEmployeeMobileLine::computeSplit($mode, $splitVal, $totalCost);
                $employeeTotal = $calc['employee_deduction'];
                $companyTotal = $calc['company_share'];
            }
        }

        $installments = $employeeTotal > 0
            ? min(36, max(1, (int) ($data['installments_count'] ?? 1)))
            : 1;

        [$customEmpParts, $validationError] = $this->parseCustomInstallments(
            (array) ($data['installment_amounts'] ?? []),
            $installments,
            $employeeTotal
        );
        if ($validationError !== null) {
            return back()->withErrors(['installment_amounts' => $validationError])->withInput();
        }

        $baseEmpPart = round($employeeTotal / $installments, 2);
        $baseCompPart = round($companyTotal / $installments, 2);
        $baseCostPart = round($totalCost / $installments, 2);
        $startMonth = Carbon::createFromFormat('Y-m', $data['payroll_month'])->startOfMonth();
        $groupCode = $installments > 1 ? strtoupper(Str::random(10)) : null;
        $hasSplitCols = Schema::hasColumn('hr_advances', 'company_share')
            && Schema::hasColumn('hr_advances', 'total_cost')
            && Schema::hasColumn('hr_advances', 'deduction_mode');

        $cleanBaseReason = $this->stripInstallmentSuffix($resolvedReason);

        $createdFirst = null;
        DB::transaction(function () use (
            $data,
            $cleanBaseReason,
            $installments,
            $totalCost,
            $employeeTotal,
            $companyTotal,
            $customEmpParts,
            $baseEmpPart,
            $baseCompPart,
            $baseCostPart,
            $mode,
            $splitVal,
            $startMonth,
            $groupCode,
            $hasSplitCols,
            $request,
            &$createdFirst
        ) {
            $accEmp = 0.0;
            $accComp = 0.0;
            $accCost = 0.0;

            for ($i = 1; $i <= $installments; $i++) {
                if ($customEmpParts !== null) {
                    $partEmp = $customEmpParts[$i - 1];
                    $partComp = $i === $installments
                        ? round(max(0.0, $companyTotal - $accComp), 2)
                        : ($employeeTotal > 0 ? round($companyTotal * ($partEmp / $employeeTotal), 2) : $baseCompPart);
                    $partCost = round($partEmp + $partComp, 2);
                } else {
                    $partEmp = $i === $installments ? round($employeeTotal - $accEmp, 2) : $baseEmpPart;
                    $partComp = $i === $installments ? round($companyTotal - $accComp, 2) : $baseCompPart;
                    $partCost = $i === $installments ? round($totalCost - $accCost, 2) : $baseCostPart;
                }

                $accEmp += $partEmp;
                $accComp += $partComp;
                $accCost += $partCost;

                $targetMonth = (clone $startMonth)->addMonths($i - 1)->format('Y-m');
                $reasonText = $cleanBaseReason;
                if ($installments > 1) {
                    $suffix = __('قسط') . ' ' . $i . '/' . $installments;
                    $reasonText = $reasonText !== '' ? ($reasonText . ' — ' . $suffix) : $suffix;
                }

                $payload = [
                    'employee_id'       => $data['employee_id'],
                    'request_date'      => $data['request_date'],
                    'payroll_month'     => $targetMonth,
                    'type'              => $data['type'],
                    'amount'            => $partEmp,
                    'reason'            => $reasonText !== '' ? mb_substr($reasonText, 0, 255) : null,
                    'partner_name'      => filled($data['partner_name'] ?? null) ? trim($data['partner_name']) : null,
                    'reference_no'      => filled($data['reference_no'] ?? null) ? trim($data['reference_no']) : null,
                    'installment_group' => $groupCode,
                    'status'            => 'approved',
                    'created_by'        => $request->user()->id,
                ];

                if ($hasSplitCols) {
                    $payload['total_cost'] = $partCost;
                    $payload['company_share'] = $partComp;
                    $payload['deduction_mode'] = $mode;
                    $payload['split_value'] = $splitVal;
                }

                $adv = HrAdvance::create($payload);

                if (!$createdFirst) {
                    $createdFirst = $adv;
                }
            }
        });

        ActivityLog::record('hr_advance_saved', $createdFirst, ['name' => $createdFirst?->employee?->name]);

        return back()->with('success', $installments > 1
            ? __('تم تقسيط الحركة وحفظها على :count شهور بنجاح', ['count' => $installments])
            : __('تم حفظ الحركة المالية للموظف'));
    }

    public function updateAdvance(Request $request, HrAdvance $advance)
    {
        abort_if($advance->status === 'settled', 422, __('لا يمكن تعديل حركة تمت تسويتها في مسير رواتب مدفوع.'));

        $data = $request->validate([
            'employee_id'           => 'required|exists:hr_employees,id',
            'request_date'          => 'required|date',
            'payroll_month'         => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'type'                  => 'required|in:advance,lab_test,bonus,deduction',
            'amount'                => 'nullable|numeric|min:0.01|max:99999999.99',
            'lab_test_names'        => 'nullable|array|max:30',
            'lab_test_names.*'      => 'nullable|string|max:120',
            'lab_test_prices'       => 'nullable|array|max:30',
            'lab_test_prices.*'     => 'nullable|numeric|min:0|max:99999999.99',
            'deduction_mode'        => 'nullable|in:company,full,excess,fixed_employee,percentage',
            'split_value'           => 'nullable|numeric|min:0|max:99999999.99',
            'emp_deduction_total'   => 'nullable|numeric|min:0|max:99999999.99',
            'installments_count'    => 'nullable|integer|min:1|max:36',
            'installment_amounts'   => 'nullable|array|max:36',
            'installment_amounts.*' => 'nullable|numeric|min:0|max:99999999.99',
            'partner_name'          => 'nullable|string|max:150',
            'reference_no'          => 'nullable|string|max:80',
            'reason'                => 'nullable|string|max:255',
        ]);

        [$totalCost, $resolvedReason] = $this->resolveAdvanceTotalAndReason($data);
        if ($totalCost <= 0) {
            return back()->withErrors(['amount' => __('يرجى إدخال مبلغ أو سعر تحليل صحيح أكبر من صفر.')])->withInput();
        }

        $mode = 'full';
        $splitVal = 0.0;
        $employeeTotal = $totalCost;
        $companyTotal = 0.0;

        if ($data['type'] === 'lab_test') {
            $mode = $data['deduction_mode'] ?? 'full';
            $splitVal = max(0.0, (float) ($data['split_value'] ?? 0));
            if ($mode === 'percentage') {
                $splitVal = min(100.0, $splitVal);
            }

            $overrideRaw = $data['emp_deduction_total'] ?? null;
            if ($overrideRaw !== null && $overrideRaw !== '' && is_numeric($overrideRaw)) {
                $employeeTotal = min($totalCost, max(0.0, round((float) $overrideRaw, 2)));
                $companyTotal = round(max(0.0, $totalCost - $employeeTotal), 2);
            } else {
                $calc = HrEmployeeMobileLine::computeSplit($mode, $splitVal, $totalCost);
                $employeeTotal = $calc['employee_deduction'];
                $companyTotal = $calc['company_share'];
            }
        }

        $installments = $employeeTotal > 0
            ? min(36, max(1, (int) ($data['installments_count'] ?? 1)))
            : 1;

        [$customEmpParts, $validationError] = $this->parseCustomInstallments(
            (array) ($data['installment_amounts'] ?? []),
            $installments,
            $employeeTotal
        );
        if ($validationError !== null) {
            return back()->withErrors(['installment_amounts' => $validationError])->withInput();
        }

        $hasSplitCols = Schema::hasColumn('hr_advances', 'company_share')
            && Schema::hasColumn('hr_advances', 'total_cost')
            && Schema::hasColumn('hr_advances', 'deduction_mode');

        if ($installments === 1) {
            $payload = [
                'employee_id'   => $data['employee_id'],
                'request_date'  => $data['request_date'],
                'payroll_month' => $data['payroll_month'],
                'type'          => $data['type'],
                'amount'        => $employeeTotal,
                'reason'        => $resolvedReason !== '' ? mb_substr($resolvedReason, 0, 255) : null,
                'partner_name'  => filled($data['partner_name'] ?? null) ? trim($data['partner_name']) : null,
                'reference_no'  => filled($data['reference_no'] ?? null) ? trim($data['reference_no']) : null,
            ];

            if ($hasSplitCols) {
                $payload['total_cost'] = $totalCost;
                $payload['company_share'] = $companyTotal;
                $payload['deduction_mode'] = $mode;
                $payload['split_value'] = $splitVal;
            }

            $advance->update($payload);
            ActivityLog::record('hr_advance_saved', $advance, ['name' => $advance->employee?->name]);

            return back()->with('success', __('تم تحديث الحركة بنجاح'));
        }

        $cleanBaseReason = $this->stripInstallmentSuffix($resolvedReason);
        $baseEmpPart = round($employeeTotal / $installments, 2);
        $baseCompPart = round($companyTotal / $installments, 2);
        $baseCostPart = round($totalCost / $installments, 2);
        $startMonth = Carbon::createFromFormat('Y-m', $data['payroll_month'])->startOfMonth();
        $groupCode = $advance->installment_group ?: strtoupper(Str::random(10));

        DB::transaction(function () use (
            $advance,
            $data,
            $cleanBaseReason,
            $installments,
            $totalCost,
            $employeeTotal,
            $companyTotal,
            $customEmpParts,
            $baseEmpPart,
            $baseCompPart,
            $baseCostPart,
            $mode,
            $splitVal,
            $startMonth,
            $groupCode,
            $hasSplitCols,
            $request
        ) {
            $accEmp = 0.0;
            $accComp = 0.0;
            $accCost = 0.0;

            for ($i = 1; $i <= $installments; $i++) {
                if ($customEmpParts !== null) {
                    $partEmp = $customEmpParts[$i - 1];
                    $partComp = $i === $installments
                        ? round(max(0.0, $companyTotal - $accComp), 2)
                        : ($employeeTotal > 0 ? round($companyTotal * ($partEmp / $employeeTotal), 2) : $baseCompPart);
                    $partCost = round($partEmp + $partComp, 2);
                } else {
                    $partEmp = $i === $installments ? round($employeeTotal - $accEmp, 2) : $baseEmpPart;
                    $partComp = $i === $installments ? round($companyTotal - $accComp, 2) : $baseCompPart;
                    $partCost = $i === $installments ? round($totalCost - $accCost, 2) : $baseCostPart;
                }

                $accEmp += $partEmp;
                $accComp += $partComp;
                $accCost += $partCost;

                $targetMonth = (clone $startMonth)->addMonths($i - 1)->format('Y-m');
                $suffix = __('قسط') . ' ' . $i . '/' . $installments;
                $reasonText = $cleanBaseReason !== '' ? ($cleanBaseReason . ' — ' . $suffix) : $suffix;

                $payload = [
                    'employee_id'       => $data['employee_id'],
                    'request_date'      => $data['request_date'],
                    'payroll_month'     => $targetMonth,
                    'type'              => $data['type'],
                    'amount'            => $partEmp,
                    'reason'            => mb_substr($reasonText, 0, 255),
                    'partner_name'      => filled($data['partner_name'] ?? null) ? trim($data['partner_name']) : null,
                    'reference_no'      => filled($data['reference_no'] ?? null) ? trim($data['reference_no']) : null,
                    'installment_group' => $groupCode,
                ];

                if ($hasSplitCols) {
                    $payload['total_cost'] = $partCost;
                    $payload['company_share'] = $partComp;
                    $payload['deduction_mode'] = $mode;
                    $payload['split_value'] = $splitVal;
                }

                if ($i === 1) {
                    $advance->update($payload);
                } else {
                    $payload['status'] = 'approved';
                    $payload['created_by'] = $request->user()->id;
                    HrAdvance::create($payload);
                }
            }
        });

        ActivityLog::record('hr_advance_saved', $advance, ['name' => $advance->employee?->name]);

        return back()->with('success', __('تم تقسيط الحركة وحفظها على :count شهور بنجاح', ['count' => $installments]));
    }

    public function destroyAdvance(HrAdvance $advance)
    {
        abort_if($advance->status === 'settled', 422, __('لا يمكن حذف حركة تمت تسويتها في مسير رواتب مدفوع.'));
        $advance->delete();

        return back()->with('success', __('تم حذف الحركة'));
    }

    private function parseCustomInstallments(array $rawCustom, int $installments, float $targetTotal): array
    {
        $rawList = array_values($rawCustom);
        if ($installments < 1 || $targetTotal <= 0 || count($rawList) < $installments) {
            return [null, null];
        }

        $sliced = array_slice($rawList, 0, $installments);
        $allNumeric = collect($sliced)->every(fn ($v) => $v !== null && $v !== '' && is_numeric($v));
        if (!$allNumeric) {
            return [null, null];
        }

        $parsed = array_map(fn ($v) => round(max(0.0, (float) $v), 2), $sliced);
        $customSum = round(array_sum($parsed), 2);
        if (abs($customSum - $targetTotal) > 0.02) {
            return [
                null,
                __(
                    'مجموع مبالغ الأقساط يجب أن يساوي إجمالي المبلغ المخصوم من الموظف (:total)',
                    ['total' => number_format($targetTotal, 2, '.', '')]
                ),
            ];
        }

        if ($customSum !== $targetTotal && $installments > 0) {
            $prefixSum = array_sum(array_slice($parsed, 0, $installments - 1));
            $parsed[$installments - 1] = round(max(0.0, $targetTotal - $prefixSum), 2);
        }

        return [$parsed, null];
    }

    private function stripInstallmentSuffix(string $text): string
    {
        return trim((string) (preg_replace('/\s*—\s*(?:قسط|Installment)\s+\d+\/\d+\s*$/u', '', $text) ?? $text));
    }

    private function resolveAdvanceTotalAndReason(array $data): array
    {
        $manualReason = trim((string) ($data['reason'] ?? ''));

        if (($data['type'] ?? '') === 'lab_test') {
            $names = array_values((array) ($data['lab_test_names'] ?? []));
            $prices = array_values((array) ($data['lab_test_prices'] ?? []));
            $items = [];
            $sum = 0.0;

            $max = max(count($names), count($prices));
            for ($i = 0; $i < $max; $i++) {
                $price = isset($prices[$i]) && is_numeric($prices[$i]) ? round((float) $prices[$i], 2) : 0.0;
                $name = trim((string) ($names[$i] ?? ''));
                if ($price > 0) {
                    $sum += $price;
                    $items[] = [
                        'name'  => $name,
                        'price' => $price,
                    ];
                }
            }

            if (count($items) > 0) {
                $totalCost = round($sum, 2);
                if (count($items) === 1) {
                    $reason = $items[0]['name'] !== '' ? $items[0]['name'] : $manualReason;
                } else {
                    $parts = [];
                    foreach ($items as $idx => $item) {
                        $label = $item['name'] !== '' ? $item['name'] : (__('تحليل') . ' ' . ($idx + 1));
                        $priceStr = fmod($item['price'], 1.0) === 0.0
                            ? number_format($item['price'], 0, '.', '')
                            : number_format($item['price'], 2, '.', '');
                        $parts[] = $label . ' (' . $priceStr . ')';
                    }
                    $reason = implode(' + ', $parts);
                }

                return [$totalCost, $reason];
            }
        }

        return [round((float) ($data['amount'] ?? 0), 2), $manualReason];
    }
}
