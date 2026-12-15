<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HrDepartment;
use App\Models\HrEmployee;
use App\Models\HrEmployeeMobileLine;
use App\Models\User;
use App\Services\UserDirectoryRegistrar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class HrEmployeeController extends Controller
{
    public function index(Request $request)
    {
        $departments = HrDepartment::withCount('employees')->orderBy('name')->get();

        $hasLinesTable = Schema::hasTable('hr_employee_mobile_lines');

        $employees = HrEmployee::with(['department', 'user'])
            ->when($hasLinesTable, fn ($q) => $q->with('mobileLines'))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->query('department_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes(trim((string) $request->query('q')), '%_\\') . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', $term)
                        ->orWhere('name_en', 'like', $term)
                        ->orWhere('employee_code', 'like', $term)
                        ->orWhere('job_title', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->orderBy('employee_code')
            ->paginate(30)
            ->withQueryString();

        $users = User::activeChoices(60, $employees->pluck('user_id')->filter()->all());

        $hasCatCol = $hasLinesTable && Schema::hasColumn('hr_employee_mobile_lines', 'category');
        $empAgg = HrEmployee::selectRaw("
            COUNT(*) as total_count,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
            COALESCE(SUM(CASE WHEN status = 'active' THEN COALESCE(insured_salary, 0) ELSE 0 END), 0) as insured_total,
            COALESCE(SUM(CASE WHEN status = 'active' THEN (
                CASE WHEN (COALESCE(basic_salary,0) + COALESCE(housing_allowance,0) + COALESCE(transport_allowance,0) + COALESCE(other_allowance,0) - COALESCE(social_insurance,0) - COALESCE(income_tax,0)) > 0
                THEN (COALESCE(basic_salary,0) + COALESCE(housing_allowance,0) + COALESCE(transport_allowance,0) + COALESCE(other_allowance,0) - COALESCE(social_insurance,0) - COALESCE(income_tax,0))
                ELSE 0 END
            ) ELSE 0 END), 0) as monthly_budget
        ")->first();

        $summary = [
            'total'          => (int) ($empAgg->total_count ?? 0),
            'active'         => (int) ($empAgg->active_count ?? 0),
            'departments'    => $departments->count(),
            'monthly_budget' => (float) ($empAgg->monthly_budget ?? 0),
            'insured_total'  => (float) ($empAgg->insured_total ?? 0),
            'mobile_lines'   => $hasLinesTable
                ? HrEmployeeMobileLine::where('is_active', true)->when($hasCatCol, fn ($q) => $q->where('category', 'telecom'))->count()
                : 0,
            'total_cards'    => $hasCatCol
                ? HrEmployeeMobileLine::where('is_active', true)->where('category', 'total_card')->count()
                : 0,
        ];

        $nextCode = 'EMP-' . str_pad((string) (HrEmployee::withTrashed()->max('id') + 1), 4, '0', STR_PAD_LEFT);
        $hrConfig = \App\Models\Setting::hrConfig();

        return view('hr.employees.index', compact('employees', 'departments', 'users', 'summary', 'nextCode', 'hrConfig'));
    }

    public function store(Request $request)
    {
        $data = $this->validateEmployee($request);
        $data['created_by'] = $request->user()->id;

        $employee = HrEmployee::create($data);
        ActivityLog::record('hr_employee_created', $employee);

        return back()->with('success', __('تم إضافة الموظف بنجاح'));
    }

    public function update(Request $request, HrEmployee $employee)
    {
        $data = $this->validateEmployee($request, $employee);
        $employee->update($data);
        ActivityLog::record('hr_employee_updated', $employee);

        return back()->with('success', __('تم تحديث بيانات الموظف'));
    }

    public function destroy(HrEmployee $employee)
    {
        ActivityLog::record('hr_employee_deleted', $employee);
        $employee->delete();

        return back()->with('success', __('تم أرشفة ملف الموظف'));
    }

    public function quickStore(Request $request, UserDirectoryRegistrar $registrar)
    {
        abort_unless(
            $request->user()->isAdmin()
            || $request->user()->hasAnyPermission(['hr.employees', 'hr.telecom', 'hr.total_cards', 'hr.leaves']),
            403
        );

        $data = $request->validate([
            'name' => 'required|string|max:150',
        ]);

        $name = trim($data['name']);
        $linkedUser = $registrar->ensureByName($name);
        $emp = HrEmployee::withTrashed()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name, 'UTF-8')])
            ->first();

        if ($emp && $emp->trashed()) {
            $emp->restore();
        }

        if (!$emp) {
            $nextCode = 'EMP-' . str_pad((string) ((int) HrEmployee::withTrashed()->max('id') + 1), 4, '0', STR_PAD_LEFT);
            $emp = HrEmployee::create([
                'user_id'       => $linkedUser?->id,
                'employee_code' => $nextCode,
                'name'          => $name,
                'job_title'     => __('موظف'),
                'hire_date'     => now()->toDateString(),
                'contract_type' => 'full_time',
                'status'        => 'active',
                'created_by'    => $request->user()->id,
            ]);
            ActivityLog::record('hr_employee_created', $emp);
        } elseif ($linkedUser && !$emp->user_id) {
            $emp->update(['user_id' => $linkedUser->id]);
        }

        return response()->json([
            'id'    => $emp->id,
            'label' => $emp->display_name . ($emp->employee_code ? ' (' . $emp->employee_code . ')' : ''),
        ]);
    }

    public function storeDepartment(Request $request)
    {
        abort_unless(
            $request->user()->isAdmin()
            || $request->user()->canAccessHr()
            || $request->user()->canAccessTasks(),
            403
        );

        $data = $request->validate([
            'name'         => 'required|string|max:150',
            'name_en'      => 'nullable|string|max:150',
            'code'         => 'nullable|string|max:40',
            'manager_name' => 'nullable|string|max:150',
        ]);

        $name = trim($data['name']);
        $dept = HrDepartment::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name, 'UTF-8')])->first();

        if (!$dept) {
            $dept = HrDepartment::create([
                'name'         => $name,
                'name_en'      => filled($data['name_en'] ?? null) ? trim($data['name_en']) : null,
                'code'         => filled($data['code'] ?? null) ? trim($data['code']) : null,
                'manager_name' => filled($data['manager_name'] ?? null) ? trim($data['manager_name']) : null,
                'is_active'    => true,
            ]);

            ActivityLog::record('hr_department_saved', $dept);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id'    => $dept->id,
                'label' => $dept->display_name,
            ]);
        }

        return back()->with('success', __('تم إضافة القسم بنجاح'));
    }

    public function destroyDepartment(HrDepartment $department)
    {
        $department->delete();

        return back()->with('success', __('تم حذف القسم'));
    }

    private function validateEmployee(Request $request, ?HrEmployee $existing = null): array
    {
        $data = $request->validate([
            'employee_code'            => ['required', 'string', 'max:50', Rule::unique('hr_employees', 'employee_code')->ignore($existing?->id)],
            'name'                     => 'required|string|max:180',
            'name_en'                  => 'nullable|string|max:180',
            'department_id'            => 'nullable|exists:hr_departments,id',
            'user_id'                  => 'nullable|exists:users,id',
            'national_id'              => 'nullable|string|max:50',
            'phone'                    => 'nullable|string|max:50',
            'email'                    => 'nullable|email|max:150',
            'job_title'                => 'required|string|max:150',
            'job_title_en'             => 'nullable|string|max:150',
            'hire_date'                => 'required|date',
            'contract_type'            => 'required|in:full_time,part_time,contract',
            'status'                   => 'required|in:active,on_leave,resigned,terminated',
            'basic_salary'             => 'required|numeric|min:0|max:99999999.99',
            'insured_salary'           => 'nullable|numeric|min:0|max:99999999.99',
            'housing_allowance'        => 'nullable|numeric|min:0|max:99999999.99',
            'transport_allowance'      => 'nullable|numeric|min:0|max:99999999.99',
            'other_allowance'          => 'nullable|numeric|min:0|max:99999999.99',
            'social_insurance'         => 'nullable|numeric|min:0|max:99999999.99',
            'company_social_insurance' => 'nullable|numeric|min:0|max:99999999.99',
            'income_tax'               => 'nullable|numeric|min:0|max:99999999.99',
            'currency'                 => 'required|string|max:12',
            'payment_method'           => 'required|in:bank,cash,wallet',
            'bank_name'                => 'nullable|string|max:120',
            'bank_account'             => 'nullable|string|max:120',
            'annual_leave_balance'     => 'nullable|integer|min:0|max:365',
            'notes'                    => 'nullable|string|max:2000',
        ]);

        foreach (['insured_salary', 'housing_allowance', 'transport_allowance', 'other_allowance', 'social_insurance', 'company_social_insurance', 'income_tax'] as $num) {
            $data[$num] = (float) ($data[$num] ?? 0);
        }
        $hr = \App\Models\Setting::hrConfig();
        $data['annual_leave_balance'] = (int) ($data['annual_leave_balance'] ?? $hr['default_annual_leave']);
        $data['currency'] = strtoupper($data['currency']);

        return $data;
    }
}
