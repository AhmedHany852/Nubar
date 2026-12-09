<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmStage extends Model
{
    public const COLORS = [
        'slate'   => 'رمادي',
        'sky'     => 'أزرق سماوي',
        'indigo'  => 'نيلي',
        'amber'   => 'كهرماني',
        'purple'  => 'بنفسجي',
        'emerald' => 'أخضر (نجاح)',
        'rose'    => 'أحمر (خسارة)',
    ];

    protected $fillable = [
        'name', 'name_en', 'slug', 'probability', 'color',
        'sort_order', 'is_won', 'is_lost', 'rotting_days',
    ];

    protected function casts(): array
    {
        return [
            'probability'  => 'integer',
            'sort_order'   => 'integer',
            'is_won'       => 'boolean',
            'is_lost'      => 'boolean',
            'rotting_days' => 'integer',
        ];
    }

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return $this->name_en;
        }

        return $this->name;
    }

    public function deals(): HasMany
    {
        return $this->hasMany(CrmDeal::class, 'stage_id');
    }
}
