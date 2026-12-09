<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrAdvance extends Model
{
    public const TYPES = [
        'advance'   => 'سلفة راتب',
        'lab_test'  => 'تحاليل طبية (معامل)',
        'bonus'     => 'مكافأة / حافز',
        'deduction' => 'خصم / جزاء',
    ];

    public const STATUSES = [
        'pending'  => 'قيد المراجعة',
        'approved' => 'معتمد',
        'settled'  => 'تم التسوية بالراتب',
    ];

    protected $fillable = [
        'employee_id', 'request_date', 'payroll_month', 'type',
        'amount', 'total_cost', 'company_share', 'deduction_mode', 'split_value',
        'reason', 'partner_name', 'reference_no', 'installment_group',
        'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'request_date'  => 'date',
            'amount'        => 'decimal:2',
            'total_cost'    => 'decimal:2',
            'company_share' => 'decimal:2',
            'split_value'   => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }
}
