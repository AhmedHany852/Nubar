<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CrmQuote extends Model
{
    public const STATUSES = [
        'draft'    => 'مسودة',
        'sent'     => 'تم الإرسال',
        'accepted' => 'مقبول (معتمد)',
        'rejected' => 'مرفوض',
        'expired'  => 'منتهي الصلاحية',
    ];

    protected $fillable = [
        'quote_number', 'deal_id', 'account_id', 'contact_id',
        'quote_date', 'valid_until', 'status', 'currency',
        'subtotal', 'discount_amount', 'tax_amount', 'total_amount',
        'terms', 'notes', 'treasury_line_id', 'owner_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quote_date'      => 'date',
            'valid_until'     => 'date',
            'subtotal'        => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount'      => 'decimal:2',
            'total_amount'    => 'decimal:2',
        ];
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(CrmDeal::class, 'deal_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CrmAccount::class, 'account_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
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

    public function treasuryLine(): BelongsTo
    {
        return $this->belongsTo(TreasuryLine::class, 'treasury_line_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CrmQuoteItem::class, 'quote_id')->orderBy('sort_order');
    }

    protected static function booted(): void
    {
        static::creating(function (CrmQuote $quote) {
            if (empty($quote->quote_number)) {
                $quote->quote_number = static::nextNumber();
            }
        });

        static::created(function (CrmQuote $quote) {
            if (str_starts_with((string) $quote->quote_number, 'AUTO-')) {
                $quote->updateQuietly([
                    'quote_number' => 'QT-' . now()->format('Y') . '-' . str_pad((string) $quote->id, 4, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public static function nextNumber(): string
    {
        return 'AUTO-' . strtoupper(Str::random(12));
    }
}
