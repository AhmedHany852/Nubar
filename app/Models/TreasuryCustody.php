<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

/**
 * Tracks a cash custody (petty cash) issued to a sub-treasury or an employee and its settlements.
 */
class TreasuryCustody extends Model
{
    use SoftDeletes;

    public const HOLDER_SHEET = 'sheet';
    public const HOLDER_EMPLOYEE = 'employee';

    public const HOLDER_TYPES = [
        self::HOLDER_EMPLOYEE => 'موظف',
        self::HOLDER_SHEET    => 'خزنة فرعية',
    ];

    public const STATUS_OPEN = 'open';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_SETTLED = 'settled';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_OPEN     => 'مفتوحة',
        self::STATUS_PARTIAL  => 'مسوّاة جزئياً',
        self::STATUS_SETTLED  => 'مسوّاة بالكامل',
        self::STATUS_REJECTED => 'مرفوضة',
    ];

    public const ACCEPT_PENDING = 'pending';
    public const ACCEPT_ACCEPTED = 'accepted';
    public const ACCEPT_REJECTED = 'rejected';

    public const ACCEPTANCE_STATUSES = [
        self::ACCEPT_PENDING  => 'بانتظار الاستلام',
        self::ACCEPT_ACCEPTED => 'مقبولة ومستلمة',
        self::ACCEPT_REJECTED => 'مرفوضة',
    ];

    private static ?bool $acceptanceColumnsCache = null;

    protected $fillable = [
        'custody_code',
        'holder_type',
        'source_sheet_id',
        'target_sheet_id',
        'employee_id',
        'holder_user_id',
        'holder_name',
        'sector',
        'sector_head_user_id',
        'sector_head_name',
        'sector_manager_user_ids',
        'sector_managers',
        'routed_through_sector',
        'issued_date',
        'due_date',
        'issued_amount',
        'settled_expenses_amount',
        'returned_cash_amount',
        'remaining_amount',
        'status',
        'acceptance_status',
        'accepted_by',
        'accepted_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'purpose',
        'notes',
        'issue_source_line_id',
        'issue_target_line_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_date'             => 'date',
            'due_date'                => 'date',
            'issued_amount'           => 'decimal:2',
            'settled_expenses_amount' => 'decimal:2',
            'returned_cash_amount'    => 'decimal:2',
            'remaining_amount'        => 'decimal:2',
            'sector_manager_user_ids' => 'array',
            'sector_managers'         => 'array',
            'routed_through_sector'   => 'boolean',
            'accepted_at'             => 'datetime',
            'rejected_at'             => 'datetime',
        ];
    }

    public static function hasAcceptanceColumns(): bool
    {
        if (self::$acceptanceColumnsCache !== null) {
            return self::$acceptanceColumnsCache;
        }

        try {
            return self::$acceptanceColumnsCache = Schema::hasColumn('treasury_custodies', 'acceptance_status');
        } catch (\Throwable) {
            return self::$acceptanceColumnsCache = false;
        }
    }

    public function sourceSheet(): BelongsTo
    {
        return $this->belongsTo(TreasurySheet::class, 'source_sheet_id');
    }

    public function targetSheet(): BelongsTo
    {
        return $this->belongsTo(TreasurySheet::class, 'target_sheet_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function holderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'holder_user_id');
    }

    public function sectorHead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sector_head_user_id');
    }

    public function getDisplaySectorHeadNameAttribute(): string
    {
        return trim((string) ($this->sector_head_name ?: $this->sectorHead?->display_label_with_title ?: ''));
    }

    public function getSectorManagersListAttribute(): array
    {
        $items = is_array($this->sector_managers) ? $this->sector_managers : [];

        return array_values(array_unique(array_filter(array_map(
            static fn ($item) => trim((string) $item),
            $items
        ), static fn ($item) => $item !== '')));
    }

    public function getSectorManagersTextAttribute(): string
    {
        return implode('، ', $this->sector_managers_list);
    }

    public function hasSectorRouting(): bool
    {
        return filled($this->sector) || filled($this->display_sector_head_name) || !empty($this->sector_managers_list);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(TreasuryCustodySettlement::class, 'custody_id')->orderByDesc('settlement_date')->orderByDesc('id');
    }

    public function issueSourceLine(): BelongsTo
    {
        return $this->belongsTo(TreasuryLine::class, 'issue_source_line_id');
    }

    public function issueTargetLine(): BelongsTo
    {
        return $this->belongsTo(TreasuryLine::class, 'issue_target_line_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function isPendingAcceptance(): bool
    {
        return ($this->acceptance_status ?? self::ACCEPT_ACCEPTED) === self::ACCEPT_PENDING;
    }

    public function isAccepted(): bool
    {
        return ($this->acceptance_status ?? self::ACCEPT_ACCEPTED) === self::ACCEPT_ACCEPTED;
    }

    public function isRejected(): bool
    {
        return ($this->acceptance_status ?? self::ACCEPT_ACCEPTED) === self::ACCEPT_REJECTED
            || $this->status === self::STATUS_REJECTED;
    }

    public function isAssignedToUser(User $user): bool
    {
        $uid = (int) $user->id;
        if ($uid <= 0) {
            return false;
        }

        if ((int) $this->holder_user_id === $uid) {
            return true;
        }

        if ((int) $this->sector_head_user_id === $uid) {
            return true;
        }

        $emp = $this->relationLoaded('employee') ? $this->employee : $this->employee()->first(['id', 'user_id', 'email']);
        if ($emp) {
            if ((int) $emp->user_id === $uid) {
                return true;
            }
            if (!$emp->user_id && filled($emp->email) && filled($user->email)
                && mb_strtolower(trim($emp->email), 'UTF-8') === mb_strtolower(trim($user->email), 'UTF-8')) {
                return true;
            }
        }

        if ($this->holder_type === self::HOLDER_SHEET) {
            $sheet = $this->relationLoaded('targetSheet') ? $this->targetSheet : $this->targetSheet()->first(['id', 'custodian_user_id', 'sector_head_user_id']);
            if ($sheet) {
                if ((int) $sheet->custodian_user_id === $uid || (int) $sheet->sector_head_user_id === $uid) {
                    return true;
                }
            }
        }

        return false;
    }

    public function scopeAssignedToUser($query, User $user)
    {
        $uid = (int) $user->id;
        $email = filled($user->email) ? mb_strtolower(trim((string) $user->email), 'UTF-8') : '';

        return $query->where(function ($w) use ($uid, $email) {
            $w->where('holder_user_id', $uid)
                ->orWhere('sector_head_user_id', $uid)
                ->orWhereHas('employee', function ($e) use ($uid, $email) {
                    $e->where('user_id', $uid);
                    if ($email !== '') {
                        $e->orWhere(function ($em) use ($email) {
                            $em->whereNull('user_id')
                                ->whereRaw('LOWER(TRIM(email)) = ?', [$email]);
                        });
                    }
                })
                ->orWhere(function ($sh) use ($uid) {
                    $sh->where('holder_type', self::HOLDER_SHEET)
                        ->whereHas('targetSheet', function ($t) use ($uid) {
                            $t->where('custodian_user_id', $uid)
                                ->orWhere('sector_head_user_id', $uid);
                        });
                });
        });
    }

    public static function pendingCountForUser(User $user): int
    {
        if (!self::hasAcceptanceColumns()) {
            return 0;
        }

        try {
            return (int) static::query()
                ->where('acceptance_status', self::ACCEPT_PENDING)
                ->assignedToUser($user)
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    public function getDisplayHolderNameAttribute(): string
    {
        if ($this->holder_type === self::HOLDER_SHEET && $this->targetSheet) {
            return $this->targetSheet->display_title;
        }
        if ($this->holder_type === self::HOLDER_EMPLOYEE && $this->employee) {
            return $this->employee->display_name;
        }

        return (string) $this->holder_name;
    }

    public function recalculateTotals(): void
    {
        $expenses = (float) $this->settlements()
            ->where('settlement_type', TreasuryCustodySettlement::TYPE_EXPENSE)
            ->sum('amount');

        $returned = (float) $this->settlements()
            ->where('settlement_type', TreasuryCustodySettlement::TYPE_CASH_RETURN)
            ->sum('amount');

        $issued = (float) $this->issued_amount;
        $remaining = max(0, round($issued - $expenses - $returned, 2));

        $status = self::STATUS_OPEN;
        if ($remaining <= 0.009) {
            $remaining = 0.0;
            $status = self::STATUS_SETTLED;
        } elseif ($expenses > 0 || $returned > 0) {
            $status = self::STATUS_PARTIAL;
        }

        $this->update([
            'settled_expenses_amount' => round($expenses, 2),
            'returned_cash_amount'    => round($returned, 2),
            'remaining_amount'        => $remaining,
            'status'                  => $status,
        ]);
    }

    public static function generateCode(): string
    {
        $next = ((int) static::withTrashed()->max('id')) + 1;

        return 'CST-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
