<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CrmAccount extends Model
{
    public const RATINGS = [
        'hot'  => 'ساخن (أولوية قصوى)',
        'warm' => 'دافئ (محتمل)',
        'cold' => 'بارد (متابعة طويلة)',
    ];

    public const TYPES = [
        'prospect' => 'عميل محتمل',
        'customer' => 'عميل فعلي',
        'partner'  => 'شريك استراتيجي',
        'vip'      => 'عميل كبار الشخصيات VIP',
    ];

    protected $fillable = [
        'code', 'name', 'name_en', 'industry', 'phone', 'mobile',
        'email', 'website', 'city', 'address', 'tax_number',
        'rating', 'account_type', 'credit_limit', 'folder_id',
        'owner_id', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
        ];
    }

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return $this->name_en;
        }

        return $this->name;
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

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'folder_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CrmContact::class, 'account_id');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(CrmDeal::class, 'account_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(CrmQuote::class, 'account_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'account_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(CrmTicket::class, 'account_id');
    }

    protected static function booted(): void
    {
        static::creating(function (CrmAccount $account) {
            if (empty($account->code)) {
                $account->code = static::nextCode();
            }
        });

        static::created(function (CrmAccount $account) {
            if (str_starts_with((string) $account->code, 'AUTO-')) {
                $account->updateQuietly([
                    'code' => 'ACC-' . str_pad((string) $account->id, 4, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public static function nextCode(): string
    {
        return 'AUTO-' . strtoupper(Str::random(12));
    }
}
