<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaskBoard extends Model
{
    protected $fillable = [
        'name',
        'name_en',
        'color',
        'icon',
        'description',
        'sort_order',
        'created_by',
    ];

    public const COLORS = [
        'indigo'  => 'نيلي',
        'emerald' => 'أخضر',
        'amber'   => 'كهرماني',
        'sky'     => 'أزرق سماوي',
        'rose'    => 'أحمر',
        'slate'   => 'رمادي',
    ];

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && !empty($this->name_en)) {
            return $this->name_en;
        }

        return $this->name;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkTask::class, 'board_id');
    }
}
