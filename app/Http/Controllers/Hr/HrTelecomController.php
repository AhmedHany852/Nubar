<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HrEmployee;
use App\Models\HrEmployeeMobileLine;
use App\Models\HrTelecomBill;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class HrTelecomController extends Controller
{
    public function index(Request $request, ?string $category = null)
    {
        $category = $this->resolveCategory($category ?? $request->query('category', 'telecom'));
        $isTotal = $category === 'total_card';
        $hasCategoryCol = Schema::hasColumn('hr_employee_mobile_lines', 'category');

        $month = $request->query('payroll_month', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', (string) $month)) {
            $month = now()->format('Y-m');
        }

        $employees = HrEmployee::with('department')
            ->whereIn('status', ['active', 'on_leave'])
            ->orderBy('name')
            ->get();

        $allEmployees = HrEmployee::with('department')->orderBy('name')->get();

        $lines = HrEmployeeMobileLine::with('employee.department')
            ->when($hasCategoryCol, fn ($q) => $q->where('category', $category))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->query('employee_id')))
            ->when($request->filled('carrier'), fn ($q) => $q->where('carrier', $request->query('carrier')))
            ->when($request->filled('deduction_mode'), fn ($q) => $q->where('deduction_mode', $request->query('deduction_mode')))
            ->orderByDesc('is_active')
            ->orderBy('employee_id')
            ->orderBy('mobile_number')
            ->get();

        $existingBillsByLine = HrTelecomBill::where('payroll_month', $month)
            ->when($hasCategoryCol, fn ($q) => $q->where('category', $category))
            ->whereNotNull('mobile_line_id')
            ->latest('bill_date')
            ->latest('id')
            ->get()
            ->groupBy('mobile_line_id');

        $bills = HrTelecomBill::with(['employee.department', 'mobileLine'])
            ->where('payroll_month', $month)
            ->when($hasCategoryCol, fn ($q) => $q->where('category', $category))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->query('employee_id')))
            ->when($request->filled('carrier'), fn ($q) => $q->where('carrier', $request->query('carrier')))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        $monthBillsAll = HrTelecomBill::where('payroll_month', $month)
            ->when($hasCategoryCol, fn ($q) => $q->where('category', $category))
            ->get();

        $summary = [
            'active_lines'       => HrEmployeeMobileLine::where('is_active', true)
                ->when($hasCategoryCol, fn ($q) => $q->where('category', $category))
                ->count(),
            'total_bills'        => round((float) $monthBillsAll->sum('bill_amount'), 2),
            'company_share'      => round((float) $monthBillsAll->sum('company_share'), 2),
            'employee_deduction' => round((float) $monthBillsAll->sum('employee_deduction'), 2),
        ];

        $hrConfig = Setting::hrConfig();
        $carrierOptions = $isTotal ? HrEmployeeMobileLine::FUEL_PROVIDERS : HrEmployeeMobileLine::TELECOM_CARRIERS;

        return view('hr.telecom.index', compact(
            'category',
            'isTotal',
            'carrierOptions',
            'month',
            'employees',
            'allEmployees',
            'lines',
            'existingBillsByLine',
            'bills',
            'summary',
            'hrConfig'
        ));
    }

    public function storeLine(Request $request)
    {
        $category = $this->resolveCategory($request->input('category', 'telecom'));
        $number = $this->normalizeIdentifier((string) $request->input('mobile_number'), $category);
        $request->merge(['mobile_number' => $number, 'category' => $category]);

        $data = $request->validate([
            'category'       => 'required|in:telecom,total_card',
            'employee_id'    => 'required|exists:hr_employees,id',
            'mobile_number'  => ['required', 'string', 'max:30', Rule::unique('hr_employee_mobile_lines', 'mobile_number')],
            'carrier'        => 'required|in:etisalat,vodafone,orange,we,total,other',
            'deduction_mode' => 'required|in:company,full,excess,fixed_employee,percentage',
            'plan_limit'     => 'nullable|numeric|min:0|max:9999999.99',
            'notes'          => 'nullable|string|max:255',
        ]);

        $limitVal = in_array($data['deduction_mode'], ['excess', 'fixed_employee', 'percentage'], true)
            ? (float) ($data['plan_limit'] ?? 0)
            : 0.0;
        if ($data['deduction_mode'] === 'percentage') {
            $limitVal = min(100.0, max(0.0, $limitVal));
        }

        $payload = [
            'employee_id'    => $data['employee_id'],
            'mobile_number'  => $data['mobile_number'],
            'carrier'        => $data['carrier'],
            'deduction_mode' => $data['deduction_mode'],
            'plan_limit'     => $limitVal,
            'is_active'      => true,
            'notes'          => $data['notes'] ?? null,
            'created_by'     => $request->user()->id,
        ];
        if (Schema::hasColumn('hr_employee_mobile_lines', 'category')) {
            $payload['category'] = $category;
        }

        $line = HrEmployeeMobileLine::create($payload);

        ActivityLog::record($category === 'total_card' ? 'hr_total_card_saved' : 'hr_mobile_line_saved', null, [
            'name' => $line->mobile_number,
        ]);

        $msg = $category === 'total_card'
            ? __('تم تسجيل كارت توتال للموظف بنجاح')
            : __('تم تسجيل خط الموبيل للموظف بنجاح');

        return back()->with('success', $msg);
    }

    public function updateLine(Request $request, HrEmployeeMobileLine $line)
    {
        $category = $this->resolveCategory($request->input('category', $line->category ?? 'telecom'));
        $number = $this->normalizeIdentifier((string) $request->input('mobile_number'), $category);
        $request->merge(['mobile_number' => $number, 'category' => $category]);

        $data = $request->validate([
            'category'       => 'required|in:telecom,total_card',
            'employee_id'    => 'required|exists:hr_employees,id',
            'mobile_number'  => ['required', 'string', 'max:30', Rule::unique('hr_employee_mobile_lines', 'mobile_number')->ignore($line->id)],
            'carrier'        => 'required|in:etisalat,vodafone,orange,we,total,other',
            'deduction_mode' => 'required|in:company,full,excess,fixed_employee,percentage',
            'plan_limit'     => 'nullable|numeric|min:0|max:9999999.99',
            'is_active'      => 'nullable|boolean',
            'notes'          => 'nullable|string|max:255',
        ]);

        $limitVal = in_array($data['deduction_mode'], ['excess', 'fixed_employee', 'percentage'], true)
            ? (float) ($data['plan_limit'] ?? 0)
            : 0.0;
        if ($data['deduction_mode'] === 'percentage') {
            $limitVal = min(100.0, max(0.0, $limitVal));
        }

        $payload = [
            'employee_id'    => $data['employee_id'],
            'mobile_number'  => $data['mobile_number'],
            'carrier'        => $data['carrier'],
            'deduction_mode' => $data['deduction_mode'],
            'plan_limit'     => $limitVal,
            'is_active'      => $request->boolean('is_active', true),
            'notes'          => $data['notes'] ?? null,
        ];
        if (Schema::hasColumn('hr_employee_mobile_lines', 'category')) {
            $payload['category'] = $category;
        }

        $line->update($payload);

        ActivityLog::record($category === 'total_card' ? 'hr_total_card_saved' : 'hr_mobile_line_saved', null, [
            'name' => $line->mobile_number,
        ]);

        $msg = $category === 'total_card'
            ? __('تم تحديث بيانات كارت توتال')
            : __('تم تحديث بيانات خط الموبيل');

        return back()->with('success', $msg);
    }

    public function destroyLine(HrEmployeeMobileLine $line)
    {
        $isTotal = ($line->category ?? 'telecom') === 'total_card';
        $line->delete();

        return back()->with('success', $isTotal ? __('تم حذف كارت توتال') : __('تم حذف خط الموبيل'));
    }

    public function storeBulkBills(Request $request)
    {
        $category = $this->resolveCategory($request->input('category', 'telecom'));
        $data = $request->validate([
            'payroll_month'     => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'bill_date'         => 'required|date',
            'invoice_number'    => 'nullable|string|max:80',
            'amounts'           => 'required|array',
            'amounts.*'         => 'nullable|numeric|min:0|max:9999999.99',
            'deduction_modes'   => 'nullable|array',
            'deduction_modes.*' => 'nullable|in:company,full,excess,fixed_employee,percentage',
            'split_values'      => 'nullable|array',
            'split_values.*'    => 'nullable|numeric|min:0|max:9999999.99',
            'emp_deductions'    => 'nullable|array',
            'emp_deductions.*'  => 'nullable|numeric|min:0|max:9999999.99',
            'row_notes'         => 'nullable|array',
            'row_notes.*'       => 'nullable|string|max:255',
        ]);

        $lineIds = array_keys($data['amounts']);
        $lines = HrEmployeeMobileLine::whereIn('id', $lineIds)->get()->keyBy('id');
        $empOverrides = $data['emp_deductions'] ?? [];
        $modeOverrides = $data['deduction_modes'] ?? [];
        $splitOverrides = $data['split_values'] ?? [];
        $rowNotes = $data['row_notes'] ?? [];
        $hasBillCategory = Schema::hasColumn('hr_telecom_bills', 'category');
        $saved = 0;

        DB::transaction(function () use (
            $request,
            $data,
            $lines,
            $empOverrides,
            $modeOverrides,
            $splitOverrides,
            $rowNotes,
            $category,
            $hasBillCategory,
            &$saved
        ) {
            foreach ($data['amounts'] as $lineId => $rawAmount) {
                if ($rawAmount === null || $rawAmount === '' || (float) $rawAmount <= 0) {
                    continue;
                }
                $line = $lines->get((int) $lineId);
                if (!$line) {
                    continue;
                }

                $amount = round((float) $rawAmount, 2);
                $rowMode = $modeOverrides[$lineId] ?? $line->deduction_mode ?? 'full';
                $rowSplit = isset($splitOverrides[$lineId]) && $splitOverrides[$lineId] !== '' && is_numeric($splitOverrides[$lineId])
                    ? max(0.0, (float) $splitOverrides[$lineId])
                    : (float) ($line->plan_limit ?? 0);
                if ($rowMode === 'percentage') {
                    $rowSplit = min(100.0, $rowSplit);
                }

                $override = $empOverrides[$lineId] ?? null;
                if ($rowMode === 'company') {
                    $calc = [
                        'employee_deduction' => 0.0,
                        'company_share'      => $amount,
                    ];
                } elseif ($override !== null && $override !== '' && is_numeric($override)) {
                    $empDed = min($amount, max(0.0, round((float) $override, 2)));
                    $calc = [
                        'employee_deduction' => $empDed,
                        'company_share'      => round(max(0.0, $amount - $empDed), 2),
                    ];
                } else {
                    $calc = HrEmployeeMobileLine::computeSplit($rowMode, $rowSplit, $amount);
                }
                $lineCat = $line->category ?? $category;

                $payload = [
                    'employee_id'        => $line->employee_id,
                    'mobile_line_id'     => $line->id,
                    'mobile_number'      => $line->mobile_number,
                    'carrier'            => $line->carrier,
                    'payroll_month'      => $data['payroll_month'],
                    'bill_date'          => $data['bill_date'],
                    'invoice_number'     => filled($data['invoice_number'] ?? null) ? trim($data['invoice_number']) : null,
                    'bill_amount'        => $amount,
                    'company_share'      => $calc['company_share'],
                    'employee_deduction' => $calc['employee_deduction'],
                    'status'             => 'approved',
                    'notes'              => filled($rowNotes[$lineId] ?? null) ? trim((string) $rowNotes[$lineId]) : null,
                    'created_by'         => $request->user()->id,
                ];
                if ($hasBillCategory) {
                    $payload['category'] = $lineCat;
                }

                HrTelecomBill::create($payload);
                $saved++;
            }
        });

        if ($saved > 0) {
            ActivityLog::record($category === 'total_card' ? 'hr_total_card_saved' : 'hr_telecom_saved', null, [
                'name' => $data['payroll_month'] . ' (' . $saved . ')',
            ]);
        }

        $route = $category === 'total_card' ? 'hr.total_cards.index' : 'hr.telecom.index';
        $msg = $category === 'total_card'
            ? __('تم تسجيل شحنات كروت توتال بنجاح')
            : __('تم تسجيل تجديدات وفواتير الاتصالات بنجاح');

        return redirect()->route($route, ['payroll_month' => $data['payroll_month']])
            ->with('success', $msg . ' (' . $saved . ')');
    }

    public function storeSingleBill(Request $request)
    {
        $category = $this->resolveCategory($request->input('category', 'telecom'));
        $data = $request->validate([
            'employee_id'         => 'required|exists:hr_employees,id',
            'mobile_number'       => 'required|string|max:30',
            'carrier'             => 'required|in:etisalat,vodafone,orange,we,total,other',
            'deduction_mode'      => 'nullable|in:company,full,excess,fixed_employee,percentage',
            'payroll_month'       => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'bill_date'           => 'required|date',
            'invoice_number'      => 'nullable|string|max:80',
            'bill_amount'         => 'required|numeric|min:0.01|max:9999999.99',
            'company_share'       => 'nullable|numeric|min:0|max:9999999.99',
            'split_value'         => 'nullable|numeric|min:0|max:9999999.99',
            'emp_deduction_total' => 'nullable|numeric|min:0|max:9999999.99',
            'notes'               => 'nullable|string|max:255',
        ]);

        $number = $this->normalizeIdentifier($data['mobile_number'], $category);
        $line = HrEmployeeMobileLine::where('mobile_number', $number)->first();
        $billAmount = round((float) $data['bill_amount'], 2);
        $mode = $data['deduction_mode'] ?? 'full';
        $splitVal = max(0.0, (float) ($data['split_value'] ?? 0));
        $overrideRaw = $data['emp_deduction_total'] ?? null;

        if ($mode === 'company') {
            $companyShare = $billAmount;
            $empDeduction = 0.0;
        } elseif ($overrideRaw !== null && $overrideRaw !== '' && is_numeric($overrideRaw)) {
            $empDeduction = min($billAmount, max(0.0, round((float) $overrideRaw, 2)));
            $companyShare = round(max(0, $billAmount - $empDeduction), 2);
        } elseif ($mode === 'percentage') {
            $pct = min(100.0, $splitVal);
            $empDeduction = round($billAmount * ($pct / 100.0), 2);
            $companyShare = round(max(0, $billAmount - $empDeduction), 2);
        } elseif ($mode === 'fixed_employee') {
            $empDeduction = min($billAmount, round($splitVal, 2));
            $companyShare = round(max(0, $billAmount - $empDeduction), 2);
        } elseif ($mode === 'excess') {
            $cap = $splitVal > 0 ? $splitVal : (float) ($data['company_share'] ?? 0);
            $companyShare = min($billAmount, round($cap, 2));
            $empDeduction = round(max(0, $billAmount - $companyShare), 2);
        } else {
            $companyShare = min($billAmount, round((float) ($data['company_share'] ?? 0), 2));
            $empDeduction = round(max(0, $billAmount - $companyShare), 2);
        }

        $payload = [
            'employee_id'        => $data['employee_id'],
            'mobile_line_id'     => $line?->id,
            'mobile_number'      => $number,
            'carrier'            => $data['carrier'],
            'payroll_month'      => $data['payroll_month'],
            'bill_date'          => $data['bill_date'],
            'invoice_number'     => filled($data['invoice_number'] ?? null) ? trim($data['invoice_number']) : null,
            'bill_amount'        => $billAmount,
            'company_share'      => $companyShare,
            'employee_deduction' => $empDeduction,
            'status'             => 'approved',
            'notes'              => $data['notes'] ?? null,
            'created_by'         => $request->user()->id,
        ];
        if (Schema::hasColumn('hr_telecom_bills', 'category')) {
            $payload['category'] = $line?->category ?? $category;
        }

        HrTelecomBill::create($payload);

        ActivityLog::record($category === 'total_card' ? 'hr_total_card_saved' : 'hr_telecom_saved', null, [
            'name' => $number,
        ]);

        $route = $category === 'total_card' ? 'hr.total_cards.index' : 'hr.telecom.index';
        $msg = $category === 'total_card'
            ? __('تم تسجيل شحنة كارت توتال بنجاح')
            : __('تم تسجيل فاتورة الخط بنجاح');

        return redirect()->route($route, ['payroll_month' => $data['payroll_month']])
            ->with('success', $msg);
    }

    public function importCsv(Request $request)
    {
        $category = $this->resolveCategory($request->input('category', 'telecom'));
        $data = $request->validate([
            'csv_file'       => 'required|file|mimes:csv,txt|max:5120',
            'payroll_month'  => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'bill_date'      => 'required|date',
            'invoice_number' => 'nullable|string|max:80',
        ]);

        $raw = file_get_contents($request->file('csv_file')->getRealPath());
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string) $raw);
        $rows = preg_split('/\r\n|\r|\n/', trim($raw));

        $hasCatCol = Schema::hasColumn('hr_employee_mobile_lines', 'category');
        $hasBillCat = Schema::hasColumn('hr_telecom_bills', 'category');

        $lines = HrEmployeeMobileLine::query()
            ->when($hasCatCol, fn ($q) => $q->where('category', $category))
            ->get()
            ->keyBy(fn ($l) => $this->normalizeIdentifier($l->mobile_number, $l->category ?? $category));

        $matched = 0;
        $unmatched = [];

        DB::transaction(function () use ($rows, $lines, $data, $request, $category, $hasBillCat, &$matched, &$unmatched) {
            foreach ($rows as $row) {
                $row = trim($row);
                if ($row === '') {
                    continue;
                }
                $delimiter = str_contains($row, ';') ? ';' : ',';
                $cols = str_getcsv($row, $delimiter);
                if (count($cols) < 2) {
                    continue;
                }

                $numRaw = trim((string) $cols[0]);
                $amtRaw = str_replace([',', ' '], '', trim((string) $cols[1]));
                if (!is_numeric($amtRaw)) {
                    continue;
                }

                $amount = round((float) $amtRaw, 2);
                if ($amount <= 0) {
                    continue;
                }

                $normalized = $this->normalizeIdentifier($numRaw, $category);
                $line = $lines->get($normalized);
                if (!$line) {
                    $unmatched[] = $numRaw;
                    continue;
                }

                $calc = $line->computeDeductions($amount);
                $payload = [
                    'employee_id'        => $line->employee_id,
                    'mobile_line_id'     => $line->id,
                    'mobile_number'      => $line->mobile_number,
                    'carrier'            => $line->carrier,
                    'payroll_month'      => $data['payroll_month'],
                    'bill_date'          => $data['bill_date'],
                    'invoice_number'     => filled($data['invoice_number'] ?? null) ? trim($data['invoice_number']) : null,
                    'bill_amount'        => $amount,
                    'company_share'      => $calc['company_share'],
                    'employee_deduction' => $calc['employee_deduction'],
                    'status'             => 'approved',
                    'created_by'         => $request->user()->id,
                ];
                if ($hasBillCat) {
                    $payload['category'] = $line->category ?? $category;
                }

                HrTelecomBill::create($payload);
                $matched++;
            }
        });

        ActivityLog::record($category === 'total_card' ? 'hr_total_card_saved' : 'hr_telecom_saved', null, [
            'name' => 'CSV ' . $data['payroll_month'] . ' (' . $matched . ')',
        ]);

        $msg = $category === 'total_card'
            ? __('تم استيراد شحنات :count كارت توتال بنجاح', ['count' => $matched])
            : __('تم استيراد فواتير :count خط بنجاح', ['count' => $matched]);

        if (count($unmatched) > 0) {
            $msg .= ' · ' . __('أرقام غير مسجلة') . ': ' . implode(', ', array_slice($unmatched, 0, 8));
        }

        $route = $category === 'total_card' ? 'hr.total_cards.index' : 'hr.telecom.index';

        return redirect()->route($route, ['payroll_month' => $data['payroll_month']])
            ->with('success', $msg);
    }

    public function updateBill(Request $request, HrTelecomBill $bill)
    {
        abort_if($bill->status === 'settled', 422, __('لا يمكن تعديل فاتورة تمت تسويتها في مسير رواتب مدفوع.'));

        $category = $this->resolveCategory($request->input('category', $bill->category ?? 'telecom'));
        $data = $request->validate([
            'employee_id'         => 'required|exists:hr_employees,id',
            'mobile_number'       => 'required|string|max:30',
            'carrier'             => 'required|in:etisalat,vodafone,orange,we,total,other',
            'deduction_mode'      => 'nullable|in:company,full,excess,fixed_employee,percentage',
            'payroll_month'       => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'bill_date'           => 'required|date',
            'invoice_number'      => 'nullable|string|max:80',
            'bill_amount'         => 'required|numeric|min:0.01|max:9999999.99',
            'company_share'       => 'nullable|numeric|min:0|max:9999999.99',
            'split_value'         => 'nullable|numeric|min:0|max:9999999.99',
            'emp_deduction_total' => 'nullable|numeric|min:0|max:9999999.99',
            'notes'               => 'nullable|string|max:255',
        ]);

        $number = $this->normalizeIdentifier($data['mobile_number'], $category);
        $line = HrEmployeeMobileLine::where('mobile_number', $number)->first();
        $billAmount = round((float) $data['bill_amount'], 2);
        $mode = $data['deduction_mode'] ?? 'full';
        $splitVal = max(0.0, (float) ($data['split_value'] ?? 0));
        $overrideRaw = $data['emp_deduction_total'] ?? null;

        if ($mode === 'company') {
            $companyShare = $billAmount;
            $empDeduction = 0.0;
        } elseif ($overrideRaw !== null && $overrideRaw !== '' && is_numeric($overrideRaw)) {
            $empDeduction = min($billAmount, max(0.0, round((float) $overrideRaw, 2)));
            $companyShare = round(max(0, $billAmount - $empDeduction), 2);
        } elseif ($mode === 'percentage') {
            $pct = min(100.0, $splitVal);
            $empDeduction = round($billAmount * ($pct / 100.0), 2);
            $companyShare = round(max(0, $billAmount - $empDeduction), 2);
        } elseif ($mode === 'fixed_employee') {
            $empDeduction = min($billAmount, round($splitVal, 2));
            $companyShare = round(max(0, $billAmount - $empDeduction), 2);
        } elseif ($mode === 'excess') {
            $cap = $splitVal > 0 ? $splitVal : (float) ($data['company_share'] ?? 0);
            $companyShare = min($billAmount, round($cap, 2));
            $empDeduction = round(max(0, $billAmount - $companyShare), 2);
        } else {
            $companyShare = min($billAmount, round((float) ($data['company_share'] ?? 0), 2));
            $empDeduction = round(max(0, $billAmount - $companyShare), 2);
        }

        $payload = [
            'employee_id'        => $data['employee_id'],
            'mobile_line_id'     => $line?->id ?? $bill->mobile_line_id,
            'mobile_number'      => $number,
            'carrier'            => $data['carrier'],
            'payroll_month'      => $data['payroll_month'],
            'bill_date'          => $data['bill_date'],
            'invoice_number'     => filled($data['invoice_number'] ?? null) ? trim($data['invoice_number']) : null,
            'bill_amount'        => $billAmount,
            'company_share'      => $companyShare,
            'employee_deduction' => $empDeduction,
            'notes'              => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
        ];
        if (Schema::hasColumn('hr_telecom_bills', 'category')) {
            $payload['category'] = $line?->category ?? $category;
        }

        $bill->update($payload);

        ActivityLog::record($category === 'total_card' ? 'hr_total_card_saved' : 'hr_telecom_saved', null, [
            'name' => $number,
        ]);

        $route = $category === 'total_card' ? 'hr.total_cards.index' : 'hr.telecom.index';

        return redirect()->route($route, ['payroll_month' => $data['payroll_month']])
            ->with('success', __('تم تحديث بيانات التجديد بنجاح'));
    }

    public function destroyBill(HrTelecomBill $bill)
    {
        abort_if($bill->status === 'settled', 422, __('لا يمكن حذف فاتورة تمت تسويتها في مسير رواتب مدفوع.'));
        $bill->delete();

        return back()->with('success', __('تم حذف السجل'));
    }

    private function resolveCategory(?string $cat): string
    {
        return $cat === 'total_card' ? 'total_card' : 'telecom';
    }

    private function normalizeIdentifier(string $raw, string $category): string
    {
        $trimmed = trim($raw);
        if ($category === 'total_card') {
            return strtoupper(preg_replace('/\s+/', '', $trimmed) ?? $trimmed);
        }

        $digits = preg_replace('/[^\d]/', '', $trimmed) ?? '';
        if (str_starts_with($digits, '0020')) {
            $digits = '0' . substr($digits, 4);
        } elseif (str_starts_with($digits, '20') && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 2);
        } elseif (strlen($digits) === 10 && preg_match('/^1[0125]\d{8}$/', $digits)) {
            $digits = '0' . $digits;
        }

        return $digits ?: $trimmed;
    }
}
