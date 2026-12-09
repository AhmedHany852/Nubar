<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrDepartment extends Model
{
    protected $fillable = ['name', 'name_en', 'code', 'manager_name', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return (string) $this->name_en;
        }

        return (string) ($this->name ?: $this->name_en);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(HrEmployee::class, 'department_id');
    }
}
