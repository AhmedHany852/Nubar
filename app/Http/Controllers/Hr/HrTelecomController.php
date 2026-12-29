<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HrEmployee;
use App\Models\HrEmployeeMobileLine;
use App\Models\HrTelecomBill;
use App\Models\Setting;
use App\Services\UserDirectoryRegistrar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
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
            'installments'      => 'nullable|array',
            'installments.*'    => 'nullable|integer|min:1|max:36',
            'row_notes'         => 'nullable|array',
            'row_notes.*'       => 'nullable|string|max:255',
        ]);

        $lineIds = array_keys($data['amounts']);
        $lines = HrEmployeeMobileLine::whereIn('id', $lineIds)->get()->keyBy('id');
        $empOverrides = $data['emp_deductions'] ?? [];
        $modeOverrides = $data['deduction_modes'] ?? [];
        $splitOverrides = $data['split_values'] ?? [];
        $installmentsMap = $data['installments'] ?? [];
        $rowNotes = $data['row_notes'] ?? [];
        $hasBillCategory = Schema::hasColumn('hr_telecom_bills', 'category');
        $hasGroupCol = Schema::hasColumn('hr_telecom_bills', 'installment_group');
        $startMonth = Carbon::createFromFormat('Y-m', $data['payroll_month'])->startOfMonth();
        $saved = 0;

        DB::transaction(function () use (
            $request,
            $data,
            $lines,
            $empOverrides,
            $modeOverrides,
            $splitOverrides,
            $installmentsMap,
            $rowNotes,
            $category,
            $hasBillCategory,
            $hasGroupCol,
            $startMonth,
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
                $rowInstallments = min(36, max(1, (int) ($installmentsMap[$lineId] ?? 1)));
                $groupCode = $rowInstallments > 1 ? strtoupper(Str::random(10)) : null;
                $baseNote = filled($rowNotes[$lineId] ?? null) ? $this->stripInstallmentSuffix((string) $rowNotes[$lineId]) : '';

                $empTotal = (float) $calc['employee_deduction'];
                $compTotal = (float) $calc['company_share'];
                $baseEmpPart = round($empTotal / $rowInstallments, 2);
                $baseCompPart = round($compTotal / $rowInstallments, 2);
                $accEmp = 0.0;
                $accComp = 0.0;

                for ($i = 1; $i <= $rowInstallments; $i++) {
                    $partEmp = $i === $rowInstallments ? round(max(0.0, $empTotal - $accEmp), 2) : $baseEmpPart;
                    $partComp = $i === $rowInstallments ? round(max(0.0, $compTotal - $accComp), 2) : $baseCompPart;
                    $accEmp += $partEmp;
                    $accComp += $partComp;

                    $noteText = $baseNote;
                    if ($rowInstallments > 1) {
                        $suffix = __('قسط') . ' ' . $i . '/' . $rowInstallments;
                        $noteText = $noteText !== '' ? ($noteText . ' — ' . $suffix) : $suffix;
                    }

                    $payload = [
                        'employee_id'        => $line->employee_id,
                        'mobile_line_id'     => $line->id,
                        'mobile_number'      => $line->mobile_number,
                        'carrier'            => $line->carrier,
                        'payroll_month'      => (clone $startMonth)->addMonths($i - 1)->format('Y-m'),
                        'bill_date'          => $data['bill_date'],
                        'invoice_number'     => filled($data['invoice_number'] ?? null) ? trim($data['invoice_number']) : null,
                        'bill_amount'        => round($partEmp + $partComp, 2),
                        'company_share'      => $partComp,
                        'employee_deduction' => $partEmp,
                        'status'             => 'approved',
                        'notes'              => $noteText !== '' ? mb_substr($noteText, 0, 255) : null,
                        'created_by'         => $request->user()->id,
                    ];
                    if ($hasBillCategory) {
                        $payload['category'] = $lineCat;
                    }
                    if ($hasGroupCol && $groupCode !== null) {
                        $payload['installment_group'] = $groupCode;
                    }

                    HrTelecomBill::create($payload);
                }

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
            'employee_id'           => 'required|exists:hr_employees,id',
            'mobile_number'         => 'required|string|max:30',
            'carrier'               => 'required|in:etisalat,vodafone,orange,we,total,other',
            'deduction_mode'        => 'nullable|in:company,full,excess,fixed_employee,percentage',
            'payroll_month'         => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'bill_date'             => 'required|date',
            'invoice_number'        => 'nullable|string|max:80',
            'bill_amount'           => 'required|numeric|min:0.01|max:9999999.99',
            'company_share'         => 'nullable|numeric|min:0|max:9999999.99',
            'split_value'           => 'nullable|numeric|min:0|max:9999999.99',
            'emp_deduction_total'   => 'nullable|numeric|min:0|max:9999999.99',
            'installments_count'    => 'nullable|integer|min:1|max:36',
            'installment_amounts'   => 'nullable|array|max:36',
            'installment_amounts.*' => 'nullable|numeric|min:0|max:9999999.99',
            'notes'                 => 'nullable|string|max:255',
        ]);

        $number = $this->normalizeIdentifier($data['mobile_number'], $category);
        $line = HrEmployeeMobileLine::where('mobile_number', $number)->first();
        $billAmount = round((float) $data['bill_amount'], 2);
        [$companyShare, $empDeduction] = $this->resolveBillSplit($data, $billAmount);

        $installments = min(36, max(1, (int) ($data['installments_count'] ?? 1)));
        $targetTotal = $empDeduction > 0 ? $empDeduction : $billAmount;
        [$customParts, $validationError] = $this->parseCustomInstallments(
            (array) ($data['installment_amounts'] ?? []),
            $installments,
            $targetTotal
        );
        if ($validationError !== null) {
            return back()->withErrors(['installment_amounts' => $validationError])->withInput();
        }

        $this->saveBillInstallments(
            null,
            $request->user()->id,
            $data,
            $category,
            $line,
            $number,
            $billAmount,
            $companyShare,
            $empDeduction,
            $installments,
            $customParts
        );

        ActivityLog::record($category === 'total_card' ? 'hr_total_card_saved' : 'hr_telecom_saved', null, [
            'name' => $number,
        ]);

        $route = $category === 'total_card' ? 'hr.total_cards.index' : 'hr.telecom.index';
        if ($installments > 1) {
            $msg = __('تم تقسيط وحفظ الفاتورة / الشحنة على :count شهور بنجاح', ['count' => $installments]);
        } else {
            $msg = $category === 'total_card'
                ? __('تم تسجيل شحنة كارت توتال بنجاح')
                : __('تم تسجيل فاتورة الخط بنجاح');
        }

        return redirect()->route($route, ['payroll_month' => $data['payroll_month']])
            ->with('success', $msg);
    }

    public function importCsv(Request $request, UserDirectoryRegistrar $userRegistrar)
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
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1256, ISO-8859-1');
        }
        $rows = preg_split('/\r\n|\r|\n/', trim($raw));

        $hasCatCol = Schema::hasColumn('hr_employee_mobile_lines', 'category');
        $hasBillCat = Schema::hasColumn('hr_telecom_bills', 'category');

        $lines = HrEmployeeMobileLine::query()
            ->when($hasCatCol, fn ($q) => $q->where('category', $category))
            ->get()
            ->keyBy(fn ($l) => $this->normalizeIdentifier($l->mobile_number, $l->category ?? $category));

        $hr = Setting::hrConfig();
        $defaultMode = $category === 'total_card'
            ? ($hr['total_default_mode'] ?? 'company')
            : ($hr['telecom_default_mode'] ?? 'company');

        $digitMap = [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '٫' => '.', '٬' => '', '،' => '',
        ];

        $matched = 0;
        $autoCreatedLines = 0;
        $userCache = [];

        DB::transaction(function () use ($rows, $lines, $data, $request, $category, $hasCatCol, $hasBillCat, $defaultMode, $digitMap, $userRegistrar, &$userCache, &$matched, &$autoCreatedLines) {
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

                $numRaw = trim(strtr((string) $cols[0], $digitMap));
                $amtRaw = str_replace([',', ' '], '', trim(strtr((string) $cols[1], $digitMap)));
                if ($numRaw === '' || !is_numeric($amtRaw)) {
                    continue;
                }

                $amount = round((float) $amtRaw, 2);
                if ($amount <= 0) {
                    continue;
                }

                $normalized = $this->normalizeIdentifier($numRaw, $category);
                $line = $lines->get($normalized);

                if (!$line) {
                    $empInput = trim((string) ($cols[2] ?? ''));
                    $carrierInput = mb_strtolower(trim((string) ($cols[3] ?? '')), 'UTF-8');
                    $notesInput = trim((string) ($cols[4] ?? '')) ?: null;

                    $empName = $empInput !== ''
                        ? $empInput
                        : (($category === 'total_card' ? __('كارت') : __('خط')) . ' ' . $normalized);

                    $employee = HrEmployee::withTrashed()
                        ->where('employee_code', $empName)
                        ->orWhereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($empName, 'UTF-8')])
                        ->first();

                    if ($employee && $employee->trashed()) {
                        $employee->restore();
                    }

                    $linkedUser = $empInput !== '' ? $userRegistrar->ensureByName($empInput, $userCache) : null;

                    if (!$employee) {
                        $nextCode = 'EMP-' . str_pad((string) ((int) HrEmployee::withTrashed()->max('id') + 1), 4, '0', STR_PAD_LEFT);
                        $employee = HrEmployee::create([
                            'user_id'       => $linkedUser?->id,
                            'employee_code' => $nextCode,
                            'name'          => mb_substr($empName, 0, 180),
                            'job_title'     => __('موظف'),
                            'hire_date'     => now()->toDateString(),
                            'contract_type' => 'full_time',
                            'status'        => 'active',
                            'created_by'    => $request->user()->id,
                        ]);
                    } elseif ($linkedUser && !$employee->user_id) {
                        $employee->update(['user_id' => $linkedUser->id]);
                    }

                    $carrier = in_array($carrierInput, ['etisalat', 'vodafone', 'orange', 'we', 'total', 'other'], true)
                        ? $carrierInput
                        : ($category === 'total_card' ? 'total' : 'other');

                    $linePayload = [
                        'employee_id'    => $employee->id,
                        'mobile_number'  => $normalized,
                        'carrier'        => $carrier,
                        'deduction_mode' => $defaultMode,
                        'plan_limit'     => 0,
                        'is_active'      => true,
                        'notes'          => $notesInput ? mb_substr($notesInput, 0, 255) : null,
                        'created_by'     => $request->user()->id,
                    ];
                    if ($hasCatCol) {
                        $linePayload['category'] = $category;
                    }

                    $line = HrEmployeeMobileLine::create($linePayload);
                    $lines->put($normalized, $line);
                    $autoCreatedLines++;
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

        if ($autoCreatedLines > 0) {
            $msg .= ' · ' . __('تم تسجيل :count رقم جديد تلقائياً', ['count' => $autoCreatedLines]);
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
            'employee_id'           => 'required|exists:hr_employees,id',
            'mobile_number'         => 'required|string|max:30',
            'carrier'               => 'required|in:etisalat,vodafone,orange,we,total,other',
            'deduction_mode'        => 'nullable|in:company,full,excess,fixed_employee,percentage',
            'payroll_month'         => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'bill_date'             => 'required|date',
            'invoice_number'        => 'nullable|string|max:80',
            'bill_amount'           => 'required|numeric|min:0.01|max:9999999.99',
            'company_share'         => 'nullable|numeric|min:0|max:9999999.99',
            'split_value'           => 'nullable|numeric|min:0|max:9999999.99',
            'emp_deduction_total'   => 'nullable|numeric|min:0|max:9999999.99',
            'installments_count'    => 'nullable|integer|min:1|max:36',
            'installment_amounts'   => 'nullable|array|max:36',
            'installment_amounts.*' => 'nullable|numeric|min:0|max:9999999.99',
            'notes'                 => 'nullable|string|max:255',
        ]);

        $number = $this->normalizeIdentifier($data['mobile_number'], $category);
        $line = HrEmployeeMobileLine::where('mobile_number', $number)->first();
        $billAmount = round((float) $data['bill_amount'], 2);
        [$companyShare, $empDeduction] = $this->resolveBillSplit($data, $billAmount);

        $installments = min(36, max(1, (int) ($data['installments_count'] ?? 1)));
        $targetTotal = $empDeduction > 0 ? $empDeduction : $billAmount;
        [$customParts, $validationError] = $this->parseCustomInstallments(
            (array) ($data['installment_amounts'] ?? []),
            $installments,
            $targetTotal
        );
        if ($validationError !== null) {
            return back()->withErrors(['installment_amounts' => $validationError])->withInput();
        }

        $this->saveBillInstallments(
            $bill,
            $request->user()->id,
            $data,
            $category,
            $line,
            $number,
            $billAmount,
            $companyShare,
            $empDeduction,
            $installments,
            $customParts
        );

        ActivityLog::record($category === 'total_card' ? 'hr_total_card_saved' : 'hr_telecom_saved', null, [
            'name' => $number,
        ]);

        $route = $category === 'total_card' ? 'hr.total_cards.index' : 'hr.telecom.index';
        $msg = $installments > 1
            ? __('تم تقسيط وحفظ الفاتورة / الشحنة على :count شهور بنجاح', ['count' => $installments])
            : __('تم تحديث بيانات التجديد بنجاح');

        return redirect()->route($route, ['payroll_month' => $data['payroll_month']])
            ->with('success', $msg);
    }

    public function destroyBill(HrTelecomBill $bill)
    {
        abort_if($bill->status === 'settled', 422, __('لا يمكن حذف فاتورة تمت تسويتها في مسير رواتب مدفوع.'));
        $bill->delete();

        return back()->with('success', __('تم حذف السجل'));
    }

    private function resolveBillSplit(array $data, float $billAmount): array
    {
        $mode = $data['deduction_mode'] ?? 'full';
        $splitVal = max(0.0, (float) ($data['split_value'] ?? 0));
        $overrideRaw = $data['emp_deduction_total'] ?? null;

        if ($mode === 'company') {
            return [$billAmount, 0.0];
        }
        if ($overrideRaw !== null && $overrideRaw !== '' && is_numeric($overrideRaw)) {
            $empDeduction = min($billAmount, max(0.0, round((float) $overrideRaw, 2)));
            return [round(max(0, $billAmount - $empDeduction), 2), $empDeduction];
        }
        if ($mode === 'percentage') {
            $pct = min(100.0, $splitVal);
            $empDeduction = round($billAmount * ($pct / 100.0), 2);
            return [round(max(0, $billAmount - $empDeduction), 2), $empDeduction];
        }
        if ($mode === 'fixed_employee') {
            $empDeduction = min($billAmount, round($splitVal, 2));
            return [round(max(0, $billAmount - $empDeduction), 2), $empDeduction];
        }
        if ($mode === 'excess') {
            $cap = $splitVal > 0 ? $splitVal : (float) ($data['company_share'] ?? 0);
            $companyShare = min($billAmount, round($cap, 2));
            return [$companyShare, round(max(0, $billAmount - $companyShare), 2)];
        }

        $companyShare = min($billAmount, round((float) ($data['company_share'] ?? 0), 2));
        return [$companyShare, round(max(0, $billAmount - $companyShare), 2)];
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
                    'مجموع مبالغ الأقساط يجب أن يساوي المبلغ الإجمالي (:total)',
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

    private function saveBillInstallments(
        ?HrTelecomBill $existingBill,
        int $userId,
        array $data,
        string $category,
        ?HrEmployeeMobileLine $line,
        string $number,
        float $billAmount,
        float $companyShare,
        float $empDeduction,
        int $installments,
        ?array $customParts
    ): void {
        $hasBillCat = Schema::hasColumn('hr_telecom_bills', 'category');
        $hasGroupCol = Schema::hasColumn('hr_telecom_bills', 'installment_group');
        $rawNotes = filled($data['notes'] ?? null) ? trim((string) $data['notes']) : '';

        if ($installments <= 1) {
            $payload = [
                'employee_id'        => $data['employee_id'],
                'mobile_line_id'     => $line?->id ?? $existingBill?->mobile_line_id,
                'mobile_number'      => $number,
                'carrier'            => $data['carrier'],
                'payroll_month'      => $data['payroll_month'],
                'bill_date'          => $data['bill_date'],
                'invoice_number'     => filled($data['invoice_number'] ?? null) ? trim($data['invoice_number']) : null,
                'bill_amount'        => $billAmount,
                'company_share'      => $companyShare,
                'employee_deduction' => $empDeduction,
                'notes'              => $rawNotes !== '' ? $rawNotes : null,
            ];
            if ($hasBillCat) {
                $payload['category'] = $line?->category ?? $category;
            }
            if ($existingBill) {
                $existingBill->update($payload);
            } else {
                $payload['status'] = 'approved';
                $payload['created_by'] = $userId;
                HrTelecomBill::create($payload);
            }
            return;
        }

        $cleanNote = $this->stripInstallmentSuffix($rawNotes);
        $startMonth = Carbon::createFromFormat('Y-m', $data['payroll_month'])->startOfMonth();
        $groupCode = ($existingBill?->installment_group) ?: strtoupper(Str::random(10));
        $baseEmp = round($empDeduction / $installments, 2);
        $baseComp = round($companyShare / $installments, 2);

        DB::transaction(function () use (
            $existingBill,
            $userId,
            $data,
            $category,
            $line,
            $number,
            $companyShare,
            $empDeduction,
            $installments,
            $customParts,
            $hasBillCat,
            $hasGroupCol,
            $cleanNote,
            $startMonth,
            $groupCode,
            $baseEmp,
            $baseComp
        ) {
            $accEmp = 0.0;
            $accComp = 0.0;

            for ($i = 1; $i <= $installments; $i++) {
                if ($customParts !== null) {
                    if ($empDeduction > 0) {
                        $partEmp = $customParts[$i - 1];
                        $partComp = $i === $installments
                            ? round(max(0.0, $companyShare - $accComp), 2)
                            : round($companyShare * ($partEmp / $empDeduction), 2);
                    } else {
                        $partEmp = 0.0;
                        $partComp = $customParts[$i - 1];
                    }
                } else {
                    $partEmp = $i === $installments ? round(max(0.0, $empDeduction - $accEmp), 2) : $baseEmp;
                    $partComp = $i === $installments ? round(max(0.0, $companyShare - $accComp), 2) : $baseComp;
                }

                $accEmp += $partEmp;
                $accComp += $partComp;

                $suffix = __('قسط') . ' ' . $i . '/' . $installments;
                $noteText = $cleanNote !== '' ? ($cleanNote . ' — ' . $suffix) : $suffix;

                $payload = [
                    'employee_id'        => $data['employee_id'],
                    'mobile_line_id'     => $line?->id ?? $existingBill?->mobile_line_id,
                    'mobile_number'      => $number,
                    'carrier'            => $data['carrier'],
                    'payroll_month'      => (clone $startMonth)->addMonths($i - 1)->format('Y-m'),
                    'bill_date'          => $data['bill_date'],
                    'invoice_number'     => filled($data['invoice_number'] ?? null) ? trim($data['invoice_number']) : null,
                    'bill_amount'        => round($partEmp + $partComp, 2),
                    'company_share'      => $partComp,
                    'employee_deduction' => $partEmp,
                    'notes'              => mb_substr($noteText, 0, 255),
                ];
                if ($hasBillCat) {
                    $payload['category'] = $line?->category ?? $category;
                }
                if ($hasGroupCol) {
                    $payload['installment_group'] = $groupCode;
                }

                if ($i === 1 && $existingBill) {
                    $existingBill->update($payload);
                } else {
                    $payload['status'] = 'approved';
                    $payload['created_by'] = $userId;
                    HrTelecomBill::create($payload);
                }
            }
        });
    }

    private function stripInstallmentSuffix(string $text): string
    {
        return trim((string) (preg_replace('/\s*—\s*(?:قسط|Installment)\s+\d+\/\d+\s*$/u', '', $text) ?? $text));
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
