<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Logical cashbook ledger sheet grouping treasury journal lines.
 */
class TreasurySheet extends Model
{
    public const TYPE_MAIN = 'main';
    public const TYPE_SUB = 'sub';

    public const TYPES = [
        self::TYPE_MAIN => 'خزنة رئيسية',
        self::TYPE_SUB  => 'خزنة فرعية',
    ];

    protected $fillable = [
        'title',
        'title_en',
        'sheet_type',
        'parent_sheet_id',
        'custodian_user_id',
        'opening_balance',
        'currency',
        'status',
        'created_by',
    ];

    public function getDisplayTitleAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->title_en)) {
            return (string) $this->title_en;
        }

        return (string) ($this->title ?: $this->title_en);
    }

    public function isSub(): bool
    {
        return $this->sheet_type === self::TYPE_SUB;
    }

    public function isMain(): bool
    {
        return !$this->isSub();
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->sheet_type ?? self::TYPE_MAIN] ?? 'خزنة رئيسية');
    }

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TreasuryLine::class, 'sheet_id');
    }

    public function parentSheet(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_sheet_id');
    }

    public function subSheets(): HasMany
    {
        return $this->hasMany(self::class, 'parent_sheet_id');
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'custodian_user_id');
    }

    public function issuedCustodies(): HasMany
    {
        return $this->hasMany(TreasuryCustody::class, 'source_sheet_id');
    }

    public function receivedCustodies(): HasMany
    {
        return $this->hasMany(TreasuryCustody::class, 'target_sheet_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
