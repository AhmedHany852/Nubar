<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmActivity extends Model
{
    public const TYPES = [
        'call'     => 'مكالمة هاتفية',
        'whatsapp' => 'رسالة واتساب',
        'meeting'  => 'اجتماع / زيارة',
        'demo'     => 'عرض توضيحي (Demo)',
        'email'    => 'بريد إلكتروني',
        'task'     => 'مهمة متابعة',
        'note'     => 'ملاحظة داخلية',
    ];

    public const STATUSES = [
        'planned'   => 'مجدول',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغى',
    ];

    protected $fillable = [
        'type', 'subject', 'description', 'outcome', 'status',
        'due_at', 'completed_at', 'priority',
        'lead_id', 'account_id', 'deal_id', 'contact_id', 'ticket_id',
        'assigned_to', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'due_at'       => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CrmAccount::class, 'account_id');
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(CrmDeal::class, 'deal_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(CrmTicket::class, 'ticket_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
