<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CrmTicket extends Model
{
    public const PRIORITIES = [
        'low'    => 'منخفضة',
        'medium' => 'متوسطة',
        'high'   => 'عالية',
        'urgent' => 'عاجلة (SLA)',
    ];

    public const STATUSES = [
        'open'             => 'مفتوحة',
        'in_progress'      => 'قيد التنفيذ',
        'waiting_customer' => 'بانتظار العميل',
        'resolved'         => 'تم الحل',
        'closed'           => 'مغلقة',
    ];

    public const CATEGORIES = [
        'support'    => 'دعم فني',
        'billing'    => 'فواتير ومالية',
        'technical'  => 'صيانة وتنفيذ',
        'complaint'  => 'شكوى عميل',
        'onboarding' => 'تفعيل وتشغيل',
    ];

    protected $fillable = [
        'ticket_number', 'subject', 'description',
        'account_id', 'contact_id', 'deal_id',
        'priority', 'status', 'category',
        'sla_due_at', 'resolved_at', 'assigned_to',
        'resolution_notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sla_due_at'  => 'datetime',
            'resolved_at' => 'datetime',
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

    public function deal(): BelongsTo
    {
        return $this->belongsTo(CrmDeal::class, 'deal_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('assigned_to', $user->id)
                ->orWhere('created_by', $user->id);
        });
    }

    public function isAccessibleBy(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $this->assigned_to === (int) $user->id
            || (int) $this->created_by === (int) $user->id;
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'ticket_id');
    }

    protected static function booted(): void
    {
        static::creating(function (CrmTicket $ticket) {
            if (empty($ticket->ticket_number)) {
                $ticket->ticket_number = static::nextNumber();
            }
        });

        static::created(function (CrmTicket $ticket) {
            if (str_starts_with((string) $ticket->ticket_number, 'AUTO-')) {
                $ticket->updateQuietly([
                    'ticket_number' => 'TCK-' . str_pad((string) $ticket->id, 4, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public static function nextNumber(): string
    {
        return 'AUTO-' . strtoupper(Str::random(12));
    }
}
