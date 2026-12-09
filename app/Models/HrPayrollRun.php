<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrPayrollRun extends Model
{
    public const STATUSES = [
        'draft'    => 'مسودة',
        'approved' => 'معتمد للصرف',
        'paid'     => 'تم الصرف',
    ];

    protected $fillable = [
        'payroll_month', 'title', 'title_en', 'status',
        'employees_count', 'total_gross', 'total_deductions', 'total_net',
        'currency', 'treasury_sheet_id', 'treasury_line_id',
        'approved_by', 'approved_at', 'paid_at', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'total_gross'      => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'total_net'        => 'decimal:2',
            'approved_at'      => 'datetime',
            'paid_at'          => 'datetime',
        ];
    }

    public function getDisplayTitleAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->title_en)) {
            return (string) $this->title_en;
        }

        return (string) ($this->title ?: $this->title_en);
    }

    public function items(): HasMany
    {
        return $this->hasMany(HrPayrollItem::class, 'payroll_run_id');
    }

    public function treasurySheet(): BelongsTo
    {
        return $this->belongsTo(TreasurySheet::class, 'treasury_sheet_id');
    }

    public function treasuryLine(): BelongsTo
    {
        return $this->belongsTo(TreasuryLine::class, 'treasury_line_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
