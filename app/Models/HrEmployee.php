<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class HrEmployee extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'active'     => 'على رأس العمل',
        'on_leave'   => 'في إجازة',
        'resigned'   => 'مستقيل',
        'terminated' => 'منتهي الخدمة',
    ];

    public const CONTRACT_TYPES = [
        'full_time' => 'دوام كامل',
        'part_time' => 'دوام جزئي',
        'contract'  => 'تعاقد مؤقت',
    ];

    public const PAYMENT_METHODS = [
        'bank'   => 'تحويل بنكي',
        'cash'   => 'نقدي (خزنة)',
        'wallet' => 'محفظة إلكترونية',
    ];

    protected $fillable = [
        'user_id', 'department_id', 'employee_code', 'name', 'name_en',
        'national_id', 'phone', 'email', 'job_title', 'job_title_en',
        'hire_date', 'contract_type', 'status',
        'basic_salary', 'insured_salary', 'housing_allowance', 'transport_allowance', 'other_allowance',
        'social_insurance', 'company_social_insurance', 'income_tax', 'currency',
        'payment_method', 'bank_name', 'bank_account',
        'annual_leave_balance', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'hire_date'                => 'date',
            'basic_salary'             => 'decimal:2',
            'insured_salary'           => 'decimal:2',
            'housing_allowance'        => 'decimal:2',
            'transport_allowance'      => 'decimal:2',
            'other_allowance'          => 'decimal:2',
            'social_insurance'         => 'decimal:2',
            'company_social_insurance' => 'decimal:2',
            'income_tax'               => 'decimal:2',
        ];
    }

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return (string) $this->name_en;
        }

        return (string) ($this->name ?: $this->name_en);
    }

    public function getDisplayJobTitleAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->job_title_en)) {
            return (string) $this->job_title_en;
        }

        return (string) ($this->job_title ?: $this->job_title_en);
    }

    public function getAllowancesTotalAttribute(): float
    {
        return (float) $this->housing_allowance + (float) $this->transport_allowance + (float) $this->other_allowance;
    }

    public function getGrossSalaryAttribute(): float
    {
        return (float) $this->basic_salary + $this->allowances_total;
    }

    public function getFixedDeductionsAttribute(): float
    {
        return (float) $this->social_insurance + (float) $this->income_tax;
    }

    public function getExpectedNetSalaryAttribute(): float
    {
        return max(0, $this->gross_salary - $this->fixed_deductions);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'department_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(HrAttendanceLog::class, 'employee_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(HrLeaveRequest::class, 'employee_id');
    }

    public function advances(): HasMany
    {
        return $this->hasMany(HrAdvance::class, 'employee_id');
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(HrPayrollItem::class, 'employee_id');
    }

    public function mobileLines(): HasMany
    {
        return $this->hasMany(HrEmployeeMobileLine::class, 'employee_id');
    }

    public function telecomBills(): HasMany
    {
        return $this->hasMany(HrTelecomBill::class, 'employee_id');
    }
}
