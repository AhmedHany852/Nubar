<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CrmLead extends Model
{
    public const SOURCES = [
        'website'    => 'الموقع الإلكتروني',
        'whatsapp'   => 'واتساب',
        'social'     => 'وسائل التواصل',
        'referral'   => 'توصية عميل',
        'cold_call'  => 'اتصال مباشر',
        'exhibition' => 'معرض / مؤتمر',
        'partner'    => 'شريك أعمال',
        'other'      => 'أخرى',
    ];

    public const STATUSES = [
        'new'       => 'جديد',
        'contacted' => 'تم التواصل',
        'qualified' => 'مؤهل',
        'converted' => 'تم التحويل لصفقة',
        'lost'      => 'غير مؤهل / مفقود',
    ];

    protected $fillable = [
        'code', 'name', 'company_name', 'job_title', 'phone', 'mobile',
        'whatsapp', 'email', 'source', 'status', 'rating', 'score',
        'estimated_value', 'currency', 'lost_reason', 'owner_id',
        'converted_account_id', 'converted_deal_id', 'converted_at',
        'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'score'           => 'integer',
            'estimated_value' => 'decimal:2',
            'converted_at'    => 'datetime',
        ];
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

    public function convertedAccount(): BelongsTo
    {
        return $this->belongsTo(CrmAccount::class, 'converted_account_id');
    }

    public function convertedDeal(): BelongsTo
    {
        return $this->belongsTo(CrmDeal::class, 'converted_deal_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'lead_id');
    }

    public function computeScore(): int
    {
        $score = 10;
        if (filled($this->phone) || filled($this->mobile)) $score += 15;
        if (filled($this->email)) $score += 10;
        if (filled($this->company_name)) $score += 10;
        if ((float) $this->estimated_value > 0) $score += 15;
        if ((float) $this->estimated_value >= 50000) $score += 10;
        $score += match ($this->rating) {
            'hot'  => 25,
            'warm' => 15,
            default => 5,
        };
        if (in_array($this->status, ['contacted', 'qualified', 'converted'], true)) {
            $score += 5;
        }

        return min(100, $score);
    }

    protected static function booted(): void
    {
        static::creating(function (CrmLead $lead) {
            if (empty($lead->code)) {
                $lead->code = static::nextCode();
            }
        });

        static::created(function (CrmLead $lead) {
            if (str_starts_with((string) $lead->code, 'AUTO-')) {
                $lead->updateQuietly([
                    'code' => 'LD-' . str_pad((string) $lead->id, 4, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public static function nextCode(): string
    {
        return 'AUTO-' . strtoupper(Str::random(12));
    }
}
