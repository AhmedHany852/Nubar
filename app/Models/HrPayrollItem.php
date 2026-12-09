<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrPayrollItem extends Model
{
    protected $fillable = [
        'payroll_run_id', 'employee_id',
        'basic_salary', 'insured_salary', 'allowances_total', 'overtime_amount', 'bonuses_amount', 'gross_salary',
        'social_insurance', 'company_social_insurance', 'income_tax', 'absence_days', 'absence_deduction',
        'late_minutes', 'late_deduction', 'advances_deduction', 'telecom_deduction', 'fuel_deduction', 'lab_deduction', 'other_deductions',
        'total_deductions', 'net_salary', 'payment_status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary'             => 'decimal:2',
            'insured_salary'           => 'decimal:2',
            'allowances_total'         => 'decimal:2',
            'overtime_amount'          => 'decimal:2',
            'bonuses_amount'           => 'decimal:2',
            'gross_salary'             => 'decimal:2',
            'social_insurance'         => 'decimal:2',
            'company_social_insurance' => 'decimal:2',
            'income_tax'               => 'decimal:2',
            'absence_deduction'        => 'decimal:2',
            'late_deduction'           => 'decimal:2',
            'advances_deduction'       => 'decimal:2',
            'telecom_deduction'        => 'decimal:2',
            'fuel_deduction'           => 'decimal:2',
            'lab_deduction'            => 'decimal:2',
            'other_deductions'         => 'decimal:2',
            'total_deductions'         => 'decimal:2',
            'net_salary'               => 'decimal:2',
        ];
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(HrPayrollRun::class, 'payroll_run_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }
}
