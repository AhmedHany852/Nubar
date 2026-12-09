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
    protected $fillable = ['title', 'title_en', 'opening_balance', 'currency', 'status', 'created_by'];

    public function getDisplayTitleAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->title_en)) {
            return (string) $this->title_en;
        }

        return (string) ($this->title ?: $this->title_en);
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
