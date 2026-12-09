<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskFollowup extends Model
{
    protected $fillable = [
        'task_id',
        'user_id',
        'type',
        'note',
        'progress_pct',
        'hours_spent',
        'next_followup_at',
        'needs_action',
    ];

    protected $casts = [
        'progress_pct'     => 'integer',
        'hours_spent'      => 'decimal:2',
        'next_followup_at' => 'datetime',
        'needs_action'     => 'boolean',
    ];

    public const TYPES = [
        'followup'        => 'متابعة دورية',
        'progress_update' => 'تحديث إنجاز',
        'comment'         => 'ملاحظة / تعليق',
        'time_log'        => 'تسجيل ساعات عمل',
        'escalation'      => 'تصعيد / عائق',
        'status_change'   => 'تغيير حالة',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(WorkTask::class, 'task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
