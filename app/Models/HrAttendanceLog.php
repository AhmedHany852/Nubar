<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrAttendanceLog extends Model
{
    public const STATUSES = [
        'present' => 'حاضر',
        'late'    => 'متأخر',
        'absent'  => 'غائب',
        'leave'   => 'إجازة',
        'weekend' => 'عطلة',
    ];

    protected $fillable = [
        'employee_id', 'work_date', 'status', 'check_in', 'check_out',
        'late_minutes', 'overtime_hours', 'notes', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'work_date'      => 'date',
            'overtime_hours' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
