<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrLeaveRequest extends Model
{
    public const TYPES = [
        'annual' => 'إجازة سنوية',
        'sick'   => 'إجازة مرضية',
        'casual' => 'إجازة عارضة',
        'unpaid' => 'إجازة بدون أجر',
    ];

    public const STATUSES = [
        'pending'  => 'قيد المراجعة',
        'approved' => 'موافق عليها',
        'rejected' => 'مرفوضة',
    ];

    protected $fillable = [
        'employee_id', 'leave_type', 'start_date', 'end_date',
        'days_count', 'reason', 'status', 'approved_by', 'approved_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date'  => 'date',
            'end_date'    => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
