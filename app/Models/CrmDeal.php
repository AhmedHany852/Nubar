<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CrmDeal extends Model
{
    public const PRIORITIES = [
        'low'    => 'منخفضة',
        'medium' => 'متوسطة',
        'high'   => 'عالية',
        'urgent' => 'عاجلة',
    ];

    protected $fillable = [
        'code', 'title', 'account_id', 'contact_id', 'lead_id',
        'stage_id', 'owner_id', 'amount', 'currency', 'probability',
        'expected_close_date', 'closed_at', 'source', 'priority',
        'lost_reason', 'next_step', 'last_activity_at',
        'treasury_sheet_id', 'treasury_line_id', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount'              => 'decimal:2',
            'probability'         => 'integer',
            'expected_close_date' => 'date',
            'closed_at'           => 'datetime',
            'last_activity_at'    => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CrmAccount::class, 'account_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(CrmStage::class, 'stage_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('owner_id', $user->id)
                ->orWhere('created_by', $user->id);
        });
    }

    public function isAccessibleBy(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $this->owner_id === (int) $user->id
            || (int) $this->created_by === (int) $user->id;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function treasurySheet(): BelongsTo
    {
        return $this->belongsTo(TreasurySheet::class, 'treasury_sheet_id');
    }

    public function treasuryLine(): BelongsTo
    {
        return $this->belongsTo(TreasuryLine::class, 'treasury_line_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(CrmQuote::class, 'deal_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'deal_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(CrmTicket::class, 'deal_id');
    }

    public function getWeightedAmountAttribute(): float
    {
        return round((float) $this->amount * ((int) $this->probability / 100.0), 2);
    }

    public function getIsRottingAttribute(): bool
    {
        $stage = $this->stage;
        if (!$stage || $stage->is_won || $stage->is_lost || (int) $stage->rotting_days <= 0) {
            return false;
        }
        $ref = $this->last_activity_at ?? $this->updated_at ?? $this->created_at;
        return $ref ? $ref->diffInDays(now()) >= (int) $stage->rotting_days : false;
    }

    protected static function booted(): void
    {
        static::creating(function (CrmDeal $deal) {
            if (empty($deal->code)) {
                $deal->code = static::nextCode();
            }
        });

        static::created(function (CrmDeal $deal) {
            if (str_starts_with((string) $deal->code, 'AUTO-')) {
                $deal->updateQuietly([
                    'code' => 'DL-' . str_pad((string) $deal->id, 4, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public static function nextCode(): string
    {
        return 'AUTO-' . strtoupper(Str::random(12));
    }
}
