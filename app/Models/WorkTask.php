<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class WorkTask extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'board_id',
        'title',
        'description',
        'status',
        'priority',
        'category',
        'progress_pct',
        'start_date',
        'due_date',
        'completed_at',
        'estimated_hours',
        'actual_hours',
        'recurrence',
        'assigned_to',
        'created_by',
        'hr_department_id',
        'folder_id',
        'crm_account_id',
        'crm_deal_id',
        'last_followup_at',
        'next_followup_at',
        'tags',
        'sort_order',
    ];

    protected $casts = [
        'progress_pct'     => 'integer',
        'start_date'       => 'date',
        'due_date'         => 'datetime',
        'completed_at'     => 'datetime',
        'last_followup_at' => 'datetime',
        'next_followup_at' => 'datetime',
        'estimated_hours'  => 'decimal:2',
        'actual_hours'     => 'decimal:2',
    ];

    public const STATUSES = [
        'todo'        => 'جديدة / قيد الانتظار',
        'in_progress' => 'قيد التنفيذ',
        'review'      => 'قيد المراجعة',
        'blocked'     => 'معلّقة / بها عائق',
        'done'        => 'مكتملة',
        'cancelled'   => 'ملغاة',
    ];

    public const PRIORITIES = [
        'low'    => 'منخفضة',
        'medium' => 'متوسطة',
        'high'   => 'عالية',
        'urgent' => 'عاجلة',
    ];

    public const CATEGORIES = [
        'general'    => 'عامة',
        'operations' => 'تشغيل وعمليات',
        'finance'    => 'مالية وخزنة',
        'hr'         => 'موارد بشرية',
        'crm'        => 'مبيعات وعملاء',
        'it'         => 'تقنية ودعم',
        'follow_up'  => 'متابعة وتنسيق',
    ];

    public const RECURRENCES = [
        'none'    => 'بدون تكرار',
        'daily'   => 'يومي',
        'weekly'  => 'أسبوعي',
        'monthly' => 'شهري',
    ];

    protected static function booted(): void
    {
        static::creating(function (WorkTask $task) {
            if (empty($task->code)) {
                $task->code = 'AUTO-' . strtoupper(Str::random(12));
            }
        });

        static::created(function (WorkTask $task) {
            if (str_starts_with((string) $task->code, 'AUTO-')) {
                $task->updateQuietly([
                    'code' => 'TSK-' . str_pad((string) $task->id, 5, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('assigned_to', $user->id)
                ->orWhere('created_by', $user->id)
                ->orWhereHas('watchers', fn (Builder $w) => $w->where('users.id', $user->id));
        });
    }

    public function isAccessibleBy(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $this->assigned_to === (int) $user->id || (int) $this->created_by === (int) $user->id) {
            return true;
        }

        return $this->watchers()->where('users.id', $user->id)->exists();
    }

    public function getIsClosedAttribute(): bool
    {
        return in_array($this->status, ['done', 'cancelled'], true);
    }

    public function getIsOverdueAttribute(): bool
    {
        return !$this->is_closed && $this->due_date !== null && $this->due_date->isPast();
    }

    public function getIsDueTodayAttribute(): bool
    {
        return !$this->is_closed && $this->due_date !== null && $this->due_date->isToday();
    }

    public function getIsFollowupDueAttribute(): bool
    {
        if ($this->is_closed) {
            return false;
        }

        if ($this->next_followup_at !== null && $this->next_followup_at->lte(now())) {
            return true;
        }

        $staleDays = (int) (Setting::tasksConfig()['stale_days'] ?? 3);
        $lastTouch = $this->last_followup_at ?? $this->updated_at ?? $this->created_at;

        return $lastTouch !== null && $lastTouch->lt(now()->subDays(max(1, $staleDays)));
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'in_progress' => 'bg-sky-50 text-sky-700 border-sky-200',
            'review'      => 'bg-purple-50 text-purple-700 border-purple-200',
            'blocked'     => 'bg-rose-50 text-rose-700 border-rose-200',
            'done'        => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'cancelled'   => 'bg-slate-100 text-slate-500 border-slate-200',
            default       => 'bg-amber-50 text-amber-800 border-amber-200',
        };
    }

    public function priorityBadgeClass(): string
    {
        return match ($this->priority) {
            'urgent' => 'bg-rose-100 text-rose-800',
            'high'   => 'bg-orange-100 text-orange-800',
            'medium' => 'bg-sky-100 text-sky-800',
            default  => 'bg-slate-100 text-slate-600',
        };
    }

    public function syncChecklistProgress(): void
    {
        if (!(Setting::tasksConfig()['auto_progress_from_checklist'] ?? true)) {
            return;
        }

        $total = $this->checklists()->count();
        if ($total === 0) {
            return;
        }

        $done = $this->checklists()->where('is_done', true)->count();
        $this->progress_pct = (int) round(($done / $total) * 100);
        $this->save();
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(TaskBoard::class, 'board_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'hr_department_id');
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'folder_id');
    }

    public function crmAccount(): BelongsTo
    {
        return $this->belongsTo(CrmAccount::class, 'crm_account_id');
    }

    public function crmDeal(): BelongsTo
    {
        return $this->belongsTo(CrmDeal::class, 'crm_deal_id');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(TaskChecklist::class, 'task_id')->orderBy('sort_order')->orderBy('id');
    }

    public function followups(): HasMany
    {
        return $this->hasMany(TaskFollowup::class, 'task_id')->latest('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class, 'task_id')->latest('id');
    }

    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_watchers', 'task_id', 'user_id')->withTimestamps();
    }
}
