<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrTelecomBill extends Model
{
    public const STATUSES = [
        'approved' => 'معتمد للخصم بالراتب',
        'settled'  => 'تمت التسوية بالراتب',
    ];

    protected $fillable = [
        'employee_id', 'category', 'mobile_line_id', 'mobile_number', 'carrier',
        'payroll_month', 'bill_date', 'invoice_number', 'installment_group',
        'bill_amount', 'company_share', 'employee_deduction',
        'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'bill_date'          => 'date',
            'bill_amount'        => 'decimal:2',
            'company_share'      => 'decimal:2',
            'employee_deduction' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function mobileLine(): BelongsTo
    {
        return $this->belongsTo(HrEmployeeMobileLine::class, 'mobile_line_id');
    }
}
